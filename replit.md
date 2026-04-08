# KonsistenKu - Habit Tracking App

## Project Overview
A habit tracking application built with Laravel 12. Users can create/manage habits, check in daily, track streaks, and earn achievements.

## Tech Stack
- **Backend:** PHP 8.2 + Laravel 12
- **Frontend:** Blade templates, Alpine.js, Tailwind CSS, Bootstrap 5
- **Build Tool:** Vite (for CSS/JS bundling)
- **Database:** PostgreSQL (Replit built-in)
- **Auth:** Laravel Breeze
- **Email:** Gmail SMTP with TLS

## Package Managers
- **PHP:** Composer
- **JS:** npm

## Project Structure
- `app/Http/Controllers/` — Web request handlers (HabitController, AchievementController, DatabaseAdminController, etc.)
- `app/Models/` — Eloquent models (Habit, Streak, Achievement, HabitLog, User)
- `app/Mail/` — Mailable classes (HabitReminderMail)
- `app/Console/Commands/` — Artisan commands (SendHabitReminders)
- `app/Providers/AppServiceProvider.php` — Dynamic APP_URL based on REPLIT_DOMAINS
- `resources/views/` — Blade templates
- `resources/views/admin/` — Database admin views (database.blade.php, database-edit.blade.php)
- `resources/css/` & `resources/js/` — Source assets compiled by Vite
- `database/migrations/` — Schema definitions
- `database/seeders/` — Seeds achievements via `AchievementSeeder`
- `routes/web.php` — Web routes
- `public/build/` — Compiled frontend assets
- `setup-env.sh` — Script to inject database env vars into .env for production

## Key Features
- User registration/login with email verification
- Habit CRUD with categories and icons
- Daily check-in system
- Streak tracking (current + longest)
- Achievement/badge system
- Email reminders (scheduled every minute via `habits:send-reminders`)
- Database admin panel at `/admin/database` (view, edit, delete records)

## Database
- **Engine:** PostgreSQL (via Replit built-in database)
- **Connection:** Uses `DATABASE_URL` environment variable
- **Session:** Database-backed sessions
- **Tables:** users, habits, habit_logs, streaks, achievements, user_achievements, reminder_logs

## Email Configuration
- **Provider:** Gmail SMTP
- **Scheme:** TLS on port 587
- **Queue:** Synchronous (emails sent immediately)

## APP_URL Handling
- `AppServiceProvider` dynamically sets `APP_URL` from `REPLIT_DOMAINS` env var
- This ensures email links point to the correct published URL (not the dev URL)
- Forces HTTPS scheme

## Development Workflow
- **Workflow:** "Start application" runs schedule:work + artisan serve on port 5000
- **Frontend assets:** Built with `npm run build` (Vite)

## Deployment
- **Target:** VM (always running, for scheduled tasks)
- **Run:** `bash setup-env.sh && php artisan schedule:work & php artisan serve`
- **Build:** composer install + npm build + setup-env.sh + migrate + seed + cache
- The `setup-env.sh` script ensures database credentials are available in `.env` for production
