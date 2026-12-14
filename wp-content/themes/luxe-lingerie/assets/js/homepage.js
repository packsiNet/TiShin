(() => {
	const root = document.querySelector('.luxe-home');
	if (!root) return;
	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
	const interval = 6000;

	function setupSlider(slider) {
		const slides = [...slider.querySelectorAll('[data-cinema-slide]')];
		const links = [...slider.querySelectorAll('[data-cinema-index]')];
		const toggle = slider.querySelector('[data-rotation]');
		if (!toggle || slides.length < 2) return;
		const status = slider.querySelector('[data-cinema-status]');
		let active = Math.max(0, slides.findIndex(slide => '#' + slide.id === location.hash));
		let paused = reduced.matches;
		let visible = !window.IntersectionObserver;
		let hovered = false;
		let timer;

		function schedule() {
			clearTimeout(timer);
			toggle.setAttribute('aria-label', paused ? toggle.dataset.resume : toggle.dataset.pause);
			toggle.dataset.paused = String(paused);
			const running = visible && !paused && !document.hidden && !hovered;
			slider.classList.toggle('is-rotating', running);
			if (running) timer = setTimeout(() => show(active + 1), interval);
		}

		function show(index, manual = false) {
			active = (index + slides.length) % slides.length;
			slides.forEach((slide, i) => {
				slide.hidden = i !== active;
				slide.inert = i !== active;
				if (i === active) links[i].setAttribute('aria-current', 'true');
				else links[i].removeAttribute('aria-current');
			});
			if (manual) status.textContent = slides[active].querySelector('h2').textContent;
			schedule();
		}

		slider.classList.add('is-enhanced');
		slider.style.setProperty('--banner-duration', interval + 'ms');
		toggle.hidden = false;
		show(active);
		links.forEach((link, i) => {
			link.addEventListener('click', event => {
				if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
				event.preventDefault();
				show(i, true);
			});
			link.addEventListener('keydown', event => {
				const forward = getComputedStyle(slider).direction === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
				const destinations = {Home: 0, End: slides.length - 1, ArrowRight: active - 1, ArrowLeft: active - 1};
				destinations[forward] = active + 1;
				if (!Object.hasOwn(destinations, event.key)) return;
				event.preventDefault();
				show(destinations[event.key], true);
				links[active].focus();
			});
		});
		slider.addEventListener('focusin', event => {
			if (event.target !== toggle && event.target.matches(':focus-visible')) {
				paused = true;
				schedule();
			}
		});
		toggle.addEventListener('click', () => {
			paused = !paused;
			hovered = false;
			schedule();
		});
		for (const actions of slider.querySelectorAll('.luxe-cinema__actions')) {
			actions.addEventListener('pointerenter', event => {
				if (event.pointerType === 'mouse') {
					hovered = true;
					schedule();
				}
			});
			actions.addEventListener('pointerleave', () => {
				hovered = false;
				schedule();
			});
		}
		let touch;
		slider.addEventListener('touchstart', event => { touch = event.touches.length === 1 ? event.touches[0] : null; }, {passive: true});
		slider.addEventListener('touchcancel', () => { touch = null; });
		slider.addEventListener('touchend', event => {
			if (!touch) return;
			const dx = event.changedTouches[0].clientX - touch.clientX;
			const dy = event.changedTouches[0].clientY - touch.clientY;
			touch = null;
			if (Math.abs(dx) < 50 || Math.abs(dx) < Math.abs(dy) * 1.5) return;
			const direction = getComputedStyle(slider).direction === 'rtl' ? 1 : -1;
			show(active + direction * Math.sign(dx), true);
		}, {passive: true});
		if (window.IntersectionObserver) {
			new IntersectionObserver(([entry]) => {
				visible = entry.isIntersecting; schedule();
			}).observe(slider);
		}
		document.addEventListener('visibilitychange', schedule);
		reduced.addEventListener('change', () => { paused = reduced.matches; schedule(); });
	}
	root.querySelectorAll('[data-luxe-cinema]').forEach(setupSlider);

	const {gsap, ScrollTrigger} = window;
	if (!gsap || !ScrollTrigger) return;
	gsap.registerPlugin(ScrollTrigger);
	const motion = gsap.matchMedia();
	motion.add('(prefers-reduced-motion: no-preference)', () => {
		for (const group of root.querySelectorAll('[data-home-stagger], [data-home-reveal]')) {
			const items = group.hasAttribute('data-home-stagger') ? group.children : group;
			gsap.fromTo(items, { opacity: 0.72, y: 14 }, {
				opacity: 1, y: 0, duration: 0.65, stagger: 0.075, ease: 'power2.out', clearProps: 'opacity,transform',
				scrollTrigger: { trigger: group, start: 'top 94%', once: true },
			});
		}
	}, root);
})();
