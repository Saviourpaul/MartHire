import { test, expect } from '@playwright/test';

test.describe('Pricing Page', () => {
    test('should load pricing page successfully', async ({ page }) => {
        await page.goto('/pricing');

        // Check page title
        await expect(page).toHaveTitle(/Pricing/);

        // Check hero section
        await expect(page.locator('text=Pricing & Features')).toBeVisible();
        await expect(page.locator('text=Simple, transparent pricing')).toBeVisible();

        // Check monthly/yearly toggle - use more specific selectors
        await expect(page.locator('.nw-pricing-toggle__label').first()).toContainText('Monthly');
        await expect(page.locator('.nw-pricing-toggle__label').nth(1)).toContainText('Yearly');
        await expect(page.locator('.nw-pricing-toggle__save')).toContainText('Save up to 21%');
    });

    test('should display three pricing cards', async ({ page }) => {
        await page.goto('/pricing');

        // Check all three plan cards exist by card name in card header
        await expect(page.locator('.nw-pricing-card__name')).toHaveText(['Free', 'Starter', 'Pro']);

        // Check Pro has "Most Popular" badge
        await expect(page.locator('.nw-pricing-card__badge')).toContainText('Most Popular');
    });

    test('should show correct pricing for monthly', async ({ page }) => {
        await page.goto('/pricing');

        // Monthly prices (default) - check in card price elements
        const prices = page.locator('.nw-pricing-card__amount');
        await expect(prices.nth(0)).toHaveText('0'); // Free
        await expect(prices.nth(1)).toHaveText('19'); // Starter
        await expect(prices.nth(2)).toHaveText('129'); // Pro
    });

    test('should toggle to yearly pricing', async ({ page }) => {
        await page.goto('/pricing');

        // Click yearly toggle - use the label element
        await page.locator('.nw-pricing-toggle__label').nth(1).click();

        // Wait for Alpine to update
        await page.waitForTimeout(100);

        // Check yearly prices
        const prices = page.locator('.nw-pricing-card__amount');
        await expect(prices.nth(0)).toHaveText('0'); // Free
        await expect(prices.nth(1)).toHaveText('15'); // Starter yearly (180/12)
        await expect(prices.nth(2)).toHaveText('103'); // Pro yearly (1236/12)

        // Check yearly display text
        await expect(page.locator('.nw-pricing-card__yearly').nth(1)).toContainText('$180 / year');
        await expect(page.locator('.nw-pricing-card__yearly').nth(2)).toContainText('$1,236 / year (save $312)');
    });

    test('should show feature lists for each plan', async ({ page }) => {
        await page.goto('/pricing');

        // Check feature lists exist for each card
        const featureLists = page.locator('.nw-pricing-features');
        await expect(featureLists).toHaveCount(3);

        // Check specific features in first card (Free)
        const freeFeatures = featureLists.nth(0);
        await expect(freeFeatures).toContainText('Active Job Posts');
        await expect(freeFeatures).toContainText('Applicant Cap');
        await expect(freeFeatures).toContainText('Team Interviewers');
        await expect(freeFeatures).toContainText('HR Notifications');

        // Check unavailable features marked
        await expect(freeFeatures.locator('.nw-pricing-features__unavailable')).toHaveCount(3);
    });

    test('should have CTA buttons with correct plan params', async ({ page }) => {
        await page.goto('/pricing');

        // Check CTA links have plan parameter
        const ctaButtons = page.locator('.nw-pricing-card__cta');
        await expect(ctaButtons).toHaveCount(3);

        await expect(ctaButtons.nth(0)).toHaveAttribute('href', /plan=free/);
        await expect(ctaButtons.nth(1)).toHaveAttribute('href', /plan=starter/);
        await expect(ctaButtons.nth(2)).toHaveAttribute('href', /plan=pro/);

        // Free plan should say "Create Account"
        await expect(ctaButtons.nth(0)).toContainText('Create Account');
    });

    test('should show comparison accordion sections', async ({ page }) => {
        await page.goto('/pricing');

        // Check all comparison categories exist
        const categories = page.locator('.nw-comparison-category summary');
        await expect(categories).toHaveCount(5);

        await expect(categories.nth(0)).toContainText('Job Posting Limits');
        await expect(categories.nth(1)).toContainText('Team & Collaboration');
        await expect(categories.nth(2)).toContainText('Notifications & Alerts');
        await expect(categories.nth(3)).toContainText('Job Promotion');
        await expect(categories.nth(4)).toContainText('AI & Integrations');

        // First section should be open by default
        await expect(page.locator('.nw-comparison-category').first()).toHaveAttribute('open');
    });

    test('should show FAQ section', async ({ page }) => {
        await page.goto('/pricing');

        await expect(page.locator('text=Common questions')).toBeVisible();

        const faqItems = page.locator('.nw-faq-item summary');
        await expect(faqItems).toHaveCount(8);

        await expect(faqItems.nth(0)).toContainText('Can I switch plans later?');
        await expect(faqItems.nth(1)).toContainText('What payment methods');
        await expect(faqItems.nth(2)).toContainText('Is there a free trial');
    });

    test('should be responsive on mobile', async ({ page }) => {
        await page.setViewportSize({ width: 375, height: 667 });
        await page.goto('/pricing');

        // Cards should stack on mobile
        const cards = page.locator('.nw-pricing-card');
        await expect(cards).toHaveCount(3);

        // Toggle should still work
        await page.locator('.nw-pricing-toggle__label').nth(1).click();
        await page.waitForTimeout(100);

        const prices = page.locator('.nw-pricing-card__amount');
        await expect(prices.nth(1)).toHaveText('15');
    });

    test('should have proper heading hierarchy', async ({ page }) => {
        await page.goto('/pricing');

        // Check h1 exists
        const h1 = page.locator('h1');
        await expect(h1).toHaveCount(1);
        await expect(h1).toContainText('Simple, transparent pricing');

        // Check h2 headings for cards
        const cardHeadings = page.locator('.nw-pricing-card__name');
        await expect(cardHeadings).toHaveCount(3);

        // Check section headings
        await expect(page.locator('#comparison-heading')).toBeVisible();
        await expect(page.locator('#faq-heading')).toBeVisible();
        await expect(page.locator('#cta-heading')).toBeVisible();
    });
});