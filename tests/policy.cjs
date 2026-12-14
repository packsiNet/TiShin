const {test} = require('node:test');
const assert = require('node:assert/strict');
const {chromium} = require(process.env.LUXE_PLAYWRIGHT_MODULE || 'playwright');
const base = process.env.LUXE_COMMERCE_URL || 'http://127.0.0.1:8786';
const shop = process.env.LUXE_SHOP_URL || base + '/?post_type=product';
const launch = () => chromium.launch({executablePath:process.env.LUXE_CHROMIUM_BIN || undefined,args:['--no-proxy-server']});

test('store SEO, safe catalog discovery and private account cache policy', async () => {
	const browser = await launch();
	try {
		const page = await browser.newPage();
		const response = await page.goto(shop);
		assert.equal(await response.headerValue('x-content-type-options'),'nosniff');
		assert.equal(await page.locator('link[rel=canonical]').count(),1);
		const clean = await page.locator('link[rel=canonical]').getAttribute('href');
		assert.equal(await page.locator('meta[property="og:url"]').getAttribute('content'),clean);
		assert.equal(await response.headerValue('x-robots-tag'),null);
		const filtered = new URL(shop);
		filtered.searchParams.set('luxe_stock','instock');
		filtered.searchParams.set('orderby','price');
		const faceted = await page.goto(filtered.href);
		assert.match(await faceted.headerValue('x-robots-tag'),/noindex/);
		assert.match(await page.locator('meta[name=robots]').getAttribute('content'),/noindex/);
		assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),clean);

		await page.goto(shop);
		const accountURL = await page.locator('.luxe-header__account').getAttribute('href');
		assert.ok(accountURL);
		await page.locator('a.woocommerce-LoopProduct-link').filter({hasText:'روبدوشامبر ساتن آزمایشی'}).click();
		assert.equal(await page.locator('link[rel=canonical]').count(),1);
		assert.equal(await page.locator('meta[property="og:title"]').count(),1);
		const blocks = await page.locator('script[type="application/ld+json"]').allTextContents();
		assert.ok(blocks.some(item => item.includes('"Product"')));
		assert.ok(blocks.every(item => !item.includes('"priceCurrency":"IRT"')));
		assert.equal(await page.locator('script[src*="gsap.min.js"]').count(),0);

		const account = await page.goto(accountURL);
		assert.match(await account.headerValue('cache-control'),/no-store/);
		assert.equal(await account.headerValue('x-robots-tag'),'noindex');
		assert.equal(await page.locator('meta[property="og:title"]').count(),0);
		const rest = base + '/index.php?rest_route=/luxe/v1/';
		const saved = await page.request.get(rest + 'wishlist');
		assert.ok([401,403].includes(saved.status()));
		assert.match(await saved.headers()['cache-control'],/no-store/);
		const catalog = await page.request.get(rest + 'products&q=%D8%B1%D9%88%D8%A8%D8%AF%D9%88%D8%B4%D8%A7%D9%85%D8%A8%D8%B1');
		assert.equal(catalog.status(),200);
		assert.match(catalog.headers()['cache-control'],/no-store/);
		if (process.env.LUXE_QA_PROTECTED_ID) {
			const hidden = await page.request.get(rest + 'products/' + process.env.LUXE_QA_PROTECTED_ID);
			assert.equal(hidden.status(),404);
		}

		const sitemap = await page.request.get(base + '/?sitemap=posts&sitemap-subtype=page&paged=1');
		assert.equal(sitemap.status(),200);
		const xml = await sitemap.text();
		assert.match(xml,/<urlset/);
		assert.ok(!xml.includes(accountURL.replaceAll('&','&amp;')));
	} finally {await browser.close();}
});

test('local cold-load timing and asset scope', async () => {
	const browser = await launch();
	try {
		const home = process.env.LUXE_EDITORIAL_URL || base;
		for (const [name,url,width] of [['Editorial mobile',home,390],['Editorial desktop',home,1440],['Catalog mobile',shop,390]]) {
			const page = await browser.newPage({viewport:{width,height:900},reducedMotion:'reduce'});
			const requests = [];
			page.on('request',request => requests.push(request.url()));
			await page.addInitScript(() => {
				window.luxeLcp = 0;
				new PerformanceObserver(list => {
					for (const item of list.getEntries()) window.luxeLcp = Math.round(item.startTime);
				}).observe({type:'largest-contentful-paint',buffered:true});
			});
			assert.equal((await page.goto(url,{waitUntil:'load'})).status(),200);
			await page.waitForFunction(() => window.luxeLcp > 0);
			const result = await page.evaluate(() => {
				const [navigation] = performance.getEntriesByType('navigation');
				const resources = performance.getEntriesByType('resource');
				return {
					lcpMs:window.luxeLcp,
					loadMs:Math.round(navigation.loadEventEnd),
					transferKiB:Math.round((navigation.transferSize + resources.reduce((sum,item) => sum + item.transferSize,0))/1024),
					resources:resources.length,
				};
			});
			assert.ok(result.lcpMs > 0 && result.transferKiB > 0);
			assert.ok(!requests.some(item => /\.(?:webm|mp4)(?:\?|$)/.test(item)));
			if (name === 'Catalog mobile') assert.ok(!requests.some(item => /\/(gsap|ScrollTrigger)\.min\.js/.test(item)));
			console.log(name, result);
			await page.close();
		}
	} finally {await browser.close();}
});
