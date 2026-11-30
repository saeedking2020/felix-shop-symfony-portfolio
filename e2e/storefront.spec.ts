import { expect, signIn, test } from './support/shop';

test('filter categories, search the catalog and inspect a product', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('link', { name: 'Tools', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Compass' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Paper Atlas' })).toHaveCount(0);
  const search = page.getByPlaceholder('Search products...');
  await search.fill('unlisted');
  await search.press('Enter');
  await expect(page.getByText('No Products found')).toBeVisible();
  await search.fill('Atlas');
  await search.press('Enter');
  await page.getByRole('link', { name: 'View Product' }).click();
  await expect(page.getByRole('heading', { name: 'Paper Atlas' })).toBeVisible();
  await expect(page.getByText('Explore with Paper Atlas')).toBeVisible();
});

test('both add buttons, quantity controls, checkout and removal agree on totals', async ({ page }) => {
  await signIn(page, 'customer@example.org');
  await page.goto('/?q=Atlas');
  await page.getByRole('button', { name: /Add to Cart/ }).click();
  await expect(page.locator('#cart-count')).toHaveText('1');
  await page.getByRole('link', { name: 'View Product' }).click();
  await page.getByRole('button', { name: /Add to Cart/ }).click();
  await expect(page.locator('#cart-count')).toHaveText('2');
  await page.getByRole('link', { name: /Cart 🧺/ }).click();
  await expect(page.locator('.cart-total')).toHaveText('25.00');
  await page.getByRole('button', { name: '+', exact: true }).click();
  await expect(page.locator('.cart-total')).toHaveText('37.50');
  await page.getByRole('button', { name: '-', exact: true }).click();
  await expect(page.locator('#cart-summary-count')).toHaveText('2');
  await page.getByRole('link', { name: /Proceed to Checkout/ }).click();
  await expect(page.getByText(/Total price:/)).toContainText('25.00');
  await expect(page.locator('[value="stripe"]')).toBeChecked();
  await page.locator('[value="paypal"]').check();
  await page.getByRole('button', { name: /Proceed to Checkout/ }).click();
  await expect(page.locator('body')).toContainText('under development');
  await page.goto('/cart');
  await page.getByRole('button', { name: /Remove/ }).click();
  await expect(page.getByText('Your cart is empty.')).toBeVisible();
  await page.goto('/cart/checkout');
  await expect(page).toHaveURL(/\/cart$/);
});

test('Stripe demo return confirms the order and empties the cart', async ({ page }) => {
  await page.goto('/?q=Compass');
  await Promise.all([
    page.waitForEvent('framenavigated', frame => frame === page.mainFrame()),
    page.getByRole('button', { name: /Add to Cart/ }).click(),
  ]);
  await page.goto('/cart');
  await page.getByRole('link', { name: /Proceed to Checkout/ }).click();
  await expect(page.locator('[value="stripe"]')).toBeChecked();
  await page.getByRole('button', { name: /Proceed to Checkout/ }).click();
  await page.getByRole('link', { name: 'Complete simulated payment' }).click();
  await expect(page.getByRole('heading', { name: /Order Confirmed/ })).toBeVisible();
  await expect(page.locator('p').filter({ hasText: 'Payment Status:' })).toContainText('Paid');
  await expect(page.locator('p').filter({ hasText: 'Total:' })).toContainText('7.00');
  await page.goto('/cart');
  await expect(page.getByText('Your cart is empty.')).toBeVisible();
});
