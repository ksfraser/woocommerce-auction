import { test, expect } from '@playwright/test';
import { ksfLogin, ksfLogout, ksfGoto, ksfVerifyPage, ksfFill, BASE_URL } from '../../../ksf_common/helpers/auction-helpers.js';

test.describe('Sealed Bid Reveal Workflow', () => {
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

  test('sealed bid page shows sealed indicator instead of current bid', async ({ page }) => {
    await ksfGoto(page, '/?product=test-sealed-auction');
    await ksfVerifyPage(page, 'SEALED BID');
  });

  test('sealed bid page does not show current bid amount', async ({ page }) => {
    await ksfGoto(page, '/?product=test-sealed-auction');
    const body = await page.textContent('body');
    expect(body).not.toContain('Current Bid:');
  });

  test('sealed bid submit form accepts bid amount', async ({ page }) => {
    await ksfGoto(page, '/?product=test-sealed-auction');
    await expect(page.locator('input[name="bid"]')).toBeVisible();

    await ksfFill(page, 'bid', '200.00');
    await page.click('button[type="submit"]');
    await page.waitForLoadState('networkidle');
  });

  test('after reveal period, sealed bids are displayed', async ({ page }) => {
    await ksfGoto(page, '/?product=test-sealed-auction&reveal=1');
    await ksfVerifyPage(page, 'SEALED BID REVEALED');
  });
});
