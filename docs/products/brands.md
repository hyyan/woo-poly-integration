# Product brands

A brand groups products by maker. You can keep a name such as Northstar in both languages and give each brand page its own translated description and products.

## Set up brand pages

WooPoly enables brand translation during first setup on stores with an empty brand catalog. It also keeps the brand URL base consistent across languages.

1. Open **Products → Brands**. Add the brand in the first language, then use the **+** in the other language’s column to add its translation. You can keep the same display name and use distinct slugs such as `northstar-en` and `northstar-de`.
2. Edit a product, select its brand and update the product. Open the linked product in the other language and check its brand. Use **View** on each brand to see the products listed for that language.

## Enable translation on an existing store

Open **Languages → Settings → Custom post types and Taxonomies → Settings**, select **Product brands (product_brand)** and choose **Save Changes**. Under **Settings → Permalinks**, keep your existing **Product brand base**, or enter a common base such as `brand` if it is empty. Assign a language to existing brands and link their translations under **Products → Brands**.

## Create a product draft with DeepL

When you [translate a product with DeepL](/translations/deepl.md), the draft uses the linked brand in the target language. If the brand has a source language and needs a translation, WooPoly keeps its name and translates its description. If your store uses shared brands instead, the draft keeps the same brand assignment.
