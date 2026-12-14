import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import save from './save';

registerBlockType(metadata.name, {
	// WordPress 7.2 deprecates the `template` prop of useInnerBlocksProps.
	template: [['core/list']],
	edit: Edit,
	save,
});
