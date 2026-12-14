// render.php applies the same limits; keep both in sync.
export const MIN_PER_PAGE = 1;
export const MAX_PER_PAGE = 12;

/**
 * Keeps a post count within the range the block supports.
 *
 * @param {number} perPage Requested number of posts.
 * @returns {number} The count, limited to MIN_PER_PAGE..MAX_PER_PAGE.
 */
export function clampPerPage(perPage) {
	return Math.min(MAX_PER_PAGE, Math.max(MIN_PER_PAGE, perPage));
}

/**
 * Options of a term select. A selected term that is not in the list (deleted, or
 * past the query limit) gets its own entry, so it does not look like "all".
 *
 * @param {Array<{id: number, name: string}>|null|undefined} terms        Loaded terms.
 * @param {number}                                           selectedId   Stored term ID, 0 for all.
 * @param {string}                                           allLabel     Label of the "all" entry.
 * @param {(id: number) => string}                           missingLabel Label of an unknown term.
 * @returns {Array<{value: number, label: string}>} The options.
 */
export function getTermOptions(terms, selectedId, allLabel, missingLabel) {
	const options = [
		{ value: 0, label: allLabel },
		...(terms ?? []).map(({ id, name }) => ({ value: id, label: name })),
	];

	if (selectedId && !options.some(({ value }) => value === selectedId)) {
		options.push({ value: selectedId, label: missingLabel(selectedId) });
	}

	return options;
}
