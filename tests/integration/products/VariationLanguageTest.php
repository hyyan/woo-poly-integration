<?php
/**
 * Variation language regressions.
 *
 * @package WooPoly
 */

use PHPUnit\Framework\TestCase;

/** Verify the WooCommerce save and editor query paths. */
final class VariationLanguageTest extends TestCase {

	/** Variations inherit a non-default language on creation and repair missing assignments on save. */
	public function test_variation_inherits_its_parent_language(): void {
		$parent = new WC_Product_Variable();
		$parent->set_name( 'Variation language regression' );
		$parent_id = $parent->save();
		$child     = new WC_Product_Variation();
		try {
			pll_set_post_language( $parent_id, 'de' );
			$child->set_parent_id( $parent_id );
			$child->save();
			self::assertSame( 'de', pll_get_post_language( $child->get_id() ) );

			wp_set_object_terms( $child->get_id(), array(), 'language' );
			do_action( 'woocommerce_update_product_variation', $child->get_id() );
			self::assertSame( 'de', pll_get_post_language( $child->get_id() ) );
			wp_set_object_terms( $child->get_id(), array(), 'language' );
			$child->set_regular_price( '10' );
			$child->save();
			self::assertSame( 'de', pll_get_post_language( $child->get_id() ) );
		} finally {
			$child->delete( true );
			$parent->delete( true );
		}
	}

	/** Only the authenticated editor's parent-scoped variation query bypasses the language filter. */
	public function test_editor_queries_include_legacy_children(): void {
		$hook     = 'wp_ajax_woocommerce_load_variations';
		$original = $GLOBALS['wp_filter'][ $hook ] ?? null;
		$parent   = new WC_Product_Variable();
		$parent->set_name( 'Legacy editor query' );
		$parent_id = $parent->save();
		$child     = new WC_Product_Variation();
		// Exercise the registered handler directly to isolate its scope from other query filters.
		$handler = null;
		foreach ( $GLOBALS['wp_filter']['parse_query']->callbacks[5] as $entry ) {
			$callback = $entry['function'];
			if ( is_array( $callback ) && $callback[0] instanceof Hyyan\WPI\Product\Variable && 'include_editor_variations' === $callback[1] ) {
				$handler = $callback;
				break;
			}
		}
		$query = new WP_Query();
		$query->set( 'post_type', 'product_variation' );
		$query->set( 'post_parent', $parent_id );
		$query->set( 'lang', 'de' );
		try {
			pll_set_post_language( $parent_id, 'de' );
			$child->set_parent_id( $parent_id );
			$child->save();
			wp_set_object_terms( $child->get_id(), array(), 'language' );
			self::assertIsCallable( $handler );
			$handler( $query );
			self::assertSame( 'de', $query->get( 'lang' ) );
			$GLOBALS['wp_filter'][ $hook ] = new WP_Hook();
			add_action(
				$hook,
				static function () use ( $child, $parent_id, $handler, $query ) {
					$handler( $query );
					self::assertSame( '', $query->get( 'lang' ) );
					$rows = wc_get_products(
						array(
							'type'   => 'variation',
							'parent' => $parent_id,
							'return' => 'ids',
						)
					);
					self::assertSame( array( $child->get_id() ), $rows );
				}
			);
			do_action( $hook );
		} finally {
			$child->delete( true );
			$parent->delete( true );
			if ( null === $original ) {
				unset( $GLOBALS['wp_filter'][ $hook ] );
			} else {
				$GLOBALS['wp_filter'][ $hook ] = $original;
			}
		}
	}
}
