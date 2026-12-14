(() => {
	const field = document.querySelector('[data-luxe-media]');
	if (!field || typeof window.wp?.media !== 'function') return;

	const input = field.querySelector('input');
	const preview = field.querySelector('[data-luxe-preview]');
	const image = preview.querySelector('img');
	const select = field.querySelector('[data-luxe-select]');
	const remove = field.querySelector('[data-luxe-remove]');

	select.hidden = false;
	remove.hidden = !Number(input.value);

	select.addEventListener('click', () => {
		const frame = window.wp.media({
			title: select.dataset.title,
			button: { text: select.dataset.confirm },
			library: { type: 'image' },
			multiple: false,
		});
		frame.on('select', () => {
			const attachment = frame.state().get('selection').first().toJSON();
			input.value = attachment.id;
			image.src = attachment.sizes?.thumbnail?.url || attachment.url;
			preview.hidden = false;
			remove.hidden = false;
		});
		frame.open();
	});

	remove.addEventListener('click', () => {
		input.value = 0;
		image.removeAttribute('src');
		preview.hidden = true;
		remove.hidden = true;
		select.focus();
	});
})();
