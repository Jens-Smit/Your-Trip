import { test, expect } from '@playwright/test';

/**
 * AP-9: registration and login core journey.
 */
test('register, verify account page and log out/log in', async ({ page }) => {
  const email = `e2e-${Date.now()}@example.com`;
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
  await expect(page.getByRole('link', { name: 'Konto' })).toBeVisible();

  await page.getByRole('button', { name: 'Abmelden' }).click();
  await expect(page.getByRole('link', { name: 'Anmelden' })).toBeVisible();
});
