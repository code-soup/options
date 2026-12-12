<?php
/**
 * Migration tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Manager;
use CodeSoup\Options\Migration;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use WP_Post;
use function codesoup_test_reset_posts;

final class MigrationTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_migrate_validation_errors(): void {
		$this->assertFalse( Migration::migrate( '', array(), array() )['success'] );
		$this->assertFalse( Migration::migrate( 'missing', array(), array() )['success'] );
	}

	public function test_migrate_updates_posts(): void {
		$manager = $this->createManager(
			'migrate_me',
			array(
				'post_type' => 'new_type_options',
				'prefix'    => 'new_prefix_options',
			)
		);
		$old_prefix = 'old_prefix_options';
		$page_id    = 'general';
		$old_name   = str_replace( '_', '-', $old_prefix ) . '-' . $page_id;
		$post_id    = 501;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'        => $post_id,
				'post_type' => 'old_type_options',
				'post_name' => $old_name,
			)
		);
		$GLOBALS['codesoup_test_get_posts'] = array( $GLOBALS['codesoup_test_posts'][ $post_id ] );
		update_post_meta( $post_id, Manager::META_KEY_CAPABILITY, 'edit_posts' );

		$result = Migration::migrate(
			'migrate_me',
			array(
				'post_type' => 'old_type_options',
				'prefix'    => $old_prefix,
			),
			array(
				array(
					'id'         => $page_id,
					'capability' => 'manage_options',
				),
			)
		);

		$this->assertTrue( $result['success'] );
		$this->assertGreaterThan( 0, $result['posts_updated'] );
		$this->assertSame( 'manage_options', get_post_meta( $post_id, Manager::META_KEY_CAPABILITY, true ) );
	}

	public function test_manager_migrate_delegates(): void {
		$this->createManager( 'deleg' );
		$result = Manager::migrate( 'deleg', array( 'post_type' => 'x' ), array() );
		$this->assertArrayHasKey( 'success', $result );
	}
}