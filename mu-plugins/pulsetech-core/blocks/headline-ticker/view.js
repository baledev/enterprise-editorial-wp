// The server renders a still list; this turns on the movement and its pause button.
document.querySelectorAll('.wp-block-pulsetech-headline-ticker').forEach((ticker) => {
	const view = ticker.querySelector('.pt-ticker__view');
	const toggle = ticker.querySelector('.pt-ticker__toggle');
	const pauseLabel = toggle.getAttribute('aria-label');

	ticker.classList.add('is-animated');
	toggle.hidden = false;

	toggle.addEventListener('click', () => {
		const paused = ticker.classList.toggle('is-paused');

		toggle.setAttribute('aria-label', paused ? toggle.dataset.playLabel : pauseLabel);
	});

	// Browsers leave a partly visible link where it is when it receives focus.
	view.addEventListener('focusin', ({ target }) => {
		if (target.matches(':focus-visible')) {
			target.scrollIntoView({ block: 'nearest', inline: 'nearest' });
		}
	});

	// The loop starts at zero, so the scroll position of the still list is dropped.
	view.addEventListener('focusout', ({ relatedTarget }) => {
		if (!view.contains(relatedTarget)) {
			view.scrollLeft = 0;
		}
	});
});
