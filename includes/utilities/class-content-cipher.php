<?php
/**
 * At-rest encryption for options post_content blobs.
 *
 * @package CodeSoup\Options
 */

namespace CodeSoup\Options;

defined( 'ABSPATH' ) || die;

/**
 * Content_Cipher class
 *
 * CSOPTv1 envelope using libsodium secretbox (WordPress wp_sodium_* helpers).
 *
 * @since 1.4.0
 */
class Content_Cipher {

	/**
	 * Stored ciphertext prefix in post_content.
	 */
	public const ENVELOPE_PREFIX = 'CSOPTv1:';

	/**
	 * WP options key for optional site-specific master material.
	 */
	public const OPTION_ENCRYPTION_KEY = 'codesoup_options_encryption_key';

	/**
	 * HKDF info prefix.
	 */
	private const HKDF_INFO_PREFIX = 'codesoup-options-v1|';

	/**
	 * Whether post_content uses the CSOPTv1 envelope.
	 *
	 * @param string $post_content Raw post_content.
	 * @return bool
	 */
	public static function is_encrypted( string $post_content ): bool {
		return str_starts_with( $post_content, self::ENVELOPE_PREFIX );
	}

	/**
	 * Encrypt serialized options for database storage.
	 *
	 * @param string $serialized Serialized options (maybe_serialize output).
	 * @param string $instance_key Manager instance key.
	 * @param string $page_id      Page identifier.
	 * @return string Encrypted envelope string.
	 */
	public static function encrypt_for_storage( string $serialized, string $instance_key, string $page_id ): string {
		$key   = self::derive_key( $instance_key, $page_id );
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );

		$ciphertext = self::secretbox( $serialized, $nonce, $key );

		$payload = $nonce . $ciphertext;
		$encoded = self::bin2base64( $payload );

		return self::ENVELOPE_PREFIX . $encoded;
	}

	/**
	 * Decrypt post_content to serialized plaintext.
	 *
	 * @param string $post_content Raw post_content.
	 * @param string $instance_key Manager instance key.
	 * @param string $page_id      Page identifier.
	 * @return string|false Serialized string on success, false on failure.
	 */
	public static function decrypt_from_storage( string $post_content, string $instance_key, string $page_id ) {
		if ( ! self::is_encrypted( $post_content ) ) {
			return $post_content;
		}

		$encoded = substr( $post_content, strlen( self::ENVELOPE_PREFIX ) );
		$binary  = self::base642bin( $encoded );

		if ( false === $binary || strlen( $binary ) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
			return false;
		}

		$nonce      = substr( $binary, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$ciphertext = substr( $binary, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$key        = self::derive_key( $instance_key, $page_id );

		return self::secretbox_open( $ciphertext, $nonce, $key );
	}

	/**
	 * Resolve master key material (before HKDF).
	 *
	 * Order: CODESOUP_OPTIONS_ENCRYPTION_KEY → persisted option → wp_salt( 'secure_auth' ).
	 *
	 * @param string $instance_key Manager instance key.
	 * @param string $page_id      Page identifier.
	 * @return string
	 */
	public static function get_master_key_material( string $instance_key, string $page_id ): string {
		if ( defined( 'CODESOUP_OPTIONS_ENCRYPTION_KEY' ) && is_string( CODESOUP_OPTIONS_ENCRYPTION_KEY ) && '' !== CODESOUP_OPTIONS_ENCRYPTION_KEY ) {
			$master = CODESOUP_OPTIONS_ENCRYPTION_KEY;
		} else {
			$stored = get_option( self::OPTION_ENCRYPTION_KEY, '' );
			if ( is_string( $stored ) && '' !== $stored ) {
				$master = $stored;
			} else {
				$master = wp_salt( 'secure_auth' );
			}
		}

		/**
		 * Filter master key material before HKDF derivation.
		 *
		 * @param string $master       Master key material.
		 * @param string $instance_key Manager instance key.
		 * @param string $page_id      Page identifier.
		 */
		return (string) apply_filters( 'codesoup_options_encryption_key_material', $master, $instance_key, $page_id );
	}

	/**
	 * Persist a random site key in wp_options (skipped when wp-config constant is set).
	 *
	 * Call before the first encrypted save when integrators want a stable key distinct from salts.
	 *
	 * @return void
	 */
	public static function maybe_persist_site_encryption_key(): void {
		if ( defined( 'CODESOUP_OPTIONS_ENCRYPTION_KEY' ) && is_string( CODESOUP_OPTIONS_ENCRYPTION_KEY ) && '' !== CODESOUP_OPTIONS_ENCRYPTION_KEY ) {
			return;
		}

		$stored = get_option( self::OPTION_ENCRYPTION_KEY, '' );
		if ( is_string( $stored ) && '' !== $stored ) {
			return;
		}

		update_option( self::OPTION_ENCRYPTION_KEY, bin2hex( random_bytes( 32 ) ), false );
	}

	/**
	 * Derive a 32-byte secretbox key for one page.
	 *
	 * @param string $instance_key Manager instance key.
	 * @param string $page_id      Page identifier.
	 * @return string Binary key.
	 */
	public static function derive_key( string $instance_key, string $page_id ): string {
		$master = self::get_master_key_material( $instance_key, $page_id );
		$info   = self::HKDF_INFO_PREFIX . $instance_key . '|' . $page_id;

		$key = hash_hkdf( 'sha256', $master, SODIUM_CRYPTO_SECRETBOX_KEYBYTES, $info );

		return $key;
	}

	/**
	 * Encrypt plaintext with libsodium secretbox.
	 *
	 * @param string $message   Plaintext.
	 * @param string $nonce     Nonce.
	 * @param string $key       Binary key.
	 * @return string Ciphertext (no nonce).
	 */
	private static function secretbox( string $message, string $nonce, string $key ): string {
		if ( function_exists( 'wp_sodium_crypto_secretbox' ) ) {
			return wp_sodium_crypto_secretbox( $message, $nonce, $key );
		}

		return sodium_crypto_secretbox( $message, $nonce, $key );
	}

	/**
	 * Decrypt secretbox ciphertext.
	 *
	 * @param string $ciphertext Ciphertext (no nonce).
	 * @param string $nonce      Nonce.
	 * @param string $key        Binary key.
	 * @return string|false Plaintext.
	 */
	private static function secretbox_open( string $ciphertext, string $nonce, string $key ) {
		if ( function_exists( 'wp_sodium_crypto_secretbox_open' ) ) {
			return wp_sodium_crypto_secretbox_open( $ciphertext, $nonce, $key );
		}

		return sodium_crypto_secretbox_open( $ciphertext, $nonce, $key );
	}

	/**
	 * Encode raw bytes as base64.
	 *
	 * @param string $binary Raw bytes.
	 * @return string Base64.
	 */
	private static function bin2base64( string $binary ): string {
		if ( function_exists( 'wp_sodium_bin2base64' ) ) {
			return wp_sodium_bin2base64( $binary, SODIUM_BASE64_VARIANT_ORIGINAL );
		}

		return sodium_bin2base64( $binary, SODIUM_BASE64_VARIANT_ORIGINAL );
	}

	/**
	 * Decode base64 payload to raw bytes.
	 *
	 * @param string $encoded Base64 payload.
	 * @return string|false Raw bytes.
	 */
	private static function base642bin( string $encoded ) {
		if ( function_exists( 'wp_sodium_base642bin' ) ) {
			return wp_sodium_base642bin( $encoded, SODIUM_BASE64_VARIANT_ORIGINAL );
		}

		return sodium_base642bin( $encoded, SODIUM_BASE64_VARIANT_ORIGINAL );
	}
}
