<?php
/**
 * Dashboard page.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

$active    = 'dashboard';
$campaigns = RDSCO_PD_Campaigns::all();
$now       = time();
$running   = array();
$scheduled = 0;
foreach ( $campaigns as $c ) {
	$s = RDSCO_PD_Campaigns::status( $c, $now );
	if ( 'active' === $s ) {
		$running[] = $c;
	} elseif ( 'scheduled' === $s ) {
		++$scheduled;
	}
}
$statuses    = RDSCO_PD_Settings::report_statuses();
$running_ids = wp_list_pluck( $running, 'id' );
$live_totals = $running_ids ? RDSCO_PD_Sales::totals( $running_ids, null, null, $statuses ) : array( 'sales' => 0 );
$all_totals  = RDSCO_PD_Sales::totals( array(), null, null, $statuses );
$by_campaign = RDSCO_PD_Sales::sales_by_campaign( $statuses );
$daily       = RDSCO_PD_Sales::daily( array(), wp_date( 'Y-m-d', $now - 13 * DAY_IN_SECONDS ), wp_date( 'Y-m-d', $now ), $statuses );
$update      = RDSCO_PD_Updater::instance()->status();

require __DIR__ . '/header.php';
?>
	<section class="rdsco-pd-kpis" aria-label="<?php esc_attr_e( 'Key figures', 'rdsco-pro-discount' ); ?>">
		<div class="rdsco-pd-kpi rdsco-pd-kpi--green">
			<div class="rdsco-pd-kpi__label"><?php esc_html_e( 'Active campaigns', 'rdsco-pro-discount' ); ?></div>
			<div class="rdsco-pd-kpi__value"><?php echo esc_html( number_format_i18n( count( $running ) ) ); ?></div>
			<div class="rdsco-pd-kpi__hint"><?php esc_html_e( 'running right now', 'rdsco-pro-discount' ); ?></div>
		</div>
		<div class="rdsco-pd-kpi rdsco-pd-kpi--cream">
			<div class="rdsco-pd-kpi__label"><?php esc_html_e( 'Scheduled', 'rdsco-pro-discount' ); ?></div>
			<div class="rdsco-pd-kpi__value"><?php echo esc_html( number_format_i18n( $scheduled ) ); ?></div>
			<div class="rdsco-pd-kpi__hint"><?php esc_html_e( 'start in the future', 'rdsco-pro-discount' ); ?></div>
		</div>
		<div class="rdsco-pd-kpi rdsco-pd-kpi--teal">
			<div class="rdsco-pd-kpi__label"><?php esc_html_e( 'Sales in campaigns', 'rdsco-pro-discount' ); ?></div>
			<div class="rdsco-pd-kpi__value"><?php echo wp_kses_post( wc_price( $live_totals['sales'] ) ); ?></div>
			<div class="rdsco-pd-kpi__hint"><?php esc_html_e( 'all active campaigns', 'rdsco-pro-discount' ); ?></div>
		</div>
		<div class="rdsco-pd-kpi">
			<div class="rdsco-pd-kpi__label"><?php esc_html_e( 'Discount given', 'rdsco-pro-discount' ); ?></div>
			<div class="rdsco-pd-kpi__value"><?php echo wp_kses_post( wc_price( $all_totals['discount'] ) ); ?></div>
			<div class="rdsco-pd-kpi__hint"><?php esc_html_e( 'total customer savings', 'rdsco-pro-discount' ); ?></div>
		</div>
	</section>

	<div class="rdsco-pd-columns">
		<section class="rdsco-pd-card rdsco-pd-columns__main">
			<div class="rdsco-pd-card__head">
				<h2><?php esc_html_e( 'Running campaigns', 'rdsco-pro-discount' ); ?></h2>
				<a href="<?php echo esc_url( RDSCO_PD_Admin::url( 'campaigns' ) ); ?>"><?php esc_html_e( 'View all', 'rdsco-pro-discount' ); ?></a>
			</div>
			<?php if ( ! $running ) : ?>
				<div class="rdsco-pd-empty">
					<p><?php esc_html_e( 'No running campaigns yet — create your first one.', 'rdsco-pro-discount' ); ?></p>
					<a class="rdsco-pd-btn rdsco-pd-btn--primary" href="<?php echo esc_url( RDSCO_PD_Admin::url( 'edit' ) ); ?>">+ <?php esc_html_e( 'New campaign', 'rdsco-pro-discount' ); ?></a>
				</div>
			<?php endif; ?>
			<?php
			foreach ( $running as $c ) :
				$progress = 0;
				if ( ! $c['no_end'] && $c['end'] > $c['start'] ) {
					$progress = (int) round( 100 * ( $now - $c['start'] ) / ( $c['end'] - $c['start'] ) );
					$progress = max( 0, min( 100, $progress ) );
				}
				?>
				<div class="rdsco-pd-running">
					<div class="rdsco-pd-running__top">
						<a class="rdsco-pd-running__name" href="<?php echo esc_url( RDSCO_PD_Admin::url( 'edit', array( 'id' => $c['id'] ) ) ); ?>"><?php echo esc_html( $c['title'] ); ?></a>
						<span class="rdsco-pd-chip rdsco-pd-chip--active"><?php esc_html_e( 'Active', 'rdsco-pro-discount' ); ?></span>
					</div>
					<div class="rdsco-pd-muted"><?php echo esc_html( implode( ' · ', RDSCO_PD_Admin::summary_lines( $c ) ) ); ?></div>
					<?php if ( $c['no_end'] ) : ?>
						<div class="rdsco-pd-muted"><?php esc_html_e( 'No end date', 'rdsco-pro-discount' ); ?> · <?php echo wp_kses_post( wc_price( $by_campaign[ $c['id'] ] ?? 0 ) ); ?> <?php esc_html_e( 'so far', 'rdsco-pro-discount' ); ?></div>
					<?php else : ?>
						<div class="rdsco-pd-progress" role="progressbar" aria-valuenow="<?php echo esc_attr( $progress ); ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?php esc_attr_e( 'Time elapsed', 'rdsco-pro-discount' ); ?>"><span style="width:<?php echo esc_attr( $progress ); ?>%"></span></div>
						<div class="rdsco-pd-muted">
							<?php
							/* translators: 1: percent of time elapsed, 2: end date. */
							echo esc_html( sprintf( __( '%1$s%% of time elapsed · ends %2$s', 'rdsco-pro-discount' ), number_format_i18n( $progress ), RDSCO_PD_Admin::date( $c['end'] ) ) );
							?>
							· <?php echo wp_kses_post( wc_price( $by_campaign[ $c['id'] ] ?? 0 ) ); ?> <?php esc_html_e( 'so far', 'rdsco-pro-discount' ); ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</section>

		<div class="rdsco-pd-columns__side">
			<section class="rdsco-pd-card">
				<h2><?php esc_html_e( 'Sales, last 14 days', 'rdsco-pro-discount' ); ?></h2>
				<div class="rdsco-pd-chart rdsco-pd-chart--bars" data-chart="<?php echo esc_attr( wp_json_encode( $daily ) ); ?>" data-metric="sales" data-type="bars" data-currency="<?php echo esc_attr( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ); ?>"></div>
				<a href="<?php echo esc_url( RDSCO_PD_Admin::url( 'reports' ) ); ?>"><?php esc_html_e( 'Open full report', 'rdsco-pro-discount' ); ?></a>
			</section>

			<section class="rdsco-pd-card">
				<h2><?php esc_html_e( 'Plugin updates (GitHub)', 'rdsco-pro-discount' ); ?></h2>
				<p>
					<?php esc_html_e( 'Installed:', 'rdsco-pro-discount' ); ?> <strong>v<?php echo esc_html( $update['installed'] ); ?></strong>
					· <?php esc_html_e( 'Latest on GitHub:', 'rdsco-pro-discount' ); ?> <strong><?php echo $update['latest'] ? 'v' . esc_html( $update['latest'] ) : '—'; ?></strong>
				</p>
				<p class="rdsco-pd-muted"><?php esc_html_e( 'Last checked:', 'rdsco-pro-discount' ); ?> <?php echo esc_html( $update['checked'] ? RDSCO_PD_Admin::date( $update['checked'] ) : __( 'never', 'rdsco-pro-discount' ) ); ?></p>
				<?php if ( $update['error'] ) : ?>
					<p class="rdsco-pd-error"><?php echo esc_html( $update['error'] ); ?></p>
				<?php endif; ?>
				<div class="rdsco-pd-actions">
					<?php if ( current_user_can( 'update_plugins' ) ) : ?>
						<a class="rdsco-pd-btn" href="<?php echo esc_url( RDSCO_PD_Updater::check_url( 'dashboard' ) ); ?>"><?php esc_html_e( 'Check now', 'rdsco-pro-discount' ); ?></a>
					<?php endif; ?>
					<?php if ( $update['has_update'] && current_user_can( 'update_plugins' ) ) : ?>
						<a class="rdsco-pd-btn rdsco-pd-btn--primary" href="<?php echo esc_url( $update['update_url'] ); ?>"><?php esc_html_e( 'Update now', 'rdsco-pro-discount' ); ?></a>
					<?php endif; ?>
				</div>
				<p class="rdsco-pd-credit"><?php esc_html_e( 'This plugin is developed by RDSco (Masood Vahid). Updates come from github.com/masoodvahid.', 'rdsco-pro-discount' ); ?></p>
			</section>
		</div>
	</div>
</div>
