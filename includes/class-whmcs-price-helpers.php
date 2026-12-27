<?php
/**
 * WHMCS Price Helpers
 *
 * Shared rendering and formatting utilities used by all output modules:
 * shortcodes, Gutenberg blocks, and Elementor widgets.
 *
 * Adding a new output module? Reuse these helpers instead of duplicating logic.
 * Adding a new formatting feature? Add it here so all modules benefit automatically.
 *
 * @package    WHMCS_Price
 * @subpackage Helpers
 * @since      2.6.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Flush third-party page caches after clearing WHMCS transients.
 *
 * Called automatically at the end of clear_whmcs_cache() in settings.php.
 * Covers the most common WordPress page cache plugins via their documented
 * integration points — action hooks and guarded function/class calls.
 *
 * Does nothing on sites without a supported cache plugin installed.
 * Fires do_action('whmcs_price_after_flush_page_cache') at the end so
 * site owners can hook in their own cache-clear logic if needed.
 *
 * Intentionally excluded:
 *   - wp_cache_flush() — flushes shared object cache (Redis/Memcached),
 *     too aggressive and could affect other plugins or sites.
 *   - Cloudflare — no stable PHP API exposed by their WordPress plugin.
 *
 * @since  2.7.0
 * @return void
 */
function whmcs_price_flush_page_cache(): void {

	// --- Action-hook based (safe to fire even if plugin is not active) ---

	// LiteSpeed Cache.
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires the page cache plugin's own purge hook.

	// Hummingbird.
	do_action( 'wphb_clear_page_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires the page cache plugin's own purge hook.

	// Breeze (Cloudways).
	do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires the page cache plugin's own purge hook.

	// NitroPack.
	do_action( 'nitropack_integration_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires the page cache plugin's own purge hook.

	// Swift Performance.
	do_action( 'swift_performance_after_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires the page cache plugin's own purge hook.

	// Cache Enabler (KeyCDN).
	do_action( 'cache_enabler_clear_complete_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires the page cache plugin's own purge hook.

	// Cachify.
	do_action( 'cachify_flush_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires the page cache plugin's own purge hook.

	// Pantheon (managed hosting).
	do_action( 'pantheon_cache_flush' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires the page cache plugin's own purge hook.

	// FlyingPress.
	do_action( 'flying_press_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Fires the page cache plugin's own purge hook.

	// --- Function/class based (guarded before calling) ---

	// WP Rocket.
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}

	// WP Fastest Cache.
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache();
	}

	// W3 Total Cache.
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}

	// WP Super Cache.
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}

	// SG Optimizer (SiteGround).
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}

	// Autoptimize.
	if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
		autoptimizeCache::clearall();
	}

	// Comet Cache.
	if ( class_exists( 'comet_cache' ) && method_exists( 'comet_cache', 'clear' ) ) {
		comet_cache::clear();
	}

	// WP Engine (MU plugin).
	if ( class_exists( 'WpeCommon' ) ) {
		if ( method_exists( 'WpeCommon', 'purge_memcached' ) ) {
			WpeCommon::purge_memcached();
		}
		if ( method_exists( 'WpeCommon', 'purge_varnish_cache' ) ) {
			WpeCommon::purge_varnish_cache();
		}
	}

	// Kinsta (MU plugin).
	if ( function_exists( 'kinsta_cache_purge_all_cache' ) ) {
		kinsta_cache_purge_all_cache();
	}

	// Extensibility hook for custom integrations.
	// Flush object cache group (Redis/Memcached) if supported.
	if ( function_exists( 'wp_cache_flush_group' ) ) {
		wp_cache_flush_group( 'whmcs_price' );
	}

	do_action( 'whmcs_price_after_flush_page_cache' );
}

/**
 * Return a styled "pricing unavailable" HTML snippet.
 *
 * Used by all render paths (shortcode, block, Elementor) when WHMCS
 * returns 'NA' for a price or product data field.
 *
 * Wrapped in a <span> so it can be placed inside a <td>, card, or inline
 * context without breaking layout. The class allows theme/site CSS targeting.
 *
 * @since  2.7.0
 * @return string Safe HTML string — already escaped, safe to echo directly.
 */
function whmcs_price_unavailable_html(): string {
	$options        = get_option( 'whmcs_price_option', array() );
	$fallback_price = ! empty( $options['fallback_price'] ) ? trim( $options['fallback_price'] ) : '';

	if ( '' !== $fallback_price ) {
		/**
		 * Filter the fallback price string shown when WHMCS is unavailable.
		 *
		 * @since 2.8.0
		 * @param string $fallback_price The admin-configured fallback price string.
		 */
		if ( function_exists( 'whmcs_price_translate_option' ) ) {
			$fallback_price = whmcs_price_translate_option( 'fallback_price', $fallback_price );
		}
		$fallback_price = (string) apply_filters( 'whmcs_price_fallback_price', $fallback_price );
		return '<span class="whmcs-price-unavailable whmcs-price-fallback">'
			. esc_html( $fallback_price )
			. '</span>';
	}

	$label = esc_html__( 'Pricing unavailable — please check back shortly.', 'whmcs-price' );

	/**
	 * Filter the "pricing unavailable" label shown when no fallback price is set.
	 *
	 * @since 2.8.0
	 * @param string $label The translated unavailable label.
	 */
	$label = (string) apply_filters( 'whmcs_price_unavailable_label', $label );

	return '<span class="whmcs-price-unavailable">' . esc_html( $label ) . '</span>';
}

/**
 * Send a one-time admin notification when WHMCS becomes unreachable.
 *
 * Uses a transient as a circuit-breaker so at most one e-mail is sent
 * per outage window (default 6 hours). The transient is cleared by
 * whmcs_price_clear_outage() on the next successful WHMCS response,
 * which allows a fresh notification if a second outage occurs later.
 *
 * The notification address defaults to the site admin e-mail but can
 * be overridden via Settings → WHMCS Price Settings → Notifications.
 * Notifications can be disabled entirely from the same screen.
 *
 * @since  2.7.0
 * @param  string $error_context Short description of the failure for the mail body.
 * @return void
 */
function whmcs_price_notify_outage( string $error_context = '' ): void {
	$options = get_option( 'whmcs_price_option', array() );

	// Respect the admin's opt-out.
	if ( isset( $options['outage_notify'] ) && '0' === (string) $options['outage_notify'] ) {
		return;
	}

	// Circuit-breaker: only notify once per outage window.
	if ( false !== get_transient( 'whmcs_price_outage_notified' ) ) {
		return;
	}

	$to      = ! empty( $options['outage_email'] ) ? $options['outage_email'] : get_option( 'admin_email' );
	$subject = sprintf(
		/* translators: %s: site name */
		__( '[%s] WHMCS pricing data unavailable', 'whmcs-price' ),
		get_bloginfo( 'name' )
	);

	$body  = __( 'Hi,', 'whmcs-price' ) . "\n\n";
	$body .= __( 'The Mornolink for WHMCS plugin could not retrieve pricing data from your WHMCS instance.', 'whmcs-price' ) . "\n\n";

	if ( ! empty( $error_context ) ) {
		/* translators: %s: error detail string */
		$body .= sprintf( __( 'Error detail: %s', 'whmcs-price' ), $error_context ) . "\n\n";
	}

	$whmcs_url = ! empty( $options['whmcs_url'] ) ? $options['whmcs_url'] : __( '(not configured)', 'whmcs-price' );
	/* translators: %s: WHMCS URL */
	$body .= sprintf( __( 'WHMCS URL: %s', 'whmcs-price' ), $whmcs_url ) . "\n\n";
	$body .= __( 'Visitors are currently seeing a "pricing unavailable" message in place of live prices.', 'whmcs-price' ) . "\n\n";
	$body .= __( 'Please check that your WHMCS instance is running and reachable.', 'whmcs-price' ) . "\n\n";
	$body .= sprintf(
		/* translators: %s: settings page URL */
		__( 'Plugin settings: %s', 'whmcs-price' ),
		admin_url( 'options-general.php?page=whmcs_price' )
	) . "\n\n";
	$body .= '— ' . __( 'Mornolink for WHMCS', 'whmcs-price' );

	wp_mail( $to, $subject, $body );

	// Prevent repeat notifications for 6 hours.
	set_transient( 'whmcs_price_outage_notified', 1, 6 * HOUR_IN_SECONDS );
}

/**
 * Clear the outage notification circuit-breaker transient.
 *
 * Called on every successful WHMCS response so that a future outage
 * will trigger a fresh notification.
 *
 * @since  2.7.0
 * @return void
 */
function whmcs_price_clear_outage(): void {
	delete_transient( 'whmcs_price_outage_notified' );
}

/**
 * Strip an embedded setup fee suffix from a WHMCS price string.
 *
 * WHMCS's productsinfo.php?get=price may return prices with the setup fee
 * already appended, e.g. "999 kr/yr + 100 kr" or "$99.00 + $10.00 Setup Fee".
 * This function removes the " + ..." suffix so the price field contains only
 * the recurring price. Use WHMCS_Price_API::get_product_setup_fee() to fetch
 * the setup fee separately when needed.
 *
 * @since  2.6.0
 * @param  string $price  Raw price string from productsinfo.php.
 * @return string         Price string with setup fee suffix removed.
 */
function whmcs_price_strip_setup_fee( string $price ): string {
	if ( str_contains( $price, ' + ' ) ) {
		return trim( explode( ' + ', $price, 2 )[0] );
	}
	return $price;
}


/**
 * Setup fee line of a product card or pricing grid item.
 *
 * Empty when the product has no setup fee, so no label is left without a value.
 * With the billing period switcher on, there is one line per cycle with a fee,
 * and the stylesheet shows the one for the selected cycle.
 *
 * @since  2.10.2
 * @param  int      $pid           Product ID.
 * @param  string   $style         'cards' or 'grid'.
 * @param  string   $bc_internal   WHMCS billing cycle shown without the switcher.
 * @param  string[] $toggle_cycles Cycle codes in the switcher, empty when it is off.
 * @param  int      $currency      WHMCS currency ID, 0 for the default.
 * @return string                  Safe HTML.
 */
function whmcs_price_setup_fee_field( int $pid, string $style, string $bc_internal, array $toggle_cycles = array(), int $currency = 0 ): string {
	$cycles = $toggle_cycles
		? array_intersect_key( whmcs_price_cycle_codes(), array_flip( $toggle_cycles ) )
		: array( '' => $bc_internal );
	$base   = 'grid' === $style ? 'whmcs-product-grid-item__' : 'whmcs-product-card__setupfee-';
	$field  = 'grid' === $style ? 'whmcs-product-grid-item__field' : 'whmcs-product-card__setupfee';
	$label  = __( 'Setup Fee', 'whmcs-price' ) . ( 'grid' === $style ? '' : ':' );
	$html   = '';

	foreach ( $cycles as $code => $cycle ) {
		$fee = WHMCS_Price_API::get_product_setup_fee( $pid, $cycle, $currency );
		if ( '' === WHMCS_Price_API::price_amount( $fee ) ) {
			continue;
		}
		$html .= '<div class="' . esc_attr( $field ) . '"' . ( '' !== $code ? ' data-whmcs-cycle="' . esc_attr( $code ) . '"' : '' ) . '>'
			. '<span class="' . esc_attr( $base . 'label' ) . '">' . esc_html( $label ) . '</span> '
			. '<span class="' . esc_attr( $base . 'value' ) . '">' . esc_html( $fee ) . '</span>'
			. '</div>';
	}

	return $html;
}

/**
 * Product description as plain text, with the line breaks WHMCS has as HTML.
 *
 * @since  2.10.2
 * @param  string $description Description from WHMCS, may contain HTML.
 * @return string              Text with "\n" between lines.
 */
function whmcs_price_description_text( string $description ): string {
	// Line breaks in the source are only white space in HTML.
	$text = (string) preg_replace( '/[ \t\r\n]+/', ' ', $description );
	$text = (string) preg_replace( '#<br\s*/?>|</(?:p|div|li|ul|ol|h[1-6]|tr)\s*>#i', "\n", $text );
	$text = wp_strip_all_tags( $text );

	return trim( (string) preg_replace( '/ *\n[ \n]*/', "\n", $text ) );
}

/**
 * Product description as safe HTML, one line per line in WHMCS.
 *
 * @since  2.10.2
 * @param  string $description Description from WHMCS, may contain HTML.
 * @return string              Escaped text with <br> between lines.
 */
function whmcs_price_description_html( string $description ): string {
	return str_replace( "\n", '<br>', esc_html( whmcs_price_description_text( $description ) ) );
}

/**
 * Format a price string with an optional per-period breakdown.
 *
 * Takes the raw WHMCS price string, computes the per-period value and
 * returns both combined, e.g: "$99.00/yr ($8.25/mo)"
 *
 * Works with any WHMCS price format:
 *   "$9.99"  "€12.50"  "99.00 kr"  "9,99 kr"  "kr 99.00"
 *
 * Usage examples:
 *   whmcs_price_format_per( '$99.00', 'annually', 1, 'month' )
 *   → "$99.00/yr ($8.25/mo)"
 *
 *   whmcs_price_format_per( '199.00 kr', 'annually', 2, 'month' )
 *   → "199.00 kr/2yr (8.29 kr/mo)"
 *
 * @since  2.6.0
 * @param  string $price       Raw price string from WHMCS (e.g. "$99.00").
 * @param  string $bc_internal Internal WHMCS billing cycle (e.g. "annually").
 * @param  int    $reg_years   Registration period in years (for domains; use 1 for products).
 * @param  string $per         Desired per-period unit: month | week | day.
 * @return string              Combined price string, or original price if per is empty/invalid.
 */
function whmcs_price_format_per( string $price, string $bc_internal, int $reg_years, string $per ): string {
	$allowed_per = array( 'month', 'week', 'day' );
	$per         = strtolower( trim( $per ) );

	if ( ! in_array( $per, $allowed_per, true ) || empty( trim( $price ) ) ) {
		return esc_html( $price );
	}

	// Total months in this billing cycle × registration period in years.
	$total_months = WHMCS_Price_API::billing_cycle_months( $bc_internal ) * max( 1, $reg_years );

	$divisor = match ( $per ) {
		'month' => (float) $total_months,
		'week'  => $total_months * 4.33,
		'day'   => $total_months * 30.44,
		default => 1.0,
	};

	// Spoken equivalents of the abbreviated suffixes, for screen readers.
	$cycle_spoken = array(
		'monthly'      => __( 'per month', 'whmcs-price' ),
		'quarterly'    => __( 'per quarter', 'whmcs-price' ),
		'semiannually' => __( 'per 6 months', 'whmcs-price' ),
		'annually'     => __( 'per year', 'whmcs-price' ),
		'biennially'   => __( 'per 2 years', 'whmcs-price' ),
		'triennially'  => __( 'per 3 years', 'whmcs-price' ),
	);

	// Suffix for the original (full-period) price.
	$cycle_suffix = array(
		'monthly'      => __( '/mo', 'whmcs-price' ),
		'quarterly'    => __( '/qtr', 'whmcs-price' ),
		'semiannually' => __( '/6mo', 'whmcs-price' ),
		'annually'     => __( '/yr', 'whmcs-price' ),
		'biennially'   => __( '/2yr', 'whmcs-price' ),
		'triennially'  => __( '/3yr', 'whmcs-price' ),
	);

	// Multi-year domain registration gets its own suffix.
	if ( $reg_years > 1 ) {
		/* translators: %d: number of years */
		$orig_suffix = sprintf( __( '/%dyr', 'whmcs-price' ), $reg_years );
		/* translators: %d: number of years */
		$orig_spoken = sprintf( __( 'per %d years', 'whmcs-price' ), $reg_years );
	} else {
		$orig_suffix = $cycle_suffix[ $bc_internal ] ?? '';
		$orig_spoken = $cycle_spoken[ $bc_internal ] ?? '';
	}

	$per_suffix = match ( $per ) {
		'month' => __( '/mo', 'whmcs-price' ),
		'week'  => __( '/wk', 'whmcs-price' ),
		'day'   => __( '/day', 'whmcs-price' ),
		default => '',
	};

	$per_spoken = match ( $per ) {
		'month' => __( 'per month', 'whmcs-price' ),
		'week'  => __( 'per week', 'whmcs-price' ),
		'day'   => __( 'per day', 'whmcs-price' ),
		default => '',
	};

	$divided = WHMCS_Price_API::divide_price( $price, $divisor );

	// Two separate elements so each can be styled independently. The visible
	// abbreviations ("/yr", "/mo") are hidden from screen readers, which hear
	// "959 kr per year, equivalent to 79.92 kr per month" instead.
	return '<span class="whmcs-price-full">' . esc_html( $price ) . whmcs_price_suffix_html( $orig_suffix, $orig_spoken ) . '</span>'
		. '<span class="whmcs-price-per">'
		. whmcs_price_sr_text( __( 'equivalent to', 'whmcs-price' ) . ' ' )
		. esc_html( $divided ) . whmcs_price_suffix_html( $per_suffix, $per_spoken )
		. '</span>';
}

/**
 * Visible abbreviation plus spoken text for screen readers.
 *
 * @since  2.10.0
 * @param  string $visible Abbreviation shown on screen, e.g. "/mo".
 * @param  string $spoken  Text read by screen readers, e.g. "per month".
 * @return string          Safe HTML.
 */
function whmcs_price_suffix_html( string $visible, string $spoken ): string {
	if ( '' === $visible ) {
		return '';
	}
	if ( '' === $spoken ) {
		return esc_html( $visible );
	}
	return '<span aria-hidden="true">' . esc_html( $visible ) . '</span>' . whmcs_price_sr_text( ' ' . $spoken );
}

/**
 * Text that is read by screen readers but not shown on screen.
 *
 * Uses WordPress's standard .screen-reader-text class plus the plugin's own
 * .whmcs-price-sr, which is defined in the plugin stylesheet so it also
 * works with themes that don't style .screen-reader-text.
 *
 * @since  2.10.0
 * @param  string $text Plain text.
 * @return string       Safe HTML.
 */
function whmcs_price_sr_text( string $text ): string {
	return '<span class="screen-reader-text whmcs-price-sr">' . esc_html( $text ) . '</span>';
}

/**
 * Allowed HTML for price values (wp_kses allowlist).
 *
 * Price strings may contain the per-period breakdown spans, including
 * aria-hidden abbreviations and screen-reader text.
 *
 * @since  2.10.0
 * @return array
 */
function whmcs_price_price_kses(): array {
	return array(
		'span' => array(
			'class'       => true,
			'aria-hidden' => true,
		),
	);
}

/**
 * Heading level for product card titles.
 *
 * Defaults to h3, which fits the common case of a pricing section with an
 * h2 heading. Themes and page layouts with a different outline can change
 * it to keep the heading hierarchy correct.
 *
 * @since  2.10.0
 * @return string Tag name, h2-h6.
 */
function whmcs_price_card_heading_tag(): string {
	/**
	 * Filter the heading level used for product card titles.
	 *
	 * @since 2.10.0
	 * @param int $level Heading level 2-6. Default 3.
	 */
	$level = (int) apply_filters( 'whmcs_price_card_heading_level', 3 );
	return 'h' . min( 6, max( 2, $level ) );
}

/**
 * Work out the ISO 4217 currency code of a WHMCS price string.
 *
 * Looks for a code first ("99.00 USD"), then for a symbol. "$" and "kr" are
 * shared by several currencies, so the site language decides: "kr" is NOK on a
 * Norwegian site and DKK on a Danish one, otherwise SEK. "$" is CAD, AUD or NZD
 * on sites in those English variants, otherwise USD. Use the
 * whmcs_price_schema_data filter if that is wrong for your site.
 *
 * @since  2.10.2
 * @param  string $price Price string, e.g. "$9.99 USD".
 * @return string        ISO code, or '' when it can't be determined.
 */
function whmcs_price_schema_currency( string $price ): string {
	$price = html_entity_decode( wp_strip_all_tags( $price ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	if ( preg_match( '/(?<![a-z])(SEK|NOK|DKK|ISK|EUR|GBP|USD|CAD|AUD|NZD|SGD|HKD|CHF|PLN|CZK|HUF|RON|INR|BRL|MXN|ZAR|TRY|JPY|AED)(?![a-z])/i', $price, $match ) ) {
		return strtoupper( $match[1] );
	}

	// Longer symbols first, so "R$" is not read as "$".
	$symbols = array(
		'CA$' => 'CAD',
		'AU$' => 'AUD',
		'NZ$' => 'NZD',
		'US$' => 'USD',
		'HK$' => 'HKD',
		'C$'  => 'CAD',
		'A$'  => 'AUD',
		'S$'  => 'SGD',
		'R$'  => 'BRL',
		'€'   => 'EUR',
		'£'   => 'GBP',
		'₹'   => 'INR',
		'zł'  => 'PLN',
		'Kč'  => 'CZK',
	);
	foreach ( $symbols as $symbol => $code ) {
		if ( str_contains( $price, $symbol ) ) {
			return $code;
		}
	}

	$locale = get_locale();

	if ( str_contains( $price, '$' ) ) {
		$dollars = array(
			'en_CA' => 'CAD',
			'fr_CA' => 'CAD',
			'en_AU' => 'AUD',
			'en_NZ' => 'NZD',
		);
		return $dollars[ $locale ] ?? 'USD';
	}

	if ( preg_match( '/(?<![a-z])kr(?![a-z])/i', $price ) ) {
		$kronor = array(
			'nb' => 'NOK',
			'nn' => 'NOK',
			'da' => 'DKK',
			'is' => 'ISK',
		);
		return $kronor[ substr( $locale, 0, 2 ) ] ?? 'SEK';
	}

	return '';
}

/**
 * Build the JSON-LD <script> element for one offer.
 *
 * @since  2.10.2
 * @param  string $name     Name of the product or domain service.
 * @param  string $price    Raw price string from WHMCS.
 * @param  string $currency ISO 4217 code, or '' to read it from the price.
 * @param  string $url      Canonical URL, or '' for the current single page.
 * @return string           Safe JSON-LD <script> element, or empty string.
 */
function whmcs_price_schema_markup( string $name, string $price, string $currency, string $url ): string {
	/**
	 * Filter: disable Schema.org output globally or conditionally.
	 *
	 * @since 2.8.0
	 * @param bool $enabled Whether to output JSON-LD. Default true.
	 */
	if ( false === apply_filters( 'whmcs_price_enable_schema', true ) ) {
		return '';
	}

	$name     = trim( html_entity_decode( wp_strip_all_tags( $name ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$price    = whmcs_price_strip_setup_fee( $price );
	$amount   = WHMCS_Price_API::price_amount( $price );
	$currency = strtoupper( '' !== $currency ? $currency : whmcs_price_schema_currency( $price ) );

	// Without a certain amount and currency it is better to say nothing.
	if ( '' === $name || 'NA' === $name || '' === $amount || '' === $currency ) {
		return '';
	}

	if ( '' === $url && is_singular() ) {
		$url = (string) get_permalink( get_queried_object_id() );
	}

	$schema = array(
		'@context' => 'https://schema.org/',
		'@type'    => 'Product',
		'name'     => $name,
		'offers'   => array(
			'@type'         => 'Offer',
			'price'         => $amount,
			'priceCurrency' => $currency,
			'availability'  => 'https://schema.org/InStock',
		),
	);
	if ( '' !== $url ) {
		$schema['url']           = esc_url_raw( $url );
		$schema['offers']['url'] = $schema['url'];
	}

	/**
	 * Filter the Schema.org data array before it is encoded and output.
	 *
	 * Return an empty array to leave out this offer.
	 *
	 * @since 2.8.0
	 * @param array  $schema   The schema.org data array.
	 * @param string $name     Product or service name.
	 * @param string $price    Raw price string.
	 * @param string $currency Resolved ISO currency code.
	 */
	$schema = (array) apply_filters( 'whmcs_price_schema_data', $schema, $name, $price, $currency );
	if ( empty( $schema ) ) {
		return '';
	}

	// JSON_HEX_TAG keeps "</script>" in a product name from ending the element.
	$json = wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );

	return false === $json ? '' : '<script type="application/ld+json">' . $json . '</script>' . "\n";
}

/**
 * Generate Schema.org JSON-LD markup for a WHMCS product price.
 *
 * The blocks, shortcodes and builder widgets do this automatically for the
 * products they show. Call it yourself only for prices you print in other ways.
 *
 * Returns an empty string if the price is unavailable or its currency is
 * unknown. Can be turned off with the whmcs_price_enable_schema filter.
 *
 * @since  2.8.0
 * @param  string $name     Product name, already fetched from WHMCS.
 * @param  string $price    Raw price string from WHMCS (e.g. "999 Kr").
 * @param  string $currency ISO 4217 currency code. Read from the price if empty.
 * @param  string $url      Canonical URL for the product. Defaults to the current single page.
 * @return string           Safe JSON-LD <script> element, or empty string.
 */
function whmcs_price_schema_product( string $name, string $price, string $currency = '', string $url = '' ): string {
	return whmcs_price_schema_markup( $name, $price, $currency, $url );
}

/**
 * Generate Schema.org JSON-LD markup for a WHMCS domain price.
 *
 * Same as whmcs_price_schema_product(), named after the TLD and transaction
 * type, e.g. ".se domain registration".
 *
 * @since  2.8.0
 * @param  string $tld      Domain extension, e.g. "se".
 * @param  string $price    Raw price string from WHMCS.
 * @param  string $type     Transaction type: register, renew, transfer.
 * @param  string $currency ISO 4217 currency code. Read from the price if empty.
 * @param  string $url      Canonical URL. Defaults to the current single page.
 * @return string           Safe JSON-LD <script> element, or empty string.
 */
function whmcs_price_schema_domain( string $tld, string $price, string $type = 'register', string $currency = '', string $url = '' ): string {
	$tld = '.' . strtolower( ltrim( $tld, '.' ) );
	if ( '.' === $tld ) {
		return '';
	}

	$name = match ( $type ) {
		/* translators: %s: domain extension, e.g. ".com" */
		'renew'    => sprintf( __( '%s domain renewal', 'whmcs-price' ), $tld ),
		/* translators: %s: domain extension, e.g. ".com" */
		'transfer' => sprintf( __( '%s domain transfer', 'whmcs-price' ), $tld ),
		/* translators: %s: domain extension, e.g. ".com" */
		default    => sprintf( __( '%s domain registration', 'whmcs-price' ), $tld ),
	};

	return whmcs_price_schema_markup( $name, $price, $currency, $url );
}

/**
 * Queue structured data for the products a block or shortcode shows.
 *
 * Only for products whose name and price are both shown: structured data must
 * match the visible page, and no extra request to WHMCS is made for it.
 *
 * @since  2.10.2
 * @param  int[]    $pids        Product IDs.
 * @param  string   $bc_internal WHMCS billing cycle shown, e.g. "annually".
 * @param  string[] $show        Fields shown.
 * @param  int      $currency    WHMCS currency ID, 0 for the default.
 * @return void
 */
function whmcs_price_queue_product_schema( array $pids, string $bc_internal, array $show, int $currency = 0 ): void {
	if ( ! in_array( 'name', $show, true ) || ! in_array( 'price', $show, true ) ) {
		return;
	}
	foreach ( $pids as $pid ) {
		whmcs_price_queue_schema(
			whmcs_price_schema_product(
				(string) WHMCS_Price_API::get_product_data( $pid, $bc_internal, 'name', $currency ),
				(string) WHMCS_Price_API::get_product_data( $pid, $bc_internal, 'price', $currency )
			)
		);
	}
}

/**
 * Queue structured data for the domain prices a block or shortcode shows.
 *
 * @since  2.10.2
 * @param  string   $tld        Domain extension.
 * @param  string[] $types      Transaction types shown.
 * @param  string   $reg_period Registration period in years.
 * @param  int      $currency   WHMCS currency ID, 0 for the default.
 * @return void
 */
function whmcs_price_queue_domain_schema( string $tld, array $types, string $reg_period, int $currency = 0 ): void {
	foreach ( $types as $type ) {
		whmcs_price_queue_schema(
			whmcs_price_schema_domain(
				$tld,
				(string) WHMCS_Price_API::get_domain_price( $tld, $type, $reg_period, $currency ),
				$type
			)
		);
	}
}

/**
 * Print structured data in the footer, once per page for identical offers.
 *
 * The footer is used instead of the block or shortcode output so that themes
 * which filter that output can't turn the JSON into visible text, and so that
 * nothing is added in the editor, feeds or REST responses.
 *
 * @since  2.10.2
 * @param  string $markup JSON-LD <script> element from the functions above.
 * @return void
 */
function whmcs_price_queue_schema( string $markup ): void {
	static $queue = array();

	if ( '' === $markup || isset( $queue[ $markup ] ) ) {
		return;
	}
	$queue[ $markup ] = true;

	add_action(
		'wp_footer',
		static function () use ( $markup ): void {
			echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with JSON_HEX_TAG.
		},
		20
	);
}

/**
 * Get the configured promo notice HTML for a given context (product or domain).
 *
 * Returns an HTML string to be output directly after a price, or an empty
 * string if no promo code is configured or context does not match.
 *
 * Usage in render.php / shortcode:
 *   echo whmcs_price_promo_notice( 'product' );
 *   echo whmcs_price_promo_notice( 'domain' );
 *
 * @since  2.9.0
 * @param  string $context 'product' or 'domain'
 * @return string           Safe HTML or empty string.
 */
function whmcs_price_promo_notice( string $context = 'product' ): string {
	$options = get_option( 'whmcs_price_option', array() );
	$code    = ! empty( $options['promo_code'] ) ? $options['promo_code'] : '';
	$text    = ! empty( $options['promo_text'] ) ? $options['promo_text'] : '';
	$target  = ! empty( $options['promo_target'] ) ? $options['promo_target'] : 'both';

	if ( empty( $code ) || empty( $text ) ) {
		return '';
	}

	if ( function_exists( 'whmcs_price_translate_option' ) ) {
		$text = whmcs_price_translate_option( 'promo_text', $text );
	}

	if ( 'both' !== $target && $target !== $context ) {
		return '';
	}

	$notice = str_replace( '{code}', esc_html( $code ), esc_html( $text ) );

	/**
	 * Filter the promo notice HTML.
	 *
	 * @since 2.9.0
	 * @param string $html    The promo notice HTML.
	 * @param string $code    The promo code.
	 * @param string $context 'product' or 'domain'.
	 */
	$html = apply_filters(
		'whmcs_price_promo_notice',
		'<p class="whmcs-price-promo">' . $notice . '</p>',
		$code,
		$context
	);

	return wp_kses( $html, array(
		'p'    => array( 'class' => true ),
		'span' => array( 'class' => true ),
		'strong' => array(),
		'em'   => array(),
		'code' => array(),
	) );
}

/**
 * Whether the plugin's default stylesheets are loaded.
 *
 * Return false to style the price displays entirely with your own CSS. This
 * covers blocks, shortcodes and page builder widgets, on the site and in the
 * editors. The visually hidden screen-reader text and the billing period
 * switcher's hide rules live in the default stylesheet too, so copy those
 * rules when you turn it off (see the Styling page in the wiki).
 *
 * @since  2.10.2
 * @return bool
 */
function whmcs_price_load_default_styles(): bool {
	/**
	 * Filter whether the default stylesheets are loaded.
	 *
	 * @since 2.10.2
	 *
	 * @param bool $load Default true.
	 */
	return (bool) apply_filters( 'whmcs_price_load_default_styles', true );
}
