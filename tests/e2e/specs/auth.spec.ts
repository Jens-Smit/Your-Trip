import { test, expect } from '@playwright/test';

/**
 * AP-9: registration and login core journey.
 */
test('register, log in and log out', async ({ page }) => {
  const email = `e2e-${Date.now()}-${Math.floor(Math.random() * 10000)}@example.com`;
  const password = 'SuperSicheresPasswort123';

  const response = await page.goto('/register');
  if (!response?.ok()) {
    console.log('REGISTER GET STATUS:', response?.status());
    console.log((await response?.text())?.slice(0, 800));
  }
  expect(response?.ok(), `${response?.status()}`).toBeTruthy();

  await page.fill('#registration_form_email', email);
  await page.fill('#registration_form_plainPassword_first', password);
  await page.fill('#registration_form_plainPassword_second', password);
  await page.getByRole('button', { name: 'Konto erstellen' }).click();

  await expect(page).toHaveURL(/\/login$/, { timeout: 10_000 });

  await page.fill('#username', email);
  await page.fill('#password', password);
  await page.getByRole('button', { name: 'Anmelden' }).click();

  await expect(page).toHaveURL('/');
  await expect(page.getByRole('link', { name: 'Konto' })).toBeVisible();

  await page.getByRole('button', { name: 'Abmelden' }).click();
  await expect(page.getByRole('link', { name: 'Anmelden' })).toBeVisible();
});
