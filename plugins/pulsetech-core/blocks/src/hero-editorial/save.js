import { RichText, useBlockProps } from '@wordpress/block-editor';

import backgroundStyle from './background';

export default function save( { attributes } ) {
	const { kicker, headline, imageUrl } = attributes;
	const blockProps = useBlockProps.save( {
		className: imageUrl ? 'has-background-image' : undefined,
		style: backgroundStyle( imageUrl ),
	} );

	return (
		<div { ...blockProps }>
			<div className="wp-block-pulsetech-hero-editorial__content">
				{ ! RichText.isEmpty( kicker ) && (
					<RichText.Content
						tagName="p"
						className="wp-block-pulsetech-hero-editorial__kicker"
						value={ kicker }
					/>
				) }
				{ ! RichText.isEmpty( headline ) && (
					<RichText.Content
						tagName="h2"
						className="wp-block-pulsetech-hero-editorial__headline"
						value={ headline }
					/>
				) }
			</div>
		</div>
	);
}
