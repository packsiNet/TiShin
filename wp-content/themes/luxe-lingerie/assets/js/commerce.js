(() => {
	const config = document.querySelector('#luxe-shop-config');
	if (!config) return;

	const productURL = new URL(config.dataset.products, location.href);
	const messages = config.dataset;
	const storeKey = 'luxe-commerce:' + productURL.href;
	const openers = new WeakMap();
	let ownedSaved = [];
	const request = async (url, options) => {
		const response = await fetch(url, { credentials: 'same-origin', ...options });
		if (!response.ok) throw new Error('Request failed');
		return response;
	};

	function read(key) {
		if (key === ':saved' && messages.wishlist) return ownedSaved;
		try {
			const ids = JSON.parse(localStorage.getItem(storeKey + key) || '[]');
			return Array.isArray(ids) ? ids.filter(Number.isSafeInteger).slice(0, 12) : [];
		} catch { return []; }
	}

	function write(key, ids) {
		try { localStorage.setItem(storeKey + key, JSON.stringify(ids.slice(0, 12))); } catch {}
	}

	async function saveItem(id, saved) {
		const ids = read(':saved').filter(item => item !== id);
		if (messages.wishlist) {
			const response = await request(messages.wishlist, {
				method: 'POST', headers: { 'X-WP-Nonce': messages.wishlistNonce, 'Content-Type': 'application/json' },
				body: JSON.stringify({id, saved}),
			});
			ownedSaved = await response.json();
		} else write(':saved', saved ? [id, ...ids] : ids);
		updateSaved();
	}

	function endpoint(path, params) {
		const url = new URL(productURL);
		if (path) {
			if (url.searchParams.has('rest_route')) url.searchParams.set('rest_route', url.searchParams.get('rest_route') + path);
			else url.pathname = url.pathname.replace(/\/$/, '') + path;
		}
		for (const [key, value] of Object.entries(params || {})) url.searchParams.set(key, value);
		return url;
	}

	function card(item) {
		const link = document.createElement('a');
		link.href = item.url;
		link.className = 'luxe-mini-card';
		if (item.image) {
			const image = document.createElement('img');
			image.src = item.image;
			image.alt = '';
			image.loading = 'lazy';
			link.append(image);
		}
		const text = document.createElement('span');
		const title = document.createElement('strong');
		title.textContent = item.title;
		const price = document.createElement('small');
		price.textContent = item.price;
		text.append(title, price);
		link.append(text);
		return link;
	}

	function updateSaved() {
		const ids = read(':saved');
		for (const button of document.querySelectorAll('[data-luxe-save]')) {
			button.hidden = false;
			button.setAttribute('aria-pressed', String(ids.includes(Number(button.dataset.luxeSave))));
		}
	}

	function show(dialog, opener) {
		openers.set(dialog, opener);
		dialog.showModal();
		return dialog.querySelector('[data-shop-body]');
	}

	function busy(dialog, value) {
		dialog.querySelector('[data-shop-body]').setAttribute('aria-busy', String(value));
		if (value) dialog.querySelector('[data-shop-status]').textContent = messages.loading;
	}

	let choiceGroup = 0;
	function showVariationChoices(form) {
		const $ = window.jQuery;
		if (!$?.fn.wc_variation_form || form.hasAttribute('data-luxe-variation-choices')) return;

		const groups = [];
		const swatches = JSON.parse(form.querySelector('[data-luxe-swatches]')?.dataset.luxeSwatches || '{}');
		for (const select of form.querySelectorAll('.variations select')) {
			const heading = select.closest('tr')?.querySelector('.label');
			const options = $(select).data('attribute_options') || Array.from(select.options);
			const values = options.filter(option => option.value);
			if (!heading || !values.length) continue;

			const group = document.createElement('fieldset');
			group.className = 'luxe-variation-choice';
			group.dataset.luxeAttribute = select.name;
			const legend = document.createElement('legend');
			legend.textContent = heading.textContent.trim();
			const choices = document.createElement('div');
			choices.className = 'luxe-variation-choice__options';
			const name = 'luxe_choice_' + ++choiceGroup;

			const radios = values.map(option => {
				const label = document.createElement('label');
				const radio = document.createElement('input');
				radio.type = 'radio';
				radio.className = 'screen-reader-text';
				radio.name = name;
				radio.value = option.value;

				const tile = document.createElement('span');
				tile.className = 'luxe-variation-choice__tile';
				const hex = swatches[select.name]?.[option.value];
				if (hex) {
					const dot = document.createElement('span');
					dot.className = 'luxe-color-dot';
					dot.setAttribute('aria-hidden', 'true');
					dot.style.setProperty('--swatch', hex);
					tile.append(dot);
				}
				tile.append(option.text.trim());
				label.append(radio, tile);
				choices.append(label);
				return radio;
			});

			group.addEventListener('change', event => {
				$(select).val(event.target.value).trigger('change');
			});
			group.append(legend, choices);
			select.before(group);
			select.hidden = true;
			heading.hidden = true;
			groups.push({select, radios});
		}

		if (!groups.length) return;
		form.setAttribute('data-luxe-variation-choices', '');
		function syncChoices() {
			for (const {select, radios} of groups) {
				const available = new Set(Array.from(select.options, option => option.disabled ? null : option.value));
				for (const radio of radios) {
					radio.disabled = select.disabled || !available.has(radio.value);
					radio.checked = radio.value === select.value;
				}
			}
		}
		$(form).on('woocommerce_update_variation_values woocommerce_variation_has_changed wc_variation_form', syncChoices);
		$(form).on('reset_focus', () => {
			groups[0].radios.find(radio => !radio.disabled)?.focus();
		});
		syncChoices();
	}

	for (const form of document.querySelectorAll('.luxe-store--product .variations_form')) {
		showVariationChoices(form);
	}

	for (const dialog of document.querySelectorAll('.luxe-shop-dialog')) {
		dialog.addEventListener('click', event => {
			if (event.target === dialog) dialog.close();
		});
		dialog.addEventListener('close', () => openers.get(dialog)?.focus({preventScroll: true}));
	}

	updateSaved();
	if (messages.wishlist) {
		request(messages.wishlist, {headers: {'X-WP-Nonce': messages.wishlistNonce}}).then(response => response.json()).then(ids => {
			ownedSaved = ids;
			updateSaved();
		}).catch(() => {});
	}
	for (const button of document.querySelectorAll('[data-luxe-quick], [data-luxe-saved-open]')) button.hidden = false;
	const quick = document.querySelector('#luxe-quick-dialog');
	const saved = document.querySelector('#luxe-saved-dialog');
	const drawer = document.querySelector('#luxe-cart-dialog');

	async function quickView(opener) {
		const body = show(quick, opener);
		body.textContent = messages.loading;
		busy(quick, true);
		try {
			const item = await (await request(endpoint('/' + opener.dataset.luxeQuick))).json();
			const intro = card(item);
			const copy = document.createElement('p');
			copy.textContent = item.description;
			const holder = document.createElement('div');
			// This same-origin response contains HTML from the native WooCommerce purchase template.
			holder.innerHTML = item.form;
			body.replaceChildren(intro, copy, holder);
			if (window.jQuery?.fn.wc_variation_form) {
				for (const form of holder.querySelectorAll('.variations_form')) {
					showVariationChoices(form);
					window.jQuery(form).wc_variation_form();
				}
			}
		} catch {
			body.textContent = messages.error;
		} finally {
			busy(quick, false);
		}
	}

	async function savedView(opener) {
		const body = show(saved, opener);
		const ids = read(':saved');
		body.textContent = ids.length ? messages.loading : messages.empty;
		if (!ids.length) return;
		busy(saved, true);
		try {
			const items = await (await request(endpoint('', { ids: ids.join(',') }))).json();
			if (!items.length) {
				body.textContent = messages.empty;
				return;
			}
			const label = opener.getAttribute('data-remove-label');
			body.replaceChildren(...items.map(item => {
				const row = document.createElement('div');
				row.className = 'luxe-saved-row';
				const remove = document.createElement('button');
				remove.type = 'button';
				remove.className = 'luxe-text-button';
				remove.textContent = label;
				remove.addEventListener('click', async () => {
					try { await saveItem(item.id, false); } catch { saved.querySelector('[data-shop-status]').textContent = messages.error; return; }
					row.remove();
					updateSaved();
					if (!body.children.length) body.textContent = messages.empty;
					saved.querySelector('header button').focus();
				});
				row.append(card(item), remove);
				return row;
			}));
		} catch {
			body.textContent = messages.error;
		} finally { busy(saved, false); }
	}

	let drawerVersion = 0;
	let updatingCart = false;
	async function refreshCart(notice) {
		const attempt = ++drawerVersion;
		const body = drawer.querySelector('[data-shop-body]');
		busy(drawer, true);
		try {
			const result = await (await request(config.dataset.cart, {cache: 'no-store'})).json();
			if (!result.success || typeof result.data !== 'string') throw new Error('No cart');
			if (attempt !== drawerVersion) return;
			body.innerHTML = result.data;
			drawer.querySelector('[data-shop-status]').textContent = '';
			if (notice?.textContent.trim()) {
				body.prepend(notice);
				drawer.querySelector('[data-shop-status]').textContent = notice.textContent.trim();
			}
		} catch {
			if (attempt === drawerVersion) body.textContent = messages.error;
		} finally {
			if (attempt === drawerVersion) busy(drawer, false);
		}
	}

	async function mutateCart(url, options) {
		if (updatingCart) return;
		updatingCart = true;
		busy(drawer, true);
		try {
			const response = await request(url, options);
			const markup = new DOMParser().parseFromString(await response.text(), 'text/html');
			await refreshCart(markup.querySelector('.luxe-main .woocommerce-notices-wrapper'));
		} catch {
			drawer.querySelector('[data-shop-status]').textContent = messages.error;
		} finally {
			updatingCart = false;
			busy(drawer, false);
			drawer.querySelector('header button').focus();
		}
	}

	document.addEventListener('click', event => {
		const button = event.target.closest('[data-luxe-quick], [data-luxe-save], [data-luxe-saved-open], [data-luxe-cart-open], [data-drawer-remove], .luxe-cart-drawer .woocommerce-remove-coupon, .luxe-cart-drawer .shipping-calculator-button');
		if (!button || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
		if (button.hasAttribute('data-luxe-save')) {
			const id = Number(button.dataset.luxeSave);
			button.disabled = true;
			saveItem(id, !read(':saved').includes(id)).catch(() => { button.title = messages.error; }).finally(() => { button.disabled = false; });
			return;
		}
		if (typeof drawer.showModal !== 'function') return;
		event.preventDefault();
		if (button.hasAttribute('data-luxe-quick')) quickView(button);
		else if (button.hasAttribute('data-luxe-saved-open')) savedView(button);
		else if (button.hasAttribute('data-luxe-cart-open')) {
			show(drawer, button).textContent = messages.loading;
			refreshCart();
		} else if (button.matches('[data-drawer-remove], .woocommerce-remove-coupon')) mutateCart(button.href);
		else {
			const form = button.closest('form');
			const fields = form?.querySelector('.shipping-calculator-form');
			if (fields) fields.style.display = fields.style.display === 'none' ? 'block' : 'none';
		}
	});

	drawer.addEventListener('submit', event => {
		const form = event.target;
		if (!form.closest('[data-shop-body]') || form.method !== 'post') return;
		event.preventDefault();
		event.stopPropagation();
		mutateCart(form.action, { method:'POST', body:new FormData(form, event.submitter || undefined) });
	});
	drawer.addEventListener('change', event => {
		const section = event.target.closest('[data-drawer-ship-url]');
		if (!section || !event.target.matches('input.shipping_method')) return;
		event.stopPropagation();
		const data = new FormData();
		data.append('security', section.dataset.drawerShipNonce);
		for (const method of section.querySelectorAll('input.shipping_method:checked, input.shipping_method[type=hidden]')) {
			data.append(method.name, method.value);
		}
		mutateCart(section.dataset.drawerShipUrl, {method:'POST',body:data});
	});
	if (window.jQuery) {
		window.jQuery(document.body).on('added_to_cart removed_from_cart', () => { if (drawer.open) refreshCart(); });
		window.jQuery(document.body).on('checkout_error', () => {
			const summary = document.querySelector('form.checkout .woocommerce-error');
			if (summary) {
				summary.tabIndex = -1;
				summary.focus({preventScroll: true});
			}
		});
	}

	for (const form of document.querySelectorAll('.luxe-search')) {
		const input = form.querySelector('input[type="search"]');
		const results = document.createElement('div');
		results.className = 'luxe-search-results';
		results.hidden = true;
		results.setAttribute('aria-live', 'polite');
		form.append(results);
		let pending;
		let timer;
		input.addEventListener('input', () => {
			clearTimeout(timer);
			pending?.abort();
			const q = input.value.trim();
			if (q.length < 2) {
				results.hidden = true;
				return;
			}
			timer = setTimeout(async () => {
				pending = new AbortController();
				results.hidden = false;
				results.textContent = messages.loading;
				try {
					const items = await (await request(endpoint('', { q }), { signal:pending.signal })).json();
					if (input.value.trim() !== q) return;
					if (items.length) results.replaceChildren(...items.map(card));
					else results.textContent = messages.empty;
				} catch (error) {
					if (error.name !== 'AbortError') results.textContent = messages.error;
				}
			}, 180);
		});
	}

	for (const guide of document.querySelectorAll('[data-luxe-size]')) {
		guide.querySelector('[data-size-control]').hidden = false;
		guide.querySelector('[data-size-submit]').addEventListener('click', () => {
			const value = guide.querySelector('[data-size-input]').value.trim()
				.replace(/[۰-۹٠-٩]/g, digit => String(digit.charCodeAt(0) % 16)).replace('٫', '.');
			const output = guide.querySelector('[data-size-result]');
			if (!/^\d+(?:\.\d+)?$/.test(value) || Number(value) <= 0 || Number(value) > 300) {
				output.textContent = output.dataset.invalid;
				return;
			}
			const size = Number(value);
			const matches = Array.from(guide.querySelectorAll('[data-from]'))
				.filter(row => size >= Number(row.dataset.from) && size <= Number(row.dataset.to))
				.map(row => row.querySelector('[data-size]').textContent);
			output.textContent = matches.length ? matches.join('، ') : output.dataset.none;
		});
	}

	const recent = document.querySelector('[data-luxe-recent]');
	if (recent) {
		const current = Number(recent.dataset.luxeRecent);
		const prior = read(':recent').filter(id => id !== current);
		write(':recent', [current, ...prior]);
		if (prior.length) {
			request(endpoint('', { ids:prior.slice(0, 4).join(',') })).then(response => response.json()).then(items => {
				if (items.length) {
					recent.querySelector('[data-luxe-items]').replaceChildren(...items.map(card));
					recent.hidden = false;
				}
			}).catch(() => {});
		}
	}
})();
