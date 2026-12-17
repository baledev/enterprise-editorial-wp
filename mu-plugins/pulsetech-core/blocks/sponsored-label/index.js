import { useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

import metadata from './block.json';

const Edit = () => (
	<p {...useBlockProps()}>
		<span className="pt-sponsored">{__('Sponsored', 'pulsetech-core')}</span>
	</p>
);

registerBlockType(metadata.name, {
	edit: Edit,
	// Dynamic block: render.php prints the label only for flagged articles.
	save: () => null,
});
