/**
 * Drawer and search form of the header. Each button names its panel in
 * `aria-controls`; `aria-expanded` and the `is-open` class change together.
 */
(() => {
	const header = document.querySelector('.pulsetech-header');

	if (!header) {
		return;
	}

	const buttons = [...header.querySelectorAll('button[aria-controls]')];
	const panelOf = (button) => document.getElementById(button.getAttribute('aria-controls'));
	const isOpen = (button) => button.getAttribute('aria-expanded') === 'true';

	const setOpen = (button, open) => {
		button.setAttribute('aria-expanded', String(open));
		panelOf(button).classList.toggle('is-open', open);
	};

	buttons.forEach((button) => {
		button.addEventListener('click', () => {
			const open = !isOpen(button);

			buttons.forEach((other) => setOpen(other, other === button && open));

			if (open) {
				panelOf(button).querySelector('input, a')?.focus();
			}
		});
	});

	header.addEventListener('keydown', ({ key }) => {
		const button = key === 'Escape' && buttons.find(isOpen);

		if (button) {
			setOpen(button, false);
			button.focus();
		}
	});

	// The drawer does not exist on wide screens. Same width as in header.css.
	const burger = header.querySelector('.pulsetech-header__burger');

	window.matchMedia('(min-width: 1025px)').addEventListener('change', ({ matches }) => {
		if (matches && burger) {
			setOpen(burger, false);
		}
	});
})();
