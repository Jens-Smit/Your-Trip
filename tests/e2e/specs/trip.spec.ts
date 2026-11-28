import { test, expect } from '@playwright/test';

/**
 * AP-9: plan a trip with a seeded destination and view the generated draft.
 */
test('plan a trip and view the generated draft', async ({ page }) => {
  const response = await page.goto('/plan/new');
  if (!response?.ok()) {
    console.log('PLAN GET STATUS:', response?.status());
    console.log((await response?.text())?.slice(0, 800));
  }
  expect(response?.ok(), `plan page status ${response?.status()}`).toBeTruthy();

  await page.selectOption('#trip_planning_request_destinationSlug', 'luebeck');
  await page.fill('#trip_planning_request_adults', '2');
  await page.fill('#trip_planning_request_children', '0');
  await page.getByRole('button', { name: 'Reise planen' }).click();

  await expect(page).toHaveURL(/\/plan\/[a-f0-9]{64}$/, { timeout: 30_000 });
  await expect(page.getByRole('heading', { name: /Dein Reiseentwurf/ })).toBeVisible();
  await expect(page.getByText(/Tag 1/).first()).toBeVisible();
});
