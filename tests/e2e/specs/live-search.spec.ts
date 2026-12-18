import { test, expect } from './fixtures';

/**
 * Live search: typing in the filter form reloads the results without
 * clicking the submit button (debounced auto-submit via live-search.js).
 */
test('destination search submits live while typing', async ({ page }) => {
  await page.goto('/destinations');

  await page.fill('#destination-query', 'lissabon');

  await expect(page).toHaveURL(/\/destinations\?q=lissabon/, { timeout: 10_000 });
  await expect(page.locator('#destination-query')).toHaveValue('lissabon');
});

test('activity search submits live while typing', async ({ page }) => {
  await page.goto('/activities');

  await page.fill('#activity-query', 'surf');

  await expect(page).toHaveURL(/\/activities\?q=surf/, { timeout: 10_000 });
  await expect(page.locator('#activity-query')).toHaveValue('surf');
});
