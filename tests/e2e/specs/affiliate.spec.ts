import { test, expect } from '@playwright/test';

/**
 * AP-9: destination page renders and affiliate redirect only uses
 * whitelisted https hosts (invalid ids must not leak an open redirect).
 */
test('destination page loads and affiliate redirect rejects invalid ids', async ({ page }) => {
  const response = await page.goto('/destinations');
  if (!response?.ok()) {
    console.log('DESTINATIONS STATUS:', response?.status());
    console.log((await response?.text())?.slice(0, 800));
  }
  expect(response?.ok(), `${response?.status()}`).toBeTruthy();

  const invalid = await page.request.get('/out/affiliate/999999');
  expect([404, 410]).toContain(invalid.status());
});
