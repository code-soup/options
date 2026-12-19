<?php
/**
 * Page value object tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Page;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PageTest extends TestCase {

	public function test_construct_sets_sanitized_properties(): void {
		$page = new Page(
			array(
				'id'               => 'General_Settings',
				'title'            => ' General ',
				'capability'       => 'manage_options',
				'description'      => 'Desc',
				'hide_save_button' => true,
			)
		);

		$this->assertSame( 'general_settings', $page->id );
		$this->assertSame( 'General', $page->title );
		$this->assertSame( 'manage_options', $page->capability );
		$this->assertSame( 'Desc', $page->description );
		$this->assertTrue( $page->hide_save_button );
		$this->assertFalse( $page->encrypt_at_rest );
		$this->assertFalse( $page->show_in_submenu );
		$this->assertFalse( $page->admin_bar );
		$this->assertSame( 0, $page->sort_order );
	}

	public function test_submenu_sort_and_admin_bar_flags(): void {
		$page = new Page(
			array(
				'id'              => 'x',
				'title'           => 'X',
				'capability'      => 'manage_options',
				'show_in_submenu' => true,
				'admin_bar'       => 1,
				'sort_order'      => 42,
			)
		);
		$this->assertTrue( $page->show_in_submenu );
		$this->assertTrue( $page->admin_bar );
		$this->assertSame( 42, $page->sort_order );
	}

	public function test_encrypt_at_rest_coerces_to_bool(): void {
		$page = new Page(
			array(
				'id'              => 'secure',
				'title'           => 'Secure',
				'capability'      => 'manage_options',
				'encrypt_at_rest' => '1',
			)
		);
		$this->assertTrue( $page->encrypt_at_rest );
	}

	public function test_construct_requires_id_title_capability(): void {
		$this->expectException( InvalidArgumentException::class );
		new Page( array( 'title' => 'T', 'capability' => 'manage_options' ) );
	}
}