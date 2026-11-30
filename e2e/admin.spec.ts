import { expect, signIn, test } from './support/shop';

test('admin creates, edits and deletes a category and an uploaded product', async ({ page }) => {
  await signIn(page, 'admin@example.org');
  await expect(page.getByRole('heading', { name: 'Total Revenue' })).toBeVisible();
  await page.getByRole('link', { name: 'Manage Categories' }).click();
  await page.getByRole('link', { name: /Add/ }).click();
  await page.getByLabel('Name', { exact: true }).fill('Field guides');
  await page.getByLabel('Description').fill('Travel books');
  await page.locator('form[name="category"] button[type="submit"]').click();
  const categoryRow = page.getByRole('row').filter({ hasText: 'Field guides' });
  await categoryRow.getByRole('link', { name: 'View' }).click();
  await page.getByRole('link', { name: 'Edit Category' }).click();
  await page.getByLabel('Description').fill('Walking guides');
  await page.locator('form[name="category"] button[type="submit"]').click();
  await expect(categoryRow).toContainText('Walking guides');

  await page.getByRole('link', { name: 'Manage Products' }).click();
  await page.getByRole('link', { name: /Add/ }).click();
  await page.getByLabel('Name', { exact: true }).fill('Trail guide');
  await page.getByLabel('Description').fill('Forest routes');
  await page.getByLabel('Price').fill('8.50');
  await page.getByLabel('Category').selectOption({ label: 'Field guides' });
  await page.locator('input[type="file"]').setInputFiles({
    name: 'trail.gif', mimeType: 'image/gif',
    buffer: Buffer.from('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==', 'base64'),
  });
  await expect(page.locator('#imagePreview')).toHaveAttribute('src', /^data:image\/gif/);
  await page.locator('form[name="product"] button[type="submit"]').click();
  const productRow = page.getByRole('row').filter({ hasText: 'Trail guide' });
  await productRow.getByRole('link').click();
  await page.getByRole('link', { name: 'Edit Product' }).click();
  await page.getByLabel('Price').fill('9.50');
  await page.locator('form[name="product"] button[type="submit"]').click();
  await expect(productRow).toContainText('9.50');
  await productRow.getByRole('link').click();
  await page.getByRole('button', { name: 'Delete' }).click();
  await page.getByRole('button', { name: 'Cancel!' }).click();
  await expect(page.getByRole('heading', { name: 'Trail guide' })).toBeVisible();
  await page.getByRole('button', { name: 'Delete' }).click();
  await page.getByRole('button', { name: 'Yes, delete it!' }).click();
  await expect(page).toHaveURL(/\/admin\/view\/products$/);
  await expect(productRow).toHaveCount(0);
  await page.getByRole('link', { name: 'Manage Categories' }).click();
  await categoryRow.getByRole('link').click();
  await page.getByRole('button', { name: 'Delete' }).click();
  await page.getByRole('button', { name: 'Yes, delete it!' }).click();
  await expect(page).toHaveURL(/\/admin\/category$/);
  await expect(categoryRow).toHaveCount(0);
});

test('a shipped order appears in customer tracking and the invoice', async ({ page, browserName }) => {
  const reference = 'BROWSER-' + browserName.toUpperCase();
  await signIn(page, 'admin@example.org');
  await page.getByRole('link', { name: 'Manage Orders' }).click();
  const row = page.getByRole('row').filter({ hasText: reference });
  await row.getByRole('link').click();
  await expect(page.getByRole('heading', { name: 'Order ' + reference })).toBeVisible();
  await page.getByRole('link', { name: 'Manage Orders' }).click();
  const shipped = row.locator('input[name$="[shipped]"]');
  await expect(shipped).not.toBeChecked();
  await shipped.check();
  await page.getByRole('button', { name: 'Update Status' }).click();
  await expect(page.getByText('Order status updated.')).toBeVisible();
  await signIn(page, 'customer@example.org');
  await page.getByRole('link', { name: 'My Orders' }).click();
  await expect(row).toContainText('Shipped');
  await row.getByRole('link', { name: 'Track' }).click();
  await expect(page.getByRole('heading', { name: 'Tracking Order ' + reference })).toBeVisible();
  await expect(page.getByText('Shipped', { exact: true })).toBeVisible();
  await expect(page.getByText('Paper Atlas', { exact: true })).toBeVisible();
  await page.getByRole('link', { name: 'My Orders' }).click();
  await row.getByRole('link', { name: 'Invoice' }).click();
  await expect(page.getByRole('heading', { name: 'Invoice', exact: true })).toBeVisible();
  await expect(page.getByRole('row').filter({ hasText: 'Paper Atlas' })).toContainText('25');
});

test('admin can grant and revoke a user role', async ({ page }) => {
  await signIn(page, 'admin@example.org');
  await page.getByRole('link', { name: 'Manage Users' }).click();
  const row = page.getByRole('row').filter({ hasText: 'staff@example.org' });
  await row.getByRole('link', { name: 'Edit' }).click();
  await page.getByLabel('Admin', { exact: true }).check();
  await page.getByRole('button', { name: 'Update Roles' }).click();
  await expect(row).toContainText('ROLE_ADMIN');
  await row.getByRole('link', { name: 'Edit' }).click();
  await page.getByLabel('Admin', { exact: true }).uncheck();
  await page.getByRole('button', { name: 'Update Roles' }).click();
  await expect(row).toContainText('ROLE_USER');
  await expect(row).not.toContainText('ROLE_ADMIN');
});
