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

// An author without an avatar answers 404, so the picture stays hidden and the
// initials under it show. The picture appears only once it has loaded.
document.querySelectorAll('.pulsetech-avatar__image').forEach((image) => {
	const show = () => image.classList.add('is-loaded');

	if (image.complete && image.naturalWidth > 0) {
		show();
	} else {
		image.addEventListener('load', show, { once: true });
	}
});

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

// Browsers without the declarative `command` attribute open and close the
// dialog from script. A click on the backdrop closes it in every browser.
const dialog = document.getElementById('pulsetech-share-dialog');

if (dialog) {
	if (!('command' in window.HTMLButtonElement.prototype)) {
		document.querySelectorAll('[commandfor="pulsetech-share-dialog"]').forEach((button) => {
			button.addEventListener('click', () => {
				if (button.getAttribute('command') === 'close') {
					dialog.close();
				} else {
					dialog.showModal();
				}
			});
		});
	}

	// The padding belongs to the dialog, so test the pointer against its box.
	dialog.addEventListener('click', ({ clientX, clientY }) => {
		const box = dialog.getBoundingClientRect();
		const inside =
			clientX >= box.left &&
			clientX <= box.right &&
			clientY >= box.top &&
			clientY <= box.bottom;

		if (!inside) {
			dialog.close();
		}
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
