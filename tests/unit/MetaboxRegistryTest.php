<?php
/**
 * Metabox_Registry tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Metabox;
use CodeSoup\Options\Metabox_Registry;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use WP_Post;
use WP_Screen;
use function codesoup_test_reset_posts;

final class MetaboxRegistryTest extends TestCase {
	use ManagerTestTrait;

	private string $template;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
		$this->template = sys_get_temp_dir() . '/codesoup-mb-reg-' . uniqid() . '.php';
		file_put_contents( $this->template, '<?php // template' );
	}

	protected function tearDown(): void {
		if ( file_exists( $this->template ) ) {
			unlink( $this->template );
		}
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_register_pages_mode_metaboxes(): void {
		$manager = $this->createManager( 'mb_pages' );
		$manager->register_page(
			array(
				'id'         => 'gen',
				'title'      => 'Gen',
				'capability' => 'manage_options',
			)
		);
		$registry = $manager->get_metabox_registry();
		$registry->register_metabox(
			new Metabox(
				array(
					'page'  => 'gen',
					'title' => 'Custom',
					'path'  => $this->template,
					'order' => 1,
				)
			)
		);
		$registry->register_metaboxes_batch( array( new Metabox( array( 'page' => 'all', 'title' => 'All', 'path' => $this->template, 'order' => 2 ) ) ) );

		$screen            = new WP_Screen();
		$screen->post_type = $manager->get_post_type();
		$GLOBALS['codesoup_test_screen'] = $screen;
		global $post;
		$post = new WP_Post(
			array(
				'ID'        => 1,
				'post_type' => $manager->get_post_type(),
				'post_name' => $manager->get_post_manager()->get_post_name( 'gen' ),
			)
		);
		$registry->register();
		$this->assertNotEmpty( $registry->get_metaboxes() );
	}

	public function test_register_tabs_mode(): void {
		$manager = $this->createManager(
			'mb_tabs',
			array(
				'ui' => array( 'mode' => 'tabs' ),
			)
		);
		$manager->register_page(
			array(
				'id'         => 'tab1',
				'title'      => 'Tab 1',
				'capability' => 'manage_options',
			)
		);
		$admin = $manager->get_admin_page();
		$screen     = new WP_Screen();
		$screen->id = $admin->get_screen_id();
		$GLOBALS['codesoup_test_screen'] = $screen;
		$_GET['page'] = $admin->get_page_slug();
		$_GET['tab']  = 'tab1';

		$registry = $manager->get_metabox_registry();
		$registry->register_metabox(
			new Metabox(
				array(
					'page'  => 'tab1',
					'title' => 'Tab box',
					'path'  => $this->template,
				)
			)
		);
		$registry->register();
		$this->assertCount( 1, $registry->get_metaboxes() );
	}
}