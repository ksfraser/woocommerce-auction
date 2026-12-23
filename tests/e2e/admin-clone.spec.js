import { test, expect } from '@playwright/test';
import { ksfLogin, ksfLogout, ksfGoto, ksfVerifyPage, ksfFill, ksfClick, BASE_URL } from '../../../ksf_common/helpers/auction-helpers.js';

test.describe('Admin Clone Screen - Product Cloning', () => {
  test.beforeEach(async ({ page }) => {
    await ksfLogin(page, {
      path: '/wp-admin/admin.php?page=ksf-wcact-clone-auction',
      userField: 'user_login',
      passField: 'user_pass',
      submitSelector: 'input#wp-submit',
      logoutSelector: 'a:has-text("Log Out")',
    });
  });

  test.afterEach(async ({ page }) => {
    await ksfLogout(page, { logoutSelector: 'a:has-text("Log Out")' });
  });

  test('admin clone screen renders with source product selector', async ({ page }) => {
    await ksfVerifyPage(page, 'Clone Product to Auction');
    await expect(page.locator('select[name="source_product_id"]')).toBeVisible();
  });

  test('admin clone screen shows start/end date fields', async ({ page }) => {
    await ksfGoto(page, '/wp-admin/admin.php?page=ksf-wcact-clone-auction');
    await expect(page.locator('input[name="auction_start"]')).toBeVisible();
    await expect(page.locator('input[name="auction_end"]')).toBeVisible();
  });

  test('admin clone screen shows starting price and reserve price fields', async ({ page }) => {
    await ksfGoto(page, '/wp-admin/admin.php?page=ksf-wcact-clone-auction');
    await expect(page.locator('input[name="auction_start_price"]')).toBeVisible();
    await expect(page.locator('input[name="auction_reserve_price"]')).toBeVisible();
  });

  test('admin clone screen shows stock type options', async ({ page }) => {
    await ksfGoto(page, '/wp-admin/admin.php?page=ksf-wcact-clone-auction');
    await expect(page.locator('input[name="stock_type"][value="regular"]')).toBeVisible();
    await expect(page.locator('input[name="stock_type"][value="clearance"]')).toBeVisible();
  });

  test('submitting clone form creates auction product', async ({ page }) => {
    await ksfGoto(page, '/wp-admin/admin.php?page=ksf-wcact-clone-auction');

    // Select a source product
    await page.selectOption('select[name="source_product_id"]', { index: 1 });

    // Set auction dates
    await ksfFill(page, 'auction_start', '2026-12-01T10:00');
    await ksfFill(page, 'auction_end', '2026-12-08T10:00');

    // Set starting price
    await ksfFill(page, 'auction_start_price', '50.00');

    // Select regular stock type
    await page.check('input[name="stock_type"][value="regular"]');

    // Submit the form
    await page.click('button[name="ksf_wcact_clone_submit"], input[name="ksf_wcact_clone_submit"]');
    await page.waitForLoadState('networkidle');

    // Verify redirect to the new auction product edit page
    await expect(page).toHaveURL(/post\.php.*action=edit/);
  });
});
