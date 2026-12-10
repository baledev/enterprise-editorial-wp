// Older versions of the block, newest first. See docs/block-deprecations.md.
//
// Every entry is a frozen copy: do not import from block.json or save.js,
// or a later change there would silently rewrite history.
import { InnerBlocks, useBlockProps } from '@wordpress/block-editor';

// v1: a plain div, without the body wrapper.
const v1 = {
	attributes: {},
	supports: {
		html: false,
	},
	save() {
		return (
			<div { ...useBlockProps.save( { className: 'pt-callout' } ) }>
				<InnerBlocks.Content />
			</div>
		);
	},
};

export default [ v1 ];
