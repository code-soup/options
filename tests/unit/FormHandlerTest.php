<?php
/**
 * Form_Handler tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Form_Handler;
use CodeSoup\Options\Tests\ManagerTestTrait;
use Codesoup_Test_Exit_Exception;
use PHPUnit\Framework\TestCase;
use WP_Post;
use function codesoup_test_reset_posts;

final class FormHandlerTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_handle_save_redirects_on_success(): void {
		$manager = $this->createManager(
			'form',
			array(
				'ui' => array( 'mode' => 'tabs' ),
			)
		);
		$manager->register_page(
			array(
				'id'         => 'main',
				'title'      => 'Main',
				'capability' => 'manage_options',
			)
		);
		$post_id   = 55;
		$post_name = $manager->get_post_manager()->get_post_name( 'main' );
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'        => $post_id,
				'post_type' => $manager->get_post_type(),
				'post_name' => $post_name,
			)
		);
		$GLOBALS['codesoup_test_post_meta'][ $post_id ][ \CodeSoup\Options\Manager::META_KEY_CAPABILITY ] = 'manage_options';

		$_POST['post_ID']      = (string) $post_id;
		$_POST['instance_key'] = 'form';
		$_POST['page_id']      = 'main';

		$handler = new Form_Handler( $manager );
		try {
			$handler->handle_save();
			$this->fail( 'Expected redirect exception' );
		} catch ( Codesoup_Test_Exit_Exception $e ) {
			$this->assertStringContainsString( 'message=updated', $GLOBALS['codesoup_test_redirect_url'] ?? '' );
		}
	}

	public function test_handle_save_rejects_invalid(): void {
		$manager = $this->createManager( 'form_bad', array( 'ui' => array( 'mode' => 'tabs' ) ) );
		$handler = new Form_Handler( $manager );
		$this->expectException( Codesoup_Test_Exit_Exception::class );
		$handler->handle_save();
	}

	public function test_handle_save_tab_save_message_filter(): void {
		$manager = $this->createManager(
			'form_filter',
			array(
				'ui' => array( 'mode' => 'tabs' ),
			)
		);
		$manager->register_page(
			array(
				'id'         => 'main',
				'title'      => 'Main',
				'capability' => 'manage_options',
			)
		);
		$post_id   = 77;
		$post_name = $manager->get_post_manager()->get_post_name( 'main' );
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'        => $post_id,
				'post_type' => $manager->get_post_type(),
				'post_name' => $post_name,
			)
		);
		$GLOBALS['codesoup_test_post_meta'][ $post_id ][ \CodeSoup\Options\Manager::META_KEY_CAPABILITY ] = 'manage_options';

		$_POST['post_ID']      = (string) $post_id;
		$_POST['instance_key'] = 'form_filter';
		$_POST['page_id']      = 'main';

		add_filter(
			'codesoup_options_tab_save_message',
			static function (): string {
				return '';
			}
		);

		$handler = new Form_Handler( $manager );
		try {
			$handler->handle_save();
			$this->fail( 'Expected redirect exception' );
		} catch ( Codesoup_Test_Exit_Exception $e ) {
			$this->assertStringNotContainsString( 'message=', $GLOBALS['codesoup_test_redirect_url'] ?? '' );
		}
	}
}