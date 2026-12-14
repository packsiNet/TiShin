const assert = require('node:assert/strict');
const { test } = require('node:test');
const { chromium } = require(process.env.LUXE_PLAYWRIGHT_MODULE || 'playwright');

const base = process.env.LUXE_WP_URL || 'http://127.0.0.1:8782';
const route = (path = '') => new URL(path, base).href;
const launch = () => chromium.launch({
	executablePath: process.env.LUXE_CHROMIUM_BIN || undefined,
	args: ['--no-proxy-server'],
});

test('Persian foundation responds and degrades without JavaScript', async () => {
	const browser = await launch();
	try {
		const page = await browser.newPage({ reducedMotion: 'reduce' });
		const errors = [];
		page.on('pageerror', (error) => errors.push(error.message));
		for (const width of [320, 390, 768, 1024, 1440]) {
			await page.setViewportSize({ width, height: 880 });
			const response = await page.goto(route());
			assert.equal(response.status(), 200);
			assert.match(await page.locator('html').getAttribute('lang'), /^fa(?:-IR)?$/i);
			assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
			assert.equal(await page.locator('main h1').textContent(), 'خانه آزمایشی');
			assert.equal(await page.locator('.luxe-announcement').innerText(), 'اطلاعیه نمونه');
			assert.equal(await page.locator('main').count(), 1);
			const checks = await page.evaluate(async () => {
				await document.fonts.ready;
				const ids = Array.from(document.querySelectorAll('[id]'), (element) => element.id);
				return {
					viewport: document.documentElement.clientWidth,
					pageWidth: document.documentElement.scrollWidth,
					uniqueIds: new Set(ids).size === ids.length,
					fontWeights: [...document.fonts]
						.filter((font) => font.family === 'IRANSansX' && font.status === 'loaded')
						.map((font) => font.weight).sort(),
					heroAnimations: document.querySelector('.luxe-hero__copy').getAnimations().length,
				};
			});
			assert.equal(checks.viewport, checks.pageWidth, 'No horizontal overflow at ' + width);
			assert.equal(checks.uniqueIds, true, 'Menu and component IDs are unique');
			assert.deepEqual(checks.fontWeights, ['400', '700']);
			assert.equal(checks.heroAnimations, 0, 'Reduced motion disables the reveal');
		}

		await page.setViewportSize({ width: 390, height: 880 });
		await page.reload();
		await page.keyboard.press('Tab');
		assert.equal(await page.evaluate(() => document.activeElement.getAttribute('href')), '#main-content');
		const menu = page.locator('.luxe-header__mobile');
		await menu.locator('summary').press('Enter');
		assert.equal(await menu.evaluate((element) => element.open), true);
		await menu.locator('nav a').first().focus();
		await page.keyboard.press('Escape');
		assert.equal(await menu.evaluate((element) => element.open), false);
		assert.equal(await menu.locator('summary').evaluate((element) => element === document.activeElement), true);
		const search = page.locator('.luxe-header__actions summary');
		await search.click();
		await page.locator('.luxe-header__search input').fill('خانه آزمایشی');
		await page.locator('.luxe-header__search button').click();
		await page.waitForURL('**/?s=*');
		assert.match(await page.locator('main h1').innerText(), /نتایج جست‌وجو/);
		assert.equal((await page.goto(route('?p=999999999'))).status(), 404);
		assert.match(await page.locator('main h1').innerText(), /صفحه پیدا نشد/);

		const staticPage = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 880 } });
		await staticPage.goto(route());
		assert.equal(await staticPage.locator('main h1').isVisible(), true);
		await staticPage.locator('.luxe-header__mobile summary').click();
		assert.equal(await staticPage.locator('.luxe-header__mobile nav a').first().isVisible(), true);
		assert.deepEqual(errors, []);
	} finally {
		await browser.close();
	}
});

test('WooCommerce owns product, cart, classic checkout, and account routes', async () => {
	const browser = await launch();
	try {
		const page = await browser.newPage({ viewport: { width: 390, height: 880 } });
		const errors = [];
		page.on('pageerror', (error) => errors.push(error.message));
		await page.goto(route());
		const shop = page.locator('main a.luxe-button');
		await shop.click();
		await page.waitForSelector('main.luxe-store ul.products');
		assert.equal(await page.locator('main').count(), 1);
		await page.locator('main a.woocommerce-LoopProduct-link').first().click();
		await page.waitForSelector('main.luxe-store form.cart');
		assert.equal(await page.locator('main').count(), 1);
		await page.locator('.single_add_to_cart_button').click();
		await page.goto(await page.locator('[data-luxe-cart-open]').getAttribute('href'));
		assert.equal(await page.locator('form.woocommerce-cart-form').isVisible(), true);
		assert.match(await page.locator('form.woocommerce-cart-form').innerText(), /محصول آزمایشی/);
		await page.locator('.checkout-button').click();
		assert.equal(await page.locator('form.checkout').isVisible(), true);
		assert.equal(await page.locator('input#billing_first_name').isVisible(), true);
		assert.equal(await page.locator('main').count(), 1);
		await page.locator('a.luxe-header__account').click();
		assert.equal(await page.locator('form.woocommerce-form-login').isVisible(), true);
		assert.deepEqual(errors, []);
	} finally {
		await browser.close();
	}
});

test('administrator can save identity settings and render the selected palette', {
	skip: !process.env.LUXE_TEST_ADMIN_PASSWORD,
}, async () => {
	const browser = await launch();
	try {
		const page = await browser.newPage();
		const settings = route('/wp-admin/options-general.php?page=luxe-commerce-brand');
		const guestResponse = await page.goto(settings);
		assert.match(guestResponse.url(), /wp-login\.php/);
		await page.locator('#user_login').fill(process.env.LUXE_WP_ADMIN_USER || 'luxe-admin');
		await page.locator('#user_pass').fill(process.env.LUXE_TEST_ADMIN_PASSWORD);
		await page.locator('#wp-submit').click();
		await page.waitForSelector('#luxe-palette');
		assert.match(await page.locator('.wrap h1').innerText(), /هویت فروشگاه/);
		assert.equal(await page.locator('[data-luxe-select]').isVisible(), true);
		const initial = await page.locator('#luxe-palette').inputValue();
		const initialLogo = await page.locator('#luxe-logo_id').inputValue();
		try {
			if (process.env.LUXE_FIXTURE_MEDIA) {
				await page.locator('[data-luxe-select]').click();
				const modal = page.locator('.media-modal:visible');
				await modal.locator('#menu-item-browse').click();
				await modal.locator('.attachment').first().click();
				await modal.locator('.media-button-select').click();
				assert.ok(Number(await page.locator('#luxe-logo_id').inputValue()) > 0);
			}
			await page.selectOption('#luxe-palette', 'classic');
			await page.locator('#submit').click();
			await page.waitForSelector('select#luxe-palette');
			assert.equal(await page.locator('#luxe-palette').inputValue(), 'classic');
			await page.goto(route());
			assert.equal(await page.locator('body.luxe-palette-classic').count(), 1);
			if (process.env.LUXE_FIXTURE_MEDIA) {
				assert.equal(await page.locator('.luxe-header .luxe-brand img').isVisible(), true);
			}
		} finally {
			await page.goto(settings);
			await page.selectOption('#luxe-palette', initial);
			await page.locator('#luxe-logo_id').fill(initialLogo);
			await page.locator('#submit').click();
			await page.waitForSelector('select#luxe-palette');
		}
	} finally {
		await browser.close();
	}
});
