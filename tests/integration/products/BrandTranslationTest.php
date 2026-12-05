<?php
/**
 * Product brand assignments on translated product drafts.
 *
 * @package WooPoly
 */

use Hyyan\WPI\Product\TranslatedDraft;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/** Exercise shared and translated brands with WooCommerce's native taxonomy. */
final class BrandTranslationTest extends TestCase {

	/** First setup chooses defaults once, while upgrades respect the merchant's choices. */
	public function test_new_store_defaults_and_upgrade_preferences(): void {
		$options  = get_option( 'polylang' );
		$base     = get_option( 'woocommerce_brand_permalink' );
		$settings = $options;

		$settings['taxonomies'] = array_values( array_diff( $settings['taxonomies'], array( 'product_brand' ) ) );
		try {
			update_option( 'polylang', $settings );
			delete_option( 'woocommerce_brand_permalink' );
			\Hyyan\WPI\Plugin::onUpgrade( '1.7.1', false );
			self::assertContains( 'product_brand', get_option( 'polylang' )['taxonomies'] );
			self::assertSame( get_taxonomy( 'product_brand' )->rewrite['slug'], get_option( 'woocommerce_brand_permalink' ) );

			update_option( 'polylang', $settings );
			update_option( 'woocommerce_brand_permalink', 'makers' );
			\Hyyan\WPI\Plugin::onUpgrade( '1.7.1', '1.7.0' );
			self::assertNotContains( 'product_brand', get_option( 'polylang' )['taxonomies'] );
			self::assertSame( 'makers', get_option( 'woocommerce_brand_permalink' ) );
		} finally {
			update_option( 'polylang', $options );
			if ( false === $base ) {
				delete_option( 'woocommerce_brand_permalink' );
			} else {
				update_option( 'woocommerce_brand_permalink', $base );
			}
		}
	}

	/**
	 * Verify the draft's brand assignment.
	 *
	 * @param bool $localized Whether brand translation is enabled.
	 */
	#[TestWith( array( false ) )]
	#[TestWith( array( true ) )]
	public function test_draft_brand_assignment( bool $localized ): void {
		$taxonomy_filter = static function ( $taxonomies ) use ( $localized ) {
			if ( $localized ) {
				$taxonomies['product_brand'] = 'product_brand';
			} else {
				unset( $taxonomies['product_brand'] );
			}
			return $taxonomies;
		};

		$api = static function ( $pre, $args, $url ) {
			if ( ! in_array( $url, array( 'https://api-free.deepl.com/v2/translate', 'https://api.deepl.com/v2/translate' ), true ) ) {
				return $pre;
			}
			$texts = json_decode( $args['body'], true )['text'];
			self::assertNotContains( 'Northstar', $texts );
			$translations = array_map( static fn( $text ) => array( 'text' => 'DE ' . $text ), $texts );
			return array(
				'response' => array( 'code' => 200 ),
				'body'     => wp_json_encode( array( 'translations' => $translations ) ),
			);
		};

		$user = get_current_user_id();
		$key  = getenv( 'DEEPL_AUTH_KEY' );
		$ids  = array();
		$term = 0;
		try {
			wp_set_current_user( 1 );
			putenv( 'DEEPL_AUTH_KEY=test:fx' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_putenv -- Scoped to this test.
			add_filter( 'pre_http_request', $api, 10, 3 );
			add_filter( 'pll_get_taxonomies', $taxonomy_filter );
			PLL()->model->cache->clean( 'taxonomies' );
			self::assertSame( $localized, pll_is_translated_taxonomy( 'product_brand' ) );
			$brand = wp_insert_term( 'Northstar', 'product_brand', array( 'description' => 'Outdoor equipment' ) );
			self::assertIsArray( $brand );
			$term  = $brand['term_id'];
			$logo  = wp_insert_attachment( array( 'post_title' => 'Northstar logo' ) );
			$ids[] = $logo;
			update_term_meta( $term, 'thumbnail_id', $logo );
			if ( $localized ) {
				pll_set_term_language( $term, 'en' );
			}
			$product = new WC_Product_Simple();
			$product->set_name( 'Trail shoe' );
			$product->set_brand_ids( array( $term ) );
			$source = $product->save();
			$ids[]  = $source;
			pll_set_post_language( $source, 'en' );
			$draft = TranslatedDraft::create( $source, 'de' );
			self::assertIsInt( $draft );
			$ids[]    = $draft;
			$expected = $localized ? pll_get_term( $term, 'de' ) : $term;
			self::assertGreaterThan( 0, (int) $expected );
			self::assertSame( array( $expected ), wc_get_product( $draft )->get_brand_ids() );
			self::assertSame( 'Northstar', get_term( $expected )->name );
			self::assertSame( $logo, (int) get_term_meta( $expected, 'thumbnail_id', true ) );
			if ( $localized ) {
				self::assertSame( 'DE Outdoor equipment', get_term( $expected )->description );
			}
		} finally {
			foreach ( array_reverse( $ids ) as $id ) {
				wp_delete_post( $id, true );
			}
			if ( $term ) {
				$translation = $localized ? pll_get_term( $term, 'de' ) : 0;
				if ( $translation ) {
					wp_delete_term( $translation, 'product_brand' );
				}
				wp_delete_term( $term, 'product_brand' );
			}
			remove_filter( 'pll_get_taxonomies', $taxonomy_filter );
			PLL()->model->cache->clean( 'taxonomies' );
			remove_filter( 'pre_http_request', $api, 10 );
			putenv( false === $key ? 'DEEPL_AUTH_KEY' : 'DEEPL_AUTH_KEY=' . $key ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_putenv -- Restore the previous environment.
			wp_set_current_user( $user );
		}
	}
}
