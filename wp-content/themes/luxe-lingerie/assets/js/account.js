(() => {
	if (!navigator.clipboard?.writeText) return;

	for (const button of document.querySelectorAll('[data-luxe-copy-coupon]')) {
		button.hidden = false;
		button.addEventListener('click', async () => {
			const coupon = button.closest('.luxe-account-coupon');
			const code = coupon.querySelector('code');
			const status = coupon.querySelector('[role="status"]');
			try {
				await navigator.clipboard.writeText(code.textContent);
				status.textContent = button.dataset.copied;
			} catch {
				status.textContent = button.dataset.copyFailed;
			}
		});
	}
})();
