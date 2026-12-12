<?php
/**
 * Minimal WP_List_Table stub for PHPUnit.
 *
 * @package CodeSoup\Options\Tests
 */

declare(strict_types=1);

if ( ! class_exists( 'WP_List_Table', false ) ) {
	/**
	 * Stub list table base class.
	 */
	class WP_List_Table {
		/** @var array<int, array<string, mixed>> */
		public array $items = array();

		/** @var array<int, mixed> */
		protected array $_column_headers = array();

		/**
		 * @param array<string, mixed> $args Args.
		 */
		public function __construct( array $args = array() ) {
			unset( $args );
		}

		/**
		 * @return array<string, string>
		 */
		public function get_columns(): array {
			return array();
		}

		public function prepare_items(): void {
		}

		public function display(): void {
			echo '<table class="wp-list-table"><tbody></tbody></table>';
		}

		/**
		 * @param array<string, mixed> $item Item.
		 * @param string               $column_name Column.
		 * @return string
		 */
		protected function column_default( $item, $column_name ): string {
			return '';
		}

		public function no_items(): void {
		}
	}
}