import { test, expect } from './fixtures';

/**
 * Fast, browserless probe: the application server is reachable and the
 * database connection works before the UI specs run.
 */
test('server responds and database is reachable', async ({ request }) => {
  const health = await request.get('/health');
  expect(health.ok()).toBeTruthy();

  const destinations = await request.get('/destinations');
  expect(destinations.ok()).toBeTruthy();

  // Planning requires an account: anonymous callers are redirected to /login.
  const plan = await request.get('/plan/new', { maxRedirects: 0 });
  expect(plan.status()).toBe(302);
  expect(plan.headers()['location']).toContain('/login');
});
