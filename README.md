# Workset

[Log a workout](docs/USER_GUIDE.md#logging-workouts) · [Install on iPhone and sync offline workouts](docs/USER_GUIDE.md#mobile--offline-usage) · [Link a TCX export](docs/USER_GUIDE.md#linking-an-icardio-activity)

## Run Workset on your computer

Start Docker Desktop or Docker Engine with Compose v2. In an empty folder, download the [local configuration](https://raw.githubusercontent.com/ingoldsby/workset/main/compose.local.yaml) and start the prebuilt image. You can do both in a terminal.

```sh
curl -fL https://raw.githubusercontent.com/ingoldsby/workset/main/compose.local.yaml -o workset.yaml
docker compose -f workset.yaml up -d --wait
```

In Windows PowerShell use `curl.exe` for the first command. If you already have the latest checkout, run just the second command from its root using `compose.local.yaml` in place of `workset.yaml`.

After Docker reports **Healthy**, open [Workset on this computer](http://127.0.0.1:3000/login) and sign in with `test@example.com` and `password`. This private demo starts with 44 exercises. Change the password before using personal data.

The database and app key stay in a local Docker volume between restarts. Run these commands in the same folder as `workset.yaml`.

| Task | Command |
| --- | --- |
| Stop Workset | `docker compose -f workset.yaml down` |
| Start again | `docker compose -f workset.yaml up -d --wait` |
| Update Workset | `docker compose -f workset.yaml up -d --pull always --wait` |
| Check startup errors | `docker compose -f workset.yaml logs --tail 50` |

The demo listens on this computer only and has its own workout history. For iPhone sync, sign in to the same [HTTPS site](https://workset.kneebone.com.au/login) with the same member account on both devices. See the [production deployment guide](docs/DEPLOYMENT.md).

## Workout logger setup without Docker

Use PHP 8.4 with SimpleXML, Composer 2 and a Vite-compatible Node.js release such as Node 22.12+. Follow [local setup](CONTRIBUTING.md#local-development-setup) for Laravel configuration. With dependencies and the database configured, run the following in the repository root.

```sh
php artisan migrate
php artisan db:seed --class=StarterExerciseSeeder
npm ci
npm run build
```

The named seeder adds 44 common exercises and can be run again. Use an invited member account. On a disposable local database, the default DatabaseSeeder also creates a test member. Keep that demo account out of production.

Serve the app and built assets from the same HTTPS origin. The logger needs the production Vite build for offline use. Stop the Vite dev server before testing offline. On desktop, loopback HTTP also supports service workers. The iPhone needs a trusted HTTPS address reachable at least during installation and sync.

### Checks

Run `php artisan test` for the Laravel suite. With PHP SQLite and Chromium installed, run `npm run test:offline` to build and exercise the mobile logger with a temporary SQLite database and local server. Set `CHROMIUM_PATH` if Chromium is outside `/usr/bin/chromium`. The test stops the server to check offline startup and recovery, then checks sync, duplicate prevention and logout. A physical iPhone check remains useful for Safari and Home Screen storage behaviour.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
