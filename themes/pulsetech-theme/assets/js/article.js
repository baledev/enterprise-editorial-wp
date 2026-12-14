/**
 * Article pages: the reading progress bar and the "Copy link" button of the
 * byline.
 */
import { copyWithFeedback } from './utils/copy';
import { readingProgress } from './utils/progress';

const bar = document.createElement('div');
bar.className = 'pulsetech-progress';
bar.setAttribute('aria-hidden', 'true');
document.body.append(bar);

const update = () => {
	const progress = readingProgress(
		window.scrollY,
		document.documentElement.scrollHeight,
		window.innerHeight,
	);

	bar.style.transform = `scaleX(${progress})`;
};

window.addEventListener('scroll', update, { passive: true });
window.addEventListener('resize', update);
update();

// Without the clipboard (an insecure origin) the button stays hidden.
if (window.navigator.clipboard) {
	document.querySelectorAll('.pulsetech-copy-link').forEach((button) => {
		button.hidden = false;
		button.addEventListener('click', () => {
			const { origin, pathname, search } = window.location;

			copyWithFeedback(button, `${origin}${pathname}${search}`);
		});
	});
}
