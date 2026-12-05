![WooCommerce × Polylang — One store. Every language.](assets/wordpress-org/banner-1544x500.png)

# Hyyan Integration for WooCommerce and Polylang

Build a multilingual WooCommerce store with Polylang. Translate products and store pages, synchronize shared product data, and let customers shop in their chosen language.

Documentation: WordPress admin → Tools → WooPoly Documentation · Getting started: Settings → WooPoly · [Report an issue](https://github.com/hyyan/woo-poly-integration/issues)

## Features

- Translate products, categories, tags, attributes, shipping classes, galleries, and variations.
- Create a linked product draft with your DeepL API key. Translate the product name and descriptions, then review the draft before publishing.
- Show linked product translations on grouped product pages so shoppers can choose a quantity for each item in their language.
- Link WooCommerce brands across languages so each brand page lists the matching translated products.
- Synchronize shared product metadata, stock, and coupons across translations.
- Translate store pages, endpoints, and payment and shipping text.
- Send customer order emails in the order language. Staff can receive new, cancelled, and failed order notifications in their WordPress profile language when it is configured in Polylang.
- Keep the cart consistent when customers switch languages, including classic and block cart/checkout flows.
- Filter reports by language or combine translated product sales, with legacy and HPOS order storage support.
- Manage integration features and synchronized fields under **Settings → WooPoly**.

## Requirements and compatibility

The plugin requires WordPress 5.4+, PHP 8.3+, WooCommerce 3.0+, and Polylang 2.0+. Your installed dependencies may require newer WordPress or PHP versions.

The current 1.7.1 development checkout has been tested with WordPress 7.1.3, WooCommerce 11.1.2, Polylang 3.8.10, and PHP 8.5.11. Older supported versions have not all been retested. Back up your store and verify updates on a staging site first.

Choose your default language before creating variable products; changing it afterward is unsupported. Polylang's **The language is set from content** URL mode is also unsupported.

## Installation and setup

1. Install this plugin through **Plugins → Add New**, or upload its release ZIP, and activate it. WooCommerce and Polylang can be installed before or afterward.
2. Open **Settings → WooPoly** and follow the checklist to activate dependencies and choose your languages.
3. Create or link your store pages from the checklist, then review their translated content. Existing pages are preserved.
4. Translate product categories and attributes as needed, then create and link product translations.
5. Test product selection, stock, the cart, checkout, and order emails in every store language before going live.

See the bundled guide under Tools → WooPoly Documentation for details.

## Help and contributions

Please use [GitHub issues](https://github.com/hyyan/woo-poly-integration/issues) for bug reports and feature requests. Include your plugin versions, steps to reproduce, and relevant logs with private data removed. See the [contribution guidelines](.github/CONTRIBUTING.md).

Code, documentation, translations, and reproducible bug reports are welcome. See the [testing instructions](.github/CONTRIBUTING.md#running-tests) to get started with local development.

## Translations

- Arabic by [Hyyan Abo Fakher](https://github.com/hyyan).
- Spanish by [nunhes](https://github.com/nunhes).

## License

[MIT](LICENSE).
