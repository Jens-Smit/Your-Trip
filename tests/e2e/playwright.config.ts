import { defineConfig, devices } from '@playwright/test';

/**
 * AP-9: E2E configuration. Starts the application with PHP's built-in
 * web server (dev environment, synchronous messenger). The environment
 * (database, secrets) is provided via .env.local, which the CI job
 * writes before the run (see .github/workflows/ci.yml, job `e2e`).
 * Run locally with: cd tests/e2e && npm install && npx playwright install --with-deps && npm test
 */
export default defineConfig({
  testDir: './specs',
  timeout: 60_000,
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: [['list']],
  use: {
    baseURL: process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8090',
    ignoreHTTPSErrors: false,
    trace: 'retain-on-failure',
  },
  projects: [
    { name: 'desktop-chromium', use: { ...devices['Desktop Chrome'] } },
    { name: 'mobile-chromium', use: { ...devices['Pixel 7'] } },
  ],
  webServer: {
    command: 'php -S 127.0.0.1:8090 -t ../../public router.php',
    url: 'http://127.0.0.1:8090/health',
    reuseExistingServer: false,
    timeout: 30_000,
  },
});
