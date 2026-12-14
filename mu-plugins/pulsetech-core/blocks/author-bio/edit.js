import { useBlockProps } from '@wordpress/block-editor';
import { Disabled, Placeholder } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const EmptyNotice = () => {
	return (
		<Placeholder
			icon="admin-users"
			label={__('Author Bio', 'pulsetech-core')}
			instructions={__(
				'Shows the author of the article. Nothing is shown when the author has no biographical info.',
				'pulsetech-core',
			)}
		/>
	);
};

const Edit = ({ context }) => {
	return (
		<div {...useBlockProps()}>
			{/* Keeps the preview's link from being followed. */}
			<Disabled>
				<ServerSideRender
					block="pulsetech/author-bio"
					// Gives render.php the post being edited as its context.
					urlQueryArgs={context.postId ? { post_id: context.postId } : {}}
					EmptyResponsePlaceholder={EmptyNotice}
				/>
			</Disabled>
		</div>
	);
};

export default Edit;
