<?php
/**
 * Pages_List_Page tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use function codesoup_test_reset_posts;

final class PagesListPageTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_render_and_screen_id(): void {
		$manager = $this->createManager( 'list_page' );
		$manager->register_page(
			array(
				'id'         => 'a',
				'title'      => 'A',
				'capability' => 'manage_options',
			)
		);
		$page = $manager->get_pages_list_page();
		$this->assertStringContainsString( 'codesoup-options-pages', $page->get_page_slug() );
		$_GET['message'] = 'updated';
		ob_start();
		$page->render();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'Settings saved', $html );
	}
}