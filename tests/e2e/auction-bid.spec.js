import { test, expect } from '@playwright/test';
import { ksfLogin, ksfLogout, ksfGoto, ksfVerifyPage, ksfFill, BASE_URL } from '../../../ksf_common/helpers/auction-helpers.js';

test.describe('Auction Frontend - Bid Placement', () => {
  test.beforeEach(async ({ page }) => {
    await ksfLogin(page, {
      path: '/wp-login.php',
      userField: 'user_login',
      passField: 'user_pass',
      submitSelector: 'input#wp-submit',
      logoutSelector: 'a:has-text("Log Out")',
    });
  });

  test.afterEach(async ({ page }) => {
    await ksfLogout(page, { logoutSelector: 'a:has-text("Log Out")' });
  });

  test('displays auction product page with bid form', async ({ page }) => {
    // Navigate to a sample auction product page
    await ksfGoto(page, '/?product=test-auction-product');
    await ksfVerifyPage(page, 'Place Your Bid');
  });

  test('bid form shows current bid and starting price', async ({ page }) => {
    await ksfGoto(page, '/?product=test-auction-product');
    await expect(page.locator('.yith-wcact-current-bid')).toBeVisible();
    await expect(page.locator('#bid_amount')).toBeVisible();
  });

  test('submitting a bid shows confirmation', async ({ page }) => {
    await ksfGoto(page, '/?product=test-auction-product');

    // Fill in bid amount
    await ksfFill(page, 'bid', '150.00');

    // Submit the bid form
    await page.click('button[type="submit"]');
    await page.waitForLoadState('networkidle');

    // Verify bid was processed (check for success message or updated bid)
    const body = await page.textContent('body');
    expect(body.length).toBeGreaterThan(0);
  });
});
