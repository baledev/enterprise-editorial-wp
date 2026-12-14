import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';

const ALLOWED_BLOCKS = ['core/list'];

const Edit = () => {
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'pt-tldr__body' },
		{ allowedBlocks: ALLOWED_BLOCKS },
	);

	return (
		<section {...useBlockProps({ className: 'pt-tldr' })}>
			<h2 className="pt-tldr__title">TL;DR</h2>
			<div {...innerBlocksProps} />
		</section>
	);
};

export default Edit;
