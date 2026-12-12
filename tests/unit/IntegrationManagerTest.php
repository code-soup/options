<?php
/**
 * Integration_Manager tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Integration_Manager;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;

final class IntegrationManagerTest extends TestCase {
	use ManagerTestTrait;

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_has_active_integrations(): void {
		$this->assertFalse( Integration_Manager::has_active_integrations( array() ) );
		$this->assertTrue( Integration_Manager::has_active_integrations( array( 'acf' => array( 'enabled' => true ) ) ) );
		$this->assertFalse( Integration_Manager::has_active_integrations( array( 'acf' => array( 'enabled' => false ) ) ) );
	}

	public function test_load_acf_integration_when_enabled(): void {
		$manager = $this->createManager( 'acf_on', array( 'integrations' => array( 'acf' => array( 'enabled' => true ) ) ) );
		$this->assertTrue( $manager->has_integration( 'acf' ) );
		$manager->get_integration( 'acf' )?->register_hooks();
	}

	public function test_load_skips_invalid_config(): void {
		$manager = $this->createManager(
			'bad_int',
			array(
				'integrations' => array(
					'broken' => array( 'enabled' => true, 'class' => 123 ),
					'missing' => array( 'enabled' => true ),
					'invalid' => array( 'enabled' => true, 'class' => 'Not\A\Real\Class' ),
				),
			)
		);
		$this->assertFalse( $manager->has_integration( 'broken' ) );
	}
}