import { InnerBlocks, useBlockProps } from '@wordpress/block-editor';

export default function save() {
	return (
		<aside
			{ ...useBlockProps.save( { className: 'pt-callout' } ) }
			role="note"
		>
			<div className="pt-callout__body">
				<InnerBlocks.Content />
			</div>
		</aside>
	);
}
