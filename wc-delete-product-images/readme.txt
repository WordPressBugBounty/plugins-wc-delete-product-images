=== Delete Product Images: Remove Photos of Deleted Products for WooCommerce ===
Contributors: rwky
Donate link: https://www.paypal.me/eduardvd
Tags: woocommerce, product images, delete, media library, cleanup
Requires at least: 4.7
Tested up to: 7.2
Stable tag: 3.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Deletes a product's featured, gallery and variation images when you permanently delete the product. Images other products still use are kept.

== Description ==

When you delete a WooCommerce product, its images stay in the Media Library. Retire a few hundred products after a season or a supplier change and the uploads folder keeps carrying photos of products the store no longer sells.

Delete Product Images for WooCommerce removes those images when a product is permanently deleted from the Trash: the featured image, the gallery images and, for variable products, the image of every variation. Each image is deleted completely, with its thumbnails and its Media Library entry.

= What gets deleted, and when =

* The featured image, the gallery images and the variation images of the deleted product.
* Only on permanent deletion. Moving a product to the Trash deletes nothing, so a product you restore from the Trash still has all its images.
* On single deletes, bulk deletes and Empty Trash alike.
* Only for products deleted from the Trash. A product removed in one step without passing through the Trash, for example by an import tool or with WP-CLI and the force flag, keeps its images.

= What is kept =

Before it deletes an image, the plugin checks whether anything else still uses it. An image stays if another product, variation, post or page has it as its featured image, or if another product has it in its gallery. Only the images that belonged to the deleted product alone are removed. When an image is kept while you are deleting products yourself, a warning on your next admin screen names the image and the product that still uses it. Every kept image is also written to the log.

Products in the Trash do not count as using an image. An image shared only with trashed products is deleted.

= Pause it and check what it did =

A toggle in the admin bar switches image deletion on and off, for example before a cleanup where you want to keep the photos. Administrators see it, and using it keeps you on the page you were on.

Every step is written to the WooCommerce logs under WooCommerce > Status > Logs, with the source wc-delete-product-images, so you can see which images were deleted and which were skipped.

= Before you use it =

Deletion is permanent. Images removed with a product do not go to a trash, so keep a backup of your uploads folder.

The check for shared images covers featured images and product galleries. It does not read the content of posts, pages or product descriptions, so an image you also inserted into a blog post or a description is deleted with the product.

The plugin suits stores that retire products often and delete them through the Trash, where leftover images otherwise pile up.

= Clean up oversized originals too =

Deleted products are one source of leftover files. Oversized originals are another: when you upload an image larger than 2560 pixels, WordPress displays a scaled copy and keeps the full-size original on the server. [Delete Unscaled Images](https://wordpress.org/plugins/delete-unscaled-images/) removes those originals. Good to know before you install it: it starts deleting the original of every new upload as soon as it is active, and its bulk tool for existing images shows how much space you get back before it deletes anything.

If you edit products in batches, [Multi Tab](https://wordpress.org/plugins/multi-tab/) opens every product you tick in the Products list in its own browser tab.

= Contribute =

Contributions are welcome on GitHub: https://github.com/rwkyyy/delete-product-images-for-wc

== Frequently Asked Questions ==

= Are images deleted when I move a product to the Trash? =
No. Images are deleted only when the product is permanently deleted, either from the Trash or with Empty Trash.

= What happens to an image that two products share? =
It stays for as long as another product that is not in the Trash uses it as its featured image, variation image or gallery image.

= Can I switch it off for a while? =
Yes. Click the toggle in the admin bar. While it is off, deleting products leaves their images in place.

= Can I get deleted images back? =
No. They are removed from the server together with their thumbnails. Restore them from a backup if you need them.

= Will this work with any product? =
Yes, it supports all WooCommerce product types, including simple, variable, and variations.

= Where can I see it working? =
Please check the default WooCommerce logs (WooCommerce > Status > Logs).

= Can you make it work with more CPTs? =
To be honest, I did not found the motivation in putting the work for making the plugin compatible with any CPT, but if I see interest in this plugin I'll do that in time, or if you want to submit the update/any other updates yourself, just make a pull on Github and I'll update it here.

== Screenshots ==

1. The Products list, with the toggle that switches image deletion on and off in the admin bar.
2. A product in the Trash. Its images are deleted when you empty the Trash or delete the product permanently.
3. The plugin's log under WooCommerce > Status > Logs: the images deleted with each product, and a shared image that was kept.

== Changelog ==

= 3.1 =
* Fixed: variation images are now deleted with a variable product, whether you delete it yourself (Delete Permanently, Empty Trash) or WordPress empties the Trash automatically. WooCommerce moves variations to the Trash with their parent, and the plugin was not finding them there
* Fixed: an image used only by the deleted product's own variations is no longer kept as still in use
* Fixed: the admin bar switch now sets image deletion to exactly what you click. A double click, or a browser loading the link twice, could switch it straight back, so it looked stuck
* Fixed: after using the switch you stay on the page you were on instead of landing on the Dashboard
* Fixed: when an image is kept because another product still uses it, a warning now appears on your next admin screen. The warning existed before but never showed
* New: a message tells you when the switch link has expired, instead of nothing happening
* New: declared compatible with WooCommerce High-Performance Order Storage
* New: WordPress knows the plugin needs WooCommerce, so it cannot be activated without it
* New: the admin texts can be translated, and the plugin removes its settings when you delete it
* Code cleaned up to follow the WordPress coding standards
* Tested with WordPress 7.2 and WooCommerce 11.4
* New plugin icon, banner and screenshots, a rewritten readme and a WordPress Playground live preview

= 3.0 =
* Added support for variation images
* Implemented shared image protection (prevents deleting images used by other products)
* Fixed deletion logic to work only on permanent delete (not on move to trash)
* Rework support for bulk delete on empty trash
* Added admin bar toggle to enable/disable image deletion
* Improved logging with detailed step-by-step tracking (WC Logger)
* Improved database queries to ignore trashed products
* Fixed multiple edge cases and improved overall reliability
* Performance improvements (100 simple products in < 10 seconds)

Older releases are listed in changelog.txt, in the plugin folder.

== Upgrade Notice ==

= 3.1 =
Fixes the admin bar switch and variation images. After this update, variation images are deleted together with a variable product you delete permanently.
