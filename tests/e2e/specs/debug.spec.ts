import { test, expect } from '@playwright/test';

/**
 * Fast, browserless probe: the application server is reachable and the
 * database connection works before the UI specs run.
 */
test('server responds and database is reachable', async ({ request }) => {
  const health = await request.get('/health');
  expect(health.ok()).toBeTruthy();

  const destinations = await request.get('/destinations');
  expect(destinations.ok()).toBeTruthy();

  const plan = await request.get('/plan/new');
  expect(plan.ok()).toBeTruthy();
});
