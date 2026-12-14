<?php
/**
 * Title: Dark mode toggle
 * Slug: pulsetech/color-scheme-toggle
 * Inserter: no
 *
 * The button stays hidden until the script in <head> can operate it.
 *
 * @package PulseTech_Theme
 */

?>
<!-- wp:html -->
<button type="button" class="pulsetech-color-scheme-toggle" aria-label="<?php esc_attr_e( 'Dark mode', 'pulsetech-theme' ); ?>" aria-pressed="false" hidden>
	<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/></svg>
</button>
<!-- /wp:html -->
