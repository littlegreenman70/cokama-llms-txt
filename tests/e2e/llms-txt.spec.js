/**
 * Playwright against www.iworks.new as localadmin.
 * Build sections, preview, save, fetch /llms.txt, switch a crawler preset, check robots.txt.
 */
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

const SCREEN_DIR = path.join(
	process.env.HOME || '',
	'Downloads/iworks-new-plugins/screens/cokama-llms-txt/1.0.1'
);

async function login(page) {
	await page.goto('https://www.iworks.new/wp-login.php');
	await page.fill('#user_login', 'localadmin');
	await page.fill('#user_pass', 'localdevonly');
	await page.click('#wp-submit');
}

async function hideAdminBar(page) {
	await page.addStyleTag({
		content: '#wpadminbar, #wp-admin-bar-my-account { display: none !important; }',
	});
}

async function snap(page, name) {
	fs.mkdirSync(SCREEN_DIR, { recursive: true });
	await hideAdminBar(page);
	await page.screenshot({ path: path.join(SCREEN_DIR, name), fullPage: true });
}

test('build sections preview save fetch crawler robots', async ({ page }) => {
	test.setTimeout(120000);
	await login(page);
	await page.goto('https://www.iworks.new/wp-admin/admin.php?page=cokama-llms-txt');
	await expect(page.locator('h1')).toContainText('llms.txt');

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
	await page.locator('.cokama-ll-link input[type="url"]').last().fill('https://www.iworks.new/about/');
	await page.locator('.cokama-ll-link input[name$="[title]"]').last().fill('About');
	await page.click('#cokama-ll-llms-form .button-primary');
	await expect(page.locator('.notice-success')).toContainText('Settings saved.');
	await expect(page.locator('.cokama-ll-section input[name$="[title]"]')).toHaveCount(3);
	await expect(page.locator('.cokama-ll-section input[name$="[title]"]').nth(0)).toHaveValue('First section');
	await expect(page.locator('.cokama-ll-section input[name$="[title]"]').nth(1)).toHaveValue('Third section');
	await expect(page.locator('.cokama-ll-section input[name$="[title]"]').nth(2)).toHaveValue('Added section');
	await snap(page, '01-sections-saved.png');

	await page.locator('.cokama-ll-section').last().locator('.cokama-ll-section-up').click();
	await page.click('#cokama-ll-llms-form .button-primary');
	await expect(page.locator('.notice-success')).toContainText('Settings saved.');
	await snap(page, '02-reordered.png');

	const llms = await page.request.get('https://www.iworks.new/llms.txt');
	expect(llms.status()).toBe(200);
	expect(llms.headers()['content-type']).toContain('text/plain');
	const llmsBody = await llms.text();
	expect(llmsBody).toContain('Added section');
	expect(llmsBody).toContain('About');

	await page.goto('https://www.iworks.new/wp-admin/admin.php?page=cokama-llms-txt&tab=robots');
	await expect(page.locator('#cokama-ll-robots-preview')).toContainText('User-agent: *');
	await snap(page, '03-robots-preview.png');
	await page.click('button[name="preset"][value="block_training"]');
	await expect(page.locator('.notice-success')).toContainText('Settings saved.');
	const robots = await page.request.get('https://www.iworks.new/robots.txt');
	expect(robots.status()).toBe(200);
	expect(await robots.text()).toContain('User-agent: GPTBot');
	await snap(page, '04-crawler-preset.png');
});
