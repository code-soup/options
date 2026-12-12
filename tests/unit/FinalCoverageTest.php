<?php
/**
 * Final branch coverage for Manager and Config_Helper.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Config_Helper;
use CodeSoup\Options\Logger;
use CodeSoup\Options\Manager;
use CodeSoup\Options\Tests\ManagerTestTrait;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use WP_Post;
use function codesoup_test_reset_posts;

final class FinalCoverageTest extends TestCase {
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

	public function test_config_helper_validation_branches(): void {
		$logger = new Logger( 'v', true );
		$base   = array(
			'post_type' => 'demo_options',
			'prefix'    => 'ab',
			'menu'      => array( 'label' => 'L' ),
		);

		$throws = static function ( array $config ) use ( $logger, $base ): void {
			Config_Helper::validate( array_replace_recursive( $base, $config ), $logger );
		};

		try {
			$throws( array( 'menu' => array( 'label' => '' ) ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		}
		try {
			$throws( array( 'menu' => array( 'label' => 'L', 'position' => 'x' ) ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		}
		try {
			$throws( array( 'menu' => array( 'label' => 'L', 'position' => 200 ) ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		}
		try {
			$throws( array( 'menu' => array( 'label' => 'L', 'icon' => 'not-valid' ) ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		}
		try {
			$throws( array( 'integrations' => 'nope' ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		}
		try {
			$throws( array( 'revisions' => 'yes' ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		}

		Config_Helper::validate( $base, $logger );
		$this->assertTrue( true );
	}

	public function test_manager_remaining_paths(): void {
		$manager = $this->createManager( 'final' );
		$this->assertInstanceOf( \WP_Error::class, $manager->save_options( array( 'nonce' => 'n', 'data' => array() ) ) );
		$this->assertInstanceOf( \WP_Error::class, $manager->save_options( array( 'post_id' => 1, 'data' => array() ) ) );
		$this->assertInstanceOf( \WP_Error::class, $manager->save_options( array( 'post_id' => 1, 'nonce' => 1, 'data' => 'bad' ) ) );

		$post_id = 61;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array( 'ID' => $post_id, 'post_type' => 'other_type' )
		);
		$this->assertInstanceOf(
			\WP_Error::class,
			$manager->save_options( array( 'post_id' => $post_id, 'nonce' => 'n', 'data' => array() ) )
		);

		$GLOBALS['codesoup_test_posts'][ $post_id ]->post_type = $manager->get_post_type();
		$GLOBALS['codesoup_test_user_can'] = false;
		$this->assertInstanceOf(
			\WP_Error::class,
			$manager->save_options( array( 'post_id' => $post_id, 'nonce' => 'n', 'data' => array() ) )
		);
		$GLOBALS['codesoup_test_user_can'] = true;

		$manager->register_page(
			array(
				'id'         => 'found',
				'title'      => 'Found',
				'capability' => 'manage_options',
			)
		);
		$template = sys_get_temp_dir() . '/final-mb.php';
		file_put_contents( $template, '<?php' );
		$manager->register_metabox(
			array(
				'page'  => 'found',
				'title' => 'MB',
				'path'  => $template,
			)
		);
		unlink( $template );

		$GLOBALS['codesoup_test_is_admin'] = false;
		$manager->init();
		$GLOBALS['codesoup_test_is_admin'] = true;

		$tabs = $this->createManager( 'final_tabs', array( 'ui' => array( 'mode' => 'tabs' ) ) );
		$tabs->register_page(
			array(
				'id'         => 't',
				'title'      => 'T',
				'capability' => 'manage_options',
			)
		);
		$GLOBALS['codesoup_test_is_admin'] = true;
		$tabs->init();
		$this->assertNotEmpty( $tabs->get_menu_slug() );
		$tabs->render_tabs_navigation( new WP_Post( array( 'ID' => 1, 'post_type' => 'post' ) ) );

		$post = new WP_Post(
			array(
				'ID'           => 99,
				'post_type'    => $tabs->get_post_type(),
				'post_name'    => $tabs->get_post_manager()->get_post_name( 't' ),
				'post_content' => '',
			)
		);
		$GLOBALS['codesoup_test_posts'][99] = $post;
		$this->assertSame( array(), $tabs->get_options( 't' ) );

		$this->assertSame( array(), $tabs->get_integrations() );
		$this->assertNull( $tabs->get_config( 'templates_dir' ) );

		$reflection = new ReflectionClass( Manager::class );
		foreach ( array( 'ensure_pages_exist', 'get_post_name', 'extract_page_id_from_post_name' ) as $method ) {
			$m = $reflection->getMethod( $method );
			$m->setAccessible( true );
			$m->invoke( $tabs, 't' );
			if ( 'extract_page_id_from_post_name' === $method ) {
				$m->invoke( $tabs, $tabs->get_post_manager()->get_post_name( 't' ) );
			}
		}
	}
}