# Workset deployment guide

For a private copy on your own computer, use the [desktop instructions](../README.md#run-workset-on-your-computer).

## Production

The production site is [workset.kneebone.com.au](https://workset.kneebone.com.au). Pushing to `main` builds a container image. Updating the live site requires a separate manual deployment. The existing production server mounts its checkout into the containers, so the deployed version is the selected Git commit.

### Server requirements

- A working installation in `/var/www/workset` on a clean `main` branch with access to `origin`, Docker Compose and a running MySQL service.
- The app must have `APP_URL=https://workset.kneebone.com.au`, SimpleXML, working database access and installed Composer packages. This updater stops if Composer dependencies changed.
- The SSH account needs access to the checkout, Docker, and `/var/backups/workset/pre-deployment`. The server needs access to GitHub, the Node 22 image and the npm registry.
- Add `PRODUCTION_USER` and `PRODUCTION_SSH_KEY` to [GitHub Actions secrets](https://github.com/ingoldsby/workset/settings/secrets/actions) or the repository’s production environment. Use a dedicated deployment key whose public key is authorised on the server. The default SSH host is `workset.kneebone.com.au`. Set `PRODUCTION_HOST` if SSH uses a separate hostname or IP address.

### Run the deployment

Open [Deploy to Production](https://github.com/ingoldsby/workset/actions/workflows/deploy-production.yml), select **Run workflow**, choose **main** and start the run. You can also use the GitHub CLI from the checkout.

```sh
gh workflow run deploy-production.yml --ref main
gh run list --workflow deploy-production.yml --limit 1
```

The [updater](../scripts/deploy/production.sh) checks the server and revision, builds the frontend in a temporary directory and verifies a compressed database backup. It then enables maintenance mode, fast-forwards the checkout, copies the assets, migrates the database, refreshes caches and restarts the app and workers. It leaves member data and exercise lists in place. Never run the local demo seeder on the live database.

### Deploy from an existing SSH session

An administrator already logged in to the production host can run the same updater without storing a private key in GitHub. Confirm the intended revision first.

```bash
cd /var/www/workset &&
git fetch origin main &&
revision=$(git rev-parse origin/main) &&
deploy=$(git show "$revision:scripts/deploy/production.sh") &&
bash -c "$deploy" workset-deploy "$revision"
```

## Pre-deployment Checklist

Before deploying to production:

- [ ] Changes tested in staging environment
- [ ] Database migrations reviewed and tested
- [ ] Breaking changes documented
- [ ] Changelog updated
- [ ] Team notified of deployment window
- [ ] Backup strategy verified
- [ ] Rollback plan prepared

## Post-deployment Verification

After production deployment:

### 1. Automated Health Checks

The updater requests `/health` and checks that `/log-shell` contains the workout logger. Check worker and queue status separately.

### 2. Manual Verification

```bash
# SSH to production server
ssh user@workset.kneebone.com.au

# Run comprehensive health check
cd /var/www/workset
./scripts/deploy/health-check.sh production

# Check all services
docker-compose ps

# Check Horizon dashboard
# Visit: https://workset.kneebone.com.au/horizon

# Check application logs
docker-compose logs -f --tail=100 app

# Check for errors
docker-compose logs app | grep -i error
```

### 3. Functional Testing

- [ ] Login functionality
- [ ] Create new session
- [ ] Log sets
- [ ] View analytics
- [ ] PT dashboard (if applicable)
- [ ] PWA installation (mobile)
- [ ] Offline functionality

## Rollback Procedures

### Roll back application code

If the schema is compatible, revert the problematic changes through a reviewed commit to `main`, then deploy that revision. The workflow accepts the current main revision only. Check the logs before restoring any database backup. Restoring a backup can discard workouts logged since it was created.

### Restore a pre-deployment database backup

The updater stores a compressed SQL dump in `/var/backups/workset/pre-deployment/workset_<timestamp>_<revision>.sql.gz` on the server. The timestamp is UTC. Only verified dumps receive the `.sql.gz` suffix. The separate `scripts/backup/restore-database.sh` tool expects an encrypted backup produced by `backup-database.sh` and cannot read this file.

1. Stop writes and preserve a fresh copy of the current database before restoring anything.
2. Run `gzip -t` on the selected dump. Import it into a separate MySQL database and verify the expected members, exercises and workouts.
3. Reconcile recent writes, switch the application to the verified database and compatible code, and rebuild caches and assets. Restart the app and workers.
4. Leave maintenance mode and repeat the [post-deployment checks](#post-deployment-verification).

## Maintenance Mode

### Enable Maintenance Mode

```bash
# With secret bypass
docker-compose exec app php artisan down \
  --retry=60 \
  --secret="your-maintenance-secret" \
  --render="errors::503"

# Access during maintenance:
# https://workset.kneebone.com.au/your-maintenance-secret
```

### Disable Maintenance Mode

```bash
docker-compose exec app php artisan up
```

### Check Maintenance Status

```bash
docker-compose exec app php artisan tinker
>>> app()->isDownForMaintenance()
```

## Database Migrations

### Migration Strategy

Migrations run automatically during deployment:

```bash
docker-compose run --rm app php artisan migrate --force
```

### Testing Migrations

Always test migrations in staging first:

```bash
# Staging environment
ssh user@staging.workset.kneebone.com.au
cd /var/www/workset

# Create backup before testing
./scripts/backup/backup-database.sh

# Run migrations
docker-compose exec app php artisan migrate

# Verify
docker-compose exec app php artisan migrate:status

# If issues, rollback
./scripts/backup/restore-database.sh <backup-file>
```

### Rollback Migrations

⚠️ **Warning**: This project does not use `down()` methods in migrations (per project guidelines).

For a schema rollback, follow the [database restore procedure](#restore-a-pre-deployment-database-backup).

## Cache Management

### Clear All Caches

```bash
docker-compose exec app php artisan optimize:clear

# Or individually:
docker-compose exec app php artisan config:clear
docker-compose exec app php artisan route:clear
docker-compose exec app php artisan view:clear
docker-compose exec app php artisan cache:clear
```

### Rebuild Caches

```bash
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache
docker-compose exec app php artisan view:cache
docker-compose exec app php artisan event:cache
```

## Queue Management

### Restart Horizon

```bash
# Graceful termination (processes current jobs)
docker-compose exec app php artisan horizon:terminate

# Horizon will automatically restart via supervisor
```

### Clear Failed Jobs

```bash
# List failed jobs
docker-compose exec app php artisan queue:failed

# Retry all failed jobs
docker-compose exec app php artisan queue:retry all

# Clear failed jobs
docker-compose exec app php artisan queue:flush
```

### Monitor Queue

```bash
# Check queue size
docker-compose exec app php artisan queue:monitor redis:default,redis:notifications

# Watch Horizon dashboard
# https://workset.kneebone.com.au/horizon
```

## Search Index Management

### Rebuild Scout Indexes

```bash
# Flush existing indexes
docker-compose exec app php artisan scout:flush "App\Models\Exercise"

# Import all records
docker-compose exec app php artisan scout:import "App\Models\Exercise"

# Check index status via Meilisearch
curl http://localhost:7700/indexes
```

## Monitoring & Logging

### Application Logs

```bash
# Follow application logs
docker-compose logs -f app

# Last 100 lines
docker-compose logs --tail=100 app

# Errors only
docker-compose logs app | grep -i error
```

### Access Logs

```bash
# Nginx access logs
docker-compose logs nginx | grep "GET\|POST"

# Filter by status code
docker-compose logs nginx | grep " 500 "
```

### Database Logs

```bash
# MySQL logs
docker-compose logs mysql

# Slow query log (if enabled)
docker-compose exec mysql tail -f /var/log/mysql/slow-query.log
```

## SSL Certificate Renewal

Certificates are managed by Certbot (auto-renewal enabled):

```bash
# Check certificate expiry
docker-compose exec nginx openssl x509 -in /etc/ssl/certs/workset.kneebone.com.au.crt -noout -dates

# Manual renewal (if needed)
certbot renew --nginx

# Test renewal
certbot renew --dry-run
```

## Scaling

### Horizontal Scaling (Multiple Servers)

For load balancing across multiple app servers:

1. Set up load balancer (nginx/HAProxy)
2. Deploy to multiple servers using same workflow
3. Ensure shared Redis/MySQL instances
4. Configure session driver to use Redis
5. Use centralized file storage (S3) for uploads

### Vertical Scaling (Resource Limits)

Adjust Docker Compose resource limits:

```yaml
# docker-compose.yml
services:
  app:
    deploy:
      resources:
        limits:
          cpus: '2.0'
          memory: 2G
        reservations:
          cpus: '1.0'
          memory: 1G
```

## Troubleshooting Deployments

### Deployment Fails at Migration Step

```bash
# SSH to server
ssh user@workset.kneebone.com.au

# Check migration status
docker-compose exec app php artisan migrate:status

# Check for migration errors
docker-compose logs app | grep -i migration

```

Inspect the failed migration and any partial schema changes before retrying. If a restore is necessary, follow the [database restore procedure](#restore-a-pre-deployment-database-backup).

### Services Won't Start After Deployment

```bash
# Check service status
docker-compose ps

# Check logs for errors
docker-compose logs

# Restart specific service
docker-compose restart app

# Full restart
docker-compose down && docker-compose up -d
```

### Application Returns 500 Errors

```bash
# Check application logs
docker-compose logs app | tail -100

# Check Laravel log files
docker-compose exec app tail -100 storage/logs/laravel.log

# Common causes:
# - Cache issues (clear with: php artisan optimize:clear)
# - Permission issues (check storage/ permissions)
# - Environment variables (.env file)
```

### Health Checks Fail

```bash
# Run comprehensive health check
./scripts/deploy/health-check.sh production

# Check specific service
docker-compose exec app php artisan tinker
>>> DB::connection()->getPdo();
>>> Redis::ping();
```

## Emergency Contacts

- **DevOps Lead**: [Contact info]
- **Database Administrator**: [Contact info]
- **On-call Engineer**: [Contact info]

## Additional Resources

- [Backup & Restore Documentation](BACKUP_RESTORE.md)
- [Server Setup Guide](SERVER_SETUP.md)
- [Monitoring Guide](MONITORING.md)
- [GitHub Actions Documentation](https://docs.github.com/en/actions)
