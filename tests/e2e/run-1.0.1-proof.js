/**
 * Browser proof for llms.txt 1.0.1 on www.iworks.new.
 */
const fs = require('fs');
const path = require('path');
const { chromium } = require('/opt/homebrew/var/www/iworksie-health-check/tests/e2e/node_modules/playwright');
const { createAuthCookies } = require('/opt/homebrew/var/www/iworksie-health-check/tests/e2e/helpers/wp-auth.js');

const BASE = 'https://www.iworks.new';
const OUT = path.join(
	require('os').homedir(),
	'Downloads',
	'iworks-new-plugins',
	'screens',
	'cokama-llms-txt',
	'1.0.1'
);
const HIDE = `
	#wpadminbar { display: none !important; }
	html.wp-toolbar { padding-top: 0 !important; }
	.update-nag, .e-notice, .elementor-message { display: none !important; }
	#cokama-ll-llms-preview { display: none !important; }
`;

async function shot(page, name) {
	await page.addStyleTag({ content: HIDE });
	await page.screenshot({ path: path.join(OUT, name), fullPage: true });
	console.log('shot', name);
}

(async () => {
	fs.mkdirSync(OUT, { recursive: true });
	const cookies = createAuthCookies('localadmin');
	const browser = await chromium.launch({ headless: true });
	const context = await browser.newContext({
		ignoreHTTPSErrors: true,
		viewport: { width: 1280, height: 800 },
	});
	await context.addCookies(cookies);
	const page = await context.newPage();

	await page.goto(BASE + '/wp-admin/admin.php?page=cokama-llms-txt', { waitUntil: 'domcontentloaded' });
	await page.waitForSelector('#cokama-ll-sections');

	const titles = page.locator('.cokama-ll-section input[name$="[title]"]');
	while ((await titles.count()) < 3) {
		await page.click('#cokama-ll-add-section');
	}
	await titles.nth(0).fill('First section');
	await titles.nth(1).fill('Middle section');
	await titles.nth(2).fill('Third section');
	await page.locator('.cokama-ll-section').nth(1).locator('.cokama-ll-remove-section').click();
	await page.click('#cokama-ll-add-section');
	await page.locator('.cokama-ll-section').last().locator('input[name$="[title]"]').fill('Added section');
	await page.locator('.cokama-ll-section').last().locator('.cokama-ll-add-link').click();
	await page.locator('.cokama-ll-link input[type="url"]').last().fill(BASE + '/about-us/');
	await page.locator('.cokama-ll-link input[name$="[title]"]').last().fill('About');
	await page.click('#cokama-ll-llms-form .button-primary');
	await page.waitForSelector('.notice-success');
	const saved = await page.locator('.notice-success').innerText();
	if (saved.indexOf('Settings saved.') === -1) {
		throw new Error('missing saved notice: ' + saved);
	}
	const titleVals = await page.locator('.cokama-ll-section input[name$="[title]"]').evaluateAll((els) =>
		els.map((el) => el.value)
	);
	if (titleVals.indexOf('Middle section') !== -1) {
		throw new Error('middle section still present: ' + titleVals.join(','));
	}
	if (titleVals.indexOf('First section') === -1 || titleVals.indexOf('Added section') === -1) {
		throw new Error('lost a section: ' + titleVals.join(','));
	}
	await shot(page, '01-sections-saved.png');

	await page.locator('.cokama-ll-section').last().locator('.cokama-ll-section-up').click();
	await page.click('#cokama-ll-llms-form .button-primary');
	await page.waitForSelector('.notice-success');
	await shot(page, '02-reordered.png');

	const llms = await page.request.get(BASE + '/llms.txt');
	if (llms.status() !== 200) {
		throw new Error('llms.txt status ' + llms.status());
	}
	const ctype = llms.headers()['content-type'] || '';
	if (ctype.indexOf('text/plain') === -1) {
		throw new Error('llms.txt content-type ' + ctype);
	}
	const llmsBody = await llms.text();
	if (llmsBody.indexOf('Added section') === -1 || llmsBody.indexOf('About') === -1) {
		throw new Error('llms.txt missing added section');
	}

	await page.goto(BASE + '/wp-admin/admin.php?page=cokama-llms-txt&tab=robots', {
		waitUntil: 'domcontentloaded',
	});
	await page.waitForSelector('#cokama-ll-robots-preview');
	const preview = await page.locator('#cokama-ll-robots-preview').innerText();
	if (preview.indexOf('User-agent: *') === -1) {
		throw new Error('robots preview is not the full file');
	}
	await shot(page, '03-robots-preview.png');
	await page.click('button[name="preset"][value="block_training"]');
	await page.waitForSelector('.notice-success');
	const robots = await page.request.get(BASE + '/robots.txt');
	if (robots.status() !== 200) {
		throw new Error('robots.txt status ' + robots.status());
	}
	const robotsBody = await robots.text();
	if (robotsBody.indexOf('User-agent: GPTBot') === -1) {
		throw new Error('robots.txt missing GPTBot after block-training');
	}
	await shot(page, '04-crawler-preset.png');

	await browser.close();
	console.log('OK playwright proof');
})().catch((err) => {
	console.error(err);
	process.exit(1);
});
