=== ForgeHub Free Shipping Bar ===
Contributors: wpforgehub
Tags: woocommerce, free shipping, shipping bar, progress bar, cart conversion
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customizable WooCommerce free shipping progress bar for cart, mini-cart, and product pages with zero external APIs or server bloat.

== Description ==

**ForgeHub Free Shipping Bar** motivates WooCommerce shoppers to add one more item to unlock free shipping—raising your average order value without heavy scripts or external SaaS fees.

Simply set your free shipping threshold, customize your progress messages and colors, and the progress bar automatically calculates the exact remaining cart amount in real time.

### Key Features (Free Version)
* **Automatic WooCommerce Cart Progress Bar**: Displays cleanly on classic WooCommerce Cart and Cart Block pages, plus anywhere via `[wpfh_free_shipping_bar]`.
* **Fixed Free Shipping Threshold**: Set your target cart amount and choose whether to include taxes and calculate after coupon discounts.
* **Dynamic Message Placeholders**: Customize empty-cart, in-progress, and 100%-unlocked messages with `{amount}` and `{threshold}` tokens.
* **Full Color & Layout Customization**: Configure background, text, track, progress fill, unlocked fill, border radius, track height, and icon with instant live preview.
* **AJAX Cart Fragment Sync**: Updates automatically when shoppers modify cart quantities without requiring a full page reload.
* **WCAG 2.1 AA Accessible & Zero Bloat**: High-contrast defaults, `role="progressbar"` ARIA attributes, zero third-party CDNs, and 100% local execution.

### Pro Features (Separate Commercial Plugin)
Need store-wide placements, Shipping Zones sync, or reward coupons? The separate commercial Pro edition is available at [WPForgeHub](https://wpforgehub.com/product/free-shipping-bar/) and is not bundled in this free plugin:
* **Mini-Cart & Single Product Placement**: Display the progress bar inside the WooCommerce Mini-Cart drawer and above the Add to Cart button on product pages.
* **WooCommerce Shipping Zones Dynamic Threshold**: Automatically reads the shopper's active Shipping Zone free shipping minimum amount.
* **Celebration Confetti Animation**: Lightweight, reduced-motion-safe confetti burst when free shipping is unlocked.
* **Auto-Coupon Code Display & Auto-Apply**: Reveal a copyable reward coupon code (or auto-apply it to the cart) once the shopper crosses the threshold.

== Installation ==

1. Upload the `forgehub-free-shipping-bar` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu.
3. Navigate to **Settings > Free Shipping Bar** to set your threshold, messages, and colors.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =
Yes, ForgeHub Free Shipping Bar integrates directly with WooCommerce carts. If WooCommerce is inactive, the plugin stays safely idle without errors.

= Does it work with WooCommerce Cart Blocks? =
Yes. It supports both classic `[woocommerce_cart]` templates and the modern `woocommerce/cart` block, as well as the `[wpfh_free_shipping_bar]` shortcode.

= Will it slow down my store? =
No. It loads a tiny local stylesheet with `filemtime()` cache busting and makes zero external API calls.

= Can I customize the colors to match my theme? =
Yes. Background, text, track, active fill, unlocked fill, border radius, and bar height are all customizable with an instant live preview in Settings.

== Screenshots ==

1. ForgeHub Free Shipping Bar settings panel with live progress bar preview, threshold controls, dynamic message placeholders, and WCAG-ready color pickers.

== Changelog ==

= 1.0.0 =
* Initial stable release with WooCommerce Cart progress bar, fixed threshold calculation, customizable messages & appearance, live admin preview, AJAX fragment sync, and Pro Mini-Cart/Product placements, Shipping Zones sync, confetti celebration, and reward coupon display.
