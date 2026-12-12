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
	}

	public function test_construct_requires_id_title_capability(): void {
		$this->expectException( InvalidArgumentException::class );
		new Page( array( 'title' => 'T', 'capability' => 'manage_options' ) );
	}
}