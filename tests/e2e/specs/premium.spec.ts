import { test, expect } from './fixtures';

/**
 * PB-9: Premium-Tarifseite und Checkout-Pflichtfelder. Mollie-Aufrufe
 * werden nicht ausgefuehrt; die Pflicht-Checkboxen blockieren den Checkout
 * clientseitig (required) und serverseitig (Functional-Suite).
 */
test('pricing page shows both plans with end prices and legal hints', async ({ page }) => {
  const response = await page.goto('/pricing');
  expect(response?.ok(), `pricing status ${response?.status()}`).toBeTruthy();

  await expect(page.getByRole('heading', { name: 'YourTrip Premium' })).toBeVisible();
  await expect(page.getByText('Premium monatlich')).toBeVisible();
  await expect(page.getByText('Premium jaehrlich')).toBeVisible();
  await expect(page.getByText('3,99')).toBeVisible();
  await expect(page.getByText('34,99')).toBeVisible();
  await expect(page.getByText(/Kleinunternehmerregelung/)).toBeVisible();
  await expect(page.locator('footer').getByRole('link', { name: /Impressum & Datenschutz/ })).toBeVisible();
});

test('checkout requires both mandatory checkboxes', async ({ page }) => {
  const email = `e2e-premium-${Date.now()}-${Math.floor(Math.random() * 10000)}@example.com`;
  const password = 'SuperSicheresPasswort123';

  await page.goto('/register');
  await page.fill('#registration_form_email', email);
  await page.fill('#registration_form_plainPassword_first', password);
  await page.fill('#registration_form_plainPassword_second', password);
  await page.getByRole('button', { name: 'Konto erstellen' }).click();

  await page.fill('#username', email);
  await page.fill('#password', password);
  await page.getByRole('button', { name: 'Anmelden' }).click();
  await page.getByLabel('Benutzermenü').click();
  await expect(page.locator('.user-menu-dropdown').getByRole('link', { name: 'Konto', exact: true })).toBeVisible();

  await page.goto('/pricing');

  const monthlyForm = page.locator('form', {
    has: page.getByRole('button', { name: 'Jetzt buchen (monatlich)' }),
  });
  const termsCheckbox = monthlyForm.getByLabel(/AGB und die Widerrufsbelehrung/);
  const lossCheckbox = monthlyForm.getByLabel(/Widerrufsrecht nach/);
  const monthlyButton = page.getByRole('button', { name: 'Jetzt buchen (monatlich)' });

  await expect(monthlyButton).toBeVisible();

  await monthlyButton.click();
  await expect(page).toHaveURL(/\/pricing$/);

  await termsCheckbox.check();
  await monthlyButton.click();
  await expect(page).toHaveURL(/\/pricing$/);

  await lossCheckbox.check();
  await expect(termsCheckbox).toBeChecked();
  await expect(lossCheckbox).toBeChecked();
});
