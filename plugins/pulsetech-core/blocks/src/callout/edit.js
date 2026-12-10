import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';

const ALLOWED_BLOCKS = [ 'core/paragraph', 'core/list' ];

export default function Edit() {
	const blockProps = useBlockProps( { className: 'pt-callout' } );
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: ALLOWED_BLOCKS,
	} );

	return <div { ...innerBlocksProps } />;
}
