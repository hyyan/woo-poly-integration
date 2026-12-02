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
		// Supply the admin language filter explicitly, including on versions that default to all languages.
		$select_language = static function ( $args ) use ( $parent_id ) {
			if ( 'product_variation' === ( $args['post_type'] ?? '' ) && ( $args['post_parent'] ?? 0 ) === $parent_id ) {
				$args['lang'] = 'de';
			}
			return $args;
		};
		$query_languages = array();
		// Observe WooPoly's decision before Polylang resolves the query on this installation.
		$observe_language = static function ( $query ) use ( $parent_id, &$query_languages ) {
			if ( 'product_variation' === $query->get( 'post_type' ) && $parent_id === $query->get( 'post_parent' ) ) {
				$query_languages[] = $query->get( 'lang' );
			}
		};
		try {
			pll_set_post_language( $parent_id, 'de' );
			$child->set_parent_id( $parent_id );
			$child->save();
			wp_set_object_terms( $child->get_id(), array(), 'language' );
			add_filter( 'woocommerce_product_data_store_cpt_get_products_query', $select_language );
			$lookup = static function () use ( $parent_id ) {
				return wc_get_products(
					array(
						'type'   => 'variation',
						'parent' => $parent_id,
						'return' => 'ids',
					)
				);
			};
			add_action( 'parse_query', $observe_language, 6 );
			$lookup();
			self::assertSame( array( 'de' ), $query_languages );
			$GLOBALS['wp_filter'][ $hook ] = new WP_Hook();
			add_action(
				$hook,
				static function () use ( $child, $lookup ) {
					self::assertSame( array( $child->get_id() ), $lookup() );
				}
			);
			do_action( $hook );
			self::assertSame( array( 'de', '' ), $query_languages );
		} finally {
			remove_action( 'parse_query', $observe_language, 6 );
			remove_filter( 'woocommerce_product_data_store_cpt_get_products_query', $select_language );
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
