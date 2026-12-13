=== Taxonomy Term Widget ===
Contributors: addonspress, acmeit, codersantosh
Tags: Categories widget, Terms Widget, Custom taxonomy widget, WordPress taxonomy term widget, taxonomy, terms, widget
Requires at least: 6.5
Requires PHP: 7.2
Tested up to: 7.2
Stable tag: 2.3.7
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Add an advanced widget to your WordPress blog, like an extension of the Categories widget.

== Description ==

If you have already familiar with the Categories widget, then You are already familiar with it too.
It just lets you choose any taxonomy you have in your blog, for example, Tags, custom taxonomy ( Eg: Location, Product Categories, Product Tags etc... ).

== Installation ==

1. log in to admin panel, Go to Plugins => Add New.
2. Search for "Taxonomy Term Widget" and install it.
3. Once you install it, activate it
4. Go to Appearance => Widgets, Taxonomy Term Widget is waiting for you

Or

1. Put the plug-in folder into [wordpress_dir]/wp-content/plugins/
2. Go into the WordPress admin interface and activate the plugin
3. Go to widgets under Appearance Menu Taxonomy Term Widget is waiting for you

Have fun!!!

== Screenshots ==

1. Taxonomy Term Widget Admin Panel.

== Changelog ==

= 2.3.7 – 2026-12-12 =
* Fixed: Aligned the text domain with the plugin slug (`taxonomy-term-widget`) across the header, translation calls, and the POT filename.
* Fixed: Escaped widget admin form field attributes; theme wrapper/title echoes annotated to match the core widget pattern.

= 2.3.6 – 2026-12-09 =
* Fixed: Widget rendering no longer emits PHP warnings on legacy or partial saved instances; all settings are normalized centrally (on save, in the admin form, and at render) with allowlisted taxonomy/order values and integer parent/exclude IDs.
* Security: The dropdown AJAX endpoint now validates its inputs (non-scalar/missing/invalid values are rejected) and responds with JSON errors instead of failing with a fatal error on invalid terms.
* Fixed: Dropdown script only loads when a dropdown widget is on the page, uses a delegated change handler, and no longer registers the widget a second time on every footer render.
* Fixed: Duplicate HTML IDs when the widget is used more than once on a page; unescaped values in the admin form and frontend markup are now escaped.
* Changed: Minimum requirements declared honestly — WordPress 6.5+ and PHP 7.2+ (previously declared as WordPress 3.0 with no PHP requirement). Sites on older versions should stay on 2.3.5. Tested up to WordPress 7.2.
* Added: uninstall.php removes saved widget settings; GPLv3 license file included; plugin strings are now translatable with the domain loaded on plugins_loaded.

= 2.3.5 – 2024-11-12 =
* Updated : Latest version test

= 2.3.4 – 2024-04-07 =
* Updated : Latest version test

= 2.3.2 – 2022-01-05 =
* Updated : Latest version test

= 2.3.1 – 2020-05-03 =
* Updated : Latest version test

= 2.3 – 2020-05-03 =
* Updated : Latest version test
* Added : Contributor

= 2.2 =
* Bug fix

= 2.1 =
* Bug fix

= 2.0 =
* Bug fix major release

= 1.0 =
* Initial version
