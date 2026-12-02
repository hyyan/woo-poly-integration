# Variation integration example

To look up related variations in a plugin integration, pass a WooCommerce variation ID to WooPoly’s variation lookup. Set the second argument to `true` to request IDs.

```php
use Hyyan\WPI\Product\Variation;

$related_ids = Variation::getRelatedVariation( $variation_id, true );
```

Check the result before using the IDs. The lookup can return an empty result.
