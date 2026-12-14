<?php
/**
 * Colour of a topic.
 *
 * @package PulseTech_Core
 */

namespace PulseTech\Core\Content;

use TenupFramework\Module;
use TenupFramework\ModuleInterface;
use WP_Term;

/**
 * Stores the colour preset of a topic as term meta and offers it on the term screens.
 */
final class TopicColor implements ModuleInterface {
	use Module;

	/**
	 * Term meta holding a colour preset slug.
	 */
	private const META_KEY = 'pt_topic_color';

	/**
	 * Name of the nonce action and field.
	 */
	private const NONCE = 'pt_topic_color_nonce';

	/**
	 * Whether the module runs in this request.
	 *
	 * @return bool
	 */
	public function can_register(): bool {
		return true;
	}

	/**
	 * Registers the meta and the term screen hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		register_term_meta(
			'topic',
			self::META_KEY,
			[
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => [ self::class, 'sanitize' ],
			]
		);

		add_action( 'topic_add_form_fields', [ $this, 'render_add_field' ] );
		add_action( 'topic_edit_form_fields', [ $this, 'render_edit_field' ] );
		add_action( 'created_topic', [ $this, 'save' ] );
		add_action( 'edited_topic', [ $this, 'save' ] );
	}

	/**
	 * Colour preset slug of a topic.
	 *
	 * The chosen colour wins; without one, a topic whose slug names a preset
	 * (such as "ai") uses it.
	 *
	 * @param WP_Term $term Topic.
	 * @return string Preset slug, or an empty string.
	 */
	public static function preset( WP_Term $term ): string {
		$chosen = self::sanitize( get_term_meta( $term->term_id, self::META_KEY, true ) );

		return '' !== $chosen ? $chosen : self::sanitize( 'topic-' . $term->slug );
	}

	/**
	 * Keeps only slugs of the topic presets.
	 *
	 * @param mixed $value Submitted or stored value.
	 * @return string
	 */
	public static function sanitize( $value ): string {
		return is_string( $value ) && array_key_exists( $value, self::choices() ) ? $value : '';
	}

	/**
	 * Field on the "add topic" form.
	 *
	 * @return void
	 */
	public function render_add_field(): void {
		?>
		<div class="form-field">
			<label for="<?php echo esc_attr( self::META_KEY ); ?>"><?php esc_html_e( 'Colour', 'pulsetech-core' ); ?></label>
			<?php $this->render_select( '' ); ?>
		</div>
		<?php
	}

	/**
	 * Field on the "edit topic" form.
	 *
	 * @param WP_Term $term Topic being edited.
	 * @return void
	 */
	public function render_edit_field( WP_Term $term ): void {
		?>
		<tr class="form-field">
			<th scope="row">
				<label for="<?php echo esc_attr( self::META_KEY ); ?>"><?php esc_html_e( 'Colour', 'pulsetech-core' ); ?></label>
			</th>
			<td><?php $this->render_select( self::sanitize( get_term_meta( $term->term_id, self::META_KEY, true ) ) ); ?></td>
		</tr>
		<?php
	}

	/**
	 * Stores the submitted colour. Terms saved without the field keep theirs.
	 *
	 * @param int $term_id Topic ID.
	 * @return void
	 */
	public function save( int $term_id ): void {
		$nonce = isset( $_POST[ self::NONCE ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}

		$color = self::sanitize( sanitize_key( wp_unslash( $_POST[ self::META_KEY ] ?? '' ) ) );

		if ( '' === $color ) {
			delete_term_meta( $term_id, self::META_KEY );
			return;
		}

		update_term_meta( $term_id, self::META_KEY, $color );
	}

	/**
	 * Presets a topic can use; theme.json defines their values.
	 *
	 * @return array<string, string> Names keyed by preset slug.
	 */
	private static function choices(): array {
		return [
			'topic-ai'       => __( 'AI', 'pulsetech-core' ),
			'topic-cloud'    => __( 'Cloud', 'pulsetech-core' ),
			'topic-devops'   => __( 'DevOps', 'pulsetech-core' ),
			'topic-security' => __( 'Security', 'pulsetech-core' ),
			'topic-data'     => __( 'Data', 'pulsetech-core' ),
			'topic-startup'  => __( 'Startup', 'pulsetech-core' ),
		];
	}

	/**
	 * The select and its nonce.
	 *
	 * @param string $selected Chosen preset slug.
	 * @return void
	 */
	private function render_select( string $selected ): void {
		wp_nonce_field( self::NONCE, self::NONCE );
		?>
		<select id="<?php echo esc_attr( self::META_KEY ); ?>" name="<?php echo esc_attr( self::META_KEY ); ?>">
			<option value=""><?php esc_html_e( 'Based on the slug', 'pulsetech-core' ); ?></option>
			<?php foreach ( self::choices() as $slug => $name ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $selected, $slug ); ?>><?php echo esc_html( $name ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}
}
