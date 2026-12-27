<?php
/**
 * WHMCS Domain Price Block - Server-Side Render
 *
 * @package    WHMCS_Price
 * @subpackage Blocks
 * @since      2.3.0
 */

defined( 'ABSPATH' ) || exit;

// Inserter preview (block.json "example") is rendered client-side in edit.js
// with placeholder data. Never fetch live prices for it.
if ( ! empty( $attributes['preview'] ) ) {
	return;
}

// Skip during autosave — no need to fetch live prices for a draft save.
if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
	echo '<!-- whmcs-price block -->';
	return;
}


// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$whmcs_tld              = ! empty( $attributes['tld'] ) ? sanitize_text_field( $attributes['tld'] ) : '';
$whmcs_transaction_type = ! empty( $attributes['transactionType'] ) ? sanitize_text_field( $attributes['transactionType'] ) : 'register';
$whmcs_reg_period_raw   = ! empty( $attributes['regPeriod'] ) ? sanitize_text_field( $attributes['regPeriod'] ) : '1y';
$whmcs_show_all         = ! empty( $attributes['showAll'] ) && true === $attributes['showAll'];
$whmcs_display_style    = ! empty( $attributes['displayStyle'] ) ? sanitize_text_field( $attributes['displayStyle'] ) : 'table';
$whmcs_per_period       = ! empty( $attributes['perPeriod'] ) ? sanitize_text_field( $attributes['perPeriod'] ) : '';
$whmcs_per_period       = in_array( $whmcs_per_period, array( 'month', 'week', 'day' ), true ) ? $whmcs_per_period : '';
// Empty = currency for the current language (WPML/Polylang), else WHMCS default.
$whmcs_currency         = whmcs_price_currency_arg( $attributes['currency'] ?? '' );

// Allowlist transactionType and displayStyle — defense in depth against
// any path that bypasses the editor's attribute schema (e.g. blocks
// inserted via REST with arbitrary attribute values, or rendered with
// pre-existing post content that predates the schema). Match the
// product block's behaviour for consistency.
$whmcs_allowed_types  = array( 'register', 'renew', 'transfer' );
if ( ! in_array( $whmcs_transaction_type, $whmcs_allowed_types, true ) ) {
	$whmcs_transaction_type = 'register';
}

$whmcs_allowed_styles = array( 'table', 'badge', 'inline' );
if ( ! in_array( $whmcs_display_style, $whmcs_allowed_styles, true ) ) {
	$whmcs_display_style = 'table';
}
// phpcs:enable

$whmcs_reg_period = str_replace( 'y', '', $whmcs_reg_period_raw );

// Helper closure to format a domain price with optional per-period breakdown.
// Returns safe HTML: the unavailable message for 'NA', the per-period markup
// when enabled, otherwise the escaped price. (Before 2.10.0 the result was
// passed through esc_html(), which printed the per-period <span> tags as text
// and showed a literal "NA" when WHMCS was down.)
$whmcs_format_domain_price = function( string $price ) use ( $whmcs_per_period, $whmcs_reg_period ): string {
	if ( 'NA' === $price ) {
		return whmcs_price_unavailable_html();
	}
	if ( empty( $whmcs_per_period ) ) {
		return esc_html( $price );
	}
	return wp_kses( whmcs_price_format_per( $price, 'annually', (int) $whmcs_reg_period, $whmcs_per_period ), whmcs_price_price_kses() );
};

// Structured data for the prices shown. Not available for the list of all TLDs.
if ( ! empty( $whmcs_tld ) ) {
	whmcs_price_queue_domain_schema(
		$whmcs_tld,
		$whmcs_show_all ? $whmcs_allowed_types : array( $whmcs_transaction_type ),
		$whmcs_reg_period,
		$whmcs_currency
	);
}

$whmcs_wrapper_class = 'whmcs-domain-display whmcs-domain-display--' . esc_attr( $whmcs_display_style );

?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes( array( 'class' => $whmcs_wrapper_class ) ) ); ?>>

	<?php if ( empty( $whmcs_tld ) ) : ?>
		<?php
		// No TLD = show all TLDs from WHMCS domainpricing.php
		$whmcs_all_prices = WHMCS_Price_API::get_all_domain_prices( $whmcs_currency );
		$whmcs_allowed_html = array(
			'table'  => array( 'class' => true, 'id' => true ),
			'thead'  => array(),
			'tbody'  => array(),
			'tfoot'  => array(),
			'tr'     => array( 'class' => true ),
			'th'     => array( 'scope' => true, 'class' => true ),
			'td'     => array( 'class' => true ),
			'strong' => array(),
			'small'  => array(),
			'span'   => array( 'class' => true ),
			'p'      => array( 'class' => true ),
			'ul'     => array( 'class' => true ),
			'li'     => array( 'class' => true ),
		);
		?>
		<div class="whmcs-domain-all">
			<?php
			if ( 'NA' === $whmcs_all_prices ) {
				echo whmcs_price_unavailable_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
			} else {
				echo wp_kses( $whmcs_all_prices, $whmcs_allowed_html );
			}
			?>
		</div>

	<?php elseif ( $whmcs_show_all ) : ?>
		<?php
		$whmcs_types = array(
			'register' => __( 'Register', 'whmcs-price' ),
			'renew'    => __( 'Renew', 'whmcs-price' ),
			'transfer' => __( 'Transfer', 'whmcs-price' ),
		);
		?>

		<?php if ( 'table' === $whmcs_display_style ) : ?>
			<table class="whmcs-domain-table">
				<thead>
					<tr>
						<?php foreach ( $whmcs_types as $whmcs_type_label ) : ?>
							<th scope="col"><?php echo esc_html( $whmcs_type_label ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<tr>
						<?php foreach ( array_keys( $whmcs_types ) as $whmcs_type_key ) : ?>
							<td><?php echo $whmcs_format_domain_price( WHMCS_Price_API::get_domain_price( $whmcs_tld, $whmcs_type_key, $whmcs_reg_period , $whmcs_currency ) ) /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped HTML. */; ?></td>
						<?php endforeach; ?>
					</tr>
				</tbody>
			</table>
		<?php elseif ( 'badge' === $whmcs_display_style ) : ?>
			<div class="whmcs-domain-badges" role="list" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: domain extension, e.g. ".com" */ __( '%s domain prices', 'whmcs-price' ), '.' . $whmcs_tld ) ); ?>">
				<div class="whmcs-domain-badges__tld" aria-hidden="true">.<?php echo esc_html( $whmcs_tld ); ?></div>
				<?php foreach ( $whmcs_types as $whmcs_type_key => $whmcs_type_label ) : ?>
					<div class="whmcs-domain-badge" role="listitem">
						<span class="whmcs-domain-badge__label"><?php echo esc_html( $whmcs_type_label ); ?></span>
						<span class="whmcs-domain-badge__price"><?php echo $whmcs_format_domain_price( WHMCS_Price_API::get_domain_price( $whmcs_tld, $whmcs_type_key, $whmcs_reg_period , $whmcs_currency ) ) /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped HTML. */; ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : // inline ?>
			<div class="whmcs-domain-inline">
				<strong class="whmcs-domain-inline__tld">.<?php echo esc_html( $whmcs_tld ); ?></strong>
				<?php foreach ( $whmcs_types as $whmcs_type_key => $whmcs_type_label ) : ?>
					<span class="whmcs-domain-inline__item">
						<?php echo esc_html( $whmcs_type_label ); ?>: <strong><?php echo $whmcs_format_domain_price( WHMCS_Price_API::get_domain_price( $whmcs_tld, $whmcs_type_key, $whmcs_reg_period , $whmcs_currency ) ) /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped HTML. */; ?></strong>
					</span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

	<?php else : ?>

		<?php if ( 'badge' === $whmcs_display_style ) : ?>
			<div class="whmcs-domain-badge whmcs-domain-badge--single">
				<span class="whmcs-domain-badge__tld">.<?php echo esc_html( $whmcs_tld ); ?></span>
				<span class="whmcs-domain-badge__label">
					<?php
					$whmcs_type_labels = array(
						'register' => __( 'Register', 'whmcs-price' ),
						'renew'    => __( 'Renew', 'whmcs-price' ),
						'transfer' => __( 'Transfer', 'whmcs-price' ),
					);
					echo esc_html( $whmcs_type_labels[ $whmcs_transaction_type ] ?? ucfirst( $whmcs_transaction_type ) );
					?>
				</span>
				<span class="whmcs-domain-badge__price"><?php echo $whmcs_format_domain_price( WHMCS_Price_API::get_domain_price( $whmcs_tld, $whmcs_transaction_type, $whmcs_reg_period , $whmcs_currency ) ) /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped HTML. */; ?></span>
			</div>
		<?php elseif ( 'inline' === $whmcs_display_style ) : ?>
			<span class="whmcs-domain-inline whmcs-domain-inline--single">
				<strong>.<?php echo esc_html( $whmcs_tld ); ?></strong> —
				<?php echo $whmcs_format_domain_price( WHMCS_Price_API::get_domain_price( $whmcs_tld, $whmcs_transaction_type, $whmcs_reg_period , $whmcs_currency ) ) /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped HTML. */; ?>
			</span>
		<?php else : ?>
			<div class="whmcs-price">
				<?php echo $whmcs_format_domain_price( WHMCS_Price_API::get_domain_price( $whmcs_tld, $whmcs_transaction_type, $whmcs_reg_period , $whmcs_currency ) ) /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped HTML. */; ?>
			</div>
		<?php endif; ?>

	<?php endif; ?>

	<?php echo whmcs_price_promo_notice( 'domain' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
