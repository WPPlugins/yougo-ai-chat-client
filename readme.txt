=== YouGo AI Chat Client ===
Contributors: yougomedia
Tags: ai chatbot, live chat, lead generation, woocommerce, customer support
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 3.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Not a free plugin. YouGo AI is a business subscription, already in use and open for public business use.

== Description ==

**This is not a free plugin.** YouGo AI is a subscription for businesses. The multi-tenant platform is already in use, and it is now open for public business use.

Unlimited AI assistants. Unlimited clicks, conversations, and leads. No fee per conversation. You set the conversation limits. No cap on pages, file uploads, or the requirements of the business. You set the pace with your needs, your information, and your settings. It is customizable down to the final pixel and the final word, and it is built to increase leads, conversion, and visitor interaction. Live takeover staff seats are not unlimited: two seats are included, then a fee for each extra seat.

YouGo AI Chat Client places your assistant on your WordPress site. Visitors ask questions and get answers from the pages, products, and documents you approve. They can ask for a person. Your staff can watch the conversation or step in and take it over.

It is for dealerships, shipping and crating networks, service businesses, shops, real estate teams, clinics, law firms, hotels and venues, and other companies. YouGo AI covers 29 industries.

= What you can do =

* Add the chat across the site, or place it on one page. Leave it off checkout, the cart, and the login page.
* Send the assistant your pages, posts, PDFs, menus, images, and WooCommerce products. You choose what it may use.
* Leave automatic updates off until you want them. Then choose pages, posts, PDFs, or products.
* Use Canadian or American dates and currency.
* Write the emails customers and staff receive: confirmations, product sheets, a copy of the conversation, and staff alerts. Use your colours and your words.
* Run many locations. On a WordPress network, connect each site to the right business from the network settings screen.
* Download a copy of the content you selected.

The plugin does not track people in the WordPress admin, and it does not add Google Analytics. Copying content to a central hub, sharing the page a visitor is reading, and forwarding chat events to analytics you already use are all off until you turn them on.

== External services ==

This plugin connects to You Go Media so the chat can appear on your site and so the content you choose can reach your assistant. Nothing is copied in the background until you turn that on. The plugin does not track anyone inside the WordPress admin, and it does not add Google Analytics or Google Tag Manager.

1. **You Go Media chat** (https://chat.yougomedia.com)
   * **What it is for**: Shows the chat on your site, and receives the pages, products, and email settings you choose to send.
   * **What is sent, and when**:
     * On a public page where you have turned the chat on: your business ID, the site address, and the look of the chat.
     * Sharing the page a visitor is reading is off until you check **Share current public page context** under **Settings -> YGM AI Chatbot**. If you turn it on, the chat receives that page's public address, title, main heading, and public product details, so the assistant can talk about the page.
     * When you click **Push Selected Site Data to Chatbot**, **Pull Latest from Hub**, or **Save & Sync Email Studio**: only the items you selected, together with your business ID and sync key. That can include your public business details, selected menu links, selected page, post, and PDF excerpts, selected product fields, and your email and regional settings.
     * Saving a page does not update the assistant until you turn on **Auto-Sync Edits on Save** and tick the types you want: **Published Pages**, **Published Posts**, **Media Library PDFs**, or **WooCommerce / Catalog Post Type**. Trashing one of those items can remove it from the assistant.
   * **Terms of Service**: https://yougomedia.com/terms-of-service/
   * **Privacy Policy**: https://yougomedia.com/privacy-policy/

2. **Optional central hub** (off unless you turn it on)
   * **What it is for**: A copy of the same content you already chose to send, for accounts that also keep a central hub.
   * **What is sent, and when**: Nothing, until you check **Optional Central Hub Mirroring** and enter an https hub address under **Settings -> YGM AI Chatbot**. After that, the content you send from onboarding, Email Studio, or automatic updates is also sent to that address. The usual address is https://yougomedia.com, or another https address you enter.
   * **Terms of Service**: https://yougomedia.com/terms-of-service/
   * **Privacy Policy**: https://yougomedia.com/privacy-policy/
   * The chat footer credit stays in place. Removing the copyright or footer credit without written permission ends the service.

3. **Optional analytics** (off unless you turn it on)
   * **What it is for**: If you already use analytics on the public site, you can let chat events reach it.
   * **What is sent, and when**: Nothing, until you check **Forward public frontend chatbot events to this site's existing dataLayer / gtag snippet** under **Settings -> YGM AI Chatbot**. The plugin does not add analytics software, and it does not track the WordPress admin.

== Installation ==

1. Install YouGo AI Chat Client from **Plugins -> Add New**, or upload the plugin zip.
2. Activate it on the **Plugins** screen.
3. Open **Settings -> YGM AI Chatbot**.
4. Enter the **Business ID** and **Feed API Key** from your YouGo AI account.
5. In the onboarding wizard, choose which pages, PDFs, or WooCommerce products the assistant may use, and where the chat should appear.

== Frequently Asked Questions ==

= Is this a free plugin? =

No. This is not a free plugin. YouGo AI is a subscription for businesses, already in use and open for public business use.

= Are assistants, conversations, and leads capped? =

No. You set the conversation limits. There is no fee per conversation, and no cap on AI assistants, clicks, conversations, leads, pages, or file uploads. Live takeover staff seats are separate: two seats, then a fee for each extra seat.

= Do I need a You Go Media account to use this plugin? =

Yes. The plugin connects your WordPress site to an active YouGo AI subscription. Plans are at https://yougomedia.com.

= Does this plugin add database tables to my site? =

No. It keeps its settings with the rest of your WordPress settings.

= Can I hide the chat on checkout or the login page? =

Yes. Under **Settings -> YGM AI Chatbot**, add paths such as `/checkout`, `/cart`, or `/wp-login.php` to **Exclude URL Paths**.

= Does this plugin work with WooCommerce? =

Yes. The onboarding wizard can use your published WooCommerce products, including price, description, and photos. You can also point it at another product type you already use.

= Can visitors talk to a person? =

Yes. A visitor can ask for a staff member. Your team can watch the conversation or take it over.

== Changelog ==

= 3.4.1 =
* Updated security patch.
* Described the plugin for site owners, in plain language.

= 3.4.0 =
* Unified v3.4.0 release with full YouGo AI Cloud Platform parity: supports configurable client-side Inventory "View All" catalog URLs and site-specific filter parameter mapping, platform-wide security hardening, and refreshed plugin archive packaging while preserving all WordPress.org Guidelines 7 & 9 opt-in privacy defaults (Auto-Sync, Central Hub Mirroring, Page Context sharing, and frontend `dataLayer`/`gtag` forwarding remain OFF by default).

= 3.3.3 =
* WordPress.org Guidelines 7 & 9 privacy and opt-in compliance update:
  * Set **Auto-Sync Edits on Save** to OFF by default on activation and runtime, and added granular per-content-type opt-in checkboxes (**Published Pages**, **Published Posts**, **Media Library PDFs**, **WooCommerce / Catalog Post Type**), all OFF by default, covering both save/upload and trash/delete hooks.
  * Made **Central Hub Mirroring** strictly opt-in and OFF by default with an explicit consent checkbox and editable Hub URL field; zero requests are sent to Central Hub unless explicitly enabled.
  * Made frontend **Page Context Sharing** (`parentUrl`/`parentTitle`/`parentH1` and `YGM_PAGE_CONTEXT` `postMessage`) and frontend **`dataLayer` / `gtag` Event Forwarding** strictly opt-in and OFF by default.
  * Removed unused `OPTION_GTM_ID` and `OPTION_GA4_ID` constants, confirmed zero `wp-admin` tracking, and updated **External services** documentation in `readme.txt` to match every network request 1-to-1.

= 3.3.2 =
* Full v3.3.2 platform parity with the YouGo AI Cloud Platform (`chat.yougomedia.com`): supports Manual Products & Services (up to 10 items) for businesses without a catalog feed, configurable Chat Close (`X`) Button Behavior (`minimize` directly by default, `survey_if_chatted`, or `always_survey`) with the redundant header Minimize (`-`) button retired, Service Disclaimer copyright and footer-credit protection parity, Live Takeover duplicate AI response fix, and Text/Email direct-info lead form CTA fix.

= 3.3.1 =
* Added Static Nudge constant-overlay support in `ygm-client-widget.js`: when a business enables the Static Nudge checkbox in Sales & Marketing (e.g., "Ask any question here!"), the prompt stays continuously displayed beside the closed chat bubble on WordPress pages with zero wait delay.
* Full v3.3.1 platform parity with the YouGo AI Cloud Platform (`chat.yougomedia.com`): includes Admin Console Cleanup (Essentials vs. Advanced toggle & role boundaries), 4 Chatbox Window Templates (`Default Rounded`, `Executive Square`, `Wide Showroom`, `Compact Minimal`) with Corporate HQ Franchise Lock, updated Service Disclaimer prohibiting unauthorized removal of copyright, footer-copyright links, or footer-credit-links, and full-stack security hardening.

= 3.3.0 =
* Added WordPress Multisite Network Activation & Franchise Auto-Resolver (`Network Admin -> Settings -> YGM Franchise Network`): deploy once across 65+ franchise subsites using a Corporate Franchise Network Key, Corporate HQ Fallback Business ID, and Domain/Subsite Path JSON map exported from Command Console (supports both flat and nested `{domains, subsitePaths}` JSON maps cleanly).
* Extended Multisite resolved Business ID support across widget auto-footer, shortcodes, manual embed snippet previews, portable exports, and automatic post/media/product delta sync while keeping single-site installations and per-site Business ID overrides 100% backwards-compatible.
* Full v3.3.0 platform parity with the YouGo AI Cloud Platform (`chat.yougomedia.com`): added the 29th industry vertical (`shipping_crating_freight`), Universal Industry-Aware Franchise Hierarchy across 8 industry blueprints, Corporate Lock Governance, deterministic origin ZIP/city territory routing, bulk CSV provisioning, and Dual-Mode Franchise Billing.

= 3.2.0 =
* Resolved WordPress.org Plugin Check duplicate URI error by setting distinct Plugin URI (`https://yougomedia.com/chatbot-registration/`) and Author URI (`https://yougomedia.com/about/`) headers.
* Full v3.2.0 platform parity with the YouGo AI Cloud Platform (`chat.yougomedia.com`): low-latency live SSE word-by-word chat streaming, Business Owner Response Thinking Depth selector (with speed impact notice), engagement-linked visitor AI Acknowledgement persistence (re-opens on next visit until the visitor engages, zero phantom Live Chat sessions), hardened consent endpoint rate limiting and URL validation, and multi-pass widget skin HTML/CSS sanitization.

= 3.1.0 =
* Full v3.1.0 release platform parity with the YouGo AI Cloud Platform (`chat.yougomedia.com`).
* Companion hosted Command Console & widget upgrades: 4-Layer Business Hours engine (Standard Weekly Hours, Seasonal Date-Range Schedules, Single/Multi-Day Special Date Overrides, and Regional Statutory Holiday Calendar with "Closed All Stats" and After-Hours / Closure Lead-Capture-Only mode), Full Manual Theme HTML/CSS/JS Script Option 1 & Option 2 parity with `/embed.js` + CSP guide, Token Adjustment Audit Log, and Designer Skin CSS token sanitization.

= 3.0.0 =
* Full v3.0.0 major release platform parity with the YouGo AI Cloud Platform (`chat.yougomedia.com`).
* Companion hosted Command Console reliability & governance upgrades: upstream rate-limit and timeout hardening with bounded hydration budgets, role-scoped Dynamic Layout (Business Admin per-business customization + Reset to Platform Default), per-business token balance and recurring monthly allowance controls, and scheduled maintenance mode controls.

= 2.9.1 =
* Full v2.9.1 Go-Live platform parity with the YouGo AI Cloud Platform (`chat.yougomedia.com`).
* Companion Command Console and widget UX updates: 4 built-in Chatbot UI/UX Presets (with automatic Custom Settings saving and instant revert), silent background sync and heartbeat updates with a non-intrusive 3-second floating top-right saved notification, cleaner card tooltip grammar, and a Business Admin "Confirm and I Understand" communication rules waiver when disabling the visitor AI Accuracy Statement gate.
* Improved remote client metadata URL normalization (`https://`) for clean package downloads and WordPress update checks.

= 2.9.0 =
* Full v2.9.0 platform parity with the YouGo AI Cloud Platform: fixed 1-line `embed.js` Inventory & RV Detail Cards rendering for customer tenants without exposing private feed URLs.
* Fixed sitewide footer auto-attach (`wp_footer`) widget loading: moved `maybe_render_footer_chatbot` to priority `5` (before WordPress prints footer scripts at priority `20`), pre-enqueued `ygm-client-widget` during `wp_enqueue_scripts`, and added late `wp_print_scripts` flushing so `window.YGM_CLIENT_WIDGET_CFG` and `ygm-client-widget.js` always render reliably.
* Added `<base target="_top">` + `YGM_NAVIGATE_PARENT` same-domain parent-window navigation and sandbox `allow-top-navigation-by-user-activation` token protection so assistant links and "View All" catalog links open seamlessly on the host business website instead of inside the chat iframe (while external links open safely in a new tab).
* Companion platform updates: Neural TTS Voice & Tone controls, full-screen Command Console launch, header theme selector cleanup, 2-second hold-to-drag dynamic console layout, customizable Console Header Shell & Platform Hover Tagline override, and immediate Security API IP blocking with unique `BLK-XXXX-XXXX` Reference IDs and `blocked@yougomedia.com` unblock workflow.

= 2.8.1 =
* Security hardening in Email Studio admin preview: validated logo preview URLs to strict HTTP/HTTPS schemes and replaced dynamic CSS selector string interpolation with safe attribute matching.
* Companion YouGo AI platform improvements: standalone copy-paste embeds now always include the business license key and analytics tags, Business Directory and Usage & Billing surface the business license key for Business Admins, Active Sales Seats dropdown updates persist cleanly, and CMS Platform registry labels and form inputs are null-safe.

= 2.8.0 =
* WordPress.org Plugin Directory compliance: updates are now managed natively by WordPress.org (removed external update override hooks), added complete External services disclosure, moved frontend and admin scripts to properly enqueued JS assets (`wp_enqueue_script` + `wp_add_inline_script`), replaced direct local file reads with `WP_Filesystem`, and hardened output escaping and input sanitization across all views.
* Full 28-industry (8 parent categories) parity with the YouGo AI Cloud Platform.
* Improved mobile live-agent support, priority-ordered queue paging, and automatic localStorage chat draft recovery on the hosted chat runtime.

= 2.7.0 =
* Direct-First Outbound Mail Engine, Global Platform Mailer & 100-Item Email Delivery Log support.
* Admin Console AI Co-Pilot active company context, typed mutations, and per-role-tier governance.
* Self-Onboarding Concierge Step 1-4 UX improvements and production security hardening.

= 2.6.0 =
* PayPal-First Day-1 Default Checkout support, Email Studio Send Test Email diagnostic reports, and Multi-Industry Onboarding Concierge detail cards.

= 2.5.0 =
* Enhanced human interaction guard autofill immunity, Nouns & Branding Welcome/Idle Nudge updates, and Invoice Ledger time-period filtering.

= 2.0.0 =
* Admin Console AI Co-Pilot integration and feedback capture workflow.

= 1.12.0 =
* Per-Business Custom SMTP / Transactional Email API support, Live Sentiment Radar lifecycle archive, and 1-line `/embed.js` loader snippet.

== Upgrade Notice ==

= 3.4.1 =
Updated security patch.

= 3.4.0 =
Unified v3.4.0 release with full YouGo AI Cloud Platform parity, configurable client-side Inventory View All links, security hardening, and all opt-in privacy defaults preserved.

= 3.3.3 =
WordPress.org privacy and opt-in compliance update: Auto-Sync (per content type), Central Hub Mirroring, frontend Page Context sharing, and frontend dataLayer/gtag forwarding are now strictly opt-in and OFF by default, with full External Services disclosures.

= 3.3.2 =
Release v3.3.2 adds Manual Products & Services (up to 10 items when no catalog feed is connected), configurable Chat Close (X) Button Behavior, Live Takeover duplicate reply fix, and full platform parity.

= 3.3.1 =
Release v3.3.1 adds Static Nudge constant-overlay support next to the chat bubble, full Chatbox Window Template parity, Service Disclaimer copyright/attribution protection, and full-stack security hardening.

= 3.3.0 =
Release v3.3.0 adds WordPress Multisite Franchise Network Auto-Resolver (Network Admin -> Settings -> YGM Franchise Network) and full 29-industry / Dual-Mode Franchise platform parity.

= 3.2.0 =
Release v3.2.0 with distinct WordPress Plugin & Author URIs, engagement-linked AI Acknowledgement session tracking, and platform security hardening.

= 3.1.0 =
Release v3.1.0 with full YouGo AI Cloud Platform parity, 4-Layer Business Hours and Statutory Holiday calendar support, After-Hours Lead-Capture-Only mode, and manual embed parity hardening.

= 3.0.0 =
Major v3.0.0 release with full YouGo AI Cloud Platform parity, reliability hardening, role-scoped Dynamic Layout, token balance controls, and maintenance mode support.

= 2.9.1 =
Go-Live release with v2.9.1 platform parity, Chatbot UI/UX Presets, silent background sync polish, and normalized HTTPS remote metadata checks.

= 2.9.0 =
Recommended update for v2.9.0 platform parity, 1-line embed Inventory Detail Cards reliability, Neural TTS Voice & Tone controls, and Security API IP block protection.

= 2.8.1 =
Security and stability patch release hardening Email Studio preview handling and syncing with the YouGo AI Cloud Platform v2.8.1.

= 2.8.0 =
Recommended update for WordPress.org Plugin Directory compliance, properly enqueued scripts, WP_Filesystem integration, and 28-industry platform parity.
