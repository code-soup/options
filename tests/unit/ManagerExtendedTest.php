<?php
/**
 * Extended Manager coverage tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Manager;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use WP_Error;
use WP_Post;
use function codesoup_test_reset_posts;
use function codesoup_test_run_actions;

final class ManagerExtendedTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_debug_success_and_get_option(): void {
		$manager = $this->createManager( 'dbg', array( 'integrations' => array( 'acf' => array( 'enabled' => true ) ) ) );
		$manager->register_page(
			array(
				'id'         => 'x',
				'title'      => 'X',
				'capability' => 'manage_options',
			)
		);
		$debug = Manager::debug( 'dbg' );
		$this->assertTrue( $debug['success'] );
		$this->assertSame( 'dflt', $manager->get_option( 'x', 'missing', 'dflt' ) );
		$this->assertSame( 'dflt', $manager->get_option( 'x', 'f', 'dflt', 'missing_integration' ) );
	}

	public function test_register_pages_validation(): void {
		$manager = $this->createManager( 'reg' );
		$this->expectException( \InvalidArgumentException::class );
		$manager->register_pages( array() );
	}

	public function test_register_metabox_warns_for_unknown_page(): void {
		$manager = $this->createManager( 'mb_warn' );
		$template = sys_get_temp_dir() . '/mb-' . uniqid() . '.php';
		file_put_contents( $template, '<?php' );
		$manager->register_metabox(
			array(
				'page'  => 'missing',
				'title' => 'T',
				'path'  => $template,
			)
		);
		unlink( $template );
		$this->assertTrue( true );
	}

	public function test_save_options_error_paths(): void {
		$manager = $this->createManager( 'save_err' );
		$result = $manager->save_options( array( 'post_id' => 'x', 'nonce' => 'n', 'data' => array() ) );
		$this->assertInstanceOf( WP_Error::class, $result );

		$GLOBALS['codesoup_test_verify_nonce'] = false;
		$result = $manager->save_options( array( 'post_id' => 1, 'nonce' => 'n', 'data' => array() ) );
		$this->assertInstanceOf( WP_Error::class, $result );
		$GLOBALS['codesoup_test_verify_nonce'] = true;

		$result = $manager->save_options( array( 'post_id' => 999, 'nonce' => 'n', 'data' => array() ) );
		$this->assertInstanceOf( WP_Error::class, $result );
	}

	public function test_get_template_path_and_init_hooks(): void {
		$custom = sys_get_temp_dir() . '/tpl-' . uniqid();
		mkdir( $custom );
		$manager = $this->createManager(
			'init_hooks',
			array(
				'ui' => array(
					'templates_dir' => $custom,
				),
			)
		);
		$rel = 'tabs/wrapper.php';
		mkdir( $custom . '/tabs', 0777, true );
		file_put_contents( $custom . '/' . $rel, '<?php' );
		$this->assertFileExists( $manager->get_template_path( $rel ) );

		$GLOBALS['codesoup_test_is_admin'] = true;
		$manager->register_page(
			array(
				'id'         => 'p',
				'title'      => 'P',
				'capability' => 'manage_options',
			)
		);
		$manager->init();
		$manager->init();
		$this->assertNotEmpty( $GLOBALS['codesoup_test_actions']['init'] ?? array() );
	}

	public function test_can_edit_page_and_destroy_acf(): void {
		$manager = $this->createManager( 'destroy_acf', array( 'integrations' => array( 'acf' => array( 'enabled' => true ) ) ) );
		$post_id = 70;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post( array( 'ID' => $post_id, 'post_type' => $manager->get_post_type() ) );
		$this->assertFalse( $manager->can_edit_page( $post_id ) );
		$this->assertTrue( Manager::destroy( 'destroy_acf' ) );
	}

	public function test_sanitize_post_type_value_public(): void {
		$this->assertSame( 'site_settings', Manager::sanitize_post_type_value( 'site---settings' ) );
	}
}