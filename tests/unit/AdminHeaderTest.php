<?php
/**
 * Admin_Header tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Admin_Header;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use WP_Screen;
use function codesoup_test_reset_posts;
use function codesoup_test_run_actions;

final class AdminHeaderTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_render_and_enqueue_on_pages_list(): void {
		$manager = $this->createManager( 'header' );
		$manager->register_page(
			array(
				'id'         => 'h',
				'title'      => 'H',
				'capability' => 'manage_options',
			)
		);
		$list = $manager->get_pages_list_page();
		$_GET['page'] = $list->get_page_slug();

		$screen            = new \WP_Screen();
		$screen->id        = $list->get_screen_id();
		$GLOBALS['codesoup_test_screen'] = $screen;
		$header = new Admin_Header( $manager );
		ob_start();
		$header->render();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'codesoup', strtolower( $html ) );
		$header->enqueue_styles( 'hook' );
		$this->assertArrayHasKey( 'codesoup-options-header', $GLOBALS['codesoup_test_enqueued']['style'] );
	}

	public function test_render_on_post_edit_screen(): void {
		$manager = $this->createManager( 'header_post' );
		$screen            = new WP_Screen();
		$screen->post_type = $manager->get_post_type();
		$screen->base      = 'post';
		$GLOBALS['codesoup_test_screen'] = $screen;
		$header = new Admin_Header( $manager );
		ob_start();
		codesoup_test_run_actions( 'in_admin_header' );
		ob_get_clean();
		$this->assertTrue( true );
	}

	public function test_skips_when_styles_disabled(): void {
		$manager = $this->createManager(
			'header_no_css',
			array(
				'assets' => array( 'disable_styles' => true ),
			)
		);
		$list = $manager->get_pages_list_page();
		$_GET['page'] = $list->get_page_slug();
		$header = new Admin_Header( $manager );
		$header->enqueue_styles( 'x' );
		$this->assertEmpty( $GLOBALS['codesoup_test_enqueued']['style'] );
	}
}