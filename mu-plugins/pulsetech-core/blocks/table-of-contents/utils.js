/**
 * Index of the section being read: the last one whose heading has passed the
 * reading line. Before the first heading it is the first section.
 *
 * @param {number[]} tops   Distance of each heading from the top of the viewport.
 * @param {number}   offset Position of the reading line.
 * @returns {number} Index into `tops`.
 */
export function currentSection(tops, offset) {
	return Math.max(0, tops.filter((top) => top <= offset).length - 1);
}
