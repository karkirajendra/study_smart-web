# End-to-end walkthrough

A browser check of the main journeys in both apps. It is not part of the PHPUnit suites.

Requirements: the student app on http://127.0.0.1:8000 and the admin app on http://127.0.0.1:5174,
Chromium installed, and `playwright-core` available (`npm install playwright-core`).

    STU_EMAIL=... STU_PW=... ADM_EMAIL=... ADM_PW=... node tests/e2e/walkthrough.js

It prints one line per check, the console errors it saw, and writes screenshots to `~/ss-e2e/shots`.
Use local accounts only. Never commit credentials.
