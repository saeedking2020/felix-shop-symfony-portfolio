import { expect, signIn, submitLogin, test } from './support/shop';

test('register, sign in, edit the profile and log out', async ({ page }, info) => {
  const email = `reader-${info.project.name}@example.org`;
  await page.goto('/register');
  await page.locator('[name="registration_form[email]"]').fill(email);
  await page.locator('[type="password"]').fill('browser-password');
  await page.getByRole('checkbox').check();
  await page.getByRole('button', { name: 'Register' }).click();
  await expect(page).toHaveURL(/\/$/);
  await signIn(page, email);
  await expect(page.getByRole('heading', { name: /Welcome to your Dashboard/ })).toBeVisible();
  await page.getByRole('link', { name: 'Account Setting' }).click();
  await page.getByLabel('Full name').fill('Atlas Reader');
  await page.getByLabel('Address').fill('12 Elm');
  await page.getByRole('button', { name: 'Update' }).click();
  await expect(page.getByText('Your profile has been updated.')).toBeVisible();
  await page.reload();
  await expect(page.getByLabel('Full name')).toHaveValue('Atlas Reader');
  await page.goto('/');
  await page.getByRole('link', { name: 'Logout' }).click();
  await expect(page.getByRole('link', { name: 'Login', exact: true })).toBeVisible();
  await page.goto('/customer');
  await expect(page).toHaveURL(/\/login$/);
});

test('anonymous and customer accounts cannot enter administration', async ({ page }) => {
  await page.goto('/admin');
  await expect(page).toHaveURL(/\/login$/);
  await submitLogin(page, 'customer@example.org', 'incorrect');
  await expect(page).toHaveURL(/\/login$/);
  await page.goto('/customer');
  await expect(page).toHaveURL(/\/login$/);
  await signIn(page, 'customer@example.org');
  await expect(page).toHaveURL(/\/customer$/);
  const response = await page.goto('/admin');
  expect(response?.status()).toBe(403);
});
