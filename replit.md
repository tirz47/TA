# KonsistenKu - Habit Tracking App

## Project Overview
A habit tracking application built with Laravel 12. Users can create/manage habits, check in daily, track streaks, and earn achievements.

## Tech Stack
- **Backend:** PHP 8.2 + Laravel 12
- **Frontend:** Blade templates, Alpine.js, Tailwind CSS
- **Build Tool:** Vite (for CSS/JS bundling)
- **Database:** SQLite (file: `database/database.sqlite`)
- **Auth:** Laravel Breeze

## Package Managers
- **PHP:** Composer
- **JS:** npm

## Project Structure
- `app/Http/Controllers/` — Web request handlers (HabitController, AchievementController, etc.)
- `app/Models/` — Eloquent models (Habit, Streak, Achievement, HabitLog)
- `resources/views/` — Blade templates
- `resources/css/` & `resources/js/` — Source assets compiled by Vite
- `database/migrations/` — Schema definitions
- `database/seeders/` — Seeds achievements via `AchievementSeeder`
- `routes/web.php` — Web routes
- `public/build/` — Compiled frontend assets

## Development Workflow
- **Workflow:** "Start application" runs `php artisan serve --host=0.0.0.0 --port=5000`
- **Frontend assets:** Built with `npm run build` (Vite)
- **Database:** SQLite at `database/database.sqlite`

## Environment Setup
- Copy `.env.example` to `.env`
- Run `php artisan key:generate`
- Run `php artisan migrate --force`
- Run `php artisan db:seed --force` (seeds achievements)
- Run `npm install && npm run build`

## Deployment
- Target: autoscale
- Run: `php artisan serve --host=0.0.0.0 --port=5000`
- Build: composer install (no-dev) + npm build + Laravel cache commands
