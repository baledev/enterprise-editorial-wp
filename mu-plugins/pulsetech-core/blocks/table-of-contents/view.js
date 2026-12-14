import { currentSection } from './utils';

// Pixels below the top of the viewport at which a section counts as current.
const READING_LINE = 120;

const links = [...document.querySelectorAll('.pt-toc:not(.pt-toc--collapsible) a')];
const headings = links.map((link) =>
	document.getElementById(decodeURIComponent(link.hash.slice(1))),
);

if (links.length && headings.every(Boolean)) {
	const update = () => {
		const tops = headings.map((heading) => heading.getBoundingClientRect().top);
		const current = currentSection(tops, READING_LINE);

		links.forEach((link, index) => {
			if (index === current) {
				link.setAttribute('aria-current', 'true');
			} else {
				link.removeAttribute('aria-current');
			}
		});
	};

	window.addEventListener('scroll', update, { passive: true });
	update();
}

// The collapsed list would otherwise stay open over the section it leads to.
document.querySelectorAll('.pt-toc__details').forEach((details) => {
	details.addEventListener('click', ({ target }) => {
		if (target.closest('a')) {
			details.open = false;
		}
	});
});
