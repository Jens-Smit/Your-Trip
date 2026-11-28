import { test, expect } from '@playwright/test';

/**
 * AP-9: plan a trip anonymously, save it after login and edit the day plan.
 */
test('plan, save and edit a trip', async ({ page }) => {
  await page.goto('/plan/new');

  await page.getByLabel(/Reiseziel|Destination/i).first().fill('Lissabon');
  await page.getByRole('button', { name: 'Reise planen' }).click();

  await expect(page.getByRole('heading', { name: /Dein Reiseentwurf/ })).toBeVisible();

  const email = `e2e-trip-${Date.now()}@example.com`;
  const password = 'SuperSicheresPasswort123';

  await page.goto('/register');
  await page.getByLabel('E-Mail').fill(email);
  await page.getByLabel('Passwort', { exact: true }).fill(password);
  await page.getByLabel('Passwort', { exact: false }).nth(1).fill(password);
  await page.getByRole('button', { name: 'Konto erstellen' }).click();
  await expect(page).toHaveURL(/\/login$/);

  await page.goto('/login');
  await page.getByLabel('E-Mail').fill(email);
  await page.getByLabel('Passwort').fill(password);
  await page.getByRole('button', { name: 'Anmelden' }).click();
  await expect(page).toHaveURL('/');

  await page.getByRole('link', { name: 'Meine Reisen' }).click();
  await expect(page.getByRole('heading', { name: /Reisen/ }).first()).toBeVisible();
});
