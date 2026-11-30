import { expect, test as base, type Page } from '@playwright/test';
import path from 'node:path';

// Exercise the same admin libraries as the storefront, even without CDN access.
export const test = base.extend({
  page: async ({ page }, use) => {
    for (const [url, file] of [
      ['https://cdn.jsdelivr.net/npm/sweetalert2@11', 'sweetalert2/dist/sweetalert2.all.min.js'],
      ['https://cdn.jsdelivr.net/npm/chart.js', 'chart.js/dist/chart.umd.js'],
    ]) {
      await page.route(url, route => route.fulfill({
        path: path.resolve('node_modules', file), contentType: 'application/javascript',
      }));
    }
    await use(page);
  },
});
export { expect };

export async function submitLogin(page: Page, email: string, password: string) {
  await page.goto('/login');
  await page.getByLabel('Email', { exact: true }).fill(email);
  await page.getByLabel('Password', { exact: true }).fill(password);
  await Promise.all([
    page.waitForResponse(response => response.url().endsWith('/login') && response.request().method() === 'POST'),
    page.getByRole('button', { name: 'Sign in' }).click(),
  ]);
}

export async function signIn(page: Page, email: string) {
  await submitLogin(page, email, 'browser-password');
  const dashboard = email === 'admin@example.org' ? 'Total Revenue' : /Welcome to your Dashboard/;
  await expect(page.getByRole('heading', { name: dashboard })).toBeVisible();
}
