/**
 * Adds a header with a Copy button to every code block. Loaded only on pages
 * that render `core/code`.
 */
import { copyWithFeedback } from './utils/copy';

if (window.navigator.clipboard) {
	document.querySelectorAll('pre.wp-block-code').forEach((block) => {
		const code = block.querySelector('code');

		if (!code) {
			return;
		}

		const wrapper = document.createElement('div');
		const header = document.createElement('div');
		const button = document.createElement('button');

		wrapper.className = 'pulsetech-code';
		header.className = 'pulsetech-code__header';
		button.type = 'button';
		button.className = 'pulsetech-code__copy';
		button.textContent = block.dataset.copy;
		button.dataset.copied = block.dataset.copied;
		button.dataset.failed = block.dataset.failed;
		button.setAttribute('aria-live', 'polite');
		// innerText keeps the line breaks that the editor saves as <br>.
		button.addEventListener('click', () => copyWithFeedback(button, code.innerText));

		block.before(wrapper);
		header.append(button);
		wrapper.append(header, block);
	});
}
