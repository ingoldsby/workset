# Workset User Guide

**Version:** 1.0
**Last Updated:** November 2025

Welcome to Workset, your comprehensive training management platform. This guide will help you get started and make the most of all features.

---

## Table of Contents

1. [Getting Started](#getting-started)
2. [Dashboard Overview](#dashboard-overview)
3. [Managing Programmes](#managing-programmes)
4. [Logging Workouts](#logging-workouts)
5. [Exercise Library](#exercise-library)
6. [Analytics & Progress Tracking](#analytics--progress-tracking)
7. [Programme Templates](#programme-templates)
8. [Sharing Workouts](#sharing-workouts)
9. [Export & Reports](#export--reports)
10. [Personal Trainer Features](#personal-trainer-features)
11. [Settings & Preferences](#settings--preferences)
12. [Mobile & Offline Usage](#mobile--offline-usage)
13. [Troubleshooting](#troubleshooting)

---

## Getting Started

### Creating Your Account

Workset uses an invite-only registration system to maintain quality and security.

1. **Receive Your Invite**: You'll receive an email with an invitation link
2. **Click the Link**: Opens the account creation page
3. **Set Your Details**:
   - Full name
   - Password (minimum 8 characters)
   - Timezone (for accurate scheduling)
   - Preferred units (metric/imperial)
4. **Complete Setup**: Your account is ready!

### First-Time Setup

Sign in on your own device. Workset opens **Log workout**. You can log a workout without creating a programme. For iPhone setup, see [Mobile & Offline Usage](#mobile--offline-usage).

---

## Dashboard Overview

**Log workout** shows elapsed time, exercise and set counts, and the sum of weight × reps across your sets. The clock starts with the first exercise. Use **Today** for a scheduled session, or **History** to review finished workouts. On a phone, open the menu in the top right to find those links.

---

## Managing Programmes

### Creating a Programme

1. Navigate to **Programmes** → **Create Programme**
2. Fill in programme details:
   - Name (e.g., "Strength Block - Cycle 1")
   - Description
   - Visibility (Private/Public)
   - Category (if creating a template)

3. **Add Programme Version**:
   - Version number (e.g., "1.0")
   - Duration (weeks)
   - Training days per week

4. **Create Training Days**:
   - Day name (e.g., "Upper A", "Lower B")
   - Order/sequence
   - Add exercises to each day

### Adding Exercises to a Programme

For each exercise in a training day:

1. **Select Exercise**: Choose from library or custom exercises
2. **Set Parameters**:
   - Sets
   - Rep range (min-max)
   - Target RPE (optional)
   - Rest periods
   - Tempo (optional)
   - Notes/cues

3. **Configure Progression Rules**:
   - Linear Progression
   - Double Progression
   - RPE-based auto-regulation
   - Wave Periodisation
   - Percentage-based programming
   - Block Periodisation
   - Custom warm-up sets

4. **Save**: Exercise added to training day

### Progression Rules Explained

#### Linear Progression
Add a fixed amount of weight each session or week.

**Example**: Add 2.5kg to squat every week until you reach 150kg.

#### Double Progression
Increase reps within a range, then add weight and drop reps.

**Example**:
- Week 1: 3x8 @ 60kg
- Week 2: 3x10 @ 60kg
- Week 3: 3x8 @ 65kg

#### Wave Periodisation
Vary intensity across weeks in a wave pattern.

**Example**:
- Week 1: Light (70% 1RM)
- Week 2: Medium (80% 1RM)
- Week 3: Heavy (90% 1RM)
- Week 4: Deload (60% 1RM)

#### Percentage-Based Programming
Programme based on percentage of 1RM or training max.

**Example**: Squat 5x5 @ 80% of your 150kg max = 120kg

#### Block Periodisation
Organise training into distinct phases focusing on different adaptations.

**Example**:
- Block 1 (4 weeks): Accumulation (volume focus)
- Block 2 (3 weeks): Intensification (intensity focus)
- Block 3 (2 weeks): Realisation (testing/peaking)

---

## Logging Workouts

1. In **Log workout**, search by exercise name, alias, equipment or muscle. Try “flat bench” or “dumbbell”. Tap **Recent** for exercises from recent workouts or **Mine** for personal exercises. To create one, type its name and tap **Create**.
2. Select an exercise. Enter the number of reps and, if applicable, the weight in kilograms. Leave weight blank for an unweighted exercise. The first set can start with values from your last workout.
3. Tap **Add set** to copy the last row. Change either number for each new set. For example, enter 62.5 kg and 12 reps, then 70 kg and 9 reps. Use the × on a row to remove that set.
4. Choose **Add exercise** to log another movement. Review the rows before finishing. Every row counts as a set.
5. Tap **Finish** and **Save workout**. Open **History** once synced to check each set. The draft stays on the device until you save or discard it.

[Desktop workout example](images/workout-desktop.png) · [Mobile offline example](images/workout-mobile.png)

For a scheduled session, open **Today** online and choose **Start Session**. The scheduled session editor shows prescribed sets and accepts actual reps, weight and optional RPE.

### Linking an iCardio activity

If your iCardio version offers a TCX export, save a single activity to Files on iPhone. In Workset, open **History → Import cardio** online. Select the file (up to 2 MB), choose the activity type if needed, then select a workout or create a new one. For older workouts, open the workout in History and choose **Link a cardio activity**.

Workset reads lap summaries, including duration and available distance, heart rate and calories. It discards the GPS track and source file. An activity with the same start time in your account is treated as a repeat. This is a manual transfer and does not require iCardio credentials.

---

## Exercise Library

### Browsing Exercises

**Filters**:
- Muscle group (chest, back, legs, etc.)
- Equipment (barbell, dumbbell, bodyweight, etc.)
- Category (strength, cardio, mobility)
- Level (beginner, intermediate, advanced)

**Search**: Quick search by exercise name

### Exercise Details

Each exercise shows:
- Name and aliases
- Primary and secondary muscles
- Required equipment
- Exercise mechanics (compound/isolation)
- Difficulty level
- Instructions
- Images/videos (if available)

### Creating Custom Exercises

1. Click "Add Custom Exercise"
2. Fill in details:
   - Name
   - Description/instructions
   - Primary muscle group
   - Secondary muscles
   - Equipment needed
   - Exercise category
   - Difficulty level

3. Save to your library

### Editing Custom Exercises

- Only your custom exercises can be edited
- Click exercise → Edit
- Update fields
- Save changes

---

## Analytics & Progress Tracking

### Personal Records

Track your best performances:

- **Max Weight**: Highest weight lifted for an exercise
- **Max Volume**: Highest total volume (sets × reps × weight)
- **Max Reps at Weight**: Most reps performed at a specific weight

**Viewing PRs**:
1. Go to Analytics → Personal Records
2. Filter by record type or exercise
3. View achievement date and session details

### Volume Tracking

Monitor your training volume over time:

- **Total Volume**: Weight × reps across all sets
- **Volume by Muscle Group**: Distribution of training stimulus
- **Volume Trends**: Track increases/decreases over weeks

**Chart Options**:
- Time period (week/month/year)
- Metric (volume/sets/sessions)
- Muscle group filter

### Exercise Progress

Track performance on specific exercises:

- Weight progression over time
- Rep progression charts
- Volume per session trends
- 1RM estimates
- PR history

### Muscle Group Distribution

Visualise your training balance:

- Pie chart of exercises by muscle group
- Volume distribution
- Training frequency per muscle
- Imbalance detection

### Training Frequency

Monitor your training consistency:

- Sessions per week
- Rest days
- Adherence to programme
- Training streaks

---

## Programme Templates

### Browsing the Template Library

1. Go to Programmes → Templates
2. Browse by category:
   - Beginner programmes
   - Strength-focused
   - Hypertrophy
   - Powerlifting
   - Bodybuilding
   - CrossFit-style

3. View template details:
   - Author
   - Difficulty level
   - Duration
   - Training frequency
   - Equipment needed
   - Number of installs

### Installing a Template

1. Click on template
2. Review programme structure
3. Click "Install Programme"
4. Customize (optional):
   - Rename programme
   - Adjust starting weights
   - Modify progression rules

5. Confirm installation

### Creating Templates

Share your programmes with the community:

1. Create or select an existing programme
2. Click "Publish as Template"
3. Set template details:
   - Category
   - Tags (beginner, advanced, etc.)
   - Visibility (public/private)

4. Publish

**Template Best Practices**:
- Clear, descriptive name
- Detailed description
- Include progression rules
- Add exercise notes/cues
- Test the programme first

---

## Sharing Workouts

### Sharing a Session

1. Complete a training session
2. Go to History → Select session
3. Click "Share"
4. Choose sharing options:
   - Generate shareable link
   - Set expiry (optional)
   - Public/private

5. Copy link and share

### Sharing a Programme

1. Navigate to your programme
2. Click "Share Programme"
3. Configure:
   - Link expiry
   - View-only or cloneable
   - Access tracking

4. Share link with others

### Viewing Shared Content

When someone shares a link with you:

1. Click the shared link
2. View the content (session or programme)
3. Options:
   - **Sessions**: View detailed breakdown
   - **Programmes**: Clone to your account

### Managing Shares

View all your shared content:

1. Settings → Shares
2. See all active shares
3. Options:
   - Deactivate share
   - View analytics (view count)
   - Delete share link

---

## Export & Reports

### Exporting Training Data

#### CSV Export

Export all training data to spreadsheet format:

1. Analytics → Export
2. Select date range
3. Choose data to include:
   - Sessions
   - Exercises
   - Sets and reps
   - Volume calculations
   - PRs

4. Click "Export to CSV"
5. Open in Excel/Google Sheets

**CSV Includes**:
- Date and time
- Session details
- Exercise names
- Sets, reps, weight, RPE
- Completion status
- Notes

#### PDF Reports

Generate printable workout summaries:

1. History → Select session
2. Click "Generate PDF"
3. PDF includes:
   - Session summary
   - Exercise breakdown
   - Performance vs. prescribed
   - Notes and highlights

**Programme PDF**:
- Full programme structure
- All training days
- Exercise details
- Progression plans

### Using Exported Data

**Common Uses**:
- Track long-term progress in Excel
- Share with coach or physiotherapist
- Backup your training data
- Create custom reports
- Data analysis

---

## Personal Trainer Features

*Only available for PT and Admin users*

### Managing Athletes

#### Adding Athletes

1. PT Dashboard → Athletes
2. Click "Invite Athlete"
3. Enter email and role
4. Send invitation
5. Track invitation status

#### Viewing Athlete Progress

1. PT Dashboard → Select athlete
2. View:
   - Recent sessions
   - Adherence to programme
   - Progress trends
   - PRs and achievements
   - Notes and feedback

### Creating Programme for Athletes

1. Programmes → Create Programme
2. Select athlete as programme owner
3. Build programme (same as personal programmes)
4. Assign to athlete

### Activity Feed

Monitor all athlete activity:

- Sessions completed
- PRs achieved
- Programme adherence
- Comments and notes
- Missed sessions

### Communication

**Session Comments**:
- Review athlete's sessions
- Leave feedback on sets
- Provide technique cues
- Celebrate achievements

**Programme Notes**:
- Add instructions to exercises
- Update progression rules
- Modify based on feedback

---

## Settings & Preferences

### Profile Settings

**Personal Information**:
- Name
- Email address
- Timezone
- Locale (language/region)

**Training Preferences**:
- Weight unit (kg/lbs)
- Distance unit (km/mi)
- Weight rounding (0.5kg, 1kg, 2.5lbs, etc.)
- Default barbell weight
- Dumbbell pair mode (single/pair weight)

**Display Options**:
- Show pace vs. speed for cardio
- Default chart period
- Theme preferences

### Notification Preferences

**Session Reminders**:
- Planned session notifications
- Time before session (15min, 1hr, etc.)
- Notification method (email/push)

**Progress Updates**:
- Weekly progress summary
- New PR notifications
- Milestone achievements

**PT Notifications** (for athletes):
- New programme assigned
- Programme updates
- PT feedback received

**PT Digest** (for trainers):
- Daily activity summary
- Athlete progress reports
- Missed session alerts

### Privacy Settings

**Programme Visibility**:
- Public (visible in template library)
- Private (only you can see)

**Activity Sharing**:
- Share sessions on social media
- Allow PRs to be public
- Profile visibility

### Account Security

**Password**:
- Change password
- Password requirements shown
- Confirmation required

**Active Sessions**:
- View logged-in devices
- Log out other sessions
- Two-factor authentication (if enabled)

**Account Deletion**:
- Export data first
- Permanent deletion
- Cannot be undone

---

## Mobile & Offline Usage

### Install on iPhone

1. While connected to your Workset server, open its HTTPS address in Safari and log in. From the workout log, tap **Share → Add to Home Screen** and choose **Add**. If shown, leave **Open as Web App** enabled.
2. Launch Workset from the new icon while still online. Sign in and open **Log workout**. Wait for **Ready for offline use** below the library or check **Offline & sync** from the menu.
3. Before going out, try opening the installed app in aeroplane mode. Confirm you can search for an exercise, then turn connectivity back on.

Use the same installed app each time. Safari and the Home Screen app can have separate storage. Other browsers may offer **Install app** in their menu.

### Log offline and sync at home

Use the same workout log and exercise search offline. **Finish → Save workout** queues the completed workout on this device. A pending count appears in the header. Tap it to inspect saved sets or select **Sync now**. History, planned sessions, analytics and cardio imports need a connection.

Workset retries while the log is open, when the connection returns and when the app resumes. iOS may suspend it in the background. Once you are home, open Workset, sign back in to the same account if prompted, and wait for the pending count to clear. Check **History** on either device. A retry after a lost response uses the same workout ID.

Only use offline storage on a trusted device. Logging out locks the local data until you log back in. Clearing website data, uninstalling the app or running out of device storage can lose unsynced workouts. Keep the app installed until you confirm the workout in History.

---

## Troubleshooting

### Common Issues

#### "Cannot log in"

**Solutions**:
1. Check email address is correct
2. Ensure password is correct
3. Confirm all workouts have synced before clearing browser data
4. Try password reset
5. Check email verification status

#### "Session won't save"

Check that every row has reps and the weight is blank or a number with up to two decimal places. For a pending workout, reconnect to your server, sign in to the same account and open **Offline & sync**. If the device reports a storage error or conflicting edits in another tab, copy the numbers somewhere safe before reloading.

#### "Exercise not found"

**Solutions**:
1. Check spelling in search
2. Browse by muscle group
3. Exercise may be custom (check your library)
4. Create as custom exercise if needed

#### "Programme won't load"

**Solutions**:
1. Refresh the page
2. Check internet connection
3. Confirm all workouts have synced before clearing browser data
4. Try different browser
5. Contact support if persists

#### "Analytics not updating"

**Solutions**:
1. Ensure session is completed (not just saved)
2. Wait a few minutes for processing
3. Refresh the analytics page
4. Reload History

### Performance Issues

**Slow loading**:
- Confirm all workouts have synced before clearing browser data
- Check internet speed
- Close unused tabs
- Disable browser extensions
- Try different browser

**App freezing**:
- Refresh the page
- Clear local storage
- Check available device storage
- Update browser
- Report persistent issues

### Data Issues

**Missing sessions**:
1. Check date range filters
2. Verify session was completed
3. Check if accidentally deleted
4. Contact support for recovery

**Incorrect calculations**:
1. Verify unit settings (kg vs lbs)
2. Check exercise data entry
3. Report calculation bugs

### Getting Help

**Documentation**:
- User guide (this document)
- [Video tutorials](#) (coming soon)
- [FAQ](#)

**Support**:
- Email: support@workset.kneebone.com.au
- In-app: Settings → Help & Support
- Response time: Within 24 hours

**Community**:
- [User forum](#)
- [Facebook group](#)
- Share tips and programmes

---

## Keyboard Shortcuts

Speed up your workflow with keyboard shortcuts:

| Action | Windows/Linux | macOS |
|--------|--------------|-------|
| New session | `Ctrl + N` | `⌘ + N` |
| Save session | `Ctrl + S` | `⌘ + S` |
| Complete set | `Enter` | `Return` |
| Skip set | `Ctrl + X` | `⌘ + X` |
| Add note | `Ctrl + /` | `⌘ + /` |
| Search exercises | `Ctrl + K` | `⌘ + K` |
| Go to Dashboard | `G then D` | `G then D` |
| Go to Analytics | `G then A` | `G then A` |

---

## Tips & Best Practices

### For Better Progress Tracking

1. **Be Consistent**: Log every session
2. **Be Accurate**: Record actual performance
3. **Add Notes**: Track how exercises feel
4. **Use RPE**: Monitor fatigue and recovery
5. **Review Regularly**: Check analytics weekly

### For Programme Design

1. **Start Conservative**: Build up gradually
2. **Include Progression**: Plan how to progress
3. **Balance Volume**: Don't overtrain one area
4. **Plan Deloads**: Schedule recovery weeks
5. **Test and Adjust**: Modify based on results

### For Personal Trainers

1. **Regular Check-ins**: Review athlete progress weekly
2. **Provide Feedback**: Comment on sessions
3. **Adjust Programmes**: Modify based on feedback
4. **Track Adherence**: Monitor consistency
5. **Celebrate Wins**: Acknowledge achievements

---

## Glossary

**1RM**: One-rep maximum, the maximum weight you can lift for one repetition

**Deload**: A planned reduction in training volume or intensity for recovery

**Progressive Overload**: Gradually increasing training stress over time

**RPE**: Rate of Perceived Exertion, subjective measure of effort (1-10 scale)

**Set**: A group of consecutive repetitions

**Superset**: Two exercises performed back-to-back with minimal rest

**Tempo**: The speed of each phase of an exercise (e.g., 3-0-1-0)

**Volume**: Total amount of work, calculated as sets × reps × weight

---

## Appendix

### Supported Browsers

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+
- Mobile browsers (iOS Safari, Chrome Mobile)

### System Requirements

**Minimum**:
- Modern browser (see above)
- Internet connection
- 100MB free storage (for PWA)

**Recommended**:
- Broadband internet
- 500MB free storage
- Modern smartphone or computer

### Privacy & Data

- Your training data is encrypted
- Shared links use secure tokens
- Data stored in Australia (Sydney)
- GDPR compliant
- Can export and delete data anytime

### Updates & Changelog

- Check Settings → About for version info
- Changelog: [CHANGELOG.md](#)
- New features announced via email

---

**Questions?** Email support@workset.kneebone.com.au or use in-app support.

**Version:** 1.0
**Last Updated:** November 2025
**© 2025 Workset. All rights reserved.**
