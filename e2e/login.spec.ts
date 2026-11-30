import {test,expect} from "@playwright/test"

test('a visitor can reach the login from the storefront', async ({page}) => {
    await page.goto('/');
    await page.getByRole('link', { name: 'Login', exact: true }).click();

    await expect(page).toHaveURL(/\/login/);
    await expect(page.locator('input[name="_username"]')).toBeVisible();
});
