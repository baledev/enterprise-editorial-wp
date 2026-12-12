import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	ComboboxControl,
	Disabled,
	Flex,
	PanelBody,
	Placeholder,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { useDebounce } from '@wordpress/compose';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';
import { useState } from '@wordpress/element';

// The default "edit" context only returns posts the user may edit, which would
// hide other writers' articles from Authors.
const POST_FIELDS = { context: 'view', _fields: 'id,title' };

const toOption = ( post ) => ( {
	value: post.id,
	// The combobox filters labels against the typed text, so the typographic
	// quotes WordPress puts in rendered titles are turned back into plain ones.
	label:
		decodeEntities( post.title.rendered )
			.replace( /[‘’]/g, "'" )
			.replace( /[“”]/g, '"' ) || __( '(Tanpa judul)', 'pulsetech-core' ),
} );

function PostPicker( { postId, onChange } ) {
	const [ search, setSearch ] = useState( '' );
	const debouncedSetSearch = useDebounce( setSearch, 300 );

	const { results, selected, isLoading } = useSelect(
		( select ) => {
			const { getEntityRecord, getEntityRecords, hasFinishedResolution } =
				select( coreStore );
			const query = {
				...POST_FIELDS,
				per_page: 10,
				status: 'publish',
				// Titles only: the combobox would drop a content-only match.
				...( search && { search, search_columns: [ 'post_title' ] } ),
			};
			const args = [ 'postType', 'post', query ];

			return {
				results: getEntityRecords( ...args ),
				isLoading: ! hasFinishedResolution( 'getEntityRecords', args ),
				// Fetched on its own so its title stays visible when it is not
				// among the current results.
				selected: postId
					? getEntityRecord( 'postType', 'post', postId, POST_FIELDS )
					: undefined,
			};
		},
		[ search, postId ]
	);

	const options = ( results ?? [] ).map( toOption );

	if ( selected && ! options.some( ( { value } ) => value === postId ) ) {
		options.unshift( toOption( selected ) );
	}

	return (
		<ComboboxControl
			__next40pxDefaultSize
			label={ __( 'Artikel', 'pulsetech-core' ) }
			value={ postId || null }
			options={ options }
			isLoading={ isLoading }
			onFilterValueChange={ debouncedSetSearch }
			onChange={ ( value ) => onChange( value ?? 0 ) }
		/>
	);
}

function UnavailableNotice() {
	return (
		<Placeholder
			icon="star-filled"
			label={ __( 'Article Spotlight', 'pulsetech-core' ) }
			instructions={ __(
				'Artikel ini tidak tampil di situs karena belum terbit, sudah dihapus, atau berpassword.',
				'pulsetech-core'
			) }
		/>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const { postId, showExcerpt, layout } = attributes;
	const picker = (
		<PostPicker
			postId={ postId }
			onChange={ ( value ) => setAttributes( { postId: value } ) }
		/>
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Artikel pilihan', 'pulsetech-core' ) }>
					<Flex direction="column" gap={ 4 }>
						{ !! postId && picker }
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
									value: 'wide',
									label: __( 'Wide', 'pulsetech-core' ),
								},
							] }
							onChange={ ( value ) =>
								setAttributes( { layout: value } )
							}
						/>
						<ToggleControl
							label={ __(
								'Tampilkan excerpt',
								'pulsetech-core'
							) }
							checked={ showExcerpt }
							onChange={ ( value ) =>
								setAttributes( { showExcerpt: value } )
							}
						/>
					</Flex>
				</PanelBody>
			</InspectorControls>

			<div { ...useBlockProps() }>
				{ postId ? (
					// Keeps the preview's links from being followed.
					<Disabled>
						<ServerSideRender
							block="pulsetech/article-spotlight"
							attributes={ attributes }
							EmptyResponsePlaceholder={ UnavailableNotice }
						/>
					</Disabled>
				) : (
					<Placeholder
						icon="star-filled"
						label={ __( 'Article Spotlight', 'pulsetech-core' ) }
					>
						{ picker }
					</Placeholder>
				) }
			</div>
		</>
	);
}
