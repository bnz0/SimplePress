=== Simple Panel – Admin for Business Owners ===
Contributors: bnzo
Tags: admin, dashboard, minimal, simplify, clients
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A modern, minimal admin interface for WordPress, designed for business owners who just want to edit their content.

== Description ==

Simple Panel adds a clean, modern administration layer on top of WordPress, built for the end users who actually run the business: it hides the complexity of WordPress so they can focus on their content.

WordPress keeps working normally in the background. Simple Panel does not modify WordPress core; it only offers a simpler way to manage it.

* Every unnecessary option is out of the way.
* Cognitive load is reduced for non-technical users.
* Ideal for agencies and freelancers who hand over a site to a client.

= Main features =

* **Modern dashboard**: a clear overview of your site with cards and key figures.
* **Simplified content management**: cards for posts, pages and Custom Post Types, with quick search and status filters.
* **Clean editor**: the native block editor, with a back-navigation bar and without the clutter that confuses non-technical users.
* **Centralized site information**: logo, site name, tagline, contact details and social profiles in one place.
* **Branded login screen**: the WordPress login page adopts the Simple Panel look and shows your site logo.
* **Roles and Custom Post Types**: choose which user roles see Simple Panel and which Custom Post Types are available.
* **Accessible design**: keyboard navigation, adequate contrast and visible focus, following WCAG AA guidelines.
* **Lightweight**: nothing is loaded on the public side of your site.
* **Translated**: English by default, with Spanish translations included (es_ES, es_CL, es_MX, es_AR).

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/simple-panel` directory, or install it directly from the Plugins screen in WordPress.
2. Activate the plugin through the "Plugins" screen.
3. If you are an administrator, you will be redirected to the new interface automatically.
4. To choose which roles can access Simple Panel or which Custom Post Types are visible, open "Settings" in the Simple Panel sidebar.

== Frequently Asked Questions ==

= What happens with Custom Post Types from other plugins? =

Simple Panel automatically detects the public Custom Post Types of your installation. You can enable them from the "Settings" section of the plugin.

= Can I still use the classic WordPress admin? =

Yes. Access to Simple Panel is based on the user role. By default only administrators see Simple Panel, but you can also let "Editors" use it while others keep the classic interface. The sidebar includes a link to go back to classic WordPress at any time.

= Does it require a specific theme? =

No. Simple Panel is completely independent from your site's theme.

= Does it work with WooCommerce? =

Simple Panel lists any public Custom Post Type, including WooCommerce products, so you can manage them from the same cards view.

== Screenshots ==

1. Main dashboard.
2. Content cards list.
3. Site information form.

== External libraries and source code ==

Simple Panel bundles the following third-party libraries locally (no external servers are contacted by the plugin):

* Bootstrap 5.3.3 (MIT) – https://github.com/twbs/bootstrap
* Bootstrap Icons 1.11.3 (MIT) – https://github.com/twbs/icons
* Alpine.js 3.14.1 (MIT) – https://github.com/alpinejs/alpine
* Chart.js 4.4.3 (MIT) – https://github.com/chartjs/Chart.js
* Inter and Playfair Display fonts (SIL Open Font License 1.1) – https://fonts.google.com

The minified files in `assets/vendor/` are the unmodified official distribution builds; their human-readable source is available at the links above. The plugin's own code is not minified. Development repository: https://github.com/bnz0/simple-panel

== Privacy ==

Simple Panel does not collect data, does not use cookies and does not send information to any external service.

== Changelog ==

= 1.2.2 =
* Minor code-standard fixes from Plugin Check (request input handling in templates and controllers).

= 1.2.1 =
* Security hardening: unslash and sanitize all request input, document nonce handling, escape remaining output.
* Added translators comments for strings with placeholders.

= 1.2.0 =
* The plugin interface is now written in English, with Spanish translations included (es_ES, es_CL, es_MX, es_AR).
* Readme and plugin description rewritten in English.

= 1.1.0 =
* Plugin renamed from "SimplePress" to "Simple Panel" (new slug and prefixes). Existing settings are migrated automatically.
* All libraries (Bootstrap, Bootstrap Icons, Alpine.js, Chart.js) and fonts are now bundled locally; no CDN is used.

= 1.0.2 =
* New: login screen styled like Simple Panel (uses the logo from Site info).

= 1.0.1 =
* Version sync and clean packaging.

= 1.0.0 =
* Initial release: MVP with support for pages, posts, Custom Post Types and basic site settings.

== Upgrade Notice ==

= 1.2.2 =
Code-standard cleanup. No functional changes.

= 1.2.1 =
Security hardening of request handling. Recommended update.
