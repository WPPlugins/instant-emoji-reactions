=== Instant Emoji Reactions ===
Contributors: usamakhalid14
Tags: emoji reactions, post reactions, ajax reactions, emoji feedback, reaction buttons
Tested up to: 7.2
Stable tag: 1.4.3
License: GPL-2.0+
License URI: https://opensource.org/licenses/GPL-2.0
Text Domain: instant-emoji-reactions

Add emoji reactions to posts, WooCommerce products, and custom post types with built-in analytics for reaction trends and top-performing content.

== Description ==

Add emoji reactions to posts, WooCommerce products, and custom post types, allowing both logged-in and guest users to express their feelings. Instant Emoji Reactions is a lightweight emoji wordpress plugin that lets visitors engage with your content using fun and expressive emojis such as Agree, Disagree, Angry, Love, and Laugh. Reactions are stored for each post or product, providing valuable feedback and interaction metrics, and the admin analytics page helps you review top reactions and recent activity. Whether you need an emoji plugin for wordpress, an emoji reactions plugin wordpress, or the best emoji plugin for wordpress for simple, fast engagement, this plugin delivers reliable, cache-safe AJAX reactions and easy admin analytics. Perfect for blogs, storefronts, and community-driven websites!

= Core Capabilities =

* Add emoji-based reactions to posts, pages, WooCommerce products, and custom post types
* Support for both registered users and guest visitors
* Real-time reaction updates powered by AJAX
* No page refresh required for interaction
* Lightweight structure designed for smooth site performance
* Fully responsive behavior across all devices
* Easy-to-use admin panel for managing settings and reactions
* Define and manage which emoji reactions are available on your site
* Control where reaction elements appear across content types
* Monitor key analytics directly within the admin dashboard
* Automatically show reactions without adding a shortcode to every post

= Analytics Feature =

* View total reactions and tracked posts from the admin dashboard
* Review popular items ranked by total reactions
* Gain quick insights into which content is resonating with your audience

= Display Settings =

* Automatically show reactions without adding a shortcode to every post
* Enable automatic placement per post type (posts, pages, WooCommerce products, and custom post types)
* Choose whether reactions appear before or after content when using automatic display
* Manual shortcode placement still works and takes priority on posts where it is already used

= Performance, Integration & Compatibility =

* Seamless integration with WooCommerce product pages for enhanced engagement
* Automatic display option integrates with `the_content` on singular frontend views for supported post types
* Smart duplicate prevention skips automatic placement when the shortcode is already present in a post
* Backward compatible with manual shortcode placement and custom template usage
* Built with secure coding practices and WordPress standards
* Optimized for speed and efficient resource usage
* Compatible with modern WordPress themes and the latest WordPress versions
* Mobile-friendly interface ensuring consistent experience on all screen sizes

= Instant Emoji Reactions Pro =

Need more control, performance, and reporting? **Instant Emoji Reactions Pro** extends the free plugin with advanced placement, reaction management, and analytics.

Upgrade from your WordPress dashboard via **Instant Emoji Reactions → Pricing**, or use the **Upgrade** link on the Plugins screen. Your existing free reaction data can migrate automatically when you activate Pro.

For full Pro details, screenshots, pricing, and feature comparison, visit the [Instant Emoji Reactions Pro page](https://usamatechsolutions.com/portfolio/instant-emoji-reactions-pro/).

= Pro Features =

**Data & storage**
* Dedicated custom database table for faster, scalable reaction storage
* Stable emoji IDs for consistent reporting and upgrades
* One-click migration from free plugin data
* Optional clean uninstall to remove plugin data when needed

**Display & placement**
* Gutenberg block for drag-and-drop placement in the Block Editor
* Automatic placement before/after content and on WooCommerce product pages
* Public-facing post types only (builder templates, forms, and internal types excluded)
* Enhanced shortcode options for layout, style, and emoji selection
* Per-post overrides to hide reactions or use custom emojis

**Reaction controls**
* Toggle off a reaction by clicking the same emoji again
* Flexible emoji manager with presets, labels, and slot controls
* Choose how many emojis to show and which ones are available
* Logged-in only or guest-friendly reaction modes
* IP and cookie deduplication to reduce guest vote spam

**Analytics & reporting**
* Unlimited analytics rows
* Date range filters and per-emoji breakdown charts
* CSV export for deeper analysis
* Optional display of who reacted (logged-in users)

**Integrations**
* BuddyPress activity reactions
* WooCommerce product support with improved placement options

== Installation ==

1. Upload the `instant-emoji-reactions` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Display reactions manually with the `[instant_emoji_reactions]` shortcode in posts, pages, products, or widgets — or enable **Display Settings** to automatically show reactions on selected post types.
4. Customize emoji reactions and configure automatic placement via **Instant Emoji Reactions → Settings** in the WordPress dashboard.

== Changelog ==

= 1.4.3 =
* Updated plugin version to 1.4.3.

= 1.4.2 =
* Content copy update in plugin.

= 1.4.1 =
* Fixed: reaction counts and user vote status now refresh via AJAX after page load, so visitors always see up-to-date reactions even when a page caching plugin is active.
* Fixed: expired security tokens on cached pages no longer block reactions — a fresh token is fetched automatically on page load.

= 1.4.0 =
* Added Freemius integration for upgrading to Instant Emoji Reactions Pro.
* Added in-plugin upgrade prompts on the Settings and Analytics pages.
* Added a branded Pricing page for Pro plans.
* Minor bug fixes.

= 1.3.1 =
* Display Settings bug fixes

= 1.3.0 =
* Added automatic emoji reactions placement option with post type selection and before/after content positioning support.
* Improved settings page UI with a dedicated Display Settings section, enhanced layout, and better overall admin experience.

= 1.2.0 =
* Added analytics page for total reactions, tracked posts, and top-performing content.
* Improved admin dashboard experience for reaction insights.

= 1.1.0 =
* Added support for more emoji reactions.

= 1.0.4 =
* Added WooCommerce product reactions support.

= 1.0.3 =
* Compatibility update for WordPress 7.0.

= 1.0.2 =
* Updated "Tested up to" WordPress version to 6.8 for compatibility confirmation.

= 1.0.1 =
* Added new FAQs to provide better guidance for users.
* Updated plugin tags for better version control.

= 1.0.0 =
* Initial release.
* Added support for emoji reactions on posts, WooCommerce products, and custom post types.
* AJAX-based reactions for logged-in and guest users.
* Reactions stored in the database and updated when users change their reaction.

== Frequently Asked Questions ==

= How do I use the plugin? =

Simply activate the plugin, and use the [instant_emoji_reactions] shortcode in any post, page, product, or widget where you want the reactions to appear.

= How can I add emoji reactions to WooCommerce products? =

Simply paste the [instant_emoji_reactions] shortcode into the product description or short description area inside your WooCommerce product editor. Once added, the emoji reactions will automatically appear and start working on the product page.

= Can I customize the emoji reactions? =

Yes, you can customize the emoji reactions in the plugin's settings page. You can choose which emojis to display and configure their behavior.

= Can guest users react to posts? =

Yes, guest users can react to posts without needing to log in. The plugin stores their reactions under a dynamic user ID, which is generated and stored in a cookie.

= How do I use the shortcode in custom pages or templates to show the reactions? =

You can use the `do_shortcode()` function in your PHP code to display the reactions in custom pages or templates.

= Does the plugin work with Gutenberg or other page builders? =

Yes, the plugin is compatible with Gutenberg and most popular page builders. You can add the shortcode using a shortcode block or widget.

= Can I use the reactions on any page, post, product, or custom post type? =

Yes, you can use the reactions on any page, post, product, or custom post type. Simply add the [instant_emoji_reactions] shortcode to the content or use the do_shortcode() function in your template files.

= Are the reactions stored permanently? =

Yes, the reactions are stored permanently in the database for each post. Guest reactions are tied to a dynamic user ID stored in a cookie, while logged-in users' reactions are tied to their user accounts.

= Can I automatically display reactions without using the shortcode on every post? =

Yes. Go to **Instant Emoji Reactions → Settings → Display Settings**, enable **Automatically display reactions**, choose your post types, and select whether reactions appear before or after content. If a post already contains the `[instant_emoji_reactions]` shortcode, automatic placement is skipped for that post so reactions are not duplicated.

= Can I change the position of the reactions on the page? =

Yes, you can control the position of the reactions in two ways:

1. **Automatic display:** In **Display Settings**, choose **Before Content** or **After Content** when automatic placement is enabled.
2. **Manual placement:** Place the shortcode `[instant_emoji_reactions]` in your desired location within the post, page, product, or widget content. For more advanced positioning, you can use the `do_shortcode()` function in your theme templates.

= Is the plugin compatible with caching plugins? =

Yes, the plugin is compatible with most caching plugins. However, if you notice any issues with reactions not updating correctly, you may need to exclude the reactions section from caching or configure your caching plugin to handle dynamic content properly.

= Can I use this plugin with other reaction or rating plugins? =

While it’s technically possible to use this plugin alongside other reaction or rating plugins, we recommend testing for conflicts. Some plugins may override each other’s styles or functionality.

= Does the plugin include analytics for reaction trends? =

Yes. The built-in analytics are lightweight and designed to give you quick insights such as total reactions, tracked posts, and top-performing content without adding heavy overhead to your site.

= Is advanced analytics available in a premium version? =

Yes. **Instant Emoji Reactions Pro** includes unlimited analytics, date filters, per-emoji breakdown charts, and CSV export. See the **Instant Emoji Reactions Pro** section above for the full list of Pro features, or open **Instant Emoji Reactions → Pricing** in your admin to view plans.

= How do I upgrade to Instant Emoji Reactions Pro? =

Open **Instant Emoji Reactions → Pricing** in your WordPress admin, or click **Upgrade** on the Plugins screen. After purchase, install and activate Pro, then enter your license key. The free plugin will deactivate automatically, and your existing reaction data can migrate to Pro.

== Screenshots ==

1. Screenshot 1: Example of emoji reactions displayed under a blog post.
2. Screenshot 2: Example of emoji reactions displayed under a product description.
3. Screenshot 3: Example of emoji reactions displayed under a product short description.
4. Screenshot 4: Plugin settings page in the WordPress dashboard.
5. Screenshot 5: Plugin analytics page in the WordPress dashboard.

== Upgrade Notice ==

= 1.4.3 =
* Updated plugin version to 1.4.3.

= 1.4.2 =
* Content copy update in plugin.

= 1.4.1 =
* Resolves page-cache conflicts by refreshing reaction counts and security tokens via AJAX after page load.

= 1.4.0 =
* Adds Freemius upgrade path to Instant Emoji Reactions Pro with in-plugin pricing and upgrade links.

= 1.0.0 =
* Initial release of the Instant Emoji Reactions plugin.

= 1.0.1 =
* Added new FAQs to provide better guidance for users and updated plugin tags for better version control.

== License ==

This plugin is licensed under the GPL-2.0+ License. You can freely use, modify, and distribute it under the terms of this license. See the full license at: https://opensource.org/licenses/GPL-2.0