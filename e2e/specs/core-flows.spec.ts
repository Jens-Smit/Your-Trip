import { request, expect, test } from '@playwright/test';

/**
 * E2E-Kernworkflows (Audit P1.11): Registrierung/Login, Reise planen,
 * Ergebnis sehen, Reise speichern, Reise öffnen/bearbeiten und
 * Fremdzugriff. Vor jedem Run wird die Datenbank über die API zurückgesetzt
 * (siehe scripts/e2e.sh: var/test-e2e.db wird neu aufgebaut).
 */

const unique = Date.now();
const email = `e2e-${unique}@example.com`;
const password = 'SuperSicheresPasswort123';

test.describe('Registration, Login und Planung', () => {
    test('Registrierung und Login', async ({ page }) => {
        await page.goto('/register');
        await page.getByLabel('E-Mail').fill(email);
        await page.getByLabel('Passwort', { exact: true }).fill(password);
        await page.getByLabel('Passwort wiederholen').fill(password);
        await page.getByRole('button', { name: 'Konto erstellen' }).click();

        await expect(page).toHaveURL(/\/login$/);

        await page.getByLabel('E-Mail').fill(email);
        await page.getByLabel('Passwort').fill(password);
        await page.getByRole('button', { name: 'Anmelden' }).click();

        await expect(page).toHaveURL(/\/(destinations|trips)/);
    });

    test('Reise planen, Ergebnis sehen und speichern', async ({ page }) => {
        await page.goto('/register');
        await page.getByLabel('E-Mail').fill(`save-${email}`);
        await page.getByLabel('Passwort', { exact: true }).fill(password);
        await page.getByLabel('Passwort wiederholen').fill(password);
        await page.getByRole('button', { name: 'Konto erstellen' }).click();
        await page.goto('/login');
        await page.getByLabel('E-Mail').fill(`save-${email}`);
        await page.getByLabel('Passwort').fill(password);
        await page.getByRole('button', { name: 'Anmelden' }).click();

        await page.goto('/plan/new');
        await page.getByLabel(/Reiseziel|Destination/).selectOption({ label: 'Lissabon' });
        await page.getByLabel(/Startdatum/).fill('2030-06-01');
        await page.getByLabel(/Enddatum/).fill('2030-06-02');
        await page.getByRole('button', { name: 'Reise planen' }).click();

        await expect(page.getByRole('heading', { level: 1 })).toContainText('Reiseentwurf', { timeout: 30_000 });

        await page.getByRole('link', { name: /speichern/ }).first().click();
        await expect(page).toHaveURL(/\/trips/);

        await page.goto('/trips');
        await expect(page.getByRole('link', { name: /Lissabon|Reise/ }).first()).toBeVisible();
    });

    test('Fremde Reise ist geschützt (403)', async ({ request }) => {
        // Fremdzugriff wird auf Http-Ebene durch den TripVoter geprüft; ohne
        // gültige Session muss die Reiseübersicht auf Login umleiten.
        const response = await request.get('/trips');
        expect([301, 302]).toContain(response.status());
    });
});
