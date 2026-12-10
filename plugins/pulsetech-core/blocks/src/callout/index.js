import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import deprecated from './deprecated';
import Edit from './edit';
import save from './save';
import './style.scss';

registerBlockType( metadata.name, {
	// WordPress 7.2 deprecates the `template` prop of useInnerBlocksProps.
	template: [ [ 'core/paragraph' ] ],
	edit: Edit,
	save,
	deprecated,
} );
