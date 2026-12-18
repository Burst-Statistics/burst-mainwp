=== Burst MainWP ===
Contributors: hesseldejong, RogierLankhorst, sh4lin, parthnvaswani
Donate link: paypal.me/Burststatistics
Tags: analytics, statistics, mainwp, burst, dashboard
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

View Burst Statistics from all your child sites in one MainWP dashboard. Privacy-friendly analytics, centrally managed.

== Description ==

The Burst Statistics MainWP Extension brings your privacy-friendly analytics into the MainWP dashboard. Monitor visitors, pageviews, and top content across all your child sites without leaving MainWP.

= Requirements =

* [MainWP Dashboard](https://wordpress.org/plugins/mainwp/) on your main site
* [Burst Statistics](https://wordpress.org/plugins/burst-statistics/) (free or Pro) on each child site
* [MainWP Child](https://wordpress.org/plugins/mainwp-child//) on each child site

= Features =

* Top performing pages and posts per site
* Quick comparison of site performance
* Live visitor counts per site
* Privacy-first: all data stays within your own MainWP and child site infrastructure. Nothing is sent to external servers.

= About Burst Statistics =

Burst Statistics is a privacy-friendly Google Analytics alternative for WordPress, trusted by 200,000+ sites. Built by the team behind UpdraftPlus, WP-Optimize, and All-In-One Security. Learn more at [burst-statistics.com](https://burst-statistics.com).

= Source code =

The extension ships the compiled dashboard in `App/build/`. The human-readable React/TypeScript source (`App/src/`) and the build tooling are published on [GitHub](https://github.com/Burst-Statistics/burst-mainwp).

= Disclaimer =

This plugin is an independent extension developed by Burst Statistics. It is not affiliated with, endorsed by, or sponsored by MainWP or MainWP LLC. "MainWP" is a trademark of its respective owner and is used here only to describe compatibility with the MainWP Dashboard plugin.

== Installation ==

1. Install and activate [MainWP Dashboard](https://wordpress.org/plugins/mainwp/) on your main site.
2. Install and activate [Burst Statistics](https://wordpress.org/plugins/burst-statistics/) on each child site you want to track.
3. Install and activate this extension on your MainWP dashboard site.
4. Go to **MainWP > Extensions > Burst Statistics** to view your analytics.

== Frequently Asked Questions ==

= Do I need Burst Statistics on every child site? =
Yes. This extension reads data from Burst Statistics on your child sites. Without it, there is nothing to display.

= Does this work with Burst Pro? =
Yes. Both the free and Pro versions of Burst Statistics are supported. Pro features are available on child sites where Burst Pro is active.

= Where is the data stored? =
All statistics remain on your child sites. The extension only reads and displays them through the MainWP connection; nothing is transmitted to third parties.

= Is an account required? =
No. No external account is needed for this extension itself. A Burst Pro license, if used, is managed on the child site as usual.

== Changelog ==

= 1.3.1 =
* Release date: December 18th 2026
* New: add Burst to MainWP Pro Reports from the Report Data tab, with the Burst Statistics option.
* Fix: a Pro Reports date range no longer changes the period of Client Reports.
* Fix: the Client Reports preview is readable in dark mode.
* Improvement: updated the bundled Burst dashboard app to the latest Burst release (Burst 3.7.8).

= 1.3.0 =
* Release date: December 8th 2026
* New: Burst report tokens now work in MainWP Pro Reports: insert them from the token list, and a Burst Statistics Performance Report is added to start from.
* Improvement: updated the bundled Burst dashboard app to the latest Burst release (Burst 3.7.7).

= 1.2.1 =
* Release date: November 27th 2026
* Improvement: updated the bundled Burst dashboard app to the latest Burst release (Burst 3.7.6).

= 1.2.0 =
* Release date: November 11th 2026
* New: MainWP Pro Reports and Client Reports can include Burst statistics through Burst report tokens.
* Improvement: updated the bundled Burst dashboard app to the latest Burst release (Burst 3.7.5).

= 1.1.4 =
* Release date: October 27th 2026
* Improvement: updated the bundled Burst dashboard app to the latest Burst release (Burst 3.7.4).

= 1.1.3 =
* Release date: October 19th 2026
* Improvement: updated the bundled Burst dashboard app to the latest Burst release (Burst 3.7.3).
* Improvement: the alert channels and email recipients of the new Burst Notifications settings can be edited from the MainWP Dashboard.

= 1.1.2 =
* Release date: September 29th 2026
* Improvement: updated the bundled Burst dashboard app to the latest Burst release (Burst 3.7.2).
* Fix: the "Start Tour" button on the General settings page is left out of the MainWP dashboard; the interactive tour only runs on the child site itself.

= 1.1.1 =
* Release date: September 17th 2026
* Improvement: updated the bundled Burst dashboard app to the latest Burst release (Burst 3.7.1).
* Fix: child sites running Burst 3.7.1 or later offer a Data settings page for importing and exporting statistics; that page cannot be used from the MainWP dashboard and showed "Unknown field type" instead, so it is now left out of the Settings menu, like Reporting > Customization.

= 1.1.0 =
* Release date: September 8th 2026
* Improvement: updated the bundled Burst dashboard app to the latest Burst release (Burst 3.7.0).
* Fix: dialogs, popovers and the mobile menu now render inside the Burst container, fixing styling and display issues in the MainWP dashboard.

= 1.0.2 =
* Release date: August 18th 2026
* Improvement: updated the bundled Burst dashboard app to the latest Burst release (Burst 3.7.6).
* Improvement: multi-select support for filters, matching the updated dashboard.
* Fix: moved the world map, country maps, and flag assets to the plugin's assets directory, restoring the geo statistics visuals in the dashboard.

= 1.0.1 =
* Release date: June 30th 2026
* Improvement: better error handling and user feedback for child site connections.
* Updated the bundled Burst dashboard app and assets.

= 1.0.0 =
* Release date: April 2026
* Initial release.
* View Burst Statistics data across all connected MainWP child sites.

== Upgrade Notice ==

= 1.0.2 =
Maintenance release: updates the bundled dashboard app. Please back up your site before upgrading.

= 1.0.1 =
Maintenance release with compliance, security and connection improvements. Please back up your site before upgrading.

= 1.0.0 =
Initial release. Please back up your site before upgrading.