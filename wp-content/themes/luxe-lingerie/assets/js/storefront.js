(() => {
	const disclosures = Array.from(document.querySelectorAll('[data-luxe-header-disclosure]'));
	for (const disclosure of disclosures) {
		disclosure.addEventListener('toggle', () => {
			if (!disclosure.open) return;
			for (const other of disclosures) {
				if (other !== disclosure) other.open = false;
			}
		});
		disclosure.addEventListener('keydown', (event) => {
			if (event.key !== 'Escape' || !disclosure.open) return;
			event.preventDefault();
			disclosure.open = false;
			disclosure.querySelector('summary')?.focus();
		});
	}

	const targets = document.querySelectorAll('[data-luxe-motion="enter"]');
	if (!targets.length || !window.IntersectionObserver || !window.Element.prototype.animate) return;

	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	if (reducedMotion.matches) return;

	const active = new Set();
	const observer = new IntersectionObserver((entries) => {
		for (const { isIntersecting, target } of entries) {
			if (!isIntersecting || reducedMotion.matches) continue;
			observer.unobserve(target);
			const styles = window.getComputedStyle(target);
			const duration = Number.parseFloat(styles.getPropertyValue('--luxe-motion-enter'));
			if (!duration) continue;
			const animation = target.animate(
				[{ opacity: 0.74, transform: 'translateY(0.45rem)' }, { opacity: 1, transform: 'none' }],
				{ duration, easing: styles.getPropertyValue('--luxe-ease').trim() }
			);
			active.add(animation);
			const clear = () => active.delete(animation);
			animation.addEventListener('finish', clear, { once: true });
			animation.addEventListener('cancel', clear, { once: true });
		}
	});
	for (const target of targets) observer.observe(target);

	reducedMotion.addEventListener('change', ({ matches }) => {
		if (!matches) return;
		observer.disconnect();
		for (const animation of active) animation.cancel();
	});
})();
