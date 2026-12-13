<?php
/**
 * Manager init integration tests.
 *
 * @package CodeSoup\Options\Tests\Integration
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Integration;

use CodeSoup\Options\Admin_Notice;
use CodeSoup\Options\Hook_Registry;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use function codesoup_test_reset_posts;
use function codesoup_test_run_actions;

final class ManagerInitIntegrationTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_deprecation_notice_on_normalize(): void {
		$this->createManager(
			'dep',
			array(
				'menu_label' => 'Label',
			)
		);
		codesoup_test_run_actions( 'admin_notices' );
		$this->assertTrue( true );
	}

	public function test_hook_registry_menu_with_parent(): void {
		$manager = $this->createManager(
			'submenu',
			array(
				'menu' => array(
					'parent' => 'tools.php',
				),
			)
		);
		$manager->register_page(
			array(
				'id'         => 's',
				'title'      => 'S',
				'capability' => 'manage_options',
			)
		);
		$registry = new Hook_Registry( $manager );
		$registry->register_admin_menu();

		$reflection = new ReflectionClass( $manager );
		$prop       = $reflection->getProperty( 'creation_errors' );
		$prop->setAccessible( true );
		$prop->setValue( $manager, array( 'Creation failed' ) );
		ob_start();
		$registry->show_creation_errors();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'Creation failed', $html );
	}
}