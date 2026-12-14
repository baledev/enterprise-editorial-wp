import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { Disabled, PanelBody, Placeholder, RangeControl, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const EmptyNotice = () => {
	return (
		<Placeholder
			icon="megaphone"
			label={__('Headline Ticker', 'pulsetech-core')}
			instructions={__(
				'Lists the latest published articles. Nothing is shown without one.',
				'pulsetech-core',
			)}
		/>
	);
};

const Edit = ({ attributes, setAttributes }) => {
	return (
		<div {...useBlockProps()}>
			<InspectorControls>
				<PanelBody title={__('Settings', 'pulsetech-core')}>
					<RangeControl
						label={__('Number of headlines', 'pulsetech-core')}
						min={1}
						max={10}
						value={attributes.count}
						onChange={(count) => setAttributes({ count })}
					/>
					<TextControl
						label={__('Label', 'pulsetech-core')}
						placeholder={__('Just in', 'pulsetech-core')}
						value={attributes.label}
						onChange={(label) => setAttributes({ label })}
					/>
				</PanelBody>
			</InspectorControls>
			{/* Keeps the preview's links from being followed. */}
			<Disabled>
				<ServerSideRender
					block="pulsetech/headline-ticker"
					attributes={attributes}
					EmptyResponsePlaceholder={EmptyNotice}
				/>
			</Disabled>
		</div>
	);
};

export default Edit;
