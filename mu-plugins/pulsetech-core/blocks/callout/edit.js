import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';

const ALLOWED_BLOCKS = ['core/paragraph', 'core/list'];

const Edit = () => {
	const blockProps = useBlockProps({ className: 'pt-callout' });
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'pt-callout__body' },
		{ allowedBlocks: ALLOWED_BLOCKS },
	);

	return (
		<aside {...blockProps} role="note">
			<div {...innerBlocksProps} />
		</aside>
	);
};

export default Edit;
