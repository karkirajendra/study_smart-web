# StudySmart: test results

Date: 1 December 2026. Environment: PHP 8.4.28, Laravel 12.74.0, MySQL 8 for the running app, SQLite in memory for the automated tests, Chromium for the browser checks.

This record reports what was run and what it showed, including results where the project did not beat a simple baseline.

## 1. Automated tests (PHPUnit)

| Suite | Tests | Assertions | Result |
| --- | --- | --- | --- |
| Feature (`tests/Feature/StudySmart`) and Unit (`tests/Unit/StudySmart`) | 162 | 1299 | all pass |

Run with: `php vendor/bin/phpunit`

Covered (new in this round: CMS records for every type, slugs, uploads and their limits, public pages showing only live records, home sliders and popups, menus, gallery images, the contact form and job applications, the inbox, two-factor sign-in with replay protection and recovery codes, password change revoking other devices, and the profile): the planner algorithms (Kahn ordering, deadline ordering, the knapsack selection checked against brute force on small random cases, mastery estimate, the flashcard schedule, daily plan assembly), plan generation and its idempotence, assessment submission applied once, the sign-in lockout, two-factor sign-in with replay protection, password rules, the permission checks on the admin API, the mail templates and queued sending, audit logging, the curriculum importer, and the relevance judging screen.

**Note on running locally:** `php artisan test` fails in the current development shell, because the PHP it starts has no SQLite driver. The tests are unaffected. Use `php vendor/bin/phpunit` in that shell until the local PHP is set up.

## 2. Dependency security audit

| Check | Before | After |
| --- | --- | --- |
| `composer audit` | 16 advisories in 7 packages (Symfony HTTP, routing, mailer, mime, and kernel; league/commonmark; laravel/framework) | no advisories |

The packages were updated within the Laravel 12 constraint (`laravel/framework` 12.69.2 to 12.74.0), and the test suite was rerun afterwards (section 1).

## 3. Admin front end

`pnpm build` in `study_smart-admin` completes without errors.

## 3a. Design and access checks (latest round)

- Tests added: email layout and branding, site settings sections and seeder, maintenance mode, support sign-in (signed, one-time, audited, blocked for staff and for account changes), student and admin dashboard numbers, notification grouping, settings audit, home page sections.
- Browser: home page, notices, student dashboard, notifications, admin overview, site settings (logo and colours section), students with "Sign in as" (link opens the student app with the banner). No console errors on these pages.
- A real bug found and fixed: the plan-item to plan relation used the wrong foreign key, which broke the dashboard on a fresh plan.
- Not yet checked: phone-sized layout of the new dashboards and the settings page; email rendering in Gmail, Outlook, and Apple Mail.

## 3b. Browser checks of the admin and public site (this round)

- Admin: all new pages open with no console errors (content types, media, messages, profile tabs, settings).
- Flow: a blog post created and published in the admin appears on `/blog`; a contact-form message appears in the admin inbox.
- Public: `/`, `/blog`, a blog post, `/contact`, `/gallery`, `/downloads`, `/notices`, `/vacancies` and `/faq` all return 200 with no console errors.
- Not yet checked on a phone-sized screen or with a screen reader.

## 4. Browser walkthrough (Playwright, Chromium)

Script: `tests/e2e/walkthrough.js`. Last full run: **16 of 16 checks passed, no console errors**. That run was before the accessibility fixes in section 5. It needs the admin sign-in details, which were not available for this rerun, so it has not been repeated since those changes. Repeat it before release.

## 5. Accessibility (axe-core 4, WCAG 2.0 and 2.1, level A and AA)

Scope: the public pages (student sign-in, sign-up, home, FAQ) and 11 pages of the student app for a signed-in student. The admin app was not scanned, because its sign-in needs staff credentials.

| Measure | First scan | After fixes |
| --- | --- | --- |
| Violation types across 15 pages | about 30 | 1 |

Fixed:
- The menu button and the progress bars had no accessible name. They are now labelled.
- The main navigation list had the wrong structure. It is now a navigation landmark.
- The password checklist and the sign-in subtitles had too little contrast. The text colour is darker.
- The error red was too light for text on white. It is darker now (about 5.6:1).
- The date picker's visible input had no label. It now takes the field's label.
- Each onboarding step now has an explicit "Open" button with a label, instead of a link inside the list.

Still open:
- **Date field menu trigger (Tasks page):** axe reports a required ARIA attribute missing on the date field's menu trigger (`aria-required-attr`). The field uses a menu in the narrow-screen mode only. It needs a proper combobox pattern or a change to the menu markup. Tracked as a known issue.

Not yet checked: keyboard-only walkthrough and screen reader testing with a real assistive technology. Automated scanning finds only part of accessibility problems.

## 6. Evaluation (synthetic data, seed 20261201)

Report generated by `php artisan studysmart:evaluate`, stored in `storage/app/evaluation/`. These results are from synthetic data, so they show behaviour against baselines, not learning gains.

**Knapsack selection (Algorithm 4) against greedy priority per minute**
- The dynamic-programming selection matched brute force in all 600 instances.
- Greedy was below the optimum in 32.8% of instances, at 98.33% of the optimum on average.
- On a large instance (100 candidates, 1440 minutes), the DP took 18.1 ms and greedy 0.26 ms.

**Deadline ordering (Algorithm 3) against first-in, first-out**
- On 30 profiles with 240 tasks: deadline-first (EDF) missed 147 tasks, and FIFO missed 128. **EDF did worse than FIFO here.**
- A variant that fills spare time with the earliest-deadline work missed 143 tasks.
- A held-out test chose a 5-day urgency horizon instead of the default of 2 days. On 200 held-out profiles (1600 tasks), the default missed 955 tasks, the chosen horizon 942, and FIFO 876. **FIFO still did best.** The likely cause is the simulation model: it runs one day at a time with a single capacity figure, so it does not model interruptions or real availability windows. This is an open question, not a settled result.

**Mastery prediction (Algorithm 2)**
- Mean absolute error for the next quiz score: EWMA (α = 0.40, the project's estimator) 9.45 points; cumulative mean 9.31; last score 11.77.
- The project's estimator does not beat the cumulative mean here. It is kept because it responds faster when a student's ability changes, which this simulation does not model.

**Resource retrieval (Algorithm 6)**
- Precision at 5: keyword overlap 0.78; TF-IDF with cosine 0.773 (30 queries, 60 resources).
- Relevance in this run comes from the generator, not from human reviewers, so the result does not show real relevance. The human-judged relevance screen in the admin app is the way to test this with reviewers.

## 7. Known gaps

- No real student or teacher data has been used. Curriculum content in `database/curriculum/sample-dsa.json` is sample material only.
- No human relevance judgements yet (spec §13.2 requires reviewers and an ethics or supervisor sign-off).
- Restore from backup has not been tested on a scratch database.
- Keyboard-only and screen reader checks have not been done.
- Admin app accessibility has not been scanned.
