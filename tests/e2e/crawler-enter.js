/**
 * Confirm Enter on the crawler form saves current choices, not Allow all.
 */
const { chromium } = require('/opt/homebrew/var/www/iworksie-health-check/tests/e2e/node_modules/playwright');
const { createAuthCookies } = require('/opt/homebrew/var/www/iworksie-health-check/tests/e2e/helpers/wp-auth.js');

const BASE = 'https://www.iworks.new';

(async () => {
	const cookies = createAuthCookies('localadmin');
	const browser = await chromium.launch({ headless: true });
	const context = await browser.newContext({
		ignoreHTTPSErrors: true,
		viewport: { width: 1280, height: 800 },
	});
	await context.addCookies(cookies);
	const page = await context.newPage();
	await page.goto(BASE + '/wp-admin/admin.php?page=cokama-llms-txt&tab=robots', {
		waitUntil: 'networkidle',
	});
	const firstSubmit = await page.locator('#cokama-ll-robots-form [type="submit"]').first();
	const firstName = await firstSubmit.getAttribute('name');
	const firstValue = await firstSubmit.getAttribute('value');
	console.log('firstSubmit', firstName, firstValue);
	if (firstName === 'preset' || firstValue === 'allow_all') {
		throw new Error('first submit is still a preset');
	}
	await page.locator('input[name="crawlers[GPTBot]"][value="block"]').check();
	await page.locator('input[name="crawlers[GPTBot]"][value="block"]').press('Enter');
	await page.waitForURL(/saved=1/, { timeout: 15000 });
	const gptBlock = page.locator('input[name="crawlers[GPTBot]"][value="block"]');
	const gptAllow = page.locator('input[name="crawlers[GPTBot]"][value="allow"]');
	if (!(await gptBlock.isChecked())) {
		throw new Error('Enter did not keep GPTBot blocked');
	}
	if (await gptAllow.isChecked()) {
		throw new Error('Enter applied Allow all');
	}
	console.log('enter-saves-current-choices OK');
	await browser.close();
})().catch((err) => {
	console.error(err);
	process.exit(1);
});
