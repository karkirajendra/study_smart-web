const { chromium } = require('playwright-core');
const OUT = process.env.HOME + '/ss-e2e/shots';
require('fs').mkdirSync(OUT, { recursive: true });
const results = [];
const check = async (name, fn) => {
  try { await fn(); results.push(['PASS', name]); }
  catch (e) { results.push(['FAIL', name, String(e.message).split('\n')[0]]); }
};

(async () => {
  const browser = await chromium.launch({ executablePath: '/snap/bin/chromium', args: ['--no-sandbox'], headless: true });
  const page = await browser.newPage({ viewport: { width: 1280, height: 860 } });
  const consoleErrors = [];
  page.on('pageerror', (e) => consoleErrors.push('pageerror: ' + e.message.split('\n')[0]));
  page.on('console', (m) => { if (m.type() === 'error') consoleErrors.push('console: ' + m.text().split('\n')[0]); });

  await check('student: sign-in page renders', async () => {
    await page.goto('http://127.0.0.1:8000/studysmart/login', { waitUntil: 'networkidle' });
    await page.getByRole('heading', { name: 'Student sign in' }).waitFor({ timeout: 15000 });
  });
  await check('student: sign in and reach today', async () => {
    await page.getByLabel('Email').fill(process.env.STU_EMAIL);
    await page.getByLabel('Password', { exact: true }).fill(process.env.STU_PW);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForURL(/\/studysmart\/?$/, { timeout: 15000 });
    await page.getByText('Next seven days').waitFor({ timeout: 15000 });
    await page.screenshot({ path: OUT + '/01-student-today.png', fullPage: true });
  });
  for (const [path, label] of [['subjects', 'Your subjects'], ['onboarding', 'Set up your study plan'], ['review/week', 'Last week'], ['analytics', 'Your progress'], ['security', 'Password and two-factor'], ['notifications', 'Notifications']]) {
    await check(`student: ${label} page loads`, async () => {
      await page.goto('http://127.0.0.1:8000/studysmart/' + path, { waitUntil: 'networkidle' });
      await page.getByText(label, { exact: false }).first().waitFor({ timeout: 15000 });
      await page.screenshot({ path: OUT + '/student-' + path.replace('/', '-') + '.png', fullPage: true });
    });
  }
  await check('student: register blocks mismatched passwords', async () => {
    await page.goto('http://127.0.0.1:8000/studysmart/register', { waitUntil: 'networkidle' });
    await page.getByLabel('Password', { exact: true }).fill('Abcdefgh12');
    await page.getByLabel('Confirm password').fill('Different12');
    const btn = page.getByRole('button', { name: 'Create account' });
    if (!(await btn.isDisabled())) throw new Error('create button enabled with mismatched passwords');
    await page.getByText('The passwords do not match.').waitFor({ timeout: 5000 });
  });

  const admin = await browser.newPage({ viewport: { width: 1280, height: 860 } });
  admin.on('pageerror', (e) => consoleErrors.push('admin pageerror: ' + e.message.split('\n')[0]));
  await check('admin: sign-in and overview', async () => {
    await admin.goto('http://127.0.0.1:5174/studysmart/login', { waitUntil: 'networkidle' });
    await admin.getByLabel('Email address').fill(process.env.ADM_EMAIL);
    await admin.getByLabel('Password', { exact: true }).fill(process.env.ADM_PW);
    await admin.getByRole('button', { name: 'Sign in' }).click();
    await admin.waitForURL(/\/studysmart\/?$/, { timeout: 20000 });
    await admin.getByText('Catalogue and activity').waitFor({ timeout: 20000 });
    await admin.screenshot({ path: OUT + '/02-admin-overview.png', fullPage: true });
  });
  for (const [path, label] of [['staff', 'Staff and roles'], ['audit', 'Audit log'], ['evaluation', 'Evaluation'], ['relevance', 'Relevance judging'], ['mail-log', 'Mail log'], ['settings', 'Site settings']]) {
    await check(`admin: ${label} loads`, async () => {
      await admin.goto('http://127.0.0.1:5174/studysmart/' + path, { waitUntil: 'networkidle' });
      await admin.getByText(label, { exact: false }).first().waitFor({ timeout: 15000 });
      await admin.screenshot({ path: OUT + '/admin-' + path + '.png', fullPage: true });
    });
  }

  await browser.close();
  for (const r of results) console.log(r.join('  '));
  console.log(`console/page errors: ${consoleErrors.length}`);
  consoleErrors.slice(0, 15).forEach((e) => console.log('  ' + e));
  const failed = results.filter((r) => r[0] === 'FAIL').length;
  console.log(`result: ${results.length - failed} passed, ${failed} failed`);
})();
