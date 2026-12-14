(($) => {
	const form = document.querySelector('form.checkout');
	if (!form) return;

	for (const type of ['billing', 'shipping']) {
		const prefix = type + '_';
		const field = name => form.elements.namedItem(prefix + name);
		const location = field('luxe_location');
		if (!location) continue;

		const syncLocation = () => {
			const [state = '', city = ''] = location.value.split('|');
			field('state').value = state;
			field('city').value = city;
		};
		const refresh = () => $(document.body).trigger('update_checkout');

		if ($.fn.selectWoo) {
			$(location).selectWoo({
				width: '100%',
				dir: 'rtl',
				label: location.labels?.[0]?.textContent.trim(),
				required: true,
				language: {
					noResults: () => window.wc_country_select_params?.i18n_no_matches || 'شهری پیدا نشد',
				},
			});
		}
		syncLocation();
		const picker = form.querySelector('[data-luxe-address-picker="' + type + '"]');
		const clearSelection = () => {
			const checked = picker?.querySelector('input[data-address]:checked');
			if (checked) checked.checked = false;
		};
		$(location).on('change', () => {
			clearSelection();
			syncLocation();
			refresh();
		});

		if (!picker) continue;
		picker.addEventListener('change', event => {
			const selected = event.target;
			if (selected.type !== 'radio') return;

			if (selected.dataset.address) {
				const address = JSON.parse(selected.dataset.address);
				for (const [key, value] of Object.entries(address)) {
					const input = field(key);
					if (!input || (key === 'phone' && !value)) continue;
					input.value = value;
				}
			} else {
				for (const key of ['address_1', 'address_2', 'postcode', 'luxe_location', 'luxe_building']) {
					const input = field(key);
					if (input) input.value = '';
				}
				(location.nextElementSibling?.querySelector('[role=combobox]') || location).focus();
			}
			$(location).trigger('change.select2');
			syncLocation();
			refresh();
		});

		form.addEventListener('input', event => {
			if (event.target.name?.startsWith(prefix) && event.target.name !== prefix + 'email') clearSelection();
		});
		picker.hidden = false;
	}
})(window.jQuery);
