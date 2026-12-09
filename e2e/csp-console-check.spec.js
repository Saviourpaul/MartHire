import { test, expect } from '@playwright/test';

test.describe('CSP Console Check', () => {
  const cspViolations = [];
  const jsErrors = [];

  test.beforeEach(async ({ page }) => {
    cspViolations.length = 0;
    jsErrors.length = 0;

    // Capture console messages
    page.on('console', msg => {
      if (msg.type() === 'error') {
        const text = msg.text();
        if (text.includes('Content Security Policy') || text.includes('CSP')) {
          cspViolations.push(text);
        } else {
          jsErrors.push(text);
        }
      }
    });

    // Capture page errors
    page.on('pageerror', error => {
      jsErrors.push(error.message);
    });
  });

  async function loginAsOrganization(page) {
    await page.goto('/login');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="email"]', 'test@example.com');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    // Organization users redirect to /organisations/dashboard
    await page.waitForURL('**/organisations/dashboard', { timeout: 15000 });
  }

  test('homepage has no CSP violations', async ({ page }) => {
    await page.goto('/');
    await page.waitForLoadState('networkidle');

    console.log('CSP Violations on homepage:', cspViolations);
    console.log('JS Errors on homepage:', jsErrors);

    expect(cspViolations).toHaveLength(0);
  });

  test('organisations jobs page has no CSP violations', async ({ page }) => {
    await loginAsOrganization(page);
    await page.goto('/organisations/jobs/create');
    await page.waitForLoadState('networkidle');

    console.log('CSP Violations on jobs/create:', cspViolations);
    console.log('JS Errors on jobs/create:', jsErrors);

    expect(cspViolations).toHaveLength(0);
  });

  test('job form has Quill editor loaded', async ({ page }) => {
    await loginAsOrganization(page);
    await page.goto('/organisations/jobs/create');
    await page.waitForLoadState('networkidle');

    // Check if Quill editor is present
    const editor = page.locator('[data-job-editor]');
    await expect(editor).toBeVisible();

    // Check if Quill toolbar is present
    const toolbar = page.locator('.ql-toolbar');
    await expect(toolbar).toBeVisible();

    console.log('Quill editor found and visible');
  });

  test('notifications page has no CSP violations', async ({ page }) => {
    await loginAsOrganization(page);
    await page.goto('/notifications');
    await page.waitForLoadState('networkidle');

    console.log('CSP Violations on notifications:', cspViolations);
    console.log('JS Errors on notifications:', jsErrors);

    expect(cspViolations).toHaveLength(0);
  });

  test('notifications preview endpoint returns redirect when accessed directly', async ({ page }) => {
    await loginAsOrganization(page);

    // Navigate directly to the preview endpoint
    const response = await page.goto('/notifications/preview');

    console.log('Preview Status:', response?.status());
    console.log('Preview URL after navigation:', page.url());
    console.log('CSP Violations on preview:', cspViolations);
    console.log('JS Errors on preview:', jsErrors);

    // The preview endpoint should redirect to the full notifications index
    // when accessed directly (not via LiveTables AJAX)
    expect(page.url()).toContain('/notifications');
  });

  test('notifications preview via LiveTables AJAX returns dropdown fragment', async ({ page }) => {
    await loginAsOrganization(page);

    // First visit a page that has the notification dropdown
    await page.goto('/organisations/dashboard');
    await page.waitForLoadState('networkidle');

    // Now make an AJAX request to the preview endpoint with LiveTables header
    const response = await page.evaluate(async () => {
      const res = await fetch('/notifications/preview', {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-Live-Tables': 'notification-dropdown'
        },
        credentials: 'same-origin'
      });
      return {
        status: res.status,
        contentType: res.headers.get('content-type'),
        body: await res.text()
      };
    });

    console.log('AJAX Preview Status:', response.status);
    console.log('AJAX Preview Content-Type:', response.contentType);
    console.log('AJAX Preview Body preview:', response.body.substring(0, 500));

    // Should return JSON with the dropdown fragment
    expect(response.status).toBe(200);
    expect(response.contentType).toContain('application/json');
    expect(response.body).toContain('nw-notification-dropdown');
  });

  test('page focus does not change URL to notifications/preview', async ({ page }) => {
    await loginAsOrganization(page);

    // Visit a page with the notification dropdown
    await page.goto('/organisations/dashboard');
    await page.waitForLoadState('networkidle');

    // Get initial URL
    const initialUrl = page.url();
    console.log('Initial URL:', initialUrl);

    // Trigger a blur/focus cycle (simulating tab switch)
    await page.evaluate(() => window.dispatchEvent(new Event('blur')));
    await page.waitForTimeout(100);
    await page.evaluate(() => window.dispatchEvent(new Event('focus')));
    await page.waitForTimeout(1000); // Wait for any background refresh

    const urlAfterFocus = page.url();
    console.log('URL after focus:', urlAfterFocus);

    // URL should NOT have changed to /notifications/preview
    expect(urlAfterFocus).toBe(initialUrl);
  });
});