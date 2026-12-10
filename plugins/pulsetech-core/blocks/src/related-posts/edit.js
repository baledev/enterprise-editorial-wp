import { useBlockProps } from '@wordpress/block-editor';
import { Disabled, Placeholder } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

function EmptyNotice() {
	return (
		<Placeholder
			icon="admin-links"
			label={ __( 'Related Posts', 'pulsetech-core' ) }
			instructions={ __(
				'Belum ada artikel terkait, jadi block tidak tampil di situs. Pratinjau memakai topik yang sudah disimpan.',
				'pulsetech-core'
			) }
		/>
	);
}

export default function Edit( { context } ) {
	return (
		<div { ...useBlockProps() }>
			{ /* Keeps the preview's links from being followed. */ }
			<Disabled>
				<ServerSideRender
					block="pulsetech/related-posts"
					// Gives render.php the post being edited as its context.
					urlQueryArgs={
						context.postId ? { post_id: context.postId } : {}
					}
					EmptyResponsePlaceholder={ EmptyNotice }
				/>
			</Disabled>
		</div>
	);
}
