/**
 * Light and dark mode. Printed inline in <head> (see functions.php).
 *
 * The choice is applied here, in the browser, so that every anonymous visitor
 * gets the same cached page (ADR-015).
 */
(() => {
	const STORAGE_KEY = 'pulsetech-color-scheme';
	const SELECTOR = '.pulsetech-color-scheme-toggle';
	const root = document.documentElement;
	const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

	try {
		const stored = window.localStorage.getItem(STORAGE_KEY);

		if (stored === 'dark' || stored === 'light') {
			root.dataset.theme = stored;
		}
	} catch {
		// Storage is blocked: follow the system preference.
	}

	const isDark = () => (root.dataset.theme ? root.dataset.theme === 'dark' : prefersDark.matches);

	const syncButtons = () => {
		document.querySelectorAll(SELECTOR).forEach((button) => {
			button.hidden = false;
			button.setAttribute('aria-pressed', String(isDark()));
		});
	};

	document.addEventListener('click', ({ target }) => {
		if (!target.closest?.(SELECTOR)) {
			return;
		}

		root.dataset.theme = isDark() ? 'light' : 'dark';
		syncButtons();

		try {
			window.localStorage.setItem(STORAGE_KEY, root.dataset.theme);
		} catch {
			// Storage is blocked: the choice lasts for this page only.
		}
	});

	prefersDark.addEventListener('change', syncButtons);
	document.addEventListener('DOMContentLoaded', syncButtons);
})();
