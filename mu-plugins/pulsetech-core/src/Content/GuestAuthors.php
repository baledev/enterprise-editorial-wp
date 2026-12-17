<?php
/**
 * Guest authors of an article.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Content;

use TenupFramework\Module;
use TenupFramework\ModuleInterface;
use WP_Post;

/**
 * Links articles to guest_author entries and shows them in the byline.
 *
 * The post author stays the account that owns the post (ADR 0007). Guest
 * authors are credit only: they never gain access to the post.
 */
final class GuestAuthors implements ModuleInterface {
	use Module;

	/**
	 * Post meta key holding one guest_author ID per row.
	 */
	public const META_KEY = 'pulsetech_guest_authors';

	/**
	 * Nonce action of the meta box.
	 */
	private const NONCE_ACTION = 'pulsetech_guest_authors';

	/**
	 * Whether the module runs in this request.
	 *
	 * @return bool
	 */
	public function can_register(): bool {
		return true;
	}

	/**
	 * Hooks the meta, the editor box and the byline.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'add_meta_boxes_post', [ $this, 'add_meta_box' ] );
		add_action( 'save_post_post', [ $this, 'save_meta_box' ] );
		add_filter( 'render_block_core/post-author-name', [ $this, 'render_byline' ], 10, 3 );
	}

	/**
	 * Guest authors credited on an article, in the order they were chosen.
	 *
	 * Drafts, trashed entries and IDs that are not a guest_author are dropped.
	 *
	 * @param int $post_id Article ID.
	 * @return WP_Post[]
	 */
	public static function for_post( int $post_id ): array {
		$authors = [];
		foreach ( self::ids( $post_id ) as $id ) {
			$author = get_post( $id );

			if ( $author instanceof WP_Post && 'guest_author' === $author->post_type && 'publish' === $author->post_status ) {
				$authors[] = $author;
			}
		}

		return $authors;
	}

	/**
	 * Guest author IDs stored on an article, without duplicates or zero rows.
	 *
	 * @param int $post_id Article ID.
	 * @return int[]
	 */
	public static function ids( int $post_id ): array {
		$rows = get_post_meta( $post_id, self::META_KEY, false );
		$ids  = [];

		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$ids[] = is_numeric( $row ) ? absint( $row ) : 0;
		}

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Plain-text biography of a guest author.
	 *
	 * @param WP_Post $author Guest author.
	 * @return string
	 */
	public static function bio( WP_Post $author ): string {
		return trim( wp_strip_all_tags( excerpt_remove_blocks( $author->post_content ) ) );
	}

	/**
	 * Registers the REST-exposed meta on posts.
	 *
	 * @return void
	 */
	public function register_meta(): void {
		register_post_meta(
			'post',
			self::META_KEY,
			[
				'type'              => 'integer',
				'single'            => false,
				// WordPress wraps the schema of a multi-row meta in an array itself.
				'show_in_rest'      => [
					'schema' => [ 'type' => 'integer' ],
				],
				'sanitize_callback' => [ $this, 'sanitize_id' ],
				'auth_callback'     => [ $this, 'can_edit' ],
			]
		);
	}

	/**
	 * Keeps only the ID of an existing guest_author; 0 otherwise.
	 *
	 * Zero rows are ignored when the meta is read.
	 *
	 * @param mixed $value Submitted value.
	 * @return int
	 */
	public function sanitize_id( mixed $value ): int {
		$id = is_numeric( $value ) ? absint( $value ) : 0;

		return 'guest_author' === get_post_type( $id ) ? $id : 0;
	}

	/**
	 * Whether the user may change the meta of a post.
	 *
	 * @param bool   $allowed  Unused.
	 * @param string $meta_key Unused.
	 * @param int    $post_id  Post ID.
	 * @return bool
	 */
	public function can_edit( $allowed, $meta_key, $post_id ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Signature fixed by the auth_{object}_meta filter.
		return current_user_can( 'edit_post', (int) $post_id );
	}

	/**
	 * Adds the guest author picker to the post editor.
	 *
	 * @return void
	 */
	public function add_meta_box(): void {
		add_meta_box(
			'pulsetech-guest-authors',
			__( 'Guest authors', 'pulsetech-core' ),
			[ $this, 'render_meta_box' ],
			'post',
			'side',
			'default',
			[ '__back_compat_meta_box' => true ]
		);
	}

	/**
	 * Prints the picker.
	 *
	 * @param WP_Post $post The article being edited.
	 * @return void
	 */
	public function render_meta_box( WP_Post $post ): void {
		$chosen = self::ids( $post->ID );
		$guests = get_posts(
			[
				'post_type'        => 'guest_author',
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			]
		);

		wp_nonce_field( self::NONCE_ACTION, '_pulsetech_guest_authors_nonce' );

		if ( [] === $guests ) {
			esc_html_e( 'No published guest authors yet.', 'pulsetech-core' );
			return;
		}
		?>
		<p><?php esc_html_e( 'Credited in the byline before the post author. The post author still owns the article.', 'pulsetech-core' ); ?></p>
		<select name="pulsetech_guest_authors[]" multiple style="width:100%" aria-label="<?php esc_attr_e( 'Guest authors', 'pulsetech-core' ); ?>">
			<?php foreach ( $guests as $guest ) : ?>
				<option value="<?php echo esc_attr( (string) $guest->ID ); ?>" <?php selected( in_array( $guest->ID, $chosen, true ) ); ?>>
					<?php echo esc_html( get_the_title( $guest ) ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Saves the picker.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function save_meta_box( int $post_id ): void {
		$nonce = isset( $_POST['_pulsetech_guest_authors_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_pulsetech_guest_authors_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$submitted = isset( $_POST['pulsetech_guest_authors'] ) && is_array( $_POST['pulsetech_guest_authors'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['pulsetech_guest_authors'] ) ) : [];
		$ids       = array_values( array_unique( array_filter( array_map( [ $this, 'sanitize_id' ], $submitted ) ) ) );

		delete_post_meta( $post_id, self::META_KEY );
		foreach ( $ids as $id ) {
			add_post_meta( $post_id, self::META_KEY, $id );
		}
	}

	/**
	 * Replaces the post author name with the guest authors, linked to their pages.
	 *
	 * An article without guest authors keeps the core output.
	 *
	 * @param string               $block_content Rendered block.
	 * @param array<string, mixed> $parsed_block  Parsed block.
	 * @param \WP_Block            $block         Block instance.
	 * @return string
	 */
	public function render_byline( string $block_content, array $parsed_block, \WP_Block $block ): string {
		$post_id = absint( $block->context['postId'] ?? 0 );
		$guests  = 0 === $post_id ? [] : self::for_post( $post_id );

		if ( [] === $guests || '' === $block_content ) {
			return $block_content;
		}

		$names = [];
		foreach ( $guests as $guest ) {
			$names[] = sprintf(
				'<a href="%1$s" rel="author">%2$s</a>',
				esc_url( (string) get_permalink( $guest ) ),
				esc_html( get_the_title( $guest ) )
			);
		}

		// Keep the wrapper (classes, alignment) and swap its content.
		$swapped = preg_replace_callback(
			'/^(<[^>]+>)(.*)(<\/[a-z0-9]+>)$/s',
			static fn( array $m ): string => $m[1] . implode( ', ', $names ) . $m[3],
			trim( $block_content )
		);

		return is_string( $swapped ) ? $swapped : $block_content;
	}
}
