const {test} = require('node:test');
const assert = require('node:assert/strict');
const {chromium} = require(process.env.LUXE_PLAYWRIGHT_MODULE || 'playwright');
const base = process.env.LUXE_COMMERCE_URL || 'http://127.0.0.1:8786';
test('operations and campaign capabilities', async () => {
	const browser = await chromium.launch({executablePath:process.env.LUXE_CHROMIUM_BIN || undefined,args:['--no-proxy-server']});
	try {
		for (const [user, password, expected] of [
			[process.env.LUXE_QA_ADMIN_USER || 'qaadmin', process.env.LUXE_QA_ADMIN_PASSWORD, 200],
			...(process.env.LUXE_QA_SHOP_MANAGER_PASSWORD ? [['luxe-qa-operations',process.env.LUXE_QA_SHOP_MANAGER_PASSWORD,200]] : []),
			['luxe-qa-account-a', process.env.LUXE_QA_CUSTOMER_PASSWORD, 403],
		]) {
			const page = await browser.newPage();
			await page.request.get(base + '/wp-login.php');
			const login = await page.request.post(base + '/wp-login.php', {form:{log:user,pwd:password,testcookie:'1'},maxRedirects:0});
			assert.equal(login.status(),302);
			const admin = await page.goto(base + '/wp-admin/admin.php?page=luxe-operations');
			if (expected === 403 && admin.status() === 200) {
				assert.equal(await page.locator('.luxe-operations').count(),0);
				assert.ok(!page.url().includes('/wp-admin/'));
			} else {
				assert.equal(admin.status(),expected);
			}
			if (expected === 200) {
				await page.locator('.luxe-operations h1').waitFor();
				await page.locator('.luxe-ops-sales tbody tr').first().waitFor();
				assert.ok(await page.locator('.luxe-ops-sales tbody tr').count() >= 7);
				const operations = page.locator('.luxe-operations');
				const campaignLink = operations.getByRole('link',{name:'کمپین‌ها',exact:true});
				if (process.env.LUXE_QA_SHOP_MANAGER_PASSWORD) {
					await operations.getByRole('link',{name:'محصول کم‌موجودی آزمون مدیریت',exact:true}).waitFor();
				}
				if (user === 'luxe-qa-operations') {
					assert.equal(await campaignLink.count(),0);
					assert.equal((await page.goto(base + '/wp-admin/admin.php?page=luxe-sms')).status(),403);
					await page.close();
					continue;
				}
				const campaigns = await campaignLink.getAttribute('href');
				await page.goto(campaigns);
				await page.locator('#luxe_campaign_preview').first().waitFor();
				await page.goto(base + '/wp-admin/post-new.php?post_type=luxe_campaign');
				await page.locator('#luxe-campaign-featured_ids').waitFor();
				await page.locator('#luxe-campaign-collection').waitFor();
			}
			await page.close();
		}
	} finally {await browser.close();}
});
