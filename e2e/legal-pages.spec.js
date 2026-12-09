import { expect, test } from '@playwright/test';

test('privacy policy is public, linked, and factually explicit about current retention limits', async ({ page }) => {
    await page.goto('/privacy-policy');

    await expect(page.getByRole('heading', { level: 1, name: 'Privacy Policy' })).toBeVisible();
    await expect(page.locator('time')).toHaveText('28 November 2026');
    await expect(page.getByRole('navigation', { name: 'On this page' }).getByRole('link')).toHaveCount(12);
    await expect(page.locator('.nw-footer__legal a[href$=\"/terms-of-service\"]')).toBeVisible();
    await expect(page.locator('.nw-footer__legal a[href$=\"/privacy-policy\"]')).toBeVisible();
    await expect(page.locator('#retention')).toContainText('does not enforce it with an automatic purge');
    await expect(page.locator('#sharing')).toContainText('first five characters of a SHA-1 password hash');

    await page.getByRole('navigation', { name: 'On this page' }).getByRole('link', { name: 'Your privacy rights' }).click();
    await expect(page).toHaveURL(/#your-rights$/);
});

test('terms page is public, reciprocal, and fits a narrow viewport', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/terms-of-service');

    await expect(page.getByRole('heading', { level: 1, name: 'Terms of Service' })).toBeVisible();
    await expect(page.locator('time')).toHaveText('28 November 2026');
    await expect(page.locator('.nw-footer__legal a[href$=\"/privacy-policy\"]')).toBeVisible();
    await expect(page.locator('#fees')).toContainText('does not implement in-product subscriptions');

    const hasHorizontalOverflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    expect(hasHorizontalOverflow).toBe(false);
});
