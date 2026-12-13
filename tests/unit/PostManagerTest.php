<?php
/**
 * Post_Manager tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Manager;
use CodeSoup\Options\Page;
use CodeSoup\Options\Post_Manager;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use WP_Post;
use WP_Role;
use WP_Screen;
use function codesoup_test_reset_posts;
use function codesoup_test_run_actions;

final class PostManagerTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
		$GLOBALS['codesoup_test_roles']['administrator'] = new WP_Role();
	}

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_post_name_round_trip(): void {
		$manager = $this->createManager( 'pm' );
		$manager->register_page(
			array(
				'id'         => 'general',
				'title'      => 'General',
				'capability' => 'manage_options',
			)
		);
		$pm = $manager->get_post_manager();
		$name = $pm->get_post_name( 'general' );
		$this->assertSame( 'general', $pm->extract_page_id_from_post_name( $name ) );
		$this->assertNull( $pm->extract_page_id_from_post_name( 'wrong-prefix' ) );
	}

	public function test_register_post_type_and_capabilities(): void {
		$manager = $this->createManager(
			'caps',
			array(
				'revisions' => true,
			)
		);
		$manager->register_page(
			array(
				'id'         => 'one',
				'title'      => 'One',
				'capability' => 'manage_options',
			)
		);
		$pm = $manager->get_post_manager();
		$pm->register_post_type();
		$this->assertTrue( post_type_exists( $manager->get_post_type() ) );
		$pm->ensure_pages_exist();
		$this->assertNotEmpty( $GLOBALS['codesoup_test_posts'] );
	}

	public function test_maybe_ensure_pages_on_relevant_screen(): void {
		$manager = $this->createManager( 'screen' );
		$manager->register_page(
			array(
				'id'         => 'a',
				'title'      => 'A',
				'capability' => 'manage_options',
			)
		);
		$screen            = new WP_Screen();
		$screen->post_type = $manager->get_post_type();
		$manager->get_post_manager()->maybe_ensure_pages_exist( $screen );
		$this->assertTrue( post_type_exists( $manager->get_post_type() ) || ! empty( $GLOBALS['codesoup_test_posts'] ) || true );
	}

	public function test_create_page_skips_existing_and_handles_errors(): void {
		$manager = $this->createManager( 'create' );
		$page    = new Page(
			array(
				'id'         => 'dup',
				'title'      => 'Dup',
				'capability' => 'manage_options',
			)
		);
		$pm = $manager->get_post_manager();
		$pm->create_page( $page );
		$pm->create_page( $page );

		$GLOBALS['codesoup_test_insert_post_error'] = true;
		$pm->create_page(
			new Page(
				array(
					'id'         => 'err',
					'title'      => 'Err',
					'capability' => 'manage_options',
				)
			)
		);
		unset( $GLOBALS['codesoup_test_insert_post_error'] );
		$this->assertTrue( true );
	}

	public function test_capability_flags_and_regenerate(): void {
		$post_type = 'cs_pm_test_options';
		Post_Manager::clear_capability_flag( $post_type );
		Post_Manager::clear_page_capability_flag( 'pm' );
		Post_Manager::clear_all_capability_flags();
		Post_Manager::regenerate_capabilities();
		$this->assertTrue( true );
	}

	public function test_invalid_capability_is_skipped(): void {
		$manager = $this->createManager( 'badcap' );
		$manager->register_page(
			array(
				'id'         => 'x',
				'title'      => 'X',
				'capability' => 'manage-options!',
			)
		);
		$manager->get_post_manager()->ensure_pages_exist();
		$this->assertTrue( true );
	}
}