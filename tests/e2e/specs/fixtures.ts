import { test as base, expect } from '@playwright/test';

/**
 * AP-9: JavaScript errors, console errors and missing assets (stylesheets,
 * scripts, images, documents returning >= 400) are treated as test
 * failures. Every spec imports `test` from this module instead of
 * '@playwright/test'.
 */
export const test = base.extend<{
  noClientErrors: void;
}>({
  noClientErrors: [
    async ({ page }, use) => {
      const errors: string[] = [];
      const failedAssets: string[] = [];

      page.on('pageerror', (error) => {
        errors.push(`Unhandled page error: ${error.message}`);
      });

      page.on('console', (message) => {
        if (message.type() === 'error') {
          errors.push(`Console error: ${message.text()}`);
        }
      });

      page.on('response', (response) => {
        const resourceType = response.request().resourceType();
        if (['stylesheet', 'script', 'image', 'document'].includes(resourceType) && response.status() >= 400) {
          failedAssets.push(`${response.status()} ${response.url()}`);
        }
      });

      await use();

      expect(errors, 'JavaScript-/Konsolen-Fehler sind Testfehler (AP-9)').toEqual([]);
      expect(failedAssets, 'Fehlende Assets sind Testfehler (AP-9)').toEqual([]);
    },
    { auto: true },
  ],
});

export { expect };
