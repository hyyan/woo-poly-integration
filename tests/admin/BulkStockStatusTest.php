<?php
/**
 * Bulk edit stock synchronization regression.
 *
 * @package WooPoly
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\TestCase;

/** Exercise two source saves in the same admin request. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
final class BulkStockStatusTest extends TestCase {

	/** A product-list extension saving a product still synchronizes its price. */
	public function test_other_product_list_actions_sync_prices(): void {
		$ids = array();
		try {
			wp_set_current_user( 1 );
			foreach ( array( 'en', 'de' ) as $lang ) {
				$product = new WC_Product_Simple();
				$product->set_name( 'Custom list action ' . $lang );
				$product->set_regular_price( '10' );
				$ids[ $lang ] = $product->save();
				pll_set_post_language( $ids[ $lang ], $lang );
			}
			pll_save_post_translations( $ids );
			$_REQUEST = array( 'action' => 'adjust_price' );
			set_current_screen( 'edit-product' );
			$source = wc_get_product( $ids['en'] );
			$source->set_regular_price( '25' );
			$source->save();
			self::assertEquals( 25, wc_get_product( $ids['de'] )->get_regular_price() );
		} finally {
			foreach ( $ids as $id ) {
				wp_delete_post( $id, true );
			}
		}
	}

	/** Stock status alone and a simultaneous quantity and price edit. */
	public static function edits(): array {
		return array( array( false ), array( true ) );
	}

	/**
	 * Check stock metadata, lookup and visibility for each source and translation.
	 *
	 * @param bool $managed Edit quantities and prices as well.
	 */
	#[DataProvider( 'edits' )]
	public function test_bulk_edit_updates_each_translation( bool $managed ): void {
		global $wpdb;
		$user    = get_current_user_id();
		$request = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve the test request.
		$screen  = $GLOBALS['current_screen'] ?? null;
		$pairs   = array();
		try {
			wp_set_current_user( 1 );
			for ( $i = 0; $i < 2; ++$i ) {
				foreach ( array( 'en', 'de' ) as $lang ) {
					$product = new WC_Product_Simple();
					$product->set_name( "Bulk stock $i $lang" );
					$product->set_status( 'publish' );
					$product->set_regular_price( '10' );
					if ( $managed ) {
						$product->set_manage_stock( true );
						$product->set_stock_quantity( 3 );
					}
					$pairs[ $i ][ $lang ] = $product->save();
					pll_set_post_language( $product->get_id(), $lang );
				}
				pll_save_post_translations( $pairs[ $i ] );
			}
			$_REQUEST = array(
				'bulk_edit'                    => 'Update',
				'action'                       => 'edit',
				'woocommerce_quick_edit_nonce' => wp_create_nonce( 'woocommerce_quick_edit_nonce' ),
				'change_stock'                 => '',
				'_stock_status'                => 'outofstock',
			);
			if ( $managed ) {
				$_REQUEST['change_stock']         = 1;
				$_REQUEST['_stock']               = 0;
				$_REQUEST['change_regular_price'] = 1;
				$_REQUEST['_regular_price']       = '25';
			}
			set_current_screen( 'edit-product' );
			$result = bulk_edit_posts(
				array(
					'_status'   => '-1',
					'post_type' => 'product',
					'post'      => array_column( $pairs, 'en' ),
				)
			);
			self::assertEqualsCanonicalizing( array_column( $pairs, 'en' ), $result['updated'] );
			foreach ( $pairs as $i => $pair ) {
				foreach ( $pair as $lang => $id ) {
					if ( $managed ) {
						self::assertEquals( 25, wc_get_product( $id )->get_regular_price() );
						self::assertSame( 0, wc_get_product( $id )->get_stock_quantity() );
					}
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Check the persisted lookup independently of the product cache.
					$lookup = $wpdb->get_var( $wpdb->prepare( "SELECT stock_status FROM {$wpdb->wc_product_meta_lookup} WHERE product_id = %d", $id ) );
					self::assertSame(
						array( 'outofstock', 'outofstock', true ),
						array( get_post_meta( $id, '_stock_status', true ), $lookup, has_term( 'outofstock', 'product_visibility', $id ) ),
						"Product pair $i, language $lang"
					);
				}
			}
		} finally {
			$_REQUEST = $request;
			foreach ( $pairs as $pair ) {
				foreach ( $pair as $id ) {
					wp_delete_post( $id, true );
				}
			}
			$GLOBALS['current_screen'] = $screen;
			wp_set_current_user( $user );
		}
	}
}
