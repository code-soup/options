<?php
/**
 * Manager unit tests (static helpers and registry).
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Manager;
use PHPUnit\Framework\TestCase;

final class ManagerTest extends TestCase {

	protected function tearDown(): void {
		foreach ( array_keys( Manager::get_all() ) as $instance_key ) {
			Manager::destroy( $instance_key );
		}
		parent::tearDown();
	}

	public function test_create_returns_singleton_per_instance_key(): void {
		$first  = Manager::create( 'unit_singleton', $this->minimal_config() );
		$second = Manager::create( 'unit_singleton', array( 'menu' => array( 'label' => 'Other' ) ) );

		$this->assertSame( $first, $second );
	}

	public function test_get_returns_null_for_unknown_instance(): void {
		$this->assertNull( Manager::get( 'does_not_exist_' . uniqid() ) );
	}

	public function test_destroy_removes_instance(): void {
		$key = 'destroy_me';
		Manager::create( $key, $this->minimal_config() );

		$this->assertInstanceOf( Manager::class, Manager::get( $key ) );
		$this->assertTrue( Manager::destroy( $key ) );
		$this->assertNull( Manager::get( $key ) );
		$this->assertFalse( Manager::destroy( $key ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function normalize_slug_provider(): array {
		return array(
			'dashes'      => array( 'My_Settings_Page', 'my-settings-page' ),
			'underscores' => array( 'foo__bar', 'foo-bar' ),
			'trim'        => array( '-edge-', 'edge' ),
		);
	}

	/**
	 * @dataProvider normalize_slug_provider
	 */
	public function test_normalize_slug( string $input, string $expected ): void {
		$this->assertSame( $expected, Manager::normalize_slug( $input ) );
	}

	public function test_debug_reports_missing_instance(): void {
		$result = Manager::debug( 'missing_instance_key' );

		$this->assertFalse( $result['success'] );
		$this->assertArrayHasKey( 'error', $result );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function minimal_config(): array {
		return array(
			'integrations' => array(
				'acf' => array(
					'enabled' => false,
				),
			),
			'ui'           => array(
				'mode' => 'pages',
			),
		);
	}
}