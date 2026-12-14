const RESET_AFTER = 2000;

/**
 * Copies text and shows the outcome in the button for a moment. The labels come
 * from `data-copied` and `data-failed`, so that PHP can translate them.
 *
 * @param {HTMLButtonElement} button Button that was pressed.
 * @param {string}            text   Text to copy.
 * @returns {Promise<void>}
 */
export async function copyWithFeedback(button, text) {
	button.dataset.label ??= button.textContent;

	let outcome = button.dataset.copied;

	try {
		await window.navigator.clipboard.writeText(text);
	} catch {
		outcome = button.dataset.failed;
	}

	button.textContent = outcome;
	window.clearTimeout(Number(button.dataset.timer));
	button.dataset.timer = window.setTimeout(() => {
		button.textContent = button.dataset.label;
	}, RESET_AFTER);
}
