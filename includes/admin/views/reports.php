<?php
/**
 * Reports page.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

$active = 'reports';
$f      = RDSCO_PD_Admin::report_filters( wp_unslash( $_GET ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only filters, each value checked in report_filters().

require __DIR__ . '/header.php';

if ( ! $f['campaign'] ) :
	?>
	<section class="rdsco-pd-card rdsco-pd-empty">
		<p><?php esc_html_e( 'There are no campaigns yet, so there is nothing to report.', 'rdsco-pro-discount' ); ?></p>
		<a class="rdsco-pd-btn rdsco-pd-btn--primary" href="<?php echo esc_url( RDSCO_PD_Admin::url( 'edit' ) ); ?>">+ <?php esc_html_e( 'New campaign', 'rdsco-pro-discount' ); ?></a>
	</section>
</div>
	<?php
	return;
endif;

$totals = RDSCO_PD_Sales::totals( array( $f['id'] ), $f['from'], $f['to'], $f['statuses'] );
$daily  = RDSCO_PD_Sales::daily( array( $f['id'] ), $f['from'], $f['to'], $f['statuses'] );
$rules  = RDSCO_PD_Sales::by_rule( $f['id'], $f['from'], $f['to'], $f['statuses'] );
$csv    = wp_nonce_url(
	add_query_arg(
		array(
			'action'   => 'rdsco_pd_export_csv',
			'campaign' => $f['id'],
			'from'     => $f['from'],
			'to'       => $f['to'],
			'statuses' => $f['status_key'],
		),
		admin_url( 'admin-post.php' )
	),
	'rdsco_pd_export_csv'
);
?>
	<form method="get" class="rdsco-pd-card rdsco-pd-filters">
		<input type="hidden" name="page" value="rdsco-pd-reports" />
		<label class="rdsco-pd-field"><?php esc_html_e( 'Campaign', 'rdsco-pro-discount' ); ?>
			<select name="campaign" onchange="this.form.from.value='';this.form.to.value='';this.form.submit()">
				<?php foreach ( $f['campaigns'] as $c ) : ?>
					<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $c['id'], $f['id'] ); ?>><?php echo esc_html( $c['title'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="rdsco-pd-field"><?php esc_html_e( 'From (default: campaign start)', 'rdsco-pro-discount' ); ?>
			<input type="date" name="from" value="<?php echo esc_attr( $f['from'] ); ?>" />
		</label>
		<label class="rdsco-pd-field"><?php esc_html_e( 'To (default: today / end)', 'rdsco-pro-discount' ); ?>
			<input type="date" name="to" value="<?php echo esc_attr( $f['to'] ); ?>" />
		</label>
		<label class="rdsco-pd-field"><?php esc_html_e( 'Order statuses', 'rdsco-pro-discount' ); ?>
			<select name="statuses">
				<option value="paid" <?php selected( $f['status_key'], 'paid' ); ?>><?php esc_html_e( 'Completed + Processing', 'rdsco-pro-discount' ); ?></option>
				<option value="completed" <?php selected( $f['status_key'], 'completed' ); ?>><?php esc_html_e( 'Completed only', 'rdsco-pro-discount' ); ?></option>
			</select>
		</label>
		<div class="rdsco-pd-filters__actions">
			<button type="submit" class="rdsco-pd-btn rdsco-pd-btn--primary"><?php esc_html_e( 'Apply', 'rdsco-pro-discount' ); ?></button>
			<a class="rdsco-pd-btn" href="<?php echo esc_url( $csv ); ?>"><?php esc_html_e( 'Export CSV', 'rdsco-pro-discount' ); ?></a>
		</div>
	</form>

	<section class="rdsco-pd-kpis" aria-label="<?php esc_attr_e( 'Campaign totals', 'rdsco-pro-discount' ); ?>">
		<div class="rdsco-pd-kpi rdsco-pd-kpi--green">
			<div class="rdsco-pd-kpi__label"><?php esc_html_e( 'Total sales in campaign', 'rdsco-pro-discount' ); ?></div>
			<div class="rdsco-pd-kpi__value"><?php echo wp_kses_post( wc_price( $totals['sales'] ) ); ?></div>
		</div>
		<div class="rdsco-pd-kpi rdsco-pd-kpi--cream">
			<div class="rdsco-pd-kpi__label"><?php esc_html_e( 'Orders', 'rdsco-pro-discount' ); ?></div>
			<div class="rdsco-pd-kpi__value"><?php echo esc_html( number_format_i18n( $totals['orders'] ) ); ?></div>
		</div>
		<div class="rdsco-pd-kpi rdsco-pd-kpi--teal">
			<div class="rdsco-pd-kpi__label"><?php esc_html_e( 'Items sold', 'rdsco-pro-discount' ); ?></div>
			<div class="rdsco-pd-kpi__value"><?php echo esc_html( number_format_i18n( $totals['items'] ) ); ?></div>
		</div>
		<div class="rdsco-pd-kpi">
			<div class="rdsco-pd-kpi__label"><?php esc_html_e( 'Total discount given', 'rdsco-pro-discount' ); ?></div>
			<div class="rdsco-pd-kpi__value"><?php echo wp_kses_post( wc_price( $totals['discount'] ) ); ?></div>
		</div>
	</section>

	<section class="rdsco-pd-card">
		<div class="rdsco-pd-card__head">
			<h2><?php esc_html_e( 'Daily sales since campaign start', 'rdsco-pro-discount' ); ?></h2>
			<div class="rdsco-pd-segmented" role="group" aria-label="<?php esc_attr_e( 'Chart value', 'rdsco-pro-discount' ); ?>">
				<button type="button" class="is-active" data-chart-metric="sales" aria-pressed="true">
					<?php
					/* translators: %s: currency symbol. */
					echo esc_html( sprintf( __( 'Sales (%s)', 'rdsco-pro-discount' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) );
					?>
				</button>
				<button type="button" data-chart-metric="orders" aria-pressed="false"><?php esc_html_e( 'Orders', 'rdsco-pro-discount' ); ?></button>
			</div>
		</div>
		<div class="rdsco-pd-chart rdsco-pd-chart--line" id="rdsco-pd-report-chart" data-chart="<?php echo esc_attr( wp_json_encode( $daily ) ); ?>" data-metric="sales" data-type="line" data-currency="<?php echo esc_attr( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ); ?>"></div>
		<p class="rdsco-pd-muted"><?php esc_html_e( 'Hover a day to see its sales, orders and discount given.', 'rdsco-pro-discount' ); ?></p>
	</section>

	<section class="rdsco-pd-card">
		<h2>
			<?php
			echo esc_html( 'tiered' === $f['campaign']['method'] ? __( 'Breakdown by tier', 'rdsco-pro-discount' ) : __( 'Breakdown by category', 'rdsco-pro-discount' ) );
			?>
		</h2>
		<div class="rdsco-pd-table-wrap">
			<table class="rdsco-pd-table">
				<thead>
					<tr>
						<th scope="col" style="width:40%"><?php echo esc_html( 'tiered' === $f['campaign']['method'] ? __( 'Tier', 'rdsco-pro-discount' ) : __( 'Category', 'rdsco-pro-discount' ) ); ?></th>
						<th scope="col" style="width:20%"><?php esc_html_e( 'Items sold', 'rdsco-pro-discount' ); ?></th>
						<th scope="col" style="width:20%"><?php esc_html_e( 'Sales', 'rdsco-pro-discount' ); ?></th>
						<th scope="col" style="width:20%"><?php esc_html_e( 'Discount given', 'rdsco-pro-discount' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $rules ) : ?>
						<tr><td colspan="4" class="rdsco-pd-muted"><?php esc_html_e( 'No sales in this period yet.', 'rdsco-pro-discount' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $rules as $r ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( '' !== $r['rule_label'] ? $r['rule_label'] : '—' ); ?></th>
							<td><?php echo esc_html( number_format_i18n( (int) $r['items'] ) ); ?></td>
							<td><?php echo wp_kses_post( wc_price( $r['sales'] ) ); ?></td>
							<td><?php echo wp_kses_post( wc_price( $r['discount'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<?php if ( $rules ) : ?>
					<tfoot>
						<tr>
							<th scope="row"><?php esc_html_e( 'Total', 'rdsco-pro-discount' ); ?></th>
							<td><?php echo esc_html( number_format_i18n( $totals['items'] ) ); ?></td>
							<td><?php echo wp_kses_post( wc_price( $totals['sales'] ) ); ?></td>
							<td><?php echo wp_kses_post( wc_price( $totals['discount'] ) ); ?></td>
						</tr>
					</tfoot>
				<?php endif; ?>
			</table>
		</div>
	</section>
</div>
