/**
 * Inline style for the background image, shared by edit and save.
 *
 * The URL is quoted so that spaces and parentheses do not end the url() token.
 * Characters that could end the quoted string are percent-encoded.
 *
 * @param {string|undefined} url Image URL.
 * @return {Object|undefined} Style object, or undefined without an image.
 */
export default function backgroundStyle( url ) {
	if ( ! url ) {
		return undefined;
	}

	const safeUrl = url.replace( /["\\\n\r]/g, encodeURIComponent );

	return { backgroundImage: `url("${ safeUrl }")` };
}
