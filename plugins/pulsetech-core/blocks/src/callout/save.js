import { InnerBlocks, useBlockProps } from '@wordpress/block-editor';

export default function save() {
	return (
		<div { ...useBlockProps.save( { className: 'pt-callout' } ) }>
			<InnerBlocks.Content />
		</div>
	);
}
