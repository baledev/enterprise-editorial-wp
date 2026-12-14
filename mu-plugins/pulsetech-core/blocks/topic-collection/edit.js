import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	Flex,
	PanelBody,
	Placeholder,
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

import { clampPerPage, getTermOptions, MAX_PER_PAGE, MIN_PER_PAGE } from './utils';

// The default "edit" context is refused for users who cannot manage terms,
// which would leave Authors with an empty list.
const TOPIC_QUERY = { per_page: 100, context: 'view', _fields: 'id,name' };

const TopicPicker = ({ topicId, onChange }) => {
	const topics = useSelect(
		(select) => select(coreStore).getEntityRecords('taxonomy', 'topic', TOPIC_QUERY),
		[],
	);

	const options = getTermOptions(
		topics?.map(({ id, name }) => ({ id, name: decodeEntities(name) })),
		topicId,
		__('Semua topik', 'pulsetech-core'),
		(id) =>
			sprintf(
				/* translators: %d: term ID. */
				__('Topik #%d', 'pulsetech-core'),
				id,
			),
	);

	return (
		<SelectControl
			__next40pxDefaultSize
			label={__('Topik', 'pulsetech-core')}
			value={topicId}
			options={options}
			onChange={(value) => onChange(Number(value))}
		/>
	);
};

const EmptyNotice = () => {
	return (
		<Placeholder
			icon="grid-view"
			label={__('Topic Collection', 'pulsetech-core')}
			instructions={__(
				'Belum ada artikel terbit untuk pilihan ini, jadi block tidak tampil di situs.',
				'pulsetech-core',
			)}
		/>
	);
};

const Edit = ({ attributes, setAttributes }) => {
	const { topicId, perPage, layout, flag, excludeShown } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Koleksi topik', 'pulsetech-core')}>
					<Flex direction="column" gap={4}>
						<TopicPicker
							topicId={topicId}
							onChange={(value) => setAttributes({ topicId: value })}
						/>
						<RangeControl
							__next40pxDefaultSize
							label={__('Jumlah artikel', 'pulsetech-core')}
							min={MIN_PER_PAGE}
							max={MAX_PER_PAGE}
							// A value typed in the code editor may be out of
							// range.
							value={clampPerPage(perPage)}
							onChange={(value) => setAttributes({ perPage: value ?? 6 })}
						/>
						<SelectControl
							__next40pxDefaultSize
							label={__('Layout', 'pulsetech-core')}
							value={layout}
							options={[
								{ value: 'card', label: __('Card', 'pulsetech-core') },
								{ value: 'list', label: __('List', 'pulsetech-core') },
								{ value: 'text', label: __('Text list', 'pulsetech-core') },
								{ value: 'lead', label: __('Lead and rows', 'pulsetech-core') },
								{ value: 'numbered', label: __('Numbered', 'pulsetech-core') },
								{ value: 'feed', label: __('Feed', 'pulsetech-core') },
							]}
							onChange={(value) => setAttributes({ layout: value })}
						/>
						<SelectControl
							__next40pxDefaultSize
							label={__('Flag', 'pulsetech-core')}
							value={flag}
							options={[
								{ value: '', label: __('All articles', 'pulsetech-core') },
								{ value: 'featured', label: __('Featured', 'pulsetech-core') },
								{ value: 'opinion', label: __('Opinion', 'pulsetech-core') },
							]}
							onChange={(value) => setAttributes({ flag: value })}
						/>
						<ToggleControl
							label={__('Skip articles shown above', 'pulsetech-core')}
							help={__(
								'Leaves out articles that an earlier Topic Collection on the page lists. The preview does not show this.',
								'pulsetech-core',
							)}
							checked={excludeShown}
							onChange={(value) => setAttributes({ excludeShown: value })}
						/>
					</Flex>
				</PanelBody>
			</InspectorControls>

			<div {...useBlockProps()}>
				{/* Keeps the preview's links from being followed. */}
				<Disabled>
					<ServerSideRender
						block="pulsetech/topic-collection"
						attributes={attributes}
						EmptyResponsePlaceholder={EmptyNotice}
					/>
				</Disabled>
			</div>
		</>
	);
};

export default Edit;
