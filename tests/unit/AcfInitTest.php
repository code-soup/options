<?php
/**
 * ACF Init integration tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Integrations\ACF\Init;
use CodeSoup\Options\Manager;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use WP_Post;
use function codesoup_test_reset_posts;
use function codesoup_test_run_actions;

final class AcfInitTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_static_helpers_and_missing_notice(): void {
		$this->assertTrue( Init::is_available() );
		$this->assertNotEmpty( Init::get_name() );
		$manager = $this->createManager( 'acf', array( 'integrations' => array( 'acf' => array( 'enabled' => true ) ) ) );
		$init    = $manager->get_integration( 'acf' );
		$this->assertInstanceOf( Init::class, $init );
		ob_start();
		$init->show_acf_missing_notice();
		$this->assertStringContainsString( 'Advanced Custom Fields', ob_get_clean() );
	}

	public function test_register_hooks_and_save_options(): void {
		$manager = $this->createManager( 'acf_save', array( 'integrations' => array( 'acf' => array( 'enabled' => true ) ) ) );
		$init    = $manager->get_integration( 'acf' );
		$init->register_hooks();
		codesoup_test_run_actions( 'acf/init' );
		$this->assertNotEmpty( $GLOBALS['codesoup_test_acf_locations'] ?? array() );

		$post_id = 88;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'        => $post_id,
				'post_type' => $manager->get_post_type(),
			)
		);
		$GLOBALS['codesoup_test_post_meta'][ $post_id ][ \CodeSoup\Options\Manager::META_KEY_CAPABILITY ] = 'manage_options';
		$GLOBALS['codesoup_test_acf_fields'] = array( 'field' => 'val' );
		$init->save_options( $post_id );
		$this->assertStringContainsString( 'field', $GLOBALS['codesoup_test_posts'][ $post_id ]->post_content );
	}

	public function test_get_option_and_clear_registry(): void {
		$manager = $this->createManager( 'acf_get', array( 'integrations' => array( 'acf' => array( 'enabled' => true ) ) ) );
		$init    = $manager->get_integration( 'acf' );
		$manager->register_page(
			array(
				'id'         => 'g',
				'title'      => 'G',
				'capability' => 'manage_options',
			)
		);
		$post_id = 90;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'        => $post_id,
				'post_type' => $manager->get_post_type(),
				'post_name' => $manager->get_post_manager()->get_post_name( 'g' ),
			)
		);
		$GLOBALS['codesoup_test_acf_field_values']['color'] = 'blue';
		$this->assertSame( 'blue', $init->get_option( 'g', 'color', 'red' ) );
		$init->clear_location_registry( 'acf_get' );
		Manager::destroy( 'acf_get' );
	}
}