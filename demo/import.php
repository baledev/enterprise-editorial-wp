<?php
/**
 * Imports the demo content: fictional articles with authors, topics, flags,
 * tags, featured images and the pages of the footer menu.
 *
 * Safe to run more than once: an article or page whose slug exists is kept.
 *
 * Usage, with the pulsetech-core plugin and pulsetech-theme installed:
 * npm run wp -- eval-file wp-content/pulsetech-demo/import.php
 *
 * @package PulseTech_Demo
 */

use PulseTech\Core\Taxonomies\Flag;

defined( 'WP_CLI' ) || exit;

( static function (): void {
	if ( ! taxonomy_exists( 'topic' ) || ! class_exists( Flag::class ) ) {
		WP_CLI::error( 'Install the pulsetech-core plugin first.' );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$authors = [
		'nadia-kusuma'   => [ 'Nadia Kusuma', 'Writes about machine learning systems and what it takes to run them.' ],
		'lina-park'      => [ 'Lina Park', 'Covers cloud platforms, networking and the bills they produce.' ],
		'mara-ortiz'     => [ 'Mara Ortiz', 'Security reporter with a soft spot for boring controls that work.' ],
		'tom-becker'     => [ 'Tom Becker', 'Writes about databases, pipelines and the people who depend on them.' ],
		'sari-wulandari' => [ 'Sari Wulandari', 'Reports on delivery pipelines and platform teams.' ],
		'dewa-putra'     => [ 'Dewa Putra', 'Follows young infrastructure companies and how they charge.' ],
		'rina-hart'      => [ 'Rina Hart', 'Columnist on technology budgets and the organisations behind them.' ],
	];

	$pages = [
		'about'        => [
			'About',
			[
				'PulseTech is a demo publication about AI and cloud. Its articles, people, companies and figures are fictional.',
				'## What we cover',
				'- AI systems and what it takes to run them',
				'- Cloud platforms, delivery pipelines and databases',
				'- Security controls that work, and the budgets behind them',
				'## How we work',
				'Every story names its sources and says what is still unknown. Corrections are added to the story with a date.',
				'## Contact',
				'Write to the newsroom at `newsroom@example.com`. This is demo text.',
			],
		],
		'write-for-us' => [
			'Write for us',
			[
				'Tell readers what you learned by running something in production. This is demo text.',
				'## What we look for',
				'- A problem you solved, with the numbers before and after',
				'- Code or configuration readers can reuse',
				'- 800 to 1,500 words, written in the first person',
				'## How to pitch',
				'Send a short outline to `pitches@example.com`. We reply within a week.',
			],
		],
		'advertise'    => [
			'Advertise',
			[
				'The site has billboard, sidebar and in article placements. This is demo text.',
				'## Placements',
				'- Billboard on the home page',
				'- Sidebar on articles and listings',
				'- Sponsored articles, always labelled',
				'## Contact',
				'Ask for the rate card at `ads@example.com`.',
			],
		],
	];

	$paragraph = static function ( string $text ): string {
		$text = htmlspecialchars( $text, ENT_NOQUOTES );

		return (string) preg_replace( '/`([^`]+)`/', '<code>$1</code>', $text );
	};

	$block = static function ( string $name, string $html, array $attributes = [] ): string {
		return get_comment_delimited_block_content( $name, $attributes, "\n" . $html . "\n" );
	};

	// The Markdown the articles use: headings, lists, quotes, code and a TL;DR.
	$to_blocks = static function ( string $body ) use ( $paragraph, $block ): string {
		$list = static function ( string $chunk ) use ( $paragraph, $block ): string {
			$items = '';

			foreach ( explode( "\n", $chunk ) as $line ) {
				$items .= $block( 'core/list-item', '<li>' . $paragraph( substr( $line, 2 ) ) . '</li>' );
			}

			return $block( 'core/list', '<ul class="wp-block-list">' . $items . '</ul>' );
		};

		preg_match_all( '/^```\n.*?\n```$|^:::tldr\n.*?\n:::$|(?:^[^\n]+$\n?)+/ms', $body, $matches );

		$blocks = [];

		foreach ( $matches[0] as $chunk ) {
			$chunk = trim( $chunk );

			if ( str_starts_with( $chunk, '```' ) ) {
				$code     = htmlspecialchars( substr( $chunk, 4, -4 ), ENT_NOQUOTES );
				$blocks[] = $block( 'core/code', '<pre class="wp-block-code"><code>' . $code . '</code></pre>' );
			} elseif ( str_starts_with( $chunk, ':::tldr' ) ) {
				$blocks[] = $block(
					'pulsetech/tldr',
					'<section class="wp-block-pulsetech-tldr pt-tldr"><h2 class="pt-tldr__title">TL;DR</h2><div class="pt-tldr__body">'
						. $list( substr( $chunk, 8, -4 ) )
						. '</div></section>'
				);
			} elseif ( str_starts_with( $chunk, '## ' ) ) {
				$blocks[] = $block( 'core/heading', '<h2 class="wp-block-heading">' . $paragraph( substr( $chunk, 3 ) ) . '</h2>' );
			} elseif ( str_starts_with( $chunk, '- ' ) ) {
				$blocks[] = $list( $chunk );
			} elseif ( str_starts_with( $chunk, '> ' ) ) {
				$quote    = $block( 'core/paragraph', '<p>' . $paragraph( substr( $chunk, 2 ) ) . '</p>' );
				$blocks[] = $block( 'core/quote', '<blockquote class="wp-block-quote">' . $quote . '</blockquote>' );
			} else {
				$blocks[] = $block( 'core/paragraph', '<p>' . $paragraph( $chunk ) . '</p>' );
			}
		}

		return implode( "\n\n", $blocks );
	};

	$author_ids = [];

	foreach ( $authors as $login => [ $name, $bio ] ) {
		$user = get_user_by( 'login', $login );

		if ( $user ) {
			$author_ids[ $login ] = $user->ID;
			continue;
		}

		$user_id = wp_insert_user(
			[
				'user_login'   => $login,
				'user_email'   => $login . '@example.com',
				'user_pass'    => wp_generate_password( 32 ),
				'display_name' => $name,
				'description'  => $bio,
				'role'         => 'author',
			]
		);

		if ( is_wp_error( $user_id ) ) {
			WP_CLI::error( $user_id );
		}

		$author_ids[ $login ] = $user_id;
	}

	$topics = [
		'ai'       => 'AI',
		'cloud'    => 'Cloud',
		'devops'   => 'DevOps',
		'security' => 'Security',
		'data'     => 'Data',
		'startup'  => 'Startup',
	];

	$topic_ids = [];

	foreach ( $topics as $slug => $name ) {
		$term = get_term_by( 'slug', $slug, 'topic' );

		if ( ! $term ) {
			$created = wp_insert_term( $name, 'topic', [ 'slug' => $slug ] );

			if ( is_wp_error( $created ) ) {
				WP_CLI::error( $created );
			}

			$topic_ids[ $slug ] = (int) $created['term_id'];
			continue;
		}

		$topic_ids[ $slug ] = $term->term_id;
	}

	Flag::create_terms();

	$files   = (array) glob( __DIR__ . '/articles/*.md' );
	$now     = time();
	$created = 0;

	foreach ( $files as $file ) {
		$slug = basename( (string) $file, '.md' );

		// phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- Local demo file.
		$source = (string) file_get_contents( (string) $file );
		$parts  = explode( "\n---\n", $source, 2 );

		if ( 2 !== count( $parts ) ) {
			WP_CLI::error( "No front matter in $slug." );
		}

		$meta = [];

		foreach ( explode( "\n", $parts[0] ) as $line ) {
			$pair = explode( ':', $line, 2 );

			if ( 2 === count( $pair ) ) {
				$meta[ $pair[0] ] = trim( $pair[1] );
			}
		}

		$post = get_page_by_path( $slug, OBJECT, 'post' );

		if ( $post ) {
			$post_id = $post->ID;
		} else {
			// The rank orders the articles, which decides where the front page puts them.
			$date = gmdate( 'Y-m-d H:i:s', $now - (int) $meta['rank'] * 5 * HOUR_IN_SECONDS );

			$post_id = wp_insert_post(
				wp_slash(
					[
						'post_name'     => $slug,
						'post_title'    => $meta['title'],
						'post_excerpt'  => $meta['excerpt'],
						'post_content'  => $to_blocks( $parts[1] ),
						'post_status'   => 'publish',
						'post_author'   => $author_ids[ $meta['author'] ],
						'post_date'     => get_date_from_gmt( $date ),
						'post_date_gmt' => $date,
						'meta_input'    => [ '_pt_demo' => 1 ],
					]
				),
				true
			);

			if ( is_wp_error( $post_id ) ) {
				WP_CLI::error( $post_id );
			}

			wp_set_object_terms( $post_id, $topic_ids[ $meta['topic'] ], 'topic' );
			wp_set_post_tags( $post_id, $meta['tags'] );

			if ( '' !== $meta['flags'] ) {
				wp_set_object_terms( $post_id, array_map( 'trim', explode( ',', $meta['flags'] ) ), Flag::NAME );
			}

			++$created;
		}

		// Also completes an earlier run that stopped between article and image.
		if ( ! get_post_meta( $post_id, '_pt_demo', true ) || has_post_thumbnail( $post_id ) ) {
			continue;
		}

		// The upload moves the file, so it gets a copy.
		$copy = wp_tempnam( $slug . '.jpg' );
		copy( __DIR__ . "/images/$slug.jpg", $copy );

		$image_id = media_handle_sideload(
			[
				'name'     => $slug . '.jpg',
				'tmp_name' => $copy,
			],
			$post_id
		);

		if ( is_wp_error( $image_id ) ) {
			WP_CLI::error( $image_id );
		}

		update_post_meta( $image_id, '_wp_attachment_image_alt', wp_slash( $meta['alt'] ) );
		set_post_thumbnail( $post_id, $image_id );
	}

	foreach ( $pages as $slug => [ $title, $lines ] ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}

		$content = '';
		$items   = '';
		$close   = static function () use ( &$items, &$content, $block ): void {
			if ( '' !== $items ) {
				$content .= $block( 'core/list', '<ul class="wp-block-list">' . $items . '</ul>' ) . "\n\n";
				$items    = '';
			}
		};

		foreach ( $lines as $line ) {
			if ( str_starts_with( $line, '- ' ) ) {
				$items .= $block( 'core/list-item', '<li>' . $paragraph( substr( $line, 2 ) ) . '</li>' );
				continue;
			}

			$close();

			if ( str_starts_with( $line, '## ' ) ) {
				$content .= $block( 'core/heading', '<h2 class="wp-block-heading">' . $paragraph( substr( $line, 3 ) ) . '</h2>' ) . "\n\n";
			} else {
				$content .= $block( 'core/paragraph', '<p>' . $paragraph( $line ) . '</p>' ) . "\n\n";
			}
		}

		$close();

		wp_insert_post(
			[
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $title,
				'post_content' => trim( $content ),
			]
		);
	}

	WP_CLI::success( sprintf( 'Demo content imported: %d new of %d articles.', $created, count( $files ) ) );
} )();
