import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextareaControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

// The sizes themselves are in theme.json (settings.custom.ad).
const SLOTS = [
	{
		value: 'billboard',
		label: __('Billboard: 970×250, mobile 320×100', 'pulsetech-core'),
	},
	{
		value: 'sidebar',
		label: __('Sidebar: 300×250, hidden on mobile', 'pulsetech-core'),
	},
	{
		value: 'sidebar-tall',
		label: __('Tall sidebar: 300×600, desktop only', 'pulsetech-core'),
	},
	{
		value: 'in-article',
		label: __('In article: 728×90, mobile 300×250', 'pulsetech-core'),
	},
];

/*
 * The ad code is never run in the editor: the canvas only shows the space
 * that the slot reserves.
 */
const Edit = ({ attributes: { slot, code }, setAttributes }) => {
	const { label } = SLOTS.find(({ value }) => value === slot) ?? {};

	return (
		<div {...useBlockProps({ className: `pt-ad-slot--${slot}` })}>
			<InspectorControls>
				<PanelBody title={__('Settings', 'pulsetech-core')}>
					<SelectControl
						label={__('Size', 'pulsetech-core')}
						options={SLOTS}
						value={slot}
						onChange={(value) => setAttributes({ slot: value })}
					/>
					<TextareaControl
						label={__('Ad code', 'pulsetech-core')}
						help={__(
							'Scripts are removed on save unless your account may post unfiltered HTML.',
							'pulsetech-core',
						)}
						value={code}
						onChange={(value) => setAttributes({ code: value })}
					/>
				</PanelBody>
			</InspectorControls>
			<div className="pt-ad-slot__box pt-ad-slot__box--empty">
				<span>{label}</span>
				{code.trim() && <span>{__('Ad code added.', 'pulsetech-core')}</span>}
			</div>
		</div>
	);
};

export default Edit;
