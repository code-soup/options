<?php
/**
 * Admin_Page tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use WP_Post;
use WP_Screen;
use function codesoup_test_reset_posts;

final class AdminPageTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_tabs_mode_urls_screen_and_render(): void {
		$manager = $this->createManager(
			'tabs',
			array(
				'ui' => array(
					'mode'          => 'tabs',
					'tab_position'  => 'left',
				),
			)
		);
		$manager->register_page(
			array(
				'id'         => 'one',
				'title'      => 'One',
				'capability' => 'manage_options',
			)
		);
		$admin = $manager->get_admin_page();
		$this->assertStringContainsString( 'codesoup-options-tabs', $admin->get_page_slug() );
		$this->assertStringStartsWith( 'toplevel_page_', $admin->get_screen_id() );

		$_GET['tab'] = 'one';
		$this->assertSame( 'one', $admin->get_active_tab() );
		$url = $admin->get_tab_url( 'one' );
		$this->assertStringContainsString( 'tab=one', $url );

		$_GET['page'] = $admin->get_page_slug();
		ob_start();
		$admin->render();
		$this->assertNotEmpty( ob_get_clean() );

		$admin->add_body_class( 'a' );
		$admin->enqueue_assets( 'wrong' );
		$admin->enqueue_assets( 'x' );

		$post = new WP_Post( array( 'ID' => 1, 'post_type' => $manager->get_post_type() ) );
		$manager->render_tabs_navigation( $post );
		$admin->render_tabs_on_edit_page();
	}

	public function test_submenu_screen_id(): void {
		$manager = $this->createManager(
			'tabs_sub',
			array(
				'menu' => array( 'parent' => 'tools.php' ),
				'ui'   => array( 'mode' => 'tabs' ),
			)
		);
		$manager->register_page(
			array(
				'id'         => 'a',
				'title'      => 'A',
				'capability' => 'manage_options',
			)
		);
		$this->assertStringContainsString( 'tools.php_page_', $manager->get_admin_page()->get_screen_id() );
	}

	public function test_submenu_screen_id_prefers_wordpress_screen_on_page(): void {
		$manager = $this->createManager(
			'tabs_wp_screen',
			array(
				'menu' => array( 'parent' => 'configured-parent-slug' ),
				'ui'   => array( 'mode' => 'tabs' ),
			)
		);
		$admin = $manager->get_admin_page();
		$slug  = $admin->get_page_slug();

		$screen     = new WP_Screen();
		$screen->id = 'actual-parent_page_' . $slug;
		$GLOBALS['codesoup_test_screen'] = $screen;
		$_GET['page']                      = $slug;

		$this->assertSame( $screen->id, $admin->get_screen_id() );
	}
}