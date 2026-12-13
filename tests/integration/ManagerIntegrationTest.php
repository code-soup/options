<?php
/**
 * Manager integration-style tests using WordPress stubs.
 *
 * @package CodeSoup\Options\Tests\Integration
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Integration;

use CodeSoup\Options\Manager;
use WP_Post;
use function codesoup_test_reset_posts;

final class ManagerIntegrationTest extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		codesoup_test_reset_posts();
		foreach ( array_keys( Manager::get_all() ) as $instance_key ) {
			Manager::destroy( $instance_key );
		}
	}

	protected function tearDown(): void {
		codesoup_test_reset_posts();
		foreach ( array_keys( Manager::get_all() ) as $instance_key ) {
			Manager::destroy( $instance_key );
		}
		parent::tearDown();
	}

	public function test_registers_pages_and_exposes_nested_config(): void {
		$manager = Manager::create(
			'integration_demo',
			array(
				'integrations' => array(
					'acf' => array( 'enabled' => false ),
				),
				'menu_label'   => 'Integration Menu',
				'ui_mode'      => 'pages',
			)
		);

		$manager->register_pages(
			array(
				array(
					'id'         => 'general',
					'title'      => 'General',
					'capability' => 'manage_options',
				),
				array(
					'id'         => 'advanced',
					'title'      => 'Advanced',
					'capability' => 'manage_options',
				),
			)
		);

		$pages = $manager->get_pages();
		$this->assertCount( 2, $pages );
		$this->assertSame( 'general', $manager->get_page( 'general' )->id );
		$this->assertSame( 'Integration Menu', $manager->get_config( 'menu_label' ) );
		$this->assertSame( 'pages', $manager->get_config( 'ui_mode' ) );
		$this->assertSame( 'integration_demo_options', $manager->get_post_type() );
	}

	public function test_get_options_unserializes_post_content(): void {
		$manager = Manager::create(
			'options_read',
			array(
				'integrations' => array( 'acf' => array( 'enabled' => false ) ),
				'ui'           => array( 'mode' => 'pages' ),
			)
		);

		$post_type = $manager->get_post_type();
		$post_name = $manager->get_post_manager()->get_post_name( 'site' );

		$GLOBALS['codesoup_test_posts'][ 42 ] = new WP_Post(
			array(
				'ID'           => 42,
				'post_type'    => $post_type,
				'post_name'    => $post_name,
				'post_content' => maybe_serialize(
					array(
						'color' => 'blue',
					)
				),
			)
		);

		$this->assertSame( array( 'color' => 'blue' ), $manager->get_options( 'site' ) );
	}

	public function test_save_options_updates_post_content_via_db_layer(): void {
		$manager = Manager::create(
			'options_save',
			array(
				'integrations' => array( 'acf' => array( 'enabled' => false ) ),
				'ui'           => array( 'mode' => 'pages' ),
			)
		);

		$manager->register_page(
			array(
				'id'         => 'general',
				'title'      => 'General',
				'capability' => 'manage_options',
			)
		);

		$post_type = $manager->get_post_type();
		$GLOBALS['codesoup_test_posts'][7] = new WP_Post(
			array(
				'ID'        => 7,
				'post_type' => $post_type,
				'post_name' => $manager->get_post_manager()->get_post_name( 'general' ),
			)
		);
		$GLOBALS['codesoup_test_post_meta'][7] = array(
			'_codesoup_options_capability' => 'manage_options',
		);

		$result = $manager->save_options(
			array(
				'post_id' => 7,
				'nonce'   => 'valid',
				'data'    => array( 'enabled' => true ),
			)
		);

		$this->assertTrue( $result );
		$this->assertStringContainsString( 'enabled', $GLOBALS['codesoup_test_posts'][7]->post_content );
		$this->assertNotEmpty( $GLOBALS['codesoup_test_wpdb_updates'] );
	}
}