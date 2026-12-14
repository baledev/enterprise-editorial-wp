/**
 * How far the page has been scrolled, from 0 to 1.
 *
 * @param {number} scrolled Distance scrolled.
 * @param {number} height   Height of the document.
 * @param {number} viewport Height of the viewport.
 * @returns {number} The fraction. 0 when the page cannot scroll.
 */
export function readingProgress(scrolled, height, viewport) {
	const scrollable = height - viewport;

	return scrollable > 0 ? Math.min(1, Math.max(0, scrolled / scrollable)) : 0;
}
