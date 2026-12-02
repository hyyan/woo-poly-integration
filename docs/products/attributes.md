# Product attributes

Use attributes for choices such as size and color, and for details shared across products, such as material. Use custom fields for identifiers such as ISBN or ASIN.

## How to use Product Attributes 
Product Attributes have a Name which is translatable and a set of Terms which are optionally Translatable.
![Product Attributes](../../public/guide/images/product-attributes.gif)

All Product Attribute Names are added for translation to Polylang [Strings Translations](/translations/strings.md)
In **Languages → Translations**, select the **WooCommerce Attributes** group to translate the attribute names.

Term translation works the same way as the screens for [Product Categories](/products/categories.md) and Tags.

Term translation can be turned on or off for each individual Product Attribute:  attributes are added to Polylang settings page Languages, Settings, Custom post types and Taxonomies `/wp-admin/admin.php?page=mlang_settings`: here you can choose which individual attributes to translate.  For example you have have some attributes which are codes or numeric values which don't need translation, other attributes may be language strings which need to be translated. 
![Enable individual attributes for translation in Polylang Languages, Settings, Custom Post Types and Taxonomies](../../public/guide/images/polylang-settings-tax.gif)

Tips:

- If you don't see the Product attributes here, check that Translate Attributes is enabled  in admin menu [Settings, WooPoly, Features](/settings/features.md), (`/wp-admin/options-general.php?page=hyyan-wpi` Features tab).
- If you set Enable Archives? on the Attribute, each attribute Term becomes a Product Archive page listing the Term, Description and related products: so if this is enabled, this Attribute should be translated so it can find Products in the correct language
- When enabling Translation on an Product Attribute for the first time, you may have terms already existing without translations.  In this case you visit Polylang languages page and follow the prompt to assign items with no language to the default language.  

## Edit product variations

Open the product and select **Product data → Variations**. Each row represents one variation. New variations inherit the product’s language. Saving an existing variation also assigns it the product’s language.
