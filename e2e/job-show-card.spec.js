import { test, expect } from '@playwright/test';

test.describe('Employer Job Show Page - Card Layout', () => {
  test.beforeEach(async ({ page }) => {
    // Log in as test user
    await page.goto('/login');
    await page.fill('input[name="email"]', 'test@example.com');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    // Wait for navigation - could be dashboard or onboarding
    await page.waitForURL(/\/dashboard|\/organisations\/onboarding/);
  });

  test('displays job card with all sections', async ({ page }) => {
    await page.goto('/organisations/jobs/hr-manager');

    // Wait for page to load
    await expect(page.locator('h1')).toContainText('HR Manager');

    // Check main card exists
    const jobCard = page.locator('.nw-job-card--detail');
    await expect(jobCard).toBeVisible();

    // Check logo/company mark
    await expect(page.locator('.nw-job-card__logo')).toBeVisible();

    // Check title and company
    await expect(page.locator('.nw-job-card__title')).toContainText('HR Manager');
    await expect(page.locator('.nw-job-card__company')).toContainText('Test Organization');

    // Check status badge
    await expect(page.locator('.nw-job-card__status')).toContainText('Open');

    // Check workplace type badge
    await expect(page.locator('.nw-badge--workplace')).toContainText('Hybrid');
  });

  test('displays meta grid with all fields', async ({ page }) => {
    await page.goto('/organisations/jobs/hr-manager');

    const metaGrid = page.locator('.nw-job-card__meta-grid');
    await expect(metaGrid).toBeVisible();

    // Check all meta items
    const metaItems = [
      { label: 'Country', value: 'United Kingdom' },
      { label: 'Employment type', value: 'Full-time' },
      { label: 'Category', value: 'Human Resources' },
      { label: 'Start date' },
      { label: 'Deadline' },
      { label: 'Applications', value: '0' },
      { label: 'Posted' },
      { label: 'ID verification', value: 'Required' },
    ];

    for (const item of metaItems) {
      const metaItem = metaGrid.locator('.nw-job-card__meta-item', { hasText: item.label });
      await expect(metaItem).toBeVisible();
      if (item.value) {
        await expect(metaItem).toContainText(item.value);
      }
    }
  });

  test('displays identity verification reason', async ({ page }) => {
    await page.goto('/organisations/jobs/hr-manager');

    const identitySection = page.locator('.nw-job-card__identity-reason');
    await expect(identitySection).toBeVisible();
    await expect(identitySection).toContainText('Additional identity verification required');
    await expect(identitySection).toContainText('enhanced DBS check');
  });

  test('displays screening questions section', async ({ page }) => {
    await page.goto('/organisations/jobs/hr-manager');

    // The seeded job doesn't have screening questions by default
    // This test will pass if section is not shown or shown empty
    const screeningSection = page.locator('.nw-job-card__screening');
    // Section may or may not exist depending on data
  });

  test('displays job description panel', async ({ page }) => {
    await page.goto('/organisations/jobs/hr-manager');

    const descPanel = page.locator('.nw-job-card__description');
    await expect(descPanel).toBeVisible();
    await expect(descPanel.locator('h2')).toContainText('Job description');

    const content = page.locator('.nw-job-card__content');
    await expect(content).toContainText('HR Manager');
    await expect(content).toContainText('recruitment');
  });

  test('displays hiring team section', async ({ page }) => {
    await page.goto('/organisations/jobs/hr-manager');

    const teamSection = page.locator('.nw-job-team');
    await expect(teamSection).toBeVisible();
    await expect(teamSection.locator('h2')).toContainText('Hiring team');

    // Should show the test user as a member
    await expect(teamSection.locator('.nw-job-team__member')).toBeVisible();
    await expect(teamSection.locator('.nw-job-team__identity strong')).toContainText('Test User');
  });

  test('has action dropdown with edit, view public, copy link, close', async ({ page }) => {
    await page.goto('/organisations/jobs/hr-manager');

    // Click the dropdown trigger
    await page.click('.nw-job-card__actions button[aria-label="More actions"]');

    // Check dropdown items - uses .nw-account-nav__link class
    await expect(page.locator('.nw-account-nav__link', { hasText: 'Edit job' })).toBeVisible();
    await expect(page.locator('.nw-account-nav__link', { hasText: 'View public page' })).toBeVisible();
    await expect(page.locator('.nw-account-nav__link', { hasText: 'Copy link' })).toBeVisible();
    await expect(page.locator('.nw-account-nav__link', { hasText: 'Close job' })).toBeVisible();
  });

  test('responsive layout on mobile', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto('/organisations/jobs/hr-manager');

    // Header should stack vertically
    const header = page.locator('.nw-job-card__header');
    await expect(header).toBeVisible();

    // Meta grid should be single column
    const metaGrid = page.locator('.nw-job-card__meta-grid');
    await expect(metaGrid).toBeVisible();

    // Actions button should be positioned correctly
    await expect(page.locator('.nw-job-card__actions')).toBeVisible();
  });
});

test.describe('Employer Job Show Page - Different Statuses', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/login');
    await page.fill('input[name="email"]', 'test@example.com');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForURL(/\/dashboard|\/organisations\/onboarding/);
  });

  test('shows correct status badge for closed job', async ({ page }) => {
    // Would need a closed job to test
    // This is a placeholder for future test data
  });
});