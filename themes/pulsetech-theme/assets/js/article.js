/**
 * Article pages: the reading progress bar and the Share and "Copy link" buttons
 * of the byline.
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

// Without the clipboard (an insecure origin) the button stays hidden. It copies
// the core shortlink, which redirects to the permalink.
if (window.navigator.clipboard) {
	document.querySelectorAll('.pulsetech-copy-link').forEach((button) => {
		button.hidden = false;
		button.addEventListener('click', () => {
			const { origin, pathname, search } = window.location;

			copyWithFeedback(button, button.dataset.url || `${origin}${pathname}${search}`);
		});
	});
}

// The links stay as the fallback where the browser cannot share.
if (window.navigator.share) {
	document.querySelectorAll('.pulsetech-share__native').forEach((button) => {
		button.hidden = false;
		button.addEventListener('click', () => {
			// A dismissed share sheet rejects; that is not an error.
			window.navigator
				.share({ title: button.dataset.title, url: button.dataset.url })
				.catch(() => {});
		});
	});
}
