const assert = require('node:assert/strict');
const {test} = require('node:test');
const {chromium} = require(process.env.LUXE_PLAYWRIGHT_MODULE || 'playwright');

const base = process.env.LUXE_EDITORIAL_URL || 'http://127.0.0.1:8791';
const launch = () => chromium.launch({executablePath: process.env.LUXE_CHROMIUM_BIN || undefined, args: ['--no-proxy-server']});

test('editorial layout uses real collections, responsive artwork and progressive controls', async () => {
	const browser = await launch();
	try {
		const page = await browser.newPage({reducedMotion: 'reduce'});
		const errors = [];
		const movies = [];
		page.on('pageerror', error => errors.push(error.message));
		page.on('request', request => { if (/\.(webm|mp4)(\?|$)/i.test(request.url())) movies.push(request.url()); });
		for (const width of [320, 390, 768, 1024, 1440]) {
			await page.setViewportSize({width,height:920});
			assert.equal((await page.goto(base)).status(), 200);
			assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
			assert.equal(await page.locator('main h1').count(), 1);
			const collections = page.getByRole('navigation', {name: 'دسته‌های فروشگاه'});
			assert.equal(await collections.getByRole('link').count(), 3);
			const collectionBox = await collections.boundingBox();
			const heroBox = await page.locator('#luxe-hero').boundingBox();
			assert.ok(collectionBox.y >= heroBox.y + heroBox.height - 1);
			assert.ok(collectionBox.y - heroBox.y - heroBox.height < 32);
			const feature = await page.locator('.luxe-paired-campaigns #luxe-feature').boundingBox();
			const seasonal = await page.locator('.luxe-paired-campaigns #luxe-seasonal').boundingBox();
			if (width >= 1024) assert.equal(feature.y, seasonal.y);
			if (width < 768) assert.ok(seasonal.y >= feature.y + feature.height);
			const cards = page.locator('#luxe-new-arrivals .luxe-product-card, #luxe-the-edit .luxe-product-card');
			assert.equal(await cards.count(), 8);
			assert.equal(await page.locator('#luxe-new-arrivals .luxe-product-card').count(), 4);
			assert.equal(await page.locator('#luxe-the-edit .luxe-product-card').count(), 4);
			assert.equal(new Set(await cards.locator('h3 a').allTextContents()).size, 8);
			assert.equal(await cards.locator('.luxe-product-card__price').count(), 8);
			assert.equal(await cards.locator('.luxe-product-card__values--color').count(), 8);
			assert.equal(await cards.locator('.luxe-product-card__values--size').count(), 8);
			assert.match(await cards.first().locator('.luxe-product-card__price').innerText(), /تومان/);
			assert.equal(await page.locator('#luxe-bestsellers .luxe-product-card').count(), 0);
			assert.equal(await page.locator('#luxe-highlights .luxe-product-card').count(), 0);
			assert.equal(await page.locator('#luxe-reviews-title, #luxe-newsletter-title').count(), 0);
			const dimensions = await page.evaluate(() => ({
				viewport: document.documentElement.clientWidth, actual: document.documentElement.scrollWidth,
				headings: document.querySelectorAll('#luxe-hero .luxe-cinema__slide:not([hidden]) h2').length,
				src: document.querySelector('.luxe-cinema__slide:not([hidden]) img').currentSrc,
				motion: window.ScrollTrigger?.getAll().length,
			}));
			assert.equal(dimensions.actual, dimensions.viewport, 'No page overflow at ' + width);
			assert.equal(dimensions.headings, 1);
			assert.match(dimensions.src, /boutique-hero/);
			assert.equal(dimensions.motion, 0);
			if (process.env.LUXE_SCREENSHOT_DIR && (width === 390 || width === 1440)) {
				await page.evaluate(() => document.fonts.ready);
				await page.screenshot({path: require('node:path').join(process.env.LUXE_SCREENSHOT_DIR, 'redesign-' + width + '.png')});
			}
		}
		assert.deepEqual(movies, [], 'Image sliders request no video files');
		const mega = page.locator('.luxe-mega');
		await mega.locator('summary').press('Enter');
		assert.equal(await mega.locator('.luxe-mega__panel a').first().isVisible(), true);
		await mega.locator('.luxe-mega__panel a').first().focus();
		await page.keyboard.press('Escape');
		assert.equal(await mega.evaluate(element => element.open), false);

		const selectors = page.locator('#luxe-hero [data-cinema-index]');
		await selectors.first().focus();
		await page.keyboard.press('ArrowLeft');
		assert.equal(await selectors.nth(1).getAttribute('aria-current'), 'true');
		const second = page.locator('#luxe-hero .luxe-cinema__slide:not([hidden])');
		assert.match(await second.locator('h2').innerText(), /لحظه‌های آرام/);
		assert.equal(await page.locator('main video, main [data-luxe-film]').count(), 0);

		await page.locator('#luxe-new-arrivals .luxe-product-card__action').first().click();
		const variation = page.locator('main.luxe-store form.variations_form');
		await variation.waitFor();
		await variation.locator('[data-luxe-attribute="attribute_pa_color"] label:has(input[value="ivory"])').click();
		await variation.locator('[data-luxe-attribute="attribute_pa_size"] label:has(input[value="s"])').click();
		await page.waitForFunction(() => Number(document.querySelector('.variations_form input[name=variation_id]').value) > 0);
		await variation.locator('.single_add_to_cart_button:not(.disabled)').click();
		await page.locator('.woocommerce-message').first().waitFor();
		assert.deepEqual(errors, []);
		const plain = await browser.newPage({javaScriptEnabled:false, viewport:{width:390,height:920}});
		await plain.goto(base);
		assert.equal(await plain.locator('#luxe-hero .luxe-cinema__slide').count(), 2);
		assert.equal(await plain.locator('#luxe-hero .luxe-cinema__slide').first().locator('a.luxe-button').isVisible(), true);
		assert.equal(await plain.locator('#luxe-editorial picture').count(), 3);
	} finally {
		await browser.close();
	}
});

test('editorial banners rotate, pause, wrap and respect motion preferences without GSAP', async () => {
	const browser = await launch();
	try {
		const page = await browser.newPage({viewport:{width:390,height:844}});
		await page.route('**/gsap.min.js*', route => route.abort());
		await page.goto(base + '/#luxe-editorial');
		const gallery = page.locator('#luxe-editorial');
		await gallery.scrollIntoViewIfNeeded();
		const selected = gallery.locator('[aria-current=true]');
		const toggle = gallery.locator('[data-rotation]');
		await page.waitForFunction(() => document.querySelector('#luxe-editorial [aria-current=true]').dataset.cinemaIndex === '1');
		await toggle.click();
		assert.equal(await toggle.getAttribute('data-paused'), 'true');
		await page.mouse.move(0, 0);
		await page.waitForTimeout(6200);
		assert.equal(await selected.getAttribute('data-cinema-index'), '1');
		await toggle.click();
		await page.mouse.move(0, 0);
		await page.waitForFunction(() => document.querySelector('#luxe-editorial [aria-current=true]').dataset.cinemaIndex === '2');
		await selected.focus();
		await page.keyboard.press('ArrowLeft');
		assert.equal(await selected.getAttribute('data-cinema-index'), '0');
		await page.emulateMedia({reducedMotion:'reduce'});
		assert.equal(await toggle.getAttribute('data-paused'), 'true');
		assert.equal(await gallery.locator('article:not([hidden]) img').evaluate(el => getComputedStyle(el).animationName), 'none');
		assert.equal(await gallery.locator('article:not([hidden]) img').evaluate(el => el.complete && el.naturalWidth > 0), true);
	} finally {
		await browser.close();
	}
});

test('WordPress admin can publish homepage content settings', {skip: !process.env.LUXE_EDITORIAL_ADMIN_PASSWORD}, async () => {
	const browser = await launch();
	try {
		const page = await browser.newPage();
		const layout = base + '/wp-admin/edit.php?post_type=luxe_campaign&page=luxe-editorial-homepage';
		await page.goto(layout);
		await page.locator('#user_login').fill('luxe-admin');
		await page.locator('#user_pass').fill(process.env.LUXE_EDITORIAL_ADMIN_PASSWORD);
		await page.locator('#wp-submit').click();
		const newsletter = page.locator('#luxe-home-newsletter_url');
		await newsletter.waitFor();
		assert.match(await page.locator('.wrap h1').innerText(), /چیدمان صفحه نخست/);
		const initial = await newsletter.inputValue();
		try {
			await newsletter.fill('https://example.test/newsletter');
			await page.locator('#submit').click();
			await page.goto(base);
			assert.equal(await page.locator('#luxe-newsletter-title').count(), 1);
			assert.equal(await page.locator('.luxe-newsletter a').getAttribute('href'), 'https://example.test/newsletter');
		} finally {
			await page.goto(layout);
			await newsletter.fill(initial);
			await page.locator('#submit').click();
			await newsletter.waitFor();
		}
		await page.goto(base + '/wp-admin/edit.php?post_type=luxe_campaign');
		await page.getByRole('link', {name:'لباس خواب و راحتی زنانه',exact:true}).click();
		const placement = page.locator('#luxe-campaign-placement');
		await placement.waitFor();
		assert.equal(await placement.inputValue(), 'hero');
		const mobile = page.locator('[data-luxe-campaign-media]').filter({has: page.locator('#luxe-campaign-mobile_id')});
		const choose = mobile.locator('[data-select-media]');
		assert.equal(await choose.isVisible(), true);
		await choose.click();
		const media = page.locator('.media-modal:visible');
		await media.locator('#menu-item-browse').click();
		await media.locator('.attachments .attachment').first().click();
		await media.locator('.media-button-select').click();
		assert.ok(Number(await mobile.locator('input').inputValue()) > 0);
		await mobile.locator('[data-media-preview] img').evaluate(image => image.decode());
		await mobile.locator('[data-clear-media]').click();
		assert.equal(await mobile.locator('input').inputValue(), '0');
		assert.equal(await mobile.locator('[data-media-preview]').isVisible(), false);
		await page.reload();
		const editURL = page.url();
		const kicker = page.locator('#luxe-campaign-kicker');
		const oldKicker = await kicker.inputValue();
		try {
			await kicker.fill('آزمایش ویرایش کمپین');
			await page.locator('#publish').click();
			await page.waitForURL(url => url.searchParams.get('message') === '1');
			await page.goto(base);
			assert.equal(await page.locator('#luxe-hero .luxe-cinema__slide:not([hidden]) .luxe-home-kicker').innerText(), 'آزمایش ویرایش کمپین');
		} finally {
			await page.goto(editURL);
			await kicker.fill(oldKicker);
			await page.locator('#publish').click();
			await page.waitForURL(url => url.searchParams.get('message') === '1');
		}
	} finally {
		await browser.close();
	}
});
