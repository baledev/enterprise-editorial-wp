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
		__('All topics', 'pulsetech-core'),
		(id) =>
			sprintf(
				/* translators: %d: term ID. */
				__('Topic #%d', 'pulsetech-core'),
				id,
			),
	);

	return (
		<SelectControl
			__next40pxDefaultSize
			label={__('Topic', 'pulsetech-core')}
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
				'No published article matches this selection, so the block is not shown on the site.',
				'pulsetech-core',
			)}
		/>
	);
};

const Edit = ({ attributes, setAttributes }) => {
	const {
		topicId,
		perPage,
		layout,
		flag,
		excludeShown,
		headingLevel,
		paginate,
		showReadingTime,
		showCode,
		inherit,
	} = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Topic collection', 'pulsetech-core')}>
					<Flex direction="column" gap={4}>
						<ToggleControl
							label={__('Articles of the current page', 'pulsetech-core')}
							help={__(
								'For archive and search templates. Topic, number of articles, flag, skipping and pagination settings are then ignored. The preview shows the newest articles.',
								'pulsetech-core',
							)}
							checked={inherit}
							onChange={(value) => setAttributes({ inherit: value })}
						/>
						<TopicPicker
							topicId={topicId}
							onChange={(value) => setAttributes({ topicId: value })}
						/>
						<RangeControl
							__next40pxDefaultSize
							label={__('Number of articles', 'pulsetech-core')}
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
								{ value: 'tutorial', label: __('Tutorial', 'pulsetech-core') },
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
						<SelectControl
							__next40pxDefaultSize
							label={__('Title heading level', 'pulsetech-core')}
							value={headingLevel}
							options={[1, 2, 3, 4].map((value) => ({ value, label: `H${value}` }))}
							onChange={(value) => setAttributes({ headingLevel: Number(value) })}
						/>
						<ToggleControl
							label={__('Pagination', 'pulsetech-core')}
							help={__('One paginated block per page.', 'pulsetech-core')}
							checked={paginate}
							onChange={(value) => setAttributes({ paginate: value })}
						/>
						<ToggleControl
							label={__('Reading time', 'pulsetech-core')}
							help={__('Not shown by the Card and List layouts.', 'pulsetech-core')}
							checked={showReadingTime}
							onChange={(value) => setAttributes({ showReadingTime: value })}
						/>
						<ToggleControl
							label={__('Code sample on the lead', 'pulsetech-core')}
							help={__(
								'Lead layout: the first code block replaces the lead image.',
								'pulsetech-core',
							)}
							checked={showCode}
							onChange={(value) => setAttributes({ showCode: value })}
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
