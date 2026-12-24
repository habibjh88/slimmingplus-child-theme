<?php
/**
 * Setup data: pricing packages (CL Store membership plans).
 *
 * PLACEHOLDER prices (£) and durations until the client confirms them (SlimmingPlus.md section 6);
 * what each plan opens is the client's answer of 2026-12-24 (fields: 'plans' in data/forms.php). The Free level is not a package: it is Store's "free ads"
 * setting (data/cl-settings.php), so a free professional never goes through checkout.
 *
 * Package: key (match key, stored in post meta, never change it), title, price (GBP, >= 0),
 *          days (membership length), description (short HTML), order (menu order),
 *          replaces (optional: descriptions an earlier setup wrote; one still in place gets the new text),
 *          regular_ads (listings the plan allows), image_count (images per listing, 0 = site default),
 *          promotions ( promotion key => [ ads, days ] ; keys: featured, _top, _bump_up ),
 *          highlight (optional "Most popular" label on the pricing card),
 *          type (optional: 'membership' default, or 'sponsorship' = Category sponsorship plan,
 *          where only price + days count; days = sponsorship length from admin approval).
 * A package that already exists (same key) is never changed (except "replaces"): edit it in Listings → Pricing.
 * A package deleted by an admin is not created again.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

return [
	[
		'key'         => 'enhanced',
		'title'       => 'Enhanced',
		'price'       => '9.99',
		'days'        => 30,
		'description' => 'Full bio, services, phone and website, social links, qualifications, professional memberships and more photos.',
		'replaces'    => [ 'Gallery, qualifications, memberships, full contact details and social links.' ],
		'order'       => 10,
		'regular_ads' => 1,
		'image_count' => 10,
		'promotions'  => [],
	],
	[
		'key'         => 'premium',
		'title'       => 'Premium',
		'price'       => '19.99',
		'days'        => 30,
		'description' => 'Everything in Enhanced, plus video, FAQs, opening hours, a larger gallery, a Featured badge and Top placement in your category.',
		'replaces'    => [ 'Everything in Enhanced, plus a Featured badge and Top placement in your category.' ],
		'order'       => 20,
		'regular_ads' => 1,
		'image_count' => 20,
		'promotions'  => [
			'featured' => [ 'ads' => 1, 'days' => 30 ],
			'_top'     => [ 'ads' => 1, 'days' => 30 ],
		],
		'highlight'   => 'Most popular',
	],
	// Category sponsorship (R16, Phase 5). PLACEHOLDER prices until the client answers (section 6).
	[
		'key'         => 'sponsor-month',
		'type'        => 'sponsorship',
		'title'       => 'Category sponsorship – 1 month',
		'price'       => '99.00',
		'days'        => 30,
		'description' => 'Your organisation shown as "Sponsored by" at the top of one category and its search results.',
		'order'       => 100,
	],
	[
		'key'         => 'sponsor-year',
		'type'        => 'sponsorship',
		'title'       => 'Category sponsorship – 1 year',
		'price'       => '990.00',
		'days'        => 365,
		'description' => 'A full year as the sponsor of one category: "Sponsored by" banner and search results block.',
		'order'       => 110,
	],
];
