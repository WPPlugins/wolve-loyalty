=== Wolve Loyalty ===
Contributors: josephnimoson
Tags: loyalty, customer engagement, retention, points, woocommerce
Requires at least: 6.0
Requires PHP: 7.4
Tested up to: 7.1.4
Stable tag: 1.5.9
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Losing customers without understanding why? Use Wolve to win customers back. Loyalty and Retention solution.

== Description ==
Wolve is a loyalty platform plugin designed to help you easily reward your customers through an intuitive loyalty program. Enhance customer engagement and encourage repeat business by providing points, discounts, and exclusive offers.

**Features:**

- Create and manage a comprehensive loyalty program
- Reward points for purchases
- Create coupons
- Tiered Programs
- Referrals 
- Integration with WooCommerce for seamless transactions
- Track user activities and engagement with detailed reports in Wolve Platform

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/wolve-loyalty/` directory, or install via the WordPress plugin repository.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Access the plugin settings via the newly created 'Wolve Loyalty' menu.
4. Input the API key provided by our support team to connect your store and start using the loyalty program features.

== How to Obtain Credentials to Connect Your Store ==

Reach out to our support and customer service team at post@wolve.ai, and they will provide you with an API key to connect your store.

== Frequently Asked Questions ==

== How do I reward customers with loyalty points? ==
You can configure reward rules in the Wolve platform to define how many points customers earn based on their purchase total.

== Does it integrate with WooCommerce? ==
Yes, Wolve Loyalty fully integrates with WooCommerce for seamless rewards distribution.

== Screenshots ==

1. **Program Builder** - Design your loyalty program in minutes. Choose a concept (points, tiers, stamp card, referrals), start from presets or fully customize rules, and layer on seasonal campaigns. Built for WordPress + WooCommerce—no code needed.
2. **Email & SMS Integrations** - Connect Klaviyo, Mailchimp and other tools to trigger automated flows from loyalty events (points earned, tier changes, win-backs). Enrich messages with member data and send targeted SMS directly from your stack.
3. **AI Copilot & Insights** - Always-on analysis turns store data into clear suggestions: new segments to target, perfectly timed campaigns, and next actions. Create audiences like “buys often but never redeems” with one click.
4. **WooCommerce Setup** - Paste your store URL and click Connect. The plugin installs cleanly, scales easily, and includes an optional free trial—so you can be live in minutes.
5. **Shopper Experience (End-to-End)** - Show points on product pages, give customers a My Loyalty page in their account, and let them redeem at checkout without leaving the flow. A complete earn-and-burn experience for WooCommerce.
6. **Support** - Fast, live support available 24/7 across time zones. Get help with onboarding, best-practice playbooks, and optimization whenever you need it.

== Changelog ==

= 1.5.9 =
- Fixed: the loyalty tab in My Account no longer shows "page not found" until permalinks are re-saved. The plugin now repairs its own link rules.

= 1.5.8 =
- Fixed: the plugin no longer calls Wolve when no API key is saved
- Fixed: when Wolve rejects the API key, loyalty lookups pause and retry later instead of calling on every page view
- Added: a notice in WP admin when the API key is rejected

= 1.5.7 =
- Fixed: members without an active coupon or cashpoints saw "join the club" on My Account instead of their points and tier.
- Improved: tier-only programs show tier progress on My Account (for example 420 / 1,000) instead of 0 points.
- Fixed: "Next tier" showed the current tier on My Account and at checkout.
- Fixed: coupon validation no longer caches approvals and pauses checks during platform outages.

= 1.5.6 =
- Bug fixes, stricter coupon usage. 

= 1.5.5 =
- translation preset update and bugfix in form. 

= 1.5.3 =
- Improved signup-flow vipps.
= 1.5.2 =
- Improved card design, stampcard visual editor.

= 1.5.0 =
- Improved signup forms and my account page design, and checkout selector design

= 1.4.0 =
- Update to login component without vipps
- Update tier layout, added color options

= 1.3.9 =
- default my account support

= 1.3.8 =
- Program page update

= 1.3.7 =
- Form improvements, and performance updates

= 1.3.6 =
- Bug fixes, logging and form updates.

= 1.3.5 =
- added support for tax compensation 

= 1.3.4 =
- Login Bug fixes. 

= 1.3.2 =
- Security updates, vipps form update. 

= 1.3.1 =
- bug fixes. 

= 1.3.0 =
- More customization to forms, benefits.

= 1.2.1 =
- More customization to forms.

= 1.2.0 =
- Added Customization to forms, and visual components. 

= 1.1.0 =

- Autoconnect and improvements to performance.

= 1.0.9 =

- Added color option for my-account page

= 1.0.8 =

- Fixes fatal error from version 1.0.7
- Upload of stable working version

= 1.0.7 =

- My page available

= 1.0.6 =

– Improvements to plugin, and bug fixes.

= 1.0.5 =

– fixed cart bug

= 1.0.4 =

– international support

= 1.0.3 =

– Added support cross country loyalty programs. 

= 1.0.2 =

– Added support for woocommerce datavisualization.
