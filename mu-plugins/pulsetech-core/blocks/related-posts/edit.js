import { useBlockProps } from '@wordpress/block-editor';
import { Disabled, Placeholder } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const EmptyNotice = () => {
	return (
		<Placeholder
			icon="admin-links"
			label={__('Related Posts', 'pulsetech-core')}
			instructions={__(
				'There are no related articles yet, so the block is not shown on the site. The preview uses the saved topics.',
				'pulsetech-core',
			)}
		/>
	);
};

const Edit = ({ context }) => {
	return (
		<div {...useBlockProps()}>
			{/* Keeps the preview's links from being followed. */}
			<Disabled>
				<ServerSideRender
					block="pulsetech/related-posts"
					// Gives render.php the post being edited as its context.
					urlQueryArgs={context.postId ? { post_id: context.postId } : {}}
					EmptyResponsePlaceholder={EmptyNotice}
				/>
			</Disabled>
		</div>
	);
};

export default Edit;
