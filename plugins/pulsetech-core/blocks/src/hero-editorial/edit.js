import {
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import { Button, PanelBody } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import backgroundStyle from './background';
import './editor.scss';

export default function Edit( { attributes, setAttributes } ) {
	const { kicker, headline, imageId, imageUrl } = attributes;
	const blockProps = useBlockProps( {
		className: imageUrl ? 'has-background-image' : undefined,
		style: backgroundStyle( imageUrl ),
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Gambar latar', 'pulsetech-core' ) }
					className="pulsetech-hero-editorial-panel"
				>
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							value={ imageId }
							onSelect={ ( media ) =>
								setAttributes( {
									imageId: media.id,
									imageUrl: media.url,
								} )
							}
							render={ ( { open } ) => (
								<Button
									__next40pxDefaultSize
									variant="secondary"
									onClick={ open }
								>
									{ imageUrl
										? __( 'Ganti gambar', 'pulsetech-core' )
										: __(
												'Pilih gambar',
												'pulsetech-core'
											) }
								</Button>
							) }
						/>
					</MediaUploadCheck>
					{ imageUrl && (
						<Button
							variant="link"
							isDestructive
							onClick={ () =>
								setAttributes( {
									imageId: undefined,
									imageUrl: undefined,
								} )
							}
						>
							{ __( 'Hapus gambar', 'pulsetech-core' ) }
						</Button>
					) }
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<div className="wp-block-pulsetech-hero-editorial__content">
					<RichText
						tagName="p"
						className="wp-block-pulsetech-hero-editorial__kicker"
						value={ kicker }
						onChange={ ( value ) =>
							setAttributes( { kicker: value } )
						}
						placeholder={ __( 'Kicker…', 'pulsetech-core' ) }
					/>
					<RichText
						tagName="h2"
						className="wp-block-pulsetech-hero-editorial__headline"
						value={ headline }
						onChange={ ( value ) =>
							setAttributes( { headline: value } )
						}
						placeholder={ __( 'Headline…', 'pulsetech-core' ) }
					/>
				</div>
			</div>
		</>
	);
}
