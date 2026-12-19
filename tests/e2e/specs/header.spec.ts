import { test, expect } from './fixtures';

test('header matches the mockup dimensions and navigation variants', async ({ page }) => {
  await page.goto('/');

  const mobile = (page.viewportSize()?.width ?? 1024) < 768;

  await expect(page.locator('.site-header')).toHaveCSS('height', mobile ? '110px' : '65px');
  await expect(page.locator('.header-inner')).toHaveCSS('height', '64px');
  await expect(page.locator('.header-inner')).toHaveCSS('max-width', '1280px');
  await expect(page.locator('.brand')).toHaveCSS('gap', '10px');
  await expect(page.locator('.brand-mark')).toHaveCSS('width', '36px');
  await expect(page.locator('.brand-mark')).toHaveCSS('height', '36px');
  await expect(page.locator('.brand-mark')).toHaveCSS('border-radius', '12px');
  await expect(page.locator('.brand-mark svg')).toHaveCSS('width', '20px');
  await expect(page.locator('.brand-mark svg')).toHaveCSS('height', '20px');
  await expect(page.locator('.brand-name')).toHaveCSS('font-size', '20px');
  await expect(page.locator('.user-menu-trigger')).toHaveCSS('width', '40px');
  await expect(page.locator('.user-menu-trigger')).toHaveCSS('height', '40px');
  await expect(page.locator('.user-menu-trigger')).toHaveCSS('border-radius', '12px');
  await expect(page.locator('.user-menu-trigger svg')).toHaveCSS('width', '20px');
  await expect(page.locator('.user-menu-trigger svg')).toHaveCSS('height', '20px');
  await expect(page.locator('.quick-plan-submit svg')).toHaveCSS('width', '16px');
  await expect(page.locator('.quick-plan-submit svg')).toHaveCSS('height', '16px');
  await expect(page.locator('.trust-icon svg').first()).toHaveCSS('width', '20px');
  await expect(page.locator('.trust-icon svg').first()).toHaveCSS('height', '20px');

  if (mobile) {
    await expect(page.locator('.mobile-nav')).toBeVisible();
    await expect(page.locator('.mobile-nav .nav-link')).toHaveText(['Start', 'Reiseziele', 'Aktivitäten', 'Premium']);
    await expect(page.locator('.mobile-nav .nav-link').first()).toHaveCSS('font-size', '12px');
    await expect(page.locator('.mobile-nav .nav-link').first()).toHaveCSS('padding', '6px 12px');
    await expect(page.locator('.mobile-nav .nav-link-premium svg')).toHaveCount(0);
  } else {
    await expect(page.locator('.main-nav')).toBeVisible();
    await expect(page.locator('.main-nav .nav-link').first()).toHaveCSS('font-size', '14px');
    await expect(page.locator('.main-nav .nav-link').first()).toHaveCSS('padding', '8px 12px');
    await expect(page.locator('.brand-tagline')).toHaveCSS('font-size', '10px');
    await expect(page.locator('.account-badge-dot')).toHaveCSS('width', '6px');
    await expect(page.locator('.account-badge-dot')).toHaveCSS('height', '6px');
    await expect(page.locator('.main-nav .nav-link-premium')).toHaveCSS('color', 'rgb(231, 182, 107)');
    await expect(page.locator('.main-nav .nav-link-premium svg')).toHaveCSS('width', '16px');
    await expect(page.locator('.main-nav .nav-link-premium svg')).toHaveCSS('height', '16px');
  }
});
