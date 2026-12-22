=== Trunkrs Same-Day Delivery v2 ===
Contributors: dirkverrier
Tags: shipping, delivery, same day delivery, delivery date, shipping label
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 2.0.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Same-day and next-day delivery by Trunkrs for your WooCommerce store: live rates, a delivery date picker, automatic announcements and labels.

== Description ==

Trunkrs Same-Day Delivery v2 connects your store to the Trunkrs Shipping Portal. Your customers see live Trunkrs delivery options at checkout, orders are announced to Trunkrs automatically, and you print labels straight from the WooCommerce admin.

This is the second generation of the Trunkrs plugin, rebuilt from the ground up. It is a separate plugin from the original "Trunkrs for WooCommerce", which remains available. See the FAQ on how to switch.

= Main features =

* **One-click connection** with your Trunkrs account, no API keys to copy.
* **Live shipping rates** at checkout, based on cart value, country and postal code, straight from your Trunkrs pricing.
* **Delivery date picker** with available timeslots, for both the classic and the block-based checkout.
* **Automatic announcements**: orders are announced to Trunkrs when they are placed or reach a paid status. Cancelling or restoring an order is handled for you.
* **Labels**: print PDF labels per order, or in bulk as one PDF from the order list.
* **Live shipment status**: Trunkrs pushes shipment updates to your store, shown as a status badge in the order list and optionally mapped to WooCommerce order statuses.
* **Track & Trace** links in order emails and in the customer's My Account page.
* **Order routing rules**: announce only the orders that match your conditions, such as country, cart value, product category or order status.
* **Service levels** for same-day delivery, fresh food and frozen food, limited to what your Trunkrs plan includes. Set them per product or per category; a mixed order ships under the strictest level any of its products needs.
* **Compatible** with HPOS, WooCommerce Subscriptions, WooCommerce Shipment Tracking, and the Order Delivery Date (Tyche) and YITH delivery date plugins.

= Requirements =

* A Trunkrs account. Not a customer yet? Visit [trunkrs.nl](https://trunkrs.nl) to get started.
* WordPress 6.5 or higher and WooCommerce 9.0 or higher.
* PHP 8.1 or higher.

== Installation ==

1. In your WordPress admin, go to **Plugins > Add New**, search for "Trunkrs Same-Day Delivery" and click **Install Now**, then **Activate**.
2. Go to **WooCommerce > Trunkrs** and click **Connect with Trunkrs**.
3. Log in with your Trunkrs account. The plugin retrieves your integration details, service level and plan automatically.
4. Add the Trunkrs shipping method to your shipping zone under **WooCommerce > Settings > Shipping**.

== Frequently Asked Questions ==

= What do I need to get started? =

A Trunkrs account. Reach out via [trunkrs.nl](https://trunkrs.nl) or contact your account manager for an invite.

= I use the original "Trunkrs for WooCommerce" plugin. Do I need to switch? =

No. The original plugin keeps working and you can stay on it. Switch when you want the new features.

= How do I switch from the original plugin? =

Deactivate "Trunkrs for WooCommerce" first, then install and activate this plugin and connect your Trunkrs account again. Both plugins cannot run at the same time: while the original plugin is active, this plugin pauses itself and shows a notice. Your existing orders and shipping zones stay intact.

= I installed a pre-release v2 ZIP. How do I move to this version? =

Deactivate and delete the old ZIP version first, then install this plugin. If you upload this version over the old one instead, WordPress deactivates the plugin because its main file was renamed: simply activate it again.

= What happens when I delete the plugin? =

Its settings, cached data and log table are removed, and its webhooks are unregistered at Trunkrs. Order data and shipment details on your orders are kept. If the original "Trunkrs for WooCommerce" plugin is still installed, the shared settings are kept so that plugin keeps working.

= Why is the Trunkrs shipping option not showing at checkout? =

Check that the plugin is connected (WooCommerce > Trunkrs), that the customer's postal code is in the Trunkrs service area, and that the Trunkrs shipping method is added to the shipping zone.

= Can I use my own delivery date plugin? =

Yes. Turn off the built-in picker in the plugin settings. Delivery dates from the Order Delivery Date (Tyche) and YITH plugins are picked up automatically. Developers can also supply a date with the `trunkrs_delivery_date` filter.

= How do I print labels in bulk? =

Select the orders in WooCommerce > Orders, open **Bulk actions** and choose the Trunkrs labels action. A single PDF with all labels opens.

= What happens when an order is cancelled? =

The Trunkrs shipment is cancelled automatically. If the order is restored from the trash, the shipment is announced again.

== Screenshots ==

1. Trunkrs delivery options at checkout, with live rates and the order deadline.
2. The optional delivery date picker at checkout.
3. Live Trunkrs shipment status in the WooCommerce order list.
4. The Shipment details box on an order: labels, cancelling, address updates and extra parcels.
5. Delivery settings: default service level and category exceptions for fresh and frozen food.

== Source code and build ==

This plugin is developed and maintained by Trunkrs B.V.

The JavaScript and CSS in the `build/` folder are compiled from the human-readable TypeScript, React and SCSS source in the `assets/` folder, which ships with the plugin together with the build configuration (`package.json`, `yarn.lock`, `webpack.config.js`, `tsconfig.json`, `tsconfig.base.json`).

To rebuild the compiled files:

1. Install Node.js 20 and Yarn 1.
2. Run `yarn install --frozen-lockfile` in the plugin folder.
3. Run `yarn build`. This runs `@wordpress/scripts` (webpack) and writes `build/admin.js`, `build/checkout.js` and their stylesheets.

Third-party libraries bundled in `build/admin.js` and `build/checkout.js`, all installed from npm with the versions pinned in `yarn.lock`: [auth0-js](https://github.com/auth0/auth0.js) (MIT), [Formik](https://github.com/jaredpalmer/formik) (Apache-2.0), [Yup](https://github.com/jquense/yup) (MIT), [Axios](https://github.com/axios/axios) (MIT) and [clsx](https://github.com/lukeed/clsx) (MIT). The embedded captcha module of auth0-js is replaced by a stub at build time (`assets/shared/auth0-captcha-stub.js`), so the plugin never loads captcha scripts from third-party servers.

== External services ==

This plugin connects to services operated by Trunkrs to provide delivery. It does not work without a Trunkrs account.

* **Trunkrs Shipping Portal** (shipping.trunkrs.app, portal.trunkrs.app): used to connect your store, fetch shipping rates at checkout and receive settings updates. Sent: the cart value, destination country and postal code when rates are requested, and your store's hostname when connecting.
* **Trunkrs API** (api.trunkrs.nl): used to announce and cancel shipments, fetch delivery timeslots, check service areas, download labels and register webhooks. Sent when an order is announced: the recipient's name, company name, address, email address and phone number, the order reference, the product names, quantities and weight, and the customer's order note.
* **Trunkrs login** (trunkrs.eu.auth0.com, provided by Auth0 by Okta): used only when you click "Connect with Trunkrs" to log in to your Trunkrs account. Sent: your login credentials, directly to the login page.
* **Trunkrs Track & Trace** (parcel.trunkrs.nl): only linked to from emails and My Account when you enable Track & Trace links. No data is sent by the plugin.

Trunkrs [terms and conditions](https://trunkrs.nl/algemene-voorwaarden) and [privacy policy](https://trunkrs.nl/privacy-cookies). Auth0 [terms of service](https://www.okta.com/legal/) and [privacy policy](https://www.okta.com/privacy-policy/).

== Changelog ==

= 2.0.4 =
* Category rules for service level, age check, PIN on delivery and SMS now also apply to products that are only in a subcategory (for example a product in "Alcohol > Wine" is matched by a rule on "Alcohol"). The category lists in the settings now show the full category tree.
* Security and reliability hardening of the Trunkrs connection.

= 2.0.3 =
* Fixed: the selection log (Advanced tab) stayed empty. It now shows the log, a message when there are no entries yet, and an error when it cannot be loaded.
* Fixed: after switching from Trunkrs for WooCommerce (v1), "All orders are exclusively for Trunkrs" and "Use order selection filters" could both be on and locked. The plugin now keeps the selection filters when rules are set (otherwise "all orders"), and a switch that is on can always be turned off.
* Fixed: cancelling or trashing an order that was never announced to Trunkrs no longer causes an error.

= 2.0.2 =
* Fixed: a delivery date chosen in another datepicker plugin (Order Delivery Date by Tyche, YITH Delivery Date) is now used even when the selected Trunkrs shipping rate has its own date. Before, shops showing one Trunkrs rate next to such a datepicker had every order announced for the rate's day.
* A delivery date set through the `trunkrs_delivery_date` filter is now also used for orders without a Trunkrs timeslot.

= 2.0.1 =
* Free shipping and other price thresholds from the portal are now compared with the order value including VAT, to the cent. Before, the value excluding VAT was used and rounded to whole euros.
* New setting: subtract coupon discounts from the order value or not (on by default).
* New setting: shipping prices in the portal include VAT, so your customer pays exactly the portal price (off by default).
* The price overview on the Checkout tab shows the exact thresholds from the portal.
* Fixed: the order deadline override was cleared whenever the integration changed in the portal.
* The thresholds for PIN code on delivery and SMS now include VAT.

= 2.0.0 =
* First release of the rebuilt Trunkrs plugin, published next to the original "Trunkrs for WooCommerce".
* One-click connection with the Trunkrs Shipping Portal.
* Live shipping rates and a delivery date picker for classic and block checkout.
* Live shipment status badges, configurable order status mapping and Track & Trace links.
* Bulk label printing and bulk cancelling from the order list.
* Order routing rules, including re-evaluation when an order reaches a paid status.
* Support for HPOS, WooCommerce Subscriptions, WooCommerce Shipment Tracking, Tyche and YITH delivery dates.

== Upgrade Notice ==

= 2.0.4 =
Category rules (service level, age check, PIN, SMS) now also apply to products in subcategories. If you use these rules, review which products are affected after updating.

= 2.0.3 =
Came from v1 and had both order selection switches on? The plugin now keeps your selection filters (or "all orders" when no rules are set). Check the Advanced tab after updating.

= 2.0.2 =
Using another datepicker plugin? Its chosen date now decides the delivery day. Only offer days on which Trunkrs delivers, otherwise the announcement fails.

= 2.0.1 =
Price thresholds now use the order value including VAT. Check your free shipping threshold in the Trunkrs portal: if you entered it excluding VAT as a workaround, change it to the amount including VAT.

= 2.0.0 =
First release. Coming from "Trunkrs for WooCommerce"? Deactivate it before activating this plugin.
