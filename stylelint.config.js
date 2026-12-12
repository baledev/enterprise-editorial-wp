/**
 * Stylelint rules of 10up. Block styles are SCSS until they are converted to CSS.
 */
module.exports = {
	extends: ['@10up/stylelint-config'],
	overrides: [{ files: ['**/*.scss'], extends: ['@10up/stylelint-config/scss'] }],
};
