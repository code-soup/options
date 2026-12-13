<?php
/**
 * ACF Location Rule for ACF Options
 *
 * @package CodeSoup\Options
 */

namespace CodeSoup\Options\Integrations\ACF;

use CodeSoup\Options\Manager;

// Don't allow direct access to file.
defined( 'ABSPATH' ) || die;

/**
 * Location class
 *
 * Provides ACF location rule for assigning field groups to options pages.
 *
 * @since 1.0.0
 */
class Location extends \ACF_Location {

	/**
	 * Registry of instance configurations
	 *
	 * @var array<string, array{instance_key: string, menu_label: string}>
	 */
	private static array $instance_registry = array();

	/**
	 * Register instance configuration
	 *
	 * @param string $instance_key Manager instance key.
	 * @param string $menu_label Menu label from config.
	 * @return string Location type name.
	 */
	/**
	 * Remove instance configuration from the location registry.
	 *
	 * @param string $instance_key Manager instance key.
	 * @return void
	 */
	public static function clear_instance_registry( string $instance_key ): void {
		unset( self::$instance_registry[ sanitize_key( $instance_key ) ] );
	}

	/**
	 * Register or reuse a dynamic Location class for a manager instance.
	 *
	 * @param string $instance_key Manager instance key.
	 * @param string $menu_label   Admin menu label for the location type.
	 * @return string Location class name.
	 */
	public static function create_for_instance( string $instance_key, string $menu_label ): string {
		$sanitized_key = sanitize_key( $instance_key );

		if ( empty( $sanitized_key ) ) {
			$sanitized_key = 'default';
		}

		self::$instance_registry[ $sanitized_key ] = array(
			'instance_key' => $instance_key,
			'menu_label'   => $menu_label,
		);

		return __CLASS__;
	}

	/**
	 * Remove instance configuration from the static registry.
	 *
	 * @param string $instance_key Manager instance key.
	 * @return void
	 */
	public static function unregister_instance( string $instance_key ): void {
		$sanitized_key = sanitize_key( $instance_key );

		if ( empty( $sanitized_key ) ) {
			$sanitized_key = 'default';
		}

		unset( self::$instance_registry[ $sanitized_key ] );
	}

	/**
	 * Initialize the location type
	 *
	 * @return void
	 */
	public function initialize(): void {
		$this->name        = 'codesoup_options';
		$this->label       = __( 'Options', 'codesoup-options' );
		$this->category    = 'CodeSoup';
		$this->object_type = 'post';
	}

	/**
	 * Get available values for this location
	 *
	 * @param array $rule The location rule.
	 * @return array
	 */
	public function get_values( $rule ): array {
		$choices  = array();
		$managers = Manager::get_all();

		foreach ( $managers as $manager ) {
			$manager_instance_key = $manager->get_instance_key();
			$pages                = $manager->get_pages();

			foreach ( $pages as $page ) {
				// Use Post_Manager to generate consistent post names.
				$post_manager = $manager->get_post_manager();
				$key          = $post_manager->get_post_name( $page->id );

				$choices[ $key ] = sprintf(
					'%s - %s',
					$manager->get_config()['menu']['label'],
					$page->title
				);
			}
		}

		return $choices;
	}

	/**
	 * Match the location rule
	 *
	 * @param array $rule The location rule.
	 * @param array $screen The screen data.
	 * @param array $field_group The field group data.
	 * @return bool
	 */
	public function match( $rule, $screen, $field_group ): bool {
		$post_type = $screen['post_type'] ?? '';
		$post_id   = $screen['post_id'] ?? 0;

		if ( ! $post_id ) {
			return false;
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return false;
		}

		if ( ! self::is_registered_options_post( $post ) ) {
			return false;
		}

		$matches = ( $post->post_name === $rule['value'] );

		return $this->compare( $matches, $rule );
	}

	/**
	 * Whether the post belongs to a loaded Manager options CPT.
	 *
	 * @param \WP_Post $post Post object.
	 * @return bool
	 */
	private static function is_registered_options_post( \WP_Post $post ): bool {
		foreach ( Manager::get_all() as $manager ) {
			if ( $post->post_type !== $manager->get_post_type() ) {
				continue;
			}

			$page_id = $manager->get_post_manager()->extract_page_id_from_post_name( $post->post_name );
			if ( null !== $page_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Compare the match result with the rule operator
	 *
	 * @param bool  $result The match result.
	 * @param array $rule The location rule.
	 * @return bool
	 */
	private function compare( bool $result, array $rule ): bool {
		$operator = $rule['operator'] ?? '==';

		if ( '!=' === $operator ) {
			return ! $result;
		}

		return $result;
	}
}
