import { test, expect } from '@playwright/test';

const templates = [
  'welcome',
  'security-notice',
  'verification-code',
  'reset-password',
  'interview-message',
  'workflow-alert',
  'security-challenge',
  'team-invitation',
  'demo-request',
  'demo-setup',
];

const viewports = [
  { name: 'desktop', width: 1280, height: 720 },
  { name: 'tablet', width: 768, height: 1024 },
  { name: 'mobile', width: 375, height: 667 },
];

for (const template of templates) {
  for (const viewport of viewports) {
    test(`${template} - ${viewport.name}`, async ({ page }) => {
      await page.setViewportSize({ width: viewport.width, height: viewport.height });
      await page.goto(`http://127.0.0.1:8000/email-test/${template}`, { waitUntil: 'domcontentloaded' });

      // Wait for content to load
      await page.waitForLoadState('networkidle');

      // Take screenshot
      await page.screenshot({
        path: `e2e/screenshots/email-${template}-${viewport.name}.png`,
        fullPage: true
      });

      // Basic checks - check for table wrapper which is the email container
      await expect(page.locator('.wrapper').first()).toBeVisible({ timeout: 10000 });

      // Check for Marthire branding (in title or content)
      const hasMarthire = await page.locator('text=Marthire').or(page.locator('title:has-text("Marthire")')).count() > 0;
      expect(hasMarthire).toBeTruthy();

      // Check for responsive layout (no horizontal overflow)
      const bodyWidth = await page.evaluate(() => document.body.scrollWidth);
      expect(bodyWidth).toBeLessThanOrEqual(viewport.width + 20); // Allow small margin
    });
  }
}