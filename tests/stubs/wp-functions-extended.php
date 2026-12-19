<?php
/**
 * Additional WordPress stubs for full includes/ test coverage.
 *
 * @package CodeSoup\Options\Tests
 */

declare(strict_types=1);

/**
 * Test exception for wp_die / redirect exit paths.
 */
class Codesoup_Test_Exit_Exception extends RuntimeException {
}

if ( ! function_exists( 'codesoup_test_run_actions' ) ) {
	/**
	 * @param string $hook Hook name.
	 * @param mixed  ...$args Arguments.
	 */
	function codesoup_test_run_actions( string $hook, ...$args ): void {
		$hooks = $GLOBALS['codesoup_test_actions'][ $hook ] ?? array();
		ksort( $hooks );
		foreach ( $hooks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				call_user_func_array( $callback, $args );
			}
		}
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( string $hook, $callback, int $priority = 10, int $accepted_args = 1 ): void {
		unset( $accepted_args );
		$GLOBALS['codesoup_test_filters'][ $hook ][ $priority ][] = $callback;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( string $hook, $value, ...$args ) {
		$hooks = $GLOBALS['codesoup_test_filters'][ $hook ] ?? array();
		ksort( $hooks );
		foreach ( $hooks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$value = call_user_func_array( $callback, array_merge( array( $value ), $args ) );
			}
		}
		return $value;
	}
}

if ( ! function_exists( 'do_action' ) ) {
	function do_action( string $hook, ...$args ): void {
		$GLOBALS['codesoup_test_did_action'][ $hook ] = (int) ( $GLOBALS['codesoup_test_did_action'][ $hook ] ?? 0 ) + 1;
		codesoup_test_run_actions( $hook, ...$args );
	}
}

if ( ! function_exists( 'did_action' ) ) {
	function did_action( string $hook ): int {
		return (int) ( $GLOBALS['codesoup_test_did_action'][ $hook ] ?? 0 );
	}
}

if ( ! function_exists( 'remove_meta_box' ) ) {
	function remove_meta_box( string $id, string $screen, string $context ): void {
		unset( $id, $screen, $context );
	}
}

if ( ! function_exists( 'add_meta_box' ) ) {
	function add_meta_box( string $id, string $title, callable $callback, $screen = null, string $context = 'advanced', string $priority = 'default', $callback_args = null ): void {
		unset( $title, $screen, $context, $priority, $callback_args );
		$GLOBALS['codesoup_test_meta_boxes'][] = array( 'id' => $id, 'callback' => $callback );
	}
}

if ( ! function_exists( 'absint' ) ) {
	function absint( $value ): int {
		return abs( (int) $value );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		if ( is_array( $value ) ) {
			return array_map( 'wp_unslash', $value );
		}
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( string $url ): string {
		return $url;
	}
}

if ( ! function_exists( 'esc_html_e' ) ) {
	function esc_html_e( string $text, ?string $domain = null ): void {
		unset( $domain );
		echo esc_html( $text );
	}
}

if ( ! function_exists( 'esc_attr_e' ) ) {
	function esc_attr_e( string $text, ?string $domain = null ): void {
		unset( $domain );
		echo esc_attr( $text );
	}
}

if ( ! function_exists( 'sanitize_html_class' ) ) {
	function sanitize_html_class( string $class ): string {
		return preg_replace( '/[^a-zA-Z0-9_-]/', '', $class ) ?? '';
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, int $options = 0, int $depth = 512 ) {
		return json_encode( $data, $options, $depth );
	}
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( string $text ): string {
		return $text;
	}
}


if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( string $path = '' ): string {
		return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
	}
}

if ( ! function_exists( 'plugins_url' ) ) {
	function plugins_url( string $path = '', string $plugin = '' ): string {
		unset( $plugin );
		return 'https://example.test/wp-content/plugins/plugin' . ( $path ? '/' . ltrim( $path, '/' ) : '' );
	}
}

if ( ! function_exists( 'get_stylesheet_directory' ) ) {
	function get_stylesheet_directory(): string {
		return sys_get_temp_dir();
	}
}

if ( ! function_exists( 'get_template_directory' ) ) {
	function get_template_directory(): string {
		return sys_get_temp_dir();
	}
}

if ( ! function_exists( 'content_url' ) ) {
	function content_url( string $path = '' ): string {
		return 'https://example.test/wp-content' . ( $path ? '/' . ltrim( $path, '/' ) : '' );
	}
}

if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $key, $value = null, $url = null ) {
		if ( is_array( $key ) ) {
			$args = $key;
			$url  = $value ?? '';
		} else {
			$args = array( $key => $value );
			$url  = $url ?? '';
		}
		$sep = str_contains( (string) $url, '?' ) ? '&' : '?';
		return (string) $url . $sep . http_build_query( $args );
	}
}

if ( ! function_exists( 'wp_safe_redirect' ) ) {
	function wp_safe_redirect( string $url, int $status = 302 ): void {
		unset( $status );
		$GLOBALS['codesoup_test_redirect_url'] = $url;
		if ( ! empty( $GLOBALS['codesoup_test_redirect_exit'] ) ) {
			exit;
		}
		throw new Codesoup_Test_Exit_Exception( 'redirect' );
	}
}

if ( ! function_exists( 'wp_die' ) ) {
	function wp_die( $message = '', $title = '', $args = array() ) {
		unset( $title, $args );
		throw new Codesoup_Test_Exit_Exception( is_string( $message ) ? $message : 'wp_die' );
	}
}

if ( ! function_exists( 'check_admin_referer' ) ) {
	function check_admin_referer( $action = -1, $query_arg = '_wpnonce' ) {
		unset( $query_arg );
		if ( empty( $GLOBALS['codesoup_test_verify_nonce'] ) ) {
			return false;
		}
		$GLOBALS['codesoup_test_did_action']['admin_referer'] = 1;
		return 1;
	}
}

if ( ! function_exists( 'wp_salt' ) ) {
	/**
	 * @param string $scheme Salt scheme.
	 * @return string
	 */
	function wp_salt( string $scheme = 'auth' ): string {
		$salts = $GLOBALS['codesoup_test_salts'] ?? array();
		if ( isset( $salts[ $scheme ] ) ) {
			return (string) $salts[ $scheme ];
		}
		return 'test-salt-' . $scheme;
	}
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( string $option, $default = false ) {
		return $GLOBALS['codesoup_test_options'][ $option ] ?? $default;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( string $option, $value, bool $autoload = true ): bool {
		unset( $autoload );
		$GLOBALS['codesoup_test_options'][ $option ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( string $option ): bool {
		unset( $GLOBALS['codesoup_test_options'][ $option ] );
		return true;
	}
}

if ( ! function_exists( 'post_type_exists' ) ) {
	function post_type_exists( string $post_type ): bool {
		return isset( $GLOBALS['codesoup_test_post_types'][ $post_type ] );
	}
}

if ( ! function_exists( 'register_post_type' ) ) {
	function register_post_type( string $post_type, array $args = array() ): void {
		unset( $args );
		$GLOBALS['codesoup_test_post_types'][ $post_type ] = true;
	}
}

if ( ! function_exists( 'add_post_type_support' ) ) {
	function add_post_type_support( string $post_type, $feature ): void {
		unset( $post_type, $feature );
	}
}

if ( ! class_exists( 'WP_Role' ) ) {
	class WP_Role {
		/** @var array<string, bool> */
		private array $caps = array();

		public function has_cap( string $cap ): bool {
			return isset( $this->caps[ $cap ] );
		}

		public function add_cap( string $cap ): void {
			$this->caps[ $cap ] = true;
		}
	}
}

if ( ! function_exists( 'get_role' ) ) {
	function get_role( string $role ) {
		return $GLOBALS['codesoup_test_roles'][ $role ] ?? null;
	}
}

if ( ! function_exists( 'wp_insert_post' ) ) {
	/**
	 * @param array<string,mixed> $postarr Post data.
	 * @param bool                $wp_error Return WP_Error.
	 * @return int|\WP_Error
	 */
	function wp_insert_post( array $postarr, bool $wp_error = false ) {
		if ( ! empty( $GLOBALS['codesoup_test_insert_post_error'] ) ) {
			$err = new WP_Error( 'insert_fail', 'insert failed' );
			return $wp_error ? $err : 0;
		}
		$id = (int) ( $postarr['ID'] ?? ( count( $GLOBALS['codesoup_test_posts'] ) + 100 ) );
		$GLOBALS['codesoup_test_posts'][ $id ] = new WP_Post(
			array(
				'ID'           => $id,
				'post_type'    => (string) ( $postarr['post_type'] ?? 'post' ),
				'post_content' => (string) ( $postarr['post_content'] ?? '' ),
				'post_name'    => (string) ( $postarr['post_name'] ?? '' ),
			)
		);
		return $id;
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ): bool {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( 'wp_update_post' ) ) {
	/**
	 * @param array<string,mixed> $postarr Post data.
	 * @param bool                $wp_error Return WP_Error.
	 * @return int|\WP_Error
	 */
	function wp_update_post( array $postarr, bool $wp_error = false ) {
		$id = (int) ( $postarr['ID'] ?? 0 );
		if ( ! empty( $GLOBALS['codesoup_test_update_post_error'] ) ) {
			return $wp_error ? new WP_Error( 'update_fail', 'fail' ) : 0;
		}
		if ( isset( $GLOBALS['codesoup_test_posts'][ $id ] ) ) {
			$post = $GLOBALS['codesoup_test_posts'][ $id ];
			if ( isset( $postarr['post_name'] ) ) {
				$post->post_name = (string) $postarr['post_name'];
			}
		}
		return $id;
	}
}

if ( ! function_exists( 'set_post_type' ) ) {
	function set_post_type( int $post_id, string $post_type ) {
		if ( empty( $GLOBALS['codesoup_test_set_post_type_fail'] ) && isset( $GLOBALS['codesoup_test_posts'][ $post_id ] ) ) {
			$GLOBALS['codesoup_test_posts'][ $post_id ]->post_type = $post_type;
			return true;
		}
		return false;
	}
}

if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( array $args = array() ) {
		if ( ! empty( $GLOBALS['codesoup_test_get_posts'] ) ) {
			return $GLOBALS['codesoup_test_get_posts'];
		}
		$type = $args['post_type'] ?? 'post';
		$out  = array();
		foreach ( $GLOBALS['codesoup_test_posts'] as $post ) {
			if ( $post instanceof WP_Post && $post->post_type === $type ) {
				$out[] = $post;
			}
		}
		return $out;
	}
}

if ( ! function_exists( 'get_post_field' ) ) {
	function get_post_field( string $field, $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post ) {
			return '';
		}
		return $post->$field ?? '';
	}
}

if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $post ) {
		if ( is_numeric( $post ) ) {
			$post = get_post( (int) $post );
		}
		return $post instanceof WP_Post ? $post->post_type : false;
	}
}

if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( int $post_id, string $key, $value ): bool {
		$GLOBALS['codesoup_test_post_meta'][ $post_id ][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'wp_enqueue_style' ) ) {
	function wp_enqueue_style( string $handle, string $src = '', array $deps = array(), $ver = false, string $media = 'all' ): void {
		unset( $deps, $ver, $media );
		$GLOBALS['codesoup_test_enqueued']['style'][ $handle ] = $src;
	}
}

if ( ! function_exists( 'wp_enqueue_script' ) ) {
	function wp_enqueue_script( string $handle, string $src = '', array $deps = array(), $ver = false, bool $in_footer = false ): void {
		unset( $deps, $ver, $in_footer );
		$GLOBALS['codesoup_test_enqueued']['script'][ $handle ] = $src;
	}
}

if ( ! function_exists( 'wp_add_inline_style' ) ) {
	function wp_add_inline_style( string $handle, string $data ): void {
		$GLOBALS['codesoup_test_enqueued']['inline'][ $handle ] = $data;
	}
}

if ( ! class_exists( 'WP_Screen' ) ) {
	class WP_Screen {
		public string $id = '';
		public string $base = '';
		public ?string $post_type = null;

		public function remove_help_tabs(): void {
		}
	}
}

if ( ! function_exists( 'get_current_screen' ) ) {
	function get_current_screen() {
		return $GLOBALS['codesoup_test_screen'];
	}
}

if ( ! defined( 'WP_PLUGIN_DIR' ) ) {
	define( 'WP_PLUGIN_DIR', '/tmp/wordpress/wp-content/plugins' );
}

if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', true );
}

if ( ! class_exists( 'ACF_Location' ) ) {
	class ACF_Location {
		public string $name = '';
		public string $label = '';
		public string $category = '';
		public string $object_type = '';

		public function initialize(): void {
		}
	}
}

if ( ! function_exists( 'acf' ) ) {
	function acf() {
		return true;
	}
}

if ( ! function_exists( 'add_menu_page' ) ) {
	function add_menu_page( string $page_title, string $menu_title, string $capability, string $menu_slug, $callback = '', string $icon_url = '', $position = null ): string {
		unset( $page_title, $menu_title, $capability, $callback, $icon_url, $position );
		return 'toplevel_page_' . $menu_slug;
	}
}

if ( ! function_exists( 'selected' ) ) {
	function selected( $selected, $current, bool $echo = true ) {
		$result = (string) $selected === (string) $current ? ' selected="selected"' : '';
		if ( $echo ) {
			echo $result;
		}
		return $result;
	}
}

if ( ! function_exists( 'add_submenu_page' ) ) {
	function add_submenu_page( string $parent_slug, string $page_title, string $menu_title, string $capability, string $menu_slug, $callback = '', ?int $position = null ): string {
		unset( $page_title, $menu_title, $capability, $position );
		$GLOBALS['codesoup_test_submenus'][] = array(
			'parent_slug' => $parent_slug,
			'menu_slug'   => $menu_slug,
			'callback'    => $callback,
		);
		return $parent_slug . '_page_' . $menu_slug;
	}
}

if ( ! class_exists( 'WP_Admin_Bar' ) ) {
	class WP_Admin_Bar {
		/**
		 * @var array<int, array<string, mixed>>
		 */
		public array $nodes = array();

		/**
		 * @param array<string, mixed> $args Node arguments.
		 */
		public function add_node( array $args ): void {
			$this->nodes[] = $args;
		}
	}
}

if ( ! function_exists( 'is_admin_bar_showing' ) ) {
	function is_admin_bar_showing(): bool {
		return ! isset( $GLOBALS['codesoup_test_admin_bar_showing'] ) || (bool) $GLOBALS['codesoup_test_admin_bar_showing'];
	}
}

if ( ! function_exists( 'acf_register_location_type' ) ) {
	function acf_register_location_type( string $class_name ): void {
		if ( isset( $GLOBALS['codesoup_test_acf_register'] ) && ! $GLOBALS['codesoup_test_acf_register'] ) {
			return;
		}
		$GLOBALS['codesoup_test_acf_locations'][] = $class_name;
	}
}

if ( ! function_exists( 'get_fields' ) ) {
	function get_fields( $post_id ) {
		unset( $post_id );
		if ( ! empty( $GLOBALS['codesoup_test_hide_get_fields'] ) ) {
			return null;
		}
		return $GLOBALS['codesoup_test_acf_fields'] ?? array();
	}
}

if ( ! function_exists( 'get_field' ) ) {
	function get_field( string $name, $post_id ) {
		unset( $post_id );
		return $GLOBALS['codesoup_test_acf_field_values'][ $name ] ?? false;
	}
}