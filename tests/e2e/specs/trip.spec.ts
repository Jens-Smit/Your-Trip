import { test, expect } from '@playwright/test';

/**
 * AP-9: plan a trip anonymously (free-text destination).
 */
test('plan a trip via free-text destination', async ({ page }) => {
  const response = await page.goto('/plan/new');
  if (!response?.ok()) {
    console.log('PLAN GET STATUS:', response?.status());
    console.log((await response?.text())?.slice(0, 800));
  }
  expect(response?.ok(), `${response?.status()}`).toBeTruthy();

  await page.fill('#trip_planning_request_destinationQuery', 'Luebeck');
  await page.fill('#trip_planning_request_adults', '2');
  await page.getByRole('button', { name: 'Reise planen' }).click();

  await expect(page).toHaveURL(/\/plan\/[a-f0-9]{64}$/, { timeout: 30_000 });
  await expect(page.getByRole('heading', { name: /Dein Reiseentwurf/ })).toBeVisible();
  await expect(page.getByText(/Luebeck/).first()).toBeVisible();
});
