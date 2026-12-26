# Woo Estato for Real Estate Manager
<p>Its an addon for <a href="https://wp-rem.com/">Real Estate Manager</a> to let you manage paid listing packages for agents on your site. It also requires WooCommerce to work, as it uses the payment methods and processing system available in the WooCommerce plugin.
</p>

<h2 id="item-description__quick-links">Quick Links</h2>
<ul>
	<li><a href="https://wp-rem.com/addons/rem-woo-estato/">Documentation</a></li>
</ul>
<h2>Shortcodes</h2>
<ul>
	<li><code>[rem_pricing_table]</code> shows the packages. Options: <code>highlight_label</code>, <code>button_text</code> (use %name% for the package name) and <code>note</code> (yes or no)</li>
	<li><code>[rem_packages]</code> shows the package of the logged in agent. Use <code>style="table"</code> for the old design</li>
</ul>
<h2 id="item-description__changelog">Changelog</h2>

= 1.2 =

* Feature Added: Pricing table for packages. Use the shortcode [rem_pricing_table] or the Elementor widget "Package Pricing Table"
* Feature Added: Highlight a package, and give each package a description and a list of features
* Feature Added: New package panel for agents with listings used, end date and renew or upgrade button. The old table is still there with [rem_packages style="table"]
* Feature Added: Elementor widget "My Package" for the package panel
* Feature Added: Setting for how many listings an agent can publish without a package. It is unlimited by default, as before
* Feature Added: Settings for the pricing page and for the page where logged out buyers register or log in
* Feature Added: Assign, extend or remove a package from the subscriptions page
* Feature Added: Search, status filter and pages on the subscriptions page
* Enhancement: The limit message now says what happened and links to the pricing page
* Enhancement: Renewing the same package early keeps the days that are left
* Enhancement: New design of the settings page, and any package can be deleted
* Enhancement: One package at a time in the cart, with a quantity of one
* Enhancement: Colors follow the main color in the Real Estate Manager settings
* Bug Fixed: Buyers who were not logged in paid but got no package. They now register or log in first
* Bug Fixed: Agents could go over their limit by publishing drafts from the My Properties page
* Bug Fixed: Editing a live listing was counted as a new one, and the listing became a draft when the limit was reached
* Bug Fixed: Packages expired at once when subscriptions were disabled
* Bug Fixed: Completing the same order twice gave the package twice
* Bug Fixed: Saving the settings without a change showed an error
* Bug Fixed: PHP errors when the product of a package was deleted
* Security: Only administrators can save the package settings
* POT file added
* Developers: Filters rem_woo_estato_can_publish, rem_woo_estato_pricing_packages and rem_woo_estato_expiry

= 1.1 =

* Major Release
* If you're using old version and its working fine, you don't need to update.
* We have changed some basic setup and other core changes, on the accidently update, revert to the older version or contact us

= 1.0 =

* Initial Release