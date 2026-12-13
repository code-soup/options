<?php
/**
 * Native post_content encryption integration tests.
 *
 * @package CodeSoup\Options\Tests\Integration
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Integration;

use CodeSoup\Options\Content_Cipher;
use CodeSoup\Options\Manager;
use WP_Post;
use function codesoup_test_reset_posts;

final class OptionsEncryptionIntegrationTest extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		codesoup_test_reset_posts();
		foreach ( array_keys( Manager::get_all() ) as $instance_key ) {
			Manager::destroy( $instance_key );
		}
	}

	protected function tearDown(): void {
		codesoup_test_reset_posts();
		foreach ( array_keys( Manager::get_all() ) as $instance_key ) {
			Manager::destroy( $instance_key );
		}
		parent::tearDown();
	}

	private function create_native_manager( string $key ): Manager {
		return Manager::create(
			$key,
			array(
				'integrations' => array( 'acf' => array( 'enabled' => false ) ),
				'ui'           => array( 'mode' => 'pages' ),
			)
		);
	}

	private function seed_post( Manager $manager, int $post_id, string $page_id, ?string $content = null ): void {
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'           => $post_id,
				'post_type'    => $manager->get_post_type(),
				'post_name'    => $manager->get_post_manager()->get_post_name( $page_id ),
				'post_content' => $content ?? '',
			)
		);
		$GLOBALS['codesoup_test_post_meta'][ $post_id ] = array(
			Manager::META_KEY_CAPABILITY => 'manage_options',
		);
	}

	public function test_encrypted_page_round_trip_hides_plaintext_in_db(): void {
		$manager = $this->create_native_manager( 'enc_rt' );
		$manager->register_page(
			array(
				'id'              => 'api_settings',
				'title'           => 'API',
				'capability'      => 'manage_options',
				'encrypt_at_rest' => true,
			)
		);

		$post_id = 501;
		$this->seed_post( $manager, $post_id, 'api_settings' );

		$secret = 'super-secret-token';
		$result = $manager->save_options(
			array(
				'post_id' => $post_id,
				'nonce'   => 'valid',
				'data'    => array(
					'token' => $secret,
				),
			)
		);

		$this->assertTrue( $result );
		$blob = $GLOBALS['codesoup_test_posts'][ $post_id ]->post_content;
		$this->assertStringStartsWith( Content_Cipher::ENVELOPE_PREFIX, $blob );
		$this->assertStringNotContainsString( $secret, $blob );

		$this->assertSame(
			array( 'token' => $secret ),
			$manager->get_options( 'api_settings' )
		);
	}

	public function test_legacy_plaintext_readable_when_flag_on(): void {
		$manager = $this->create_native_manager( 'enc_legacy' );
		$manager->register_page(
			array(
				'id'              => 'secure',
				'title'           => 'Secure',
				'capability'      => 'manage_options',
				'encrypt_at_rest' => true,
			)
		);

		$post_id = 502;
		$legacy  = maybe_serialize( array( 'old' => 'data' ) );
		$this->seed_post( $manager, $post_id, 'secure', $legacy );

		$this->assertSame( array( 'old' => 'data' ), $manager->get_options( 'secure' ) );
	}

	public function test_decrypt_envelope_when_encrypt_flag_off(): void {
		$manager = $this->create_native_manager( 'enc_off' );
		$manager->register_page(
			array(
				'id'              => 'secure',
				'title'           => 'Secure',
				'capability'      => 'manage_options',
				'encrypt_at_rest' => false,
			)
		);

		$serialized = maybe_serialize( array( 'keep' => 'value' ) );
		$envelope   = Content_Cipher::encrypt_for_storage( $serialized, 'enc_off', 'secure' );

		$post_id = 503;
		$this->seed_post( $manager, $post_id, 'secure', $envelope );

		$this->assertSame( array( 'keep' => 'value' ), $manager->get_options( 'secure' ) );
		$this->assertFalse( $manager->is_encryption_enabled_for_page( 'secure' ) );
	}

	public function test_encryption_disabled_when_acf_integration_active(): void {
		$manager = Manager::create(
			'enc_acf',
			array(
				'integrations' => array( 'acf' => array( 'enabled' => true ) ),
				'ui'           => array( 'mode' => 'pages' ),
			)
		);

		$manager->register_page(
			array(
				'id'              => 'secure',
				'title'           => 'Secure',
				'capability'      => 'manage_options',
				'encrypt_at_rest' => true,
			)
		);

		$this->assertFalse( $manager->is_native_encryption_available() );
		$this->assertFalse( $manager->is_encryption_enabled_for_page( 'secure' ) );

		$post_id = 504;
		$this->seed_post( $manager, $post_id, 'secure' );

		$plain = 'still-visible';
		$manager->save_options(
			array(
				'post_id' => $post_id,
				'nonce'   => 'valid',
				'data'    => array( 'token' => $plain ),
			)
		);

		$this->assertStringContainsString( $plain, $GLOBALS['codesoup_test_posts'][ $post_id ]->post_content );
	}

	public function test_before_save_filter_runs_before_encrypt(): void {
		$manager = $this->create_native_manager( 'enc_filter' );
		$manager->register_page(
			array(
				'id'              => 'secure',
				'title'           => 'Secure',
				'capability'      => 'manage_options',
				'encrypt_at_rest' => true,
			)
		);

		add_filter(
			'codesoup_options_before_save',
			static function ( array $data ): array {
				unset( $data['drop'] );
				return $data;
			}
		);

		$post_id = 505;
		$this->seed_post( $manager, $post_id, 'secure' );

		$manager->save_options(
			array(
				'post_id' => $post_id,
				'nonce'   => 'valid',
				'data'    => array(
					'keep' => 'yes',
					'drop' => 'remove-me',
				),
			)
		);

		$this->assertSame(
			array( 'keep' => 'yes' ),
			$manager->get_options( 'secure' )
		);
	}
}