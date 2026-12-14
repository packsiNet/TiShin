(() => {
	if (typeof window.wp?.media !== 'function') return;
	for (const field of document.querySelectorAll('[data-luxe-campaign-media]')) {
		const button = field.querySelector('[data-select-media]');
		const input = field.querySelector('input');
		const name = field.querySelector('[data-media-name]');
		const preview = field.querySelector('[data-media-preview]');
		const image = preview.querySelector('img');
		const clear = field.querySelector('[data-clear-media]');
		const label = field.closest('tr').querySelector('label');
		input.hidden = true;
		button.id = input.id + '-choose';
		label.htmlFor = button.id;
		button.hidden = false;
		clear.hidden = !Number(input.value);
		clear.addEventListener('click', () => {
			input.value = '0';
			preview.hidden = true;
			image.removeAttribute('src');
			name.textContent = '';
			clear.hidden = true;
			button.focus();
		});
		button.addEventListener('click', () => {
			const picker = window.wp.media({
				title: button.textContent.trim(),
				library: { type: field.dataset.luxeCampaignMedia },
				multiple: false,
			});
			picker.on('select', () => {
				const selected = picker.state().get('selection').first();
				if (!selected) return;
				const media = selected.toJSON();
				input.value = media.id;
				image.src = media.sizes?.medium?.url || media.url;
				preview.hidden = false;
				clear.hidden = false;
				name.textContent = media.title || media.filename;
			});
			picker.open();
		});
	}
})();
