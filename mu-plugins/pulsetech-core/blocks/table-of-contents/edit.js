import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { Disabled, PanelBody, Placeholder, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const EmptyNotice = () => {
	return (
		<Placeholder
			icon="list-view"
			label={__('Table of Contents', 'pulsetech-core')}
			instructions={__(
				'Lists the H2 headings of the saved article. Nothing is shown without one.',
				'pulsetech-core',
			)}
		/>
	);
};

const Edit = ({ attributes, setAttributes, context }) => {
	return (
		<div {...useBlockProps()}>
			<InspectorControls>
				<PanelBody title={__('Settings', 'pulsetech-core')}>
					<ToggleControl
						label={__('Collapsible', 'pulsetech-core')}
						checked={attributes.collapsible}
						onChange={(collapsible) => setAttributes({ collapsible })}
					/>
				</PanelBody>
			</InspectorControls>
			{/* Keeps the preview's links from being followed. */}
			<Disabled>
				<ServerSideRender
					block="pulsetech/table-of-contents"
					attributes={attributes}
					// Gives render.php the post being edited as its context.
					urlQueryArgs={context.postId ? { post_id: context.postId } : {}}
					EmptyResponsePlaceholder={EmptyNotice}
				/>
			</Disabled>
		</div>
	);
};

export default Edit;
