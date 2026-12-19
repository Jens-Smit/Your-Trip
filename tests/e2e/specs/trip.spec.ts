import { test, expect } from './fixtures';

/**
 * AP-9: plan a trip with a seeded destination and view the generated draft.
 * Planning requires an authenticated account.
 */
test('plan a trip and view the generated draft', async ({ page }) => {
  const email = `e2e-trip-${Date.now()}-${Math.floor(Math.random() * 10000)}@example.com`;
  const password = 'SuperSicheresPasswort123';

  await page.goto('/register');
  await page.fill('#registration_form_email', email);
  await page.fill('#registration_form_plainPassword_first', password);
  await page.fill('#registration_form_plainPassword_second', password);
  await page.getByRole('button', { name: 'Konto erstellen' }).click();

  await expect(page).toHaveURL(/\/login$/, { timeout: 10_000 });
  await page.fill('#username', email);
  await page.fill('#password', password);
  await page.getByRole('button', { name: 'Anmelden' }).click();
  await expect(page).toHaveURL('/');

  const response = await page.goto('/plan/new');
  if (!response?.ok()) {
    console.log('PLAN GET STATUS:', response?.status());
    console.log((await response?.text())?.slice(0, 800));
  }
  expect(response?.ok(), `plan page status ${response?.status()}`).toBeTruthy();

  await page.fill('#trip_planning_request_destinationQuery', 'Lübeck');
  await page.fill('#trip_planning_request_adults', '2');
  await page.fill('#trip_planning_request_children', '0');
  await page.getByRole('button', { name: 'Reise planen' }).click();

  await expect(page).toHaveURL(/\/plan\/[a-f0-9]{64}$/, { timeout: 30_000 });
  await expect(page.getByRole('heading', { name: /Dein Reiseentwurf/ })).toBeVisible();
  await expect(page.getByText(/Tag 1/).first()).toBeVisible();
});

test('anonymous visitors are redirected from planning to login', async ({ page }) => {
  await page.goto('/plan/new');
  await expect(page).toHaveURL(/\/login$/);
});
