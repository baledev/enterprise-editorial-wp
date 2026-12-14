import { InnerBlocks, useBlockProps } from '@wordpress/block-editor';

export default function save() {
	return (
		<section {...useBlockProps.save({ className: 'pt-tldr' })}>
			<h2 className="pt-tldr__title">TL;DR</h2>
			<div className="pt-tldr__body">
				<InnerBlocks.Content />
			</div>
		</section>
	);
}
