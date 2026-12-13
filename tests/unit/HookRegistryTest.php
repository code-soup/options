<?php
/**
 * Hook_Registry tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Hook_Registry;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use WP_Post;
use WP_Screen;
use function codesoup_test_reset_posts;

final class HookRegistryTest extends TestCase {
	use ManagerTestTrait {

		tearDownManagers as private tearDownManagersTrait;
	}

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagersTrait();
	}

	protected function tearDown(): void {
		$this->tearDownManagersTrait();
		parent::tearDown();
	}

	public function test_register_admin_menu_stores_hook_suffix_on_manager(): void {
		$manager = $this->createManager(
			'hook_suffix',
			array(
				'menu' => array(
					'label'  => 'Nested',
					'parent' => 'tools.php',
				),
			)
		);
		$manager->register_page(
			array(
				'id'         => 'main',
				'title'      => 'Main',
				'capability' => 'manage_options',
			)
		);
		$registry = new Hook_Registry( $manager );
		$registry->register_admin_menu();

		$expected = 'tools.php_page_' . $manager->get_menu_slug();
		$this->assertSame( $expected, $manager->get_admin_menu_hook() );
	}

	public function test_redirect_and_admin_menu(): void {
		$manager = $this->createManager( 'hooks' );
		$manager->register_page(
			array(
				'id'         => 'main',
				'title'      => 'Main',
				'capability' => 'manage_options',
			)
		);
		$registry = new Hook_Registry( $manager );
		$registry->register();

		$GLOBALS['pagenow'] = 'edit.php';
		$_GET['post_type']  = $manager->get_post_type();
		$this->expectException( \Codesoup_Test_Exit_Exception::class );
		$registry->redirect_default_post_list();
	}

	public function test_handle_menu_redirect_renders_list_page(): void {
		$manager = $this->createManager( 'hooks_render' );
		$manager->register_page(
			array(
				'id'         => 'p',
				'title'      => 'P',
				'capability' => 'manage_options',
			)
		);
		$registry = new Hook_Registry( $manager );
		ob_start();
		$registry->handle_menu_redirect();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'wp-list-table', $html );
	}

	public function test_admin_ui_tweaks_and_filters(): void {
		$manager = $this->createManager( 'hook_ui' );
		$registry = new Hook_Registry( $manager );
		$screen            = new WP_Screen();
		$screen->post_type = $manager->get_post_type();
		$GLOBALS['codesoup_test_screen'] = $screen;

		$registry->disable_title_edit( 'post.php' );
		$registry->remove_help_tabs();
		$registry->remove_screen_options();

		$GLOBALS['pagenow'] = 'post.php';
		$this->assertSame( $manager->get_menu_slug(), $registry->set_parent_file( 'old' ) );
		$this->assertSame( $manager->get_menu_slug(), $registry->set_submenu_file( 'old' ) );

		$post_id = 9;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'        => $post_id,
				'post_type' => $manager->get_post_type(),
				'post_title' => 'Keep',
			)
		);
		$data = $registry->prevent_title_update(
			array(
				'post_type'  => $manager->get_post_type(),
				'post_title' => 'Changed',
			),
			array( 'ID' => $post_id )
		);
		$this->assertSame( 'Keep', $data['post_title'] );
	}
}