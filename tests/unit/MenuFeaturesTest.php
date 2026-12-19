<?php
/**
 * Menu subpages, sort order, and admin bar tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Config_Helper;
use CodeSoup\Options\Hook_Registry;
use CodeSoup\Options\Logger;
use CodeSoup\Options\Tests\ManagerTestTrait;
use Codesoup_Test_Exit_Exception;
use PHPUnit\Framework\TestCase;
use WP_Admin_Bar;
use WP_Post;
use WP_Screen;
use function codesoup_test_reset_posts;
use function codesoup_test_run_actions;

final class MenuFeaturesTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$GLOBALS['codesoup_test_submenus'] = array();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		unset( $GLOBALS['codesoup_test_submenus'] );
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_ordered_pages_az_by_title(): void {
		$manager = $this->createManager( 'sort_az' );
		$manager->register_pages(
			array(
				array(
					'id'         => 'z',
					'title'      => 'Zebra',
					'capability' => 'manage_options',
				),
				array(
					'id'         => 'a',
					'title'      => 'Alpha',
					'capability' => 'manage_options',
				),
			)
		);

		$ordered = array_values( $manager->get_ordered_pages() );
		$this->assertSame( 'a', $ordered[0]->id );
		$this->assertSame( 'z', $ordered[1]->id );
	}

	public function test_ordered_pages_manual_sort_order(): void {
		$manager = $this->createManager(
			'sort_manual',
			array(
				'menu' => array(
					'sort' => 'manual',
				),
			)
		);
		$manager->register_pages(
			array(
				array(
					'id'         => 'second',
					'title'      => 'Second',
					'capability' => 'manage_options',
					'sort_order' => 20,
				),
				array(
					'id'         => 'first',
					'title'      => 'First',
					'capability' => 'manage_options',
					'sort_order' => 5,
				),
			)
		);

		$ordered = array_values( $manager->get_ordered_pages() );
		$this->assertSame( 'first', $ordered[0]->id );
		$this->assertSame( 'second', $ordered[1]->id );
	}

	public function test_register_page_submenus_only_when_enabled(): void {
		$manager = $this->createManager( 'submenus' );
		$manager->register_pages(
			array(
				array(
					'id'              => 'listed',
					'title'           => 'Listed only',
					'capability'      => 'manage_options',
					'show_in_submenu' => false,
				),
				array(
					'id'              => 'sub',
					'title'           => 'Submenu page',
					'capability'      => 'manage_options',
					'show_in_submenu' => true,
				),
			)
		);

		$registry = new Hook_Registry( $manager );
		$registry->register_admin_menu();

		$page_submenus = array_filter(
			$GLOBALS['codesoup_test_submenus'],
			static fn( array $row ): bool => str_contains( $row['menu_slug'], 'sub' )
		);
		$this->assertCount( 1, $page_submenus );
		$this->assertSame( $manager->get_menu_slug(), $page_submenus[ array_key_first( $page_submenus ) ]['parent_slug'] );
	}

	public function test_page_submenu_redirect_goes_to_post_editor(): void {
		$manager = $this->createManager( 'sub_redirect' );
		$manager->register_page(
			array(
				'id'              => 'gen',
				'title'           => 'General',
				'capability'      => 'manage_options',
				'show_in_submenu' => true,
			)
		);
		$post_name = $manager->get_post_manager()->get_post_name( 'gen' );
		$GLOBALS['codesoup_test_posts'][7] = new WP_Post(
			array(
				'ID'        => 7,
				'post_type' => $manager->get_post_type(),
				'post_name' => $post_name,
			)
		);

		$registry = new Hook_Registry( $manager );
		$_GET['page'] = $manager->get_page_submenu_slug( 'gen' );

		try {
			$registry->handle_page_submenu_redirect();
			$this->fail( 'Expected redirect exit' );
		} catch ( Codesoup_Test_Exit_Exception $e ) {
			$this->assertStringContainsString( 'post=7', $GLOBALS['codesoup_test_redirect_url'] ?? '' );
		}
	}

	public function test_admin_bar_registers_opt_in_pages(): void {
		$manager = $this->createManager( 'admin_bar' );
		$manager->register_pages(
			array(
				array(
					'id'         => 'hidden',
					'title'      => 'Hidden',
					'capability' => 'manage_options',
				),
				array(
					'id'         => 'bar',
					'title'      => 'Bar Page',
					'capability' => 'manage_options',
					'admin_bar'  => true,
				),
			)
		);
		$post_name = $manager->get_post_manager()->get_post_name( 'bar' );
		$GLOBALS['codesoup_test_posts'][11] = new WP_Post(
			array(
				'ID'        => 11,
				'post_type' => $manager->get_post_type(),
				'post_name' => $post_name,
			)
		);

		$registry = new Hook_Registry( $manager );
		$registry->register();

		$bar = new WP_Admin_Bar();
		codesoup_test_run_actions( 'admin_bar_menu', $bar );

		$this->assertCount( 1, $bar->nodes );
		$this->assertSame( 'Bar Page', $bar->nodes[0]['title'] );
		$this->assertStringContainsString( 'post=11', (string) $bar->nodes[0]['href'] );
	}

	public function test_submenu_file_highlights_page_submenu_on_edit_screen(): void {
		$manager = $this->createManager( 'sub_highlight' );
		$manager->register_page(
			array(
				'id'              => 'gen',
				'title'           => 'General',
				'capability'      => 'manage_options',
				'show_in_submenu' => true,
			)
		);
		$post_name = $manager->get_post_manager()->get_post_name( 'gen' );
		$GLOBALS['codesoup_test_posts'][5] = new WP_Post(
			array(
				'ID'        => 5,
				'post_type' => $manager->get_post_type(),
				'post_name' => $post_name,
			)
		);

		$registry = new Hook_Registry( $manager );
		$GLOBALS['pagenow']              = 'post.php';
		$_GET['post']                    = '5';
		$screen                          = new WP_Screen();
		$screen->post_type               = $manager->get_post_type();
		$GLOBALS['codesoup_test_screen'] = $screen;

		$this->assertSame(
			$manager->get_page_submenu_slug( 'gen' ),
			$registry->set_submenu_file( 'old' )
		);
	}

	public function test_menu_sort_config_validation(): void {
		$config = array(
			'post_type' => 'cs_opts',
			'prefix'    => 'cs_',
			'menu'      => array(
				'label' => 'Opts',
				'sort'  => 'invalid',
			),
		);

		$this->expectException( \InvalidArgumentException::class );
		Config_Helper::validate( $config, new Logger( 'v', false ) );
	}

	public function test_resolve_page_id_from_submenu_slug(): void {
		$manager = $this->createManager( 'resolve_sub' );
		$manager->register_page(
			array(
				'id'         => 'foo',
				'title'      => 'Foo',
				'capability' => 'manage_options',
			)
		);

		$slug = $manager->get_page_submenu_slug( 'foo' );
		$this->assertSame( 'foo', $manager->resolve_page_id_from_submenu_slug( $slug ) );
		$this->assertNull( $manager->resolve_page_id_from_submenu_slug( 'unrelated-slug' ) );
	}
}