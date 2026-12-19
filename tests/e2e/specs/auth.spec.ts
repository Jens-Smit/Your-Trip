import { test, expect } from './fixtures';

/**
 * AP-9: registration and login core journey. Account links live in the
 * user-icon dropdown (details/summary) in the header.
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

  // Logged in: planning link is top-level, account links live in the
  // user-icon dropdown (details/summary). Exact/scoped locators avoid
  // substring collisions with the hero button ("Meine Reise planen").
  const nav = page.getByRole('navigation', { name: 'Hauptnavigation' });
  const dropdown = page.locator('.user-menu-dropdown');
  const mobile = (page.viewportSize()?.width ?? 1024) < 768;
  const planLabel = mobile ? 'Planen' : 'Reise planen';
  const tripsLabel = mobile ? 'Reisen' : 'Meine Reisen';

  await expect(nav.getByRole('link', { name: planLabel, exact: true })).toBeVisible();
  await expect(nav.getByRole('link', { name: tripsLabel, exact: true })).toBeVisible();
  await page.getByLabel('Benutzermenü').click();
  await expect(dropdown.getByRole('link', { name: 'Konto', exact: true })).toBeVisible();

  await dropdown.getByRole('button', { name: 'Abmelden' }).click();

  // Logged out: planning link is gone, auth links live in the dropdown
  // (scoped, because the hero text also contains "Anmelden"/"registrieren").
  await expect(nav.getByRole('link', { name: planLabel, exact: true })).toBeHidden();
  await page.getByLabel('Benutzermenü').click();
  await expect(dropdown.getByRole('link', { name: 'Anmelden', exact: true })).toBeVisible();
  await expect(dropdown.getByRole('link', { name: 'Registrieren', exact: true })).toBeVisible();
});
