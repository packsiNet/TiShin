const assert = require('node:assert/strict');
const {test} = require('node:test');
const {chromium} = require(process.env.LUXE_PLAYWRIGHT_MODULE || 'playwright');

const base = process.env.LUXE_COMMERCE_URL || 'http://127.0.0.1:8786';
const shop = process.env.LUXE_SHOP_URL || base + '/?post_type=product';
const launch = () => chromium.launch({executablePath:process.env.LUXE_CHROMIUM_BIN || undefined,args:['--no-proxy-server']});
const num = text => Number(text.replace(/[۰-۹٠-٩]/g, digit => String(digit.charCodeAt(0) % 16)).replace(/\D/g, ''));
const filterURL = values => {
	const url = new URL(shop);
	for (const [name,value] of Object.entries(values)) url.searchParams.set('luxe_' + name, value);
	return url.href;
};
const robe = 'روبدوشامبر ساتن آزمایشی';

async function chooseVariation(form) {
	const choice = (attribute, value) => form.locator(`[data-luxe-attribute="attribute_pa_${attribute}"] label:has(input[value="${value}"])`);
	await choice('size', 'small').click();
	assert.equal(await form.locator('.variations select:visible').count(), 0);
	assert.equal(await choice('color', 'rose').locator('.luxe-color-dot').count(), 1);
	await choice('color', 'rose').click();
	assert.equal(await choice('size', 'large').locator('input').isDisabled(), true);
	await choice('cup-size', 'a').click();
	await choice('fabric', 'satin').click();
	const variation = form.locator('[name=variation_id]');
	await variation.evaluate(element => new Promise((resolve,reject) => {
		let count = 0;
		const timer = setInterval(() => {
			if (Number(element.value) > 0) {clearInterval(timer); resolve();}
			else if (++count === 40) {clearInterval(timer); reject(new Error('WooCommerce did not resolve the chosen variation.'));}
		}, 50);
	}));
	return Number(await variation.inputValue());
}

test('WooCommerce catalog honors same-variation filters and public discovery', async () => {
	const browser = await launch();
	try {
		const page = await browser.newPage({viewport:{width:1280,height:900}});
		const errors = [];
		page.on('pageerror', error => errors.push(error.message));
		const result = await page.goto(filterURL({size:'small', color:'rose', cup:'a', fabric:'satin', stock:'instock', min:'۱۲۰۰۰۰', max:'۱۳۰۰۰۰', sale:'1',collection:'night'}));
		assert.equal(result.status(), 200);
		assert.equal(await page.locator('.products .product').count(), 1);
		assert.match(await page.locator('.woocommerce-loop-product__title').innerText(), /روبدوشامبر/);
		await page.goto(filterURL({size:'small',color:'plum',stock:'instock'}));
		assert.equal(await page.locator('.products .product').count(), 0);
		assert.equal(await page.locator('form.luxe-filters').isVisible(), true);
		await page.goto(filterURL({size:'large',color:'plum',max:'150000'}));
		assert.equal(await page.locator('.products .product').count(), 0);
		await page.goto(shop);
		await page.locator('.luxe-header__actions summary').click();
		const search = page.locator('.luxe-header__search input');
		await search.fill('روبدوشامبر');
		await page.locator('.luxe-search-results a').first().waitFor();
		assert.match(await page.locator('.luxe-search-results a').first().innerText(), /روبدوشامبر/);
		await page.keyboard.press('Escape');

		const card = page.locator('.products .product').filter({hasText:robe});
		await card.locator('[data-luxe-save]').click();
		assert.equal(await card.locator('[data-luxe-save]').getAttribute('aria-pressed'), 'true');
		await page.locator('[data-luxe-saved-open]').click();
		await page.locator('#luxe-saved-dialog .luxe-mini-card').waitFor();
		assert.match(await page.locator('#luxe-saved-dialog .luxe-mini-card').innerText(), /روبدوشامبر/);
		await page.locator('#luxe-saved-dialog .luxe-saved-row button').click();
		assert.equal(await page.locator('#luxe-saved-dialog .luxe-mini-card').count(), 0);
		await page.keyboard.press('Escape');

		await card.locator('[data-luxe-quick]').click();
		const quick = page.locator('#luxe-quick-dialog form.variations_form');
		await quick.waitFor();
		assert.ok(await chooseVariation(quick) > 0);
		await quick.locator('button.single_add_to_cart_button:not(.disabled)').click();
		await page.locator('.woocommerce-message').first().waitFor();
		await page.locator('[data-luxe-cart-open]').click();
		await page.locator('#luxe-cart-dialog [data-drawer-remove]').click();
		await page.locator('#luxe-cart-dialog .luxe-empty').waitFor();
		await page.keyboard.press('Escape');

		await page.locator('.woocommerce-product-gallery').waitFor();
		assert.ok(await page.locator('.woocommerce-product-gallery__image').count() >= 2);
		const guide = page.locator('[data-luxe-size]');
		await guide.locator('summary').click();
		await guide.locator('[data-size-input]').fill('۹۵');
		await guide.locator('[data-size-submit]').click();
		assert.equal(await guide.locator('[data-size-result]').innerText(), 'L');
		const form = page.locator('form.variations_form');
		assert.ok(await chooseVariation(form) > 0);
		await page.locator('.single_variation .price').waitFor();
		assert.match(await page.locator('.single_variation .price').innerText(), /تومان/);
		for (const width of [320,390,768,1440]) {
			await page.setViewportSize({width,height:900});
			assert.equal(await page.evaluate(() => document.documentElement.scrollWidth),width);
		}
		assert.deepEqual(errors, []);
	} finally {await browser.close();}
});

test('Guest cart, account handoff, Iranian checkout and duplicate payment', async () => {
	const browser = await launch();
	try {
		const page = await browser.newPage({viewport:{width:390,height:900}});
		const errors = [];
		page.on('pageerror', error => errors.push(error.message));
		await page.goto(shop);
		await page.locator('.products .product').filter({hasText:robe}).locator('a.woocommerce-LoopProduct-link').click();
		const form = page.locator('form.variations_form');
		await chooseVariation(form);
		await form.locator('button.single_add_to_cart_button:not(.disabled)').click();
		await page.locator('.woocommerce-message').first().waitFor();
		await page.locator('[data-luxe-cart-open]').click();
		const drawer = page.locator('#luxe-cart-dialog');
		const qty = drawer.locator('.luxe-drawer-items input.qty');
		await qty.waitFor();
		assert.equal(await qty.inputValue(), '1');
		assert.equal(await drawer.getByText('آستانه ارسال رایگان').isVisible(), true);
		await qty.fill('2');
		await drawer.locator('[name=update_cart]').click();
		await page.waitForFunction(() => {
			const quantity = document.querySelector('#luxe-cart-dialog input.qty');
			return quantity?.getAttribute('value') === '2';
		});
		await drawer.locator('input[name=coupon_code]').fill('phase5test');
		await drawer.locator('[name=apply_coupon]').click();
		await drawer.locator('.cart-discount').waitFor();
		assert.equal(num(await drawer.locator('.cart-discount .amount').innerText()), 25000);
		await drawer.locator('.checkout-button').click();

		await page.locator('form.checkout').waitFor();
		assert.match(await page.locator('main h1').innerText(), /تسویه حساب/);
		assert.equal(await page.locator('.luxe-checkout-summary #order_review').count(), 1);
		const checkout = page.locator('form.checkout');
		for (const [name,value] of Object.entries({
			billing_first_name:'خریدار', billing_last_name:'آزمایشی', billing_address_1:'خیابان نمونه، کوچه تست',
			billing_luxe_building:'۱۲، واحد ۳', billing_postcode:'۱۱۱۱۱۱۱۱۱۱',
			billing_phone:'۰۹۱۲۳۴۵۶۷۸۹', billing_email:'qa-shopper@example.test',
		})) {
			const field = checkout.locator('#' + name);
			await field.fill(value);
		}
		assert.equal(await checkout.locator('#billing_country').inputValue(), 'IR');
		await checkout.locator('#billing_luxe_location').selectOption('THR|تهران', {force:true});
		assert.equal(await checkout.locator('#billing_state').inputValue(), 'THR');
		await page.waitForFunction(() => {
			const rates = [...document.querySelectorAll('#shipping_method label')];
			return rates.some(label => label.textContent.includes('پیک تهران')) && rates.some(label => label.textContent.includes('پست سراسری'));
		});
		const postal = page.locator('#shipping_method li').filter({hasText:'پست سراسری'}).locator('input');
		if (await postal.getAttribute('type') === 'radio') await postal.check();
		await page.waitForFunction(() => (document.querySelector('#order_review .order-total .amount')?.textContent || '').replace(/[۰-۹٠-٩]/g, d => d.charCodeAt(0)%16).replace(/\D/g,'') === '272500');

		await checkout.locator('#billing_phone').fill('02133445566');
		await checkout.locator('#place_order').click();
		const login = page.locator('form.login');
		await login.waitFor();
		assert.equal(await page.locator('form.register').count(), 0);
		await login.locator('[name=username]').fill('qa-shopper@example.test');
		await login.locator('[name=password]').fill('luxe-local-purchase-test');
		await login.locator('[name=login]').click();
		await checkout.waitFor();
		assert.equal(await checkout.locator('#billing_address_1').inputValue(), 'خیابان نمونه، کوچه تست');
		await page.waitForFunction(() => (document.querySelector('#order_review .order-total .amount')?.textContent || '').replace(/[۰-۹٠-٩]/g, d => d.charCodeAt(0)%16).replace(/\D/g,'') === '272500');
		await checkout.locator('#place_order').click();
		await page.locator('.woocommerce-error').filter({hasText:'شماره همراه'}).first().waitFor();
		await checkout.locator('#billing_phone').fill('۰۹۱۲۳۴۵۶۷۸۹');
		await checkout.locator('#billing_email').clear();
		await checkout.locator('#place_order').click();
		await page.locator('[name=outcome][value=pay]').waitFor();
		assert.equal(await page.locator('.luxe-payment-preview__panel').isVisible(), true);
		const paymentURL = page.url();
		const proof = await page.locator('[name=proof]').inputValue();
		const unsigned = await page.request.post(paymentURL, {form:{outcome:'pay'},maxRedirects:0});
		assert.equal(unsigned.status(),403);
		await page.locator('[name=outcome][value=pay]').click();
		await page.locator('.woocommerce-order').waitFor();
		assert.equal(await page.getByRole('heading', {name:'سفارش آزمایشی تأیید شد'}).isVisible(), true);
		assert.equal(num(await page.locator('.woocommerce-order-overview__total .amount').innerText()),272500);
		const repeat = await page.request.post(paymentURL, {form:{outcome:'pay',proof},maxRedirects:0});
		assert.equal(repeat.status(),303);
		if (process.env.LUXE_COMMERCE_ADMIN_PASSWORD) {
			const admin = await browser.newPage();
			const orderID = new URL(paymentURL).searchParams.get('order_id');
			const editURL = base + '/wp-admin/admin.php?page=wc-orders&action=edit&id=' + encodeURIComponent(orderID);
			await admin.request.get(base + '/wp-login.php');
			const login = await admin.request.post(base + '/wp-login.php', {
				form: {log:'luxe-admin', pwd:process.env.LUXE_COMMERCE_ADMIN_PASSWORD, testcookie:'1', redirect_to:editURL},
				maxRedirects: 0,
			});
			assert.equal(login.status(), 302);
			await admin.goto(editURL);
			await admin.locator('input#_luxe_tracking_number').fill('QA-POST-7295');
			await admin.locator('#_luxe_mark_dispatched').check();
			await admin.locator('button.save_order').click();
			await admin.locator('input#_luxe_tracking_number').waitFor();
			assert.equal(await admin.locator('#_luxe_tracking_number').inputValue(), 'QA-POST-7295');
			await page.reload();
			assert.equal(await page.getByText('QA-POST-7295',{exact:true}).isVisible(),true);
			assert.equal(await page.getByText('تحویل مرسوله به حمل‌کننده ثبت شد.',{exact:true}).isVisible(),true);
		}
		assert.deepEqual(errors, []);
	} finally {await browser.close();}
});
