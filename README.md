# StudySmart — Student web app and API (Laravel 12, MySQL, Inertia + Vue)

Adaptive learning resource recommendation and personalised study planning. Scope and rules: `../StudySmart_Final_Project_Specification.md`.

## What is in this project
- **Student portal** at `/studysmart` (Inertia + Vue, built with Vite): sign-up with email verification, sign-in with two-factor
  authentication, password reset and change, plan for today, subjects, learning path, availability, tasks, assessments,
  flashcards, analytics, profile.
- **Admin API** at `/api/v1/studysmart/admin` for content managers and administrators (catalogue, algorithm configuration,
  email templates, CMS pages). The admin screens live in the separate `study_smart-admin` project.
- **Algorithms** in `app/StudySmart/Algorithms/`: prerequisite topological sort, EWMA mastery, EDF deadlines, 0/1 knapsack
  with priority scoring, SM-2 flashcards, TF-IDF/cosine resource ranking, and the daily plan builder.

## Setup
```bash
composer install
pnpm install
cp .env.example .env              # then set DB_USERNAME and DB_PASSWORD
php artisan key:generate
php artisan migrate               # creates the study_smart_web database tables
php artisan db:seed               # demo catalogue and the v1.0 algorithm configuration
pnpm build                        # or: npx vite build
php artisan serve
```

Tests (SQLite in memory, no database needed):
```bash
php vendor/bin/phpunit tests/Unit/StudySmart tests/Feature/StudySmart
```

## Layout
- `app/StudySmart/` — algorithms (pure PHP)
- `app/Services/StudySmart/` — study planning service, two-factor service, email templates
- `app/Http/Controllers/StudySmart/Web/` — student portal controllers
- `app/Http/Controllers/Api/StudySmart/` — admin API and token login
- `resources/ts/pages/studysmart/` — student portal pages; `resources/ts/layouts/studysmart/` — layouts
- `database/migrations/` — StudySmart schema (`ss_*` tables) and the account tables
