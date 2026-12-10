import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	Flex,
	PanelBody,
	Placeholder,
	RangeControl,
	SelectControl,
} from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

// The default "edit" context is refused for users who cannot manage terms,
// which would leave Authors with an empty list.
const TOPIC_QUERY = { per_page: 100, context: 'view', _fields: 'id,name' };

function TopicPicker( { topicId, onChange } ) {
	const topics = useSelect(
		( select ) =>
			select( coreStore ).getEntityRecords(
				'taxonomy',
				'topic',
				TOPIC_QUERY
			),
		[]
	);

	const options = [
		{ value: 0, label: __( 'Semua topik', 'pulsetech-core' ) },
		...( topics ?? [] ).map( ( { id, name } ) => ( {
			value: id,
			label: decodeEntities( name ),
		} ) ),
	];

	// Without its own option, a deleted topic (or one past the first 100) would
	// look like "all topics" in the select.
	if ( topicId && ! options.some( ( { value } ) => value === topicId ) ) {
		options.push( {
			value: topicId,
			label: sprintf(
				/* translators: %d: term ID. */
				__( 'Topik #%d', 'pulsetech-core' ),
				topicId
			),
		} );
	}

	return (
		<SelectControl
			__next40pxDefaultSize
			label={ __( 'Topik', 'pulsetech-core' ) }
			value={ topicId }
			options={ options }
			onChange={ ( value ) => onChange( Number( value ) ) }
		/>
	);
}

function EmptyNotice() {
	return (
		<Placeholder
			icon="grid-view"
			label={ __( 'Topic Collection', 'pulsetech-core' ) }
			instructions={ __(
				'Belum ada artikel terbit untuk pilihan ini, jadi block tidak tampil di situs.',
				'pulsetech-core'
			) }
		/>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const { topicId, perPage, layout } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Koleksi topik', 'pulsetech-core' ) }>
					<Flex direction="column" gap={ 4 }>
						<TopicPicker
							topicId={ topicId }
							onChange={ ( value ) =>
								setAttributes( { topicId: value } )
							}
						/>
						<RangeControl
							__next40pxDefaultSize
							label={ __( 'Jumlah artikel', 'pulsetech-core' ) }
							min={ 1 }
							max={ 12 }
							// A value typed in the code editor may be out of
							// range; render.php applies the same limits.
							value={ Math.min( 12, Math.max( 1, perPage ) ) }
							onChange={ ( value ) =>
								setAttributes( { perPage: value ?? 6 } )
							}
						/>
						<SelectControl
							__next40pxDefaultSize
							label={ __( 'Layout', 'pulsetech-core' ) }
							value={ layout }
							options={ [
								{
									value: 'card',
									label: __( 'Card', 'pulsetech-core' ),
								},
								{
									value: 'list',
									label: __( 'List', 'pulsetech-core' ),
								},
							] }
							onChange={ ( value ) =>
								setAttributes( { layout: value } )
							}
						/>
					</Flex>
				</PanelBody>
			</InspectorControls>

			<div { ...useBlockProps() }>
				{ /* Keeps the preview's links from being followed. */ }
				<Disabled>
					<ServerSideRender
						block="pulsetech/topic-collection"
						attributes={ attributes }
						EmptyResponsePlaceholder={ EmptyNotice }
					/>
				</Disabled>
			</div>
		</>
	);
}
