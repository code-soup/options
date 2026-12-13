<?php
/**
 * Admin_Notice tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Admin_Notice;
use PHPUnit\Framework\TestCase;

final class AdminNoticeTest extends TestCase {

	public function test_render_and_shortcuts(): void {
		ob_start();
		Admin_Notice::render( 'Msg', 'invalid', false );
		Admin_Notice::success( 'ok' );
		Admin_Notice::error( 'bad' );
		Admin_Notice::warning( 'warn' );
		Admin_Notice::info( 'info' );
		$html = ob_get_clean();

		$this->assertStringContainsString( 'notice-success', $html );
		$this->assertStringContainsString( 'notice-error', $html );
	}
}