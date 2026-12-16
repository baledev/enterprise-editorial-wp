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

const Edit = ({ attributes, setAttributes }) => {
	const { kicker, headline, imageId, imageUrl } = attributes;
	const blockProps = useBlockProps({
		className: imageUrl ? 'has-background-image' : undefined,
		style: backgroundStyle(imageUrl),
	});

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={__('Background image', 'pulsetech-core')}
					className="pulsetech-hero-editorial-panel"
				>
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={['image']}
							value={imageId}
							onSelect={(media) =>
								setAttributes({
									imageId: media.id,
									imageUrl: media.url,
								})
							}
							render={({ open }) => (
								<Button __next40pxDefaultSize variant="secondary" onClick={open}>
									{imageUrl
										? __('Replace image', 'pulsetech-core')
										: __('Select image', 'pulsetech-core')}
								</Button>
							)}
						/>
					</MediaUploadCheck>
					{imageUrl && (
						<Button
							variant="link"
							isDestructive
							onClick={() =>
								setAttributes({
									imageId: undefined,
									imageUrl: undefined,
								})
							}
						>
							{__('Remove image', 'pulsetech-core')}
						</Button>
					)}
				</PanelBody>
			</InspectorControls>

			<div {...blockProps}>
				<div className="wp-block-pulsetech-hero-editorial__content">
					<RichText
						tagName="p"
						className="wp-block-pulsetech-hero-editorial__kicker"
						value={kicker}
						onChange={(value) => setAttributes({ kicker: value })}
						placeholder={__('Kicker…', 'pulsetech-core')}
					/>
					<RichText
						tagName="h2"
						className="wp-block-pulsetech-hero-editorial__headline"
						value={headline}
						onChange={(value) => setAttributes({ headline: value })}
						placeholder={__('Headline…', 'pulsetech-core')}
					/>
				</div>
			</div>
		</>
	);
};

export default Edit;
