import { expect, signIn, test } from './support/shop';

const folder = 'Project Screenshots';

test('capture representative shop pages', async ({ page }) => {
  await page.goto('/');
  await expect(page.getByRole('heading', { name: 'Paper Atlas' })).toBeVisible();
  await expect(page.getByRole('img', { name: 'Paper Atlas' })).toHaveJSProperty('complete', true);
  await page.screenshot({ path: `${folder}/01-storefront.png`, fullPage: true });

  await page.getByRole('link', { name: 'View Product' }).first().click();
  await expect(page.getByRole('heading', { name: 'Paper Atlas' })).toBeVisible();
  await expect(page.getByRole('img', { name: 'Paper Atlas' })).toHaveJSProperty('complete', true);
  await page.screenshot({ path: `${folder}/02-product-detail.png`, fullPage: true });

  await page.getByRole('button', { name: /Add to Cart/ }).first().click();
  await page.goto('/cart');
  await page.screenshot({ path: `${folder}/03-cart.png`, fullPage: true });

  await page.goto('/cart/checkout');
  await page.screenshot({ path: `${folder}/04-checkout.png`, fullPage: true });

  await signIn(page, 'customer@example.org');
  await page.goto('/customer');
  await page.screenshot({ path: `${folder}/05-customer-dashboard.png`, fullPage: true });

  await signIn(page, 'admin@example.org');
  await page.goto('/admin');
  await page.screenshot({ path: `${folder}/06-admin-dashboard.png`, fullPage: true });
  await page.goto('/admin/orders');
  await page.screenshot({ path: `${folder}/07-admin-orders.png`, fullPage: true });
  await page.goto('/admin/view/products');
  await page.screenshot({ path: `${folder}/08-admin-products.png`, fullPage: true });
});
