import { test, expect } from './fixtures';

/**
 * Search forms submit only when the "Suchen" button is clicked.
 * Typing alone must not trigger a page reload (no debounced auto-submit).
 */
test('destination search does not submit while typing, only on button click', async ({ page }) => {
  await page.goto('/destinations');

  await page.fill('#destination-query', 'lissabon');

  // Typing alone must not navigate away from the plain /destinations URL.
  await page.waitForTimeout(1_000);
  expect(page.url()).not.toMatch(/\?q=/);

  await page.click('button[type="submit"]');

  await expect(page).toHaveURL(/\/destinations\?q=lissabon/, { timeout: 10_000 });
  await expect(page.locator('#destination-query')).toHaveValue('lissabon');
});

test('activity search does not submit while typing, only on button click', async ({ page }) => {
  await page.goto('/activities');

  await page.fill('#activity-query', 'surf');

  await page.waitForTimeout(1_000);
  expect(page.url()).not.toMatch(/\?q=/);

  await page.click('button[type="submit"]');

  await expect(page).toHaveURL(/\/activities\?q=surf/, { timeout: 10_000 });
  await expect(page.locator('#activity-query')).toHaveValue('surf');
});
