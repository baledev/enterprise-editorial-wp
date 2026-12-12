// render.php applies the same limits; keep both in sync.
export const MIN_PER_PAGE = 1;
export const MAX_PER_PAGE = 12;

/**
 * Keeps a post count within the range the block supports.
 *
 * @param {number} perPage Requested number of posts.
 * @return {number} The count, limited to MIN_PER_PAGE..MAX_PER_PAGE.
 */
export function clampPerPage( perPage ) {
	return Math.min( MAX_PER_PAGE, Math.max( MIN_PER_PAGE, perPage ) );
}
