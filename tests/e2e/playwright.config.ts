import { defineConfig, devices } from '@playwright/test';

/**
 * AP-9: E2E configuration. Starts the application with PHP's built-in
 * web server (dev environment, synchronous messenger) against a dedicated
 * test database. Run with: cd tests/e2e && npm install && npx playwright install --with-deps && npm test
 *
 * Environment variables are passed inline in the server command so the
 * application sees them regardless of the Playwright version's
 * webServer.env semantics.
 */
const databaseUrl = process.env.E2E_DATABASE_URL ?? 'sqlite:///../../var/e2e.db';
const affiliateKey = process.env.E2E_AFFILIATE_ENCRYPTION_KEY ?? 'dGVzdC1vbmx5LWFmZmlsaWF0ZS1lbmNyeXB0aW9uMDA=';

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
    command: [
      `DATABASE_URL=${databaseUrl}`,
      'APP_ENV=dev',
      'APP_DEBUG=1',
      'APP_SECRET=e2e-test-secret-not-for-production-00',
      'MESSENGER_TRANSPORT_DSN=sync://',
      'OPENAI_API_KEY=',
      `AFFILIATE_ENCRYPTION_KEY=${affiliateKey}`,
      'DEFAULT_URI=http://127.0.0.1:8090',
      'MAILER_DSN=null://null',
      'php -S 127.0.0.1:8090 -t ../../public router.php',
    ].join(' '),
    url: 'http://127.0.0.1:8090/health',
    reuseExistingServer: false,
    timeout: 30_000,
  },
});
