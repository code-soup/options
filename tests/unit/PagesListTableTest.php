<?php
/**
 * Pages_List_Table tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Pages_List_Table;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use WP_Post;
use function codesoup_test_reset_posts;

final class PagesListTableTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_list_table_orders_pages_az(): void {
		$manager = $this->createManager( 'table_sort' );
		$manager->register_pages(
			array(
				array(
					'id'         => 'b',
					'title'      => 'Bravo',
					'capability' => 'manage_options',
				),
				array(
					'id'         => 'a',
					'title'      => 'Alpha',
					'capability' => 'manage_options',
				),
			)
		);

		$table = new Pages_List_Table( $manager );
		$table->prepare_items();
		$ref   = new \ReflectionProperty( $table, 'items' );
		$ref->setAccessible( true );
		$items = $ref->getValue( $table );
		$this->assertSame( 'a', $items[0]['id'] );
		$this->assertSame( 'b', $items[1]['id'] );
	}

	public function test_prepare_and_columns(): void {
		$manager = $this->createManager( 'table' );
		$manager->register_page(
			array(
				'id'          => 'p1',
				'title'       => 'Page 1',
				'capability'  => 'manage_options',
				'description' => 'Desc',
			)
		);
		$post_name = $manager->get_post_manager()->get_post_name( 'p1' );
		$GLOBALS['codesoup_test_posts'][3] = new WP_Post(
			array(
				'ID'        => 3,
				'post_type' => $manager->get_post_type(),
				'post_name' => $post_name,
			)
		);

		$table = new Pages_List_Table( $manager );
		$table->prepare_items();
		$item  = array(
			'id'          => 'p1',
			'title'       => 'Page 1',
			'description' => 'Desc',
			'post_id'     => 3,
		);
		$method = new \ReflectionMethod( $table, 'column_default' );
		$method->setAccessible( true );
		$this->assertSame( 'Desc', $method->invoke( $table, $item, 'description' ) );

		$title = new \ReflectionMethod( $table, 'column_title' );
		$title->setAccessible( true );
		$this->assertStringContainsString( 'post.php', $title->invoke( $table, $item ) );
		$this->assertStringContainsString( 'Page 1', $title->invoke( $table, array_merge( $item, array( 'post_id' => 0 ) ) ) );

		ob_start();
		$table->no_items();
		$this->assertStringContainsString( 'No pages found', ob_get_clean() );
	}
}