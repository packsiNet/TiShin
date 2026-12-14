const {test} = require('node:test');
const assert = require('node:assert/strict');
const {chromium} = require(process.env.LUXE_PLAYWRIGHT_MODULE || 'playwright');
const base = process.env.LUXE_COMMERCE_URL || 'http://127.0.0.1:8786';
async function login(page, user, target) {
	await page.request.get(base + '/wp-login.php');
	const result = await page.request.post(base + '/wp-login.php', {
		form:{log:user,pwd:process.env.LUXE_QA_CUSTOMER_PASSWORD,testcookie:'1',redirect_to:target},maxRedirects:0,
	});
	assert.equal(result.status(), 302);
	await page.goto(target);
}
test('Persian account, private orders, saved products, coupons and support', async () => {
	const browser = await chromium.launch({executablePath:process.env.LUXE_CHROMIUM_BIN || undefined,args:['--no-proxy-server']});
	try {
		const page = await browser.newPage({viewport:{width:390,height:850}});
		const errors = [];
		page.on('pageerror', error => errors.push(error.message));
		await page.goto(base);
		const account = await page.locator('.luxe-header__account').getAttribute('href');
		await login(page, 'luxe-qa-account-a', account);
		assert.equal(await page.locator('html').getAttribute('dir'),'rtl');
		await page.locator('.luxe-account-shortcuts').waitFor();
		assert.ok(await page.locator('.luxe-account-recent .luxe-account-order').count());
		assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth),390);
		await page.setViewportSize({width:1440,height:900});
		const nav = await page.locator('.woocommerce-MyAccount-navigation').boundingBox();
		const panel = await page.locator('.woocommerce-MyAccount-content').boundingBox();
		assert.equal(nav.y, panel.y);
		assert.ok(nav.x > panel.x && panel.width > nav.width);
		await page.setViewportSize({width:390,height:850});
		await page.locator('.woocommerce-MyAccount-navigation a').filter({hasText:'رهگیری سفارش'}).click();
		await page.getByText('LUXE-ACCOUNT-TEST',{exact:true}).first().waitFor();
		const orderURL = await page.locator('.luxe-account-order').filter({hasText:'LUXE-ACCOUNT-TEST'}).getByRole('link').getAttribute('href');
		await page.goto(orderURL);
		const orderHelp = page.getByRole('link', {name:'پشتیبانی این سفارش'});
		await orderHelp.click();
		assert.ok(await page.locator('input[type=hidden][name=order_id]').inputValue());
		assert.equal(await page.locator('#luxe-ticket-order').count(),0);
		await page.locator('.woocommerce-MyAccount-navigation a').filter({hasText:'تخفیف‌های من'}).click();
		await page.getByText('phase6-personal',{exact:true}).waitFor();
		await page.locator('.woocommerce-MyAccount-navigation a').filter({hasText:'علاقه‌مندی‌ها'}).click();
		await page.locator('.luxe-account-product').waitFor();
		await page.locator('.luxe-account-product button').click();
		await page.locator('.luxe-account-empty').waitFor();
		await page.locator('.woocommerce-MyAccount-navigation a').filter({hasText:'پشتیبانی'}).click();
		const supportURL = page.url();
		const rejected = await page.request.post(supportURL, {form:{action:'luxe_support',subject:'invalid nonce',message:'must not persist'}});
		assert.equal(rejected.status(),403);
		await page.goto(supportURL);
		const ticket = 'پیام خصوصی آزمون حساب ' + Date.now();
		await page.locator('#luxe-subject').fill('درخواست آزمون حساب');
		await page.locator('#luxe-message').fill(ticket);
		await page.locator('.luxe-account-form button').click();
		await page.getByText(ticket,{exact:true}).waitFor();
		const other = await browser.newPage();
		await login(other, 'luxe-qa-account-b', account);
		await other.goto(orderURL);
		assert.equal(await other.getByText('LUXE-ACCOUNT-TEST',{exact:true}).count(),0);
		assert.equal(await other.getByRole('link',{name:'پشتیبانی این سفارش'}).count(),0);
		await other.locator('.woocommerce-MyAccount-navigation a').filter({hasText:'پشتیبانی'}).click();
		assert.equal(await other.getByText(ticket,{exact:true}).count(),0);
		await other.locator('.woocommerce-MyAccount-navigation a').filter({hasText:'تخفیف‌های من'}).click();
		assert.equal(await other.getByText('phase6-personal',{exact:true}).count(),0);
		assert.deepEqual(errors,[]);
	} finally {await browser.close();}
});
