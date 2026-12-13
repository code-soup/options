<?php
/**
 * Minimal WordPress function stubs for unit and integration tests.
 *
 * @package CodeSoup\Options\Tests
 */

declare(strict_types=1);

if ( ! function_exists( '__' ) ) {
	/**
	 * @param string $text Text.
	 * @return string
	 */
	function __( string $text, ?string $domain = null ): string {
		return $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	/**
	 * @param string $text Text.
	 * @return string
	 */
	function esc_html__( string $text, ?string $domain = null ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	/**
	 * @param string $text Text.
	 * @return string
	 */
	function esc_html( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	/**
	 * @param string $key Key.
	 * @return string
	 */
	function sanitize_key( string $key ): string {
		$key = strtolower( $key );
		return preg_replace( '/[^a-z0-9_\-]/', '', $key ) ?? '';
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * @param string $text Text.
	 * @return string
	 */
	function sanitize_text_field( string $text ): string {
		return trim( strip_tags( $text ) );
	}
}

if ( ! function_exists( 'sanitize_title' ) ) {
	/**
	 * @param string $title Title.
	 * @return string
	 */
	function sanitize_title( string $title ): string {
		$title = strtolower( $title );
		$title = preg_replace( '/[^a-z0-9\-]+/', '-', $title ) ?? '';
		return trim( $title, '-' );
	}
}

if ( ! function_exists( 'get_post_types' ) ) {
	/**
	 * @param array<string,mixed> $args Args.
	 * @param string              $output Output.
	 * @return array<int|string,string>
	 */
	function get_post_types( array $args = array(), string $output = 'names' ): array {
		unset( $args, $output );
		if ( isset( $GLOBALS['codesoup_test_post_type_names'] ) ) {
			return $GLOBALS['codesoup_test_post_type_names'];
		}
		return array();
	}
}

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * @param string               $hook Hook.
	 * @param callable|string|array $callback Callback.
	 * @param int                  $priority Priority.
	 * @param int                  $accepted_args Args.
	 * @return void
	 */
	function add_action( string $hook, $callback, int $priority = 10, int $accepted_args = 1 ): void {
		unset( $accepted_args );
		$GLOBALS['codesoup_test_actions'][ $hook ][ $priority ][] = $callback;
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	/**
	 * @return bool
	 */
	function is_admin(): bool {
		return (bool) ( $GLOBALS['codesoup_test_is_admin'] ?? false );
	}
}

if ( ! function_exists( 'maybe_serialize' ) ) {
	/**
	 * @param mixed $data Data.
	 * @return mixed
	 */
	function maybe_serialize( $data ) {
		if ( is_array( $data ) || is_object( $data ) ) {
			return serialize( $data );
		}
		return $data;
	}
}

if ( ! function_exists( 'maybe_unserialize' ) ) {
	/**
	 * @param mixed $data Data.
	 * @return mixed
	 */
	function maybe_unserialize( $data ) {
		if ( ! is_string( $data ) ) {
			return $data;
		}
		$unserialized = @unserialize( $data );
		return false === $unserialized ? $data : $unserialized;
	}
}

if ( ! function_exists( 'wp_normalize_path' ) ) {
	function wp_normalize_path( string $path ): string {
		return str_replace( '\\', '/', $path );
	}
}

if ( ! function_exists( 'trailingslashit' ) ) {
	/**
	 * @param string $string String.
	 * @return string
	 */
	function trailingslashit( string $string ): string {
		return rtrim( $string, '/\\' ) . '/';
	}
}

if ( ! function_exists( 'wp_verify_nonce' ) ) {
	/**
	 * @param string $nonce Nonce.
	 * @param string $action Action.
	 * @return false|int
	 */
	function wp_verify_nonce( string $nonce, string $action ) {
		unset( $nonce, $action );
		return ! empty( $GLOBALS['codesoup_test_verify_nonce'] ) ? 1 : false;
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	/**
	 * @param string $capability Capability.
	 * @return bool
	 */
	function current_user_can( string $capability ): bool {
		$map = $GLOBALS['codesoup_test_capabilities'] ?? null;
		if ( is_array( $map ) ) {
			return ! empty( $map[ $capability ] );
		}
		return (bool) ( $GLOBALS['codesoup_test_user_can'] ?? true );
	}
}

if ( ! function_exists( 'get_post' ) ) {
	/**
	 * @param int $post_id Post ID.
	 * @return \WP_Post|null
	 */
	function get_post( int $post_id ) {
		return $GLOBALS['codesoup_test_posts'][ $post_id ] ?? null;
	}
}

if ( ! function_exists( 'get_post_meta' ) ) {
	/**
	 * @param int    $post_id Post ID.
	 * @param string $key Meta key.
	 * @param bool   $single Single.
	 * @return mixed
	 */
	function get_post_meta( int $post_id, string $key = '', bool $single = false ) {
		$meta = $GLOBALS['codesoup_test_post_meta'][ $post_id ] ?? array();
		if ( '' === $key ) {
			return $meta;
		}
		if ( ! isset( $meta[ $key ] ) ) {
			return $single ? '' : array();
		}
		return $single ? $meta[ $key ] : array( $meta[ $key ] );
	}
}

if ( ! function_exists( 'clean_post_cache' ) ) {
	/**
	 * @param int $post_id Post ID.
	 * @return void
	 */
	function clean_post_cache( int $post_id ): void {
	}
}

if ( ! class_exists( 'WP_Post' ) ) {
	/**
	 * Minimal post object for tests.
	 */
	class WP_Post {
		/** @var int */
		public $ID;
		/** @var string */
		public $post_type;
		/** @var string */
		public $post_content;
		/** @var string */
		public $post_name;
		/** @var string */
		public $post_title;

		/**
		 * @param array<string,mixed> $args Args.
		 */
		public function __construct( array $args = array() ) {
			$this->ID           = (int) ( $args['ID'] ?? 0 );
			$this->post_type    = (string) ( $args['post_type'] ?? 'post' );
			$this->post_content = (string) ( $args['post_content'] ?? '' );
			$this->post_name    = (string) ( $args['post_name'] ?? '' );
			$this->post_title   = (string) ( $args['post_title'] ?? '' );
		}
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	/**
	 * Minimal error object for tests.
	 */
	class WP_Error {
		/** @var string */
		public $code;
		/** @var string */
		public $message;

		/**
		 * @param string $code Code.
		 * @param string $message Message.
		 */
		public function __construct( string $code, string $message ) {
			$this->code    = $code;
			$this->message = $message;
		}

		public function get_error_message(): string {
			return $this->message;
		}
	}
}

/**
 * Reset in-memory post fixtures between tests.
 */
function codesoup_test_reset_posts(): void {
	$GLOBALS['codesoup_test_posts']           = array();
	$GLOBALS['codesoup_test_post_meta']       = array();
	$GLOBALS['codesoup_test_wpdb_updates']    = array();
	$GLOBALS['codesoup_test_actions']         = array();
	$GLOBALS['codesoup_test_filters']         = array();
	$GLOBALS['codesoup_test_options']         = array();
	$GLOBALS['codesoup_test_post_types']      = array();
	$GLOBALS['codesoup_test_roles']           = array();
	$GLOBALS['codesoup_test_is_admin']        = false;
	$GLOBALS['codesoup_test_user_can']        = true;
	unset( $GLOBALS['codesoup_test_capabilities'] );
	$GLOBALS['codesoup_test_verify_nonce']    = true;
	$GLOBALS['codesoup_test_acf_available']   = false;
	$GLOBALS['codesoup_test_acf_fields']      = array();
	$GLOBALS['codesoup_test_did_action']      = array();
	$GLOBALS['codesoup_test_redirect_url']    = null;
	$GLOBALS['codesoup_test_enqueued']        = array( 'style' => array(), 'script' => array() );
	$GLOBALS['codesoup_test_meta_boxes']      = array();
	$GLOBALS['codesoup_test_screen']          = null;
	$GLOBALS['codesoup_test_get_posts']       = array();
	$GLOBALS['codesoup_test_wpdb_update_fail'] = false;
	$GLOBALS['codesoup_test_salts']            = array();
	$GLOBALS['pagenow']                       = 'index.php';
	$_GET                                     = array();
	$_POST                                    = array();
}

codesoup_test_reset_posts();

if ( ! class_exists( 'wpdb' ) ) {
	/**
	 * Minimalwpdb stub for save_options tests.
	 */
	class wpdb {
		/** @var string */
		public $posts = 'wp_posts';

		/** @var string */
		public $options = 'wp_options';

		/** @var array<int, mixed> */
		private array $last_prepare_args = array();

		/**
		 * @param string    $query Query.
		 * @param mixed     ...$args Args.
		 * @return string
		 */
		public function prepare( string $query, ...$args ): string {
			$this->last_prepare_args = $args;
			return $query;
		}

		/**
		 * @param string $query Query.
		 * @return int|string|null
		 */
		public function get_var( string $query ) {
			unset( $query );

			if ( count( $this->last_prepare_args ) < 2 ) {
				return null;
			}

			$post_name = (string) $this->last_prepare_args[0];
			$post_type = (string) $this->last_prepare_args[1];

			foreach ( $GLOBALS['codesoup_test_posts'] as $post ) {
				if ( ! $post instanceof WP_Post ) {
					continue;
				}
				if ( $post->post_name === $post_name && $post->post_type === $post_type ) {
					return (string) $post->ID;
				}
			}

			return null;
		}

		/**
		 * @param string               $table Table.
		 * @param array<string,mixed>  $data Data.
		 * @param array<string,mixed>  $where Where.
		 * @param array<int,string>    $format Format.
		 * @param array<int,string>    $where_format Where format.
		 * @return int|false
		 */
		/**
		 * @param string $query Query.
		 * @return int|false
		 */
		public function query( string $query ) {
			unset( $query );
			return 1;
		}

		public function update( string $table, array $data, array $where, array $format = array(), array $where_format = array() ) {
			unset( $format, $where_format );
			if ( ! empty( $GLOBALS['codesoup_test_wpdb_update_fail'] ) ) {
				return false;
			}
			$GLOBALS['codesoup_test_wpdb_updates'][] = compact( 'table', 'data', 'where' );
			if ( isset( $where['ID'], $GLOBALS['codesoup_test_posts'][ (int) $where['ID'] ] ) ) {
				$post = $GLOBALS['codesoup_test_posts'][ (int) $where['ID'] ];
				if ( isset( $data['post_content'] ) ) {
					$post->post_content = (string) $data['post_content'];
				}
				if ( isset( $data['post_name'] ) ) {
					$post->post_name = (string) $data['post_name'];
				}
				return 1;
			}
			return false;
		}
	}
}

if ( ! isset( $GLOBALS['wpdb'] ) ) {
	$GLOBALS['wpdb'] = new wpdb();
}