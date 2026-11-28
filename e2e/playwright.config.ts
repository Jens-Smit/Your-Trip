import { defineConfig, devices } from '@playwright/test';

/**
 * E2E tests run against a local dev instance (APP_ENV=dev, SQLite) started by
 * the CI job / scripts/e2e.sh. BASE_URL can be overridden via environment.
 */
export default defineConfig({
    testDir: './specs',
    timeout: 30_000,
    expect: { timeout: 5_000 },
    fullyParallel: false,
    workers: 1,
    reporter: [['list']],
    use: {
        baseURL: process.env.BASE_URL ?? 'http://127.0.0.1:8090',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'desktop-chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'mobile-chromium', use: { ...devices['Pixel 7'] } },
    ],
});
