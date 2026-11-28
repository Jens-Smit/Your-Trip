import { test, expect } from '@playwright/test';

/**
 * AP-9: plan a trip anonymously (free-text destination), register, log in.
 */
test('plan a trip via free-text destination', async ({ page }) => {
  await page.goto('/plan/new');

  await page.getByLabel(/eigenes Reiseziel suchen/i).fill('Luebeck');
  await page.getByLabel('Erwachsene').fill('2');
  await page.getByRole('button', { name: 'Reise planen' }).click();

  await expect(page).toHaveURL(/\/plan\/[a-f0-9]{64}$/);
  await expect(page.getByRole('heading', { name: /Dein Reiseentwurf/ })).toBeVisible();
  await expect(page.getByText(/Luebeck/).first()).toBeVisible();
});
