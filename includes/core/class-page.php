<?php
/**
 * Page Value Object
 *
 * @package CodeSoup\Options
 */

namespace CodeSoup\Options;

// Don't allow direct access to file.
defined( 'ABSPATH' ) || die;

/**
 * Page class
 *
 * Represents an ACF options page configuration.
 *
 * @since 1.0.0
 */
class Page {

	/**
	 * Page ID
	 *
	 * @var string
	 */
	public readonly string $id;

	/**
	 * Page title
	 *
	 * @var string
	 */
	public readonly string $title;

	/**
	 * Required capability
	 *
	 * @var string
	 */
	public readonly string $capability;

	/**
	 * Page description
	 *
	 * @var string|null
	 */
	public readonly ?string $description;

	/**
	 * Hide save button
	 *
	 * @var bool
	 */
	public readonly bool $hide_save_button;

	/**
	 * Encrypt serialized post_content at rest (native blob only; not used with ACF integration).
	 *
	 * @var bool
	 */
	public readonly bool $encrypt_at_rest;

	/**
	 * Show this page as a submenu item under the main options menu (pages mode only).
	 *
	 * @var bool
	 */
	public readonly bool $show_in_submenu;

	/**
	 * Manual sort order when instance menu sort mode is "manual".
	 *
	 * @var int
	 */
	public readonly int $sort_order;

	/**
	 * Show a link to this page in the WordPress admin bar when the user has access.
	 *
	 * @var bool
	 */
	public readonly bool $admin_bar;

	/**
	 * Constructor
	 *
	 * @param array $args Page arguments.
	 * @throws \InvalidArgumentException If required fields are missing.
	 */
	public function __construct( array $args ) {
		if ( empty( $args['id'] ) ) {
			throw new \InvalidArgumentException(
				esc_html__( 'Page ID is required', 'codesoup-options' )
			);
		}

		if ( empty( $args['title'] ) ) {
			throw new \InvalidArgumentException(
				esc_html__( 'Page title is required', 'codesoup-options' )
			);
		}

		if ( empty( $args['capability'] ) ) {
			throw new \InvalidArgumentException(
				esc_html__( 'Page capability is required', 'codesoup-options' )
			);
		}

		$this->id               = sanitize_key( $args['id'] );
		$this->title            = sanitize_text_field( $args['title'] );
		$this->capability       = sanitize_key( $args['capability'] );
		$this->description      = isset( $args['description'] )
			? sanitize_text_field( $args['description'] )
			: null;
		$this->hide_save_button = (bool) ( $args['hide_save_button'] ?? false );
		$this->encrypt_at_rest  = (bool) ( $args['encrypt_at_rest'] ?? false );
		$this->show_in_submenu  = (bool) ( $args['show_in_submenu'] ?? false );
		$this->admin_bar        = (bool) ( $args['admin_bar'] ?? false );
		$this->sort_order       = isset( $args['sort_order'] ) ? (int) $args['sort_order'] : 0;
	}
}
