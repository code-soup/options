<?php
/**
 * Content cipher unit tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Content_Cipher;
use PHPUnit\Framework\TestCase;

final class ContentCipherTest extends TestCase {

	protected function tearDown(): void {
		$GLOBALS['codesoup_test_options'] = array();
		$GLOBALS['codesoup_test_salts']   = array();
		parent::tearDown();
	}

	public function test_round_trip_whole_serialized_blob(): void {
		$serialized = maybe_serialize(
			array(
				'api_key' => 'secret-value-123',
				'nested'  => array( 'a' => 1 ),
			)
		);

		$stored = Content_Cipher::encrypt_for_storage( $serialized, 'demo', 'api-settings' );

		$this->assertStringStartsWith( Content_Cipher::ENVELOPE_PREFIX, $stored );
		$this->assertStringNotContainsString( 'secret-value-123', $stored );

		$opened = Content_Cipher::decrypt_from_storage( $stored, 'demo', 'api-settings' );
		$this->assertIsString( $opened );
		$this->assertSame( $serialized, $opened );
		$this->assertSame(
			array(
				'api_key' => 'secret-value-123',
				'nested'  => array( 'a' => 1 ),
			),
			maybe_unserialize( $opened )
		);
	}

	public function test_legacy_plaintext_passthrough(): void {
		$legacy = maybe_serialize( array( 'plain' => true ) );
		$this->assertFalse( Content_Cipher::is_encrypted( $legacy ) );
		$this->assertSame( $legacy, Content_Cipher::decrypt_from_storage( $legacy, 'demo', 'general' ) );
	}

	public function test_tampered_ciphertext_returns_false(): void {
		$stored = Content_Cipher::encrypt_for_storage( maybe_serialize( array( 'x' => 1 ) ), 'demo', 'general' );
		$tampered = substr( $stored, 0, -4 ) . 'AAAA';
		$this->assertFalse( Content_Cipher::decrypt_from_storage( $tampered, 'demo', 'general' ) );
	}

	public function test_different_page_ids_derive_distinct_keys(): void {
		$serialized = maybe_serialize( array( 'k' => 'v' ) );
		$a          = Content_Cipher::encrypt_for_storage( $serialized, 'inst', 'page-a' );
		$b          = Content_Cipher::encrypt_for_storage( $serialized, 'inst', 'page-b' );
		$this->assertNotSame( $a, $b );
	}

	public function test_master_key_uses_wp_salt_by_default(): void {
		$GLOBALS['codesoup_test_salts']['secure_auth'] = 'salt-one';
		$key_one                                       = Content_Cipher::derive_key( 'k', 'page' );

		$GLOBALS['codesoup_test_salts']['secure_auth'] = 'salt-two';
		$key_two                                       = Content_Cipher::derive_key( 'k', 'page' );

		$this->assertNotSame( $key_one, $key_two );
	}
}