=== PD Digital Gift Wrap & Gift Message for WooCommerce ===
Contributors: pddigitalstudio
Tags: woocommerce, gift wrap, gift message, checkout blocks, hpos
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Offer paid or free gift wrapping and personalized gift messages in WooCommerce. Native support for Cart/Checkout Blocks, Classic Checkout, and HPOS.

== Description ==

**PD Digital Gift Wrap & Gift Message for WooCommerce** lets customers add gift wrapping (paid or free) and a personalized gift note to their order directly from the Cart or Checkout page — with instant total and tax recalculation.

Built from the ground up for modern WooCommerce, it integrates natively with **Cart & Checkout Blocks** via the WooCommerce Store API (`extensionCartUpdate`), while also supporting **Classic Cart & Checkout** and **High-Performance Order Storage (HPOS)**.

*Note: This is an independent plugin developed by PD Digital Studio and is not affiliated with or endorsed by WooCommerce.*

= Key Features =

* **Native Cart & Checkout Blocks Support:** Integrates with the WooCommerce Store API and `ExperimentalOrderMeta` so toggling gift wrap recalculates the fee and VAT/taxes in real time without page reloads.
* **Classic Cart & Checkout Support:** Works seamlessly on stores using `[woocommerce_cart]` and `[woocommerce_checkout]` shortcodes via lightweight AJAX.
* **Paid or Free Gift Wrapping:** Set a fixed order-level gift wrap fee or enter `0` to offer complimentary gift wrapping.
* **Optional Gift Wrap Preview Image:** Upload a photo of your gift wrapping from the WordPress Media Library to display a clean thumbnail right next to the checkbox in Cart and Checkout.
* **Full WooCommerce Tax / VAT Support:** Mark the gift wrap fee as taxable or tax-free and choose any WooCommerce tax class (Standard, Reduced, etc.).
* **Personalized Gift Message:** Optional textarea with a live character counter and configurable maximum length (20–1,000 characters).
* **Smart Virtual Cart Exclusion:** Automatically hides gift wrapping when all items in the cart are virtual or downloadable.
* **Displayed Everywhere That Matters:** Gift wrap status and message appear on the Thank You page, My Account → View Order, HTML & plain-text WooCommerce emails, and the HPOS Order Admin sidebar.
* **Admin Order Editing:** Store managers can view or edit the gift wrap flag and gift message directly from the order sidebar if a customer requests a last-minute typo fix.
* **100% HPOS Compatible:** Uses WooCommerce `WC_Order` CRUD APIs exclusively.
* **Clean & Lightweight:** Zero bloat, no external libraries, customizable labels, and optional settings cleanup on uninstall (existing orders are never deleted).

== Installation ==

1. Upload the `pd-digital-gift-wrap-for-woocommerce` folder to `/wp-content/plugins/` or install it via the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Click **Open Gift Wrap Settings** in the welcome banner (or go to **WooCommerce → Settings → Gift Wrap**) to set your gift wrap fee, tax class, and labels.

== Frequently Asked Questions ==

= Does it work with WooCommerce Cart and Checkout Blocks? =

Yes. The plugin registers a native WooCommerce Blocks integration and Store API extension (`extensionCartUpdate`), so enabling or disabling gift wrap updates the Order Summary fee and tax totals in real time on both the Cart Block and Checkout Block.

= Does it also work with Classic Cart and Classic Checkout? =

Yes. Stores using classic WooCommerce shortcodes (`[woocommerce_cart]` and `[woocommerce_checkout]`) get the exact same gift wrap checkbox, message box, character counter, and live AJAX total recalculation.

= Does it support High-Performance Order Storage (HPOS)? =

Yes. Full compatibility with HPOS (`custom_order_tables`) and Cart/Checkout Blocks (`cart_checkout_blocks`) is declared, and all order metadata is stored and retrieved exclusively through `WC_Order` CRUD methods.

= Can I offer free gift wrapping? =

Yes. Set **Gift wrap fee** to `0` in **WooCommerce → Settings → Gift Wrap**. Customers will see a **Free** badge next to the checkbox, no extra fee line will be added to totals, and the gift wrap request and message will still be saved on the order and included in emails.

= How are taxes (VAT/IVA) calculated on the gift wrap fee? =

Enable **Taxable fee** and choose your desired **Tax class** (Standard rate or any custom WooCommerce tax class). WooCommerce will automatically calculate tax on the gift wrap fee and display prices including or excluding tax according to your store's tax display settings.

= What happens when a customer buys only virtual or downloadable products? =

When **Exclude virtual-only carts** is enabled (default), the gift wrap box is automatically hidden if every item in the cart is virtual. As soon as a physical product is in the cart, the option appears automatically.

= Where can my team see the gift wrap request and gift message? =

Both the gift wrap status and the customer's message appear in the **PD Digital — Gift Wrap & Message** sidebar box on the WooCommerce order screen (where you can also edit typos), inside WooCommerce order emails (HTML and plain text), on the Thank You page, and in My Account → View Order.

= Will uninstalling the plugin delete my order data? =

No. Existing order metadata is never deleted. You can optionally enable **Delete settings on uninstall** if you want the plugin's own settings options removed when uninstalling.

== Screenshots ==

1. Cart Block with the native gift wrap toggle, preview thumbnail, fee badge, gift message box with character counter, and live Order Summary fee recalculation.
2. Checkout Block displaying the gift wrap option synced from the cart and real-time fee + tax totals.
3. WooCommerce HPOS Order Admin sidebar showing the "Gift wrap requested" badge and editable gift message.
4. WooCommerce → Settings → Gift Wrap configuration screen with fee, tax class, virtual cart exclusion, and custom labels.
5. Order confirmation (Thank You) page displaying the Gift Wrap & Message summary card.

== Changelog ==

= 1.0.0 =
* Initial release.
* Native WooCommerce Cart & Checkout Blocks integration via Store API (`extensionCartUpdate`).
* Classic Cart & Checkout support with live AJAX total recalculation.
* Order-level gift wrap fee (paid or free) with full WooCommerce tax/VAT support.
* Optional gift message with live character counter and configurable max length.
* Automatic exclusion for virtual-only carts.
* Display on Thank You page, My Account, HTML & plain-text emails, and HPOS Order Admin sidebar (editable).
* Dismissible 3-step welcome notice upon activation.
