<?php
/**
 * Security_Helper tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Security_Helper;
use PHPUnit\Framework\TestCase;
use function codesoup_test_reset_posts;

final class SecurityHelperTest extends TestCase {

	protected function setUp(): void {
		codesoup_test_reset_posts();
	}

	protected function tearDown(): void {
		codesoup_test_reset_posts();
		parent::tearDown();
	}

	public function test_verify_post_nonce_and_request(): void {
		$_POST['_wpnonce'] = 'n';
		$this->assertTrue( Security_Helper::verify_post_nonce() );
		$this->assertTrue( Security_Helper::verify_post_request( 'manage_options' ) );
		unset( $_POST['_wpnonce'] );
		$this->assertFalse( Security_Helper::verify_post_nonce() );
	}

	public function test_current_user_can_wrapper(): void {
		$this->assertTrue( Security_Helper::current_user_can( 'manage_options' ) );
	}
}