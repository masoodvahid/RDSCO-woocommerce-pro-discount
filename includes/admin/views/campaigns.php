<?php
/**
 * Campaign list page.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

$active    = 'campaigns';
$all       = RDSCO_PD_Campaigns::all();
$now       = time();
$filter    = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$search    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$counts    = array(
	'all'       => count( $all ),
	'active'    => 0,
	'scheduled' => 0,
	'expired'   => 0,
	'off'       => 0,
);
$rows = array();
foreach ( $all as $c ) {
	$c['_status'] = RDSCO_PD_Campaigns::status( $c, $now );
	$group        = in_array( $c['_status'], array( 'paused', 'draft' ), true ) ? 'off' : $c['_status'];
	++$counts[ $group ];
	if ( 'all' !== $filter && $group !== $filter ) {
		continue;
	}
	if ( '' !== $search && false === stripos( $c['title'], $search ) ) {
		continue;
	}
	$rows[] = $c;
}
$by_campaign = RDSCO_PD_Sales::sales_by_campaign( RDSCO_PD_Settings::report_statuses() );
$filters     = array(
	'all'       => __( 'All', 'rdsco-pro-discount' ),
	'active'    => __( 'Active', 'rdsco-pro-discount' ),
	'scheduled' => __( 'Scheduled', 'rdsco-pro-discount' ),
	'expired'   => __( 'Expired', 'rdsco-pro-discount' ),
	'off'       => __( 'Draft / Paused', 'rdsco-pro-discount' ),
);

require __DIR__ . '/header.php';
?>
	<section class="rdsco-pd-card">
		<div class="rdsco-pd-toolbar">
			<div class="rdsco-pd-pills">
				<?php foreach ( $filters as $key => $label ) : ?>
					<a class="rdsco-pd-pill<?php echo $key === $filter ? ' is-active' : ''; ?>" href="<?php echo esc_url( RDSCO_PD_Admin::url( 'campaigns', array( 'status' => $key ) ) ); ?>"><?php echo esc_html( $label ); ?> (<?php echo esc_html( number_format_i18n( $counts[ $key ] ) ); ?>)</a>
				<?php endforeach; ?>
			</div>
			<form method="get" class="rdsco-pd-search">
				<input type="hidden" name="page" value="rdsco-pd-campaigns" />
				<input type="hidden" name="status" value="<?php echo esc_attr( $filter ); ?>" />
				<label for="rdsco-pd-search"><?php esc_html_e( 'Search campaigns', 'rdsco-pro-discount' ); ?></label>
				<input id="rdsco-pd-search" type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name…', 'rdsco-pro-discount' ); ?>" />
			</form>
		</div>

		<div class="rdsco-pd-table-wrap">
			<table class="rdsco-pd-table">
				<thead>
					<tr>
						<th scope="col" style="width:7%"><?php esc_html_e( 'On / Off', 'rdsco-pro-discount' ); ?></th>
						<th scope="col" style="width:20%"><?php esc_html_e( 'Campaign', 'rdsco-pro-discount' ); ?></th>
						<th scope="col" style="width:11%"><?php esc_html_e( 'Status', 'rdsco-pro-discount' ); ?></th>
						<th scope="col" style="width:22%"><?php esc_html_e( 'What is discounted', 'rdsco-pro-discount' ); ?></th>
						<th scope="col" style="width:18%"><?php esc_html_e( 'Schedule', 'rdsco-pro-discount' ); ?></th>
						<th scope="col" style="width:8%"><?php esc_html_e( 'Badge', 'rdsco-pro-discount' ); ?></th>
						<th scope="col" style="width:14%"><?php esc_html_e( 'Actions', 'rdsco-pro-discount' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $rows ) : ?>
						<tr><td colspan="7" class="rdsco-pd-muted"><?php esc_html_e( 'No campaigns here yet.', 'rdsco-pro-discount' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $rows as $c ) : ?>
						<tr data-campaign-row="<?php echo (int) $c['id']; ?>"<?php echo 'expired' === $c['_status'] ? ' class="is-expired"' : ''; ?>>
							<td>
								<a class="rdsco-pd-switch" role="switch" aria-checked="<?php echo $c['enabled'] ? 'true' : 'false'; ?>" data-toggle-campaign="<?php echo (int) $c['id']; ?>" href="<?php echo esc_url( RDSCO_PD_Admin::action_url( $c['enabled'] ? 'pause' : 'resume', $c['id'] ) ); ?>">
									<span class="screen-reader-text">
										<?php
										/* translators: %s: campaign name. */
										echo esc_html( sprintf( __( 'Campaign “%s” on', 'rdsco-pro-discount' ), $c['title'] ) );
										?>
									</span>
								</a>
							</td>
							<th scope="row">
								<a class="rdsco-pd-strong" href="<?php echo esc_url( RDSCO_PD_Admin::url( 'edit', array( 'id' => $c['id'] ) ) ); ?>"><?php echo esc_html( $c['title'] ); ?></a>
								<div class="rdsco-pd-muted">
									<?php
									if ( 'expired' === $c['_status'] ) {
										/* translators: %s: time since the end, for example "3 days". */
										echo esc_html( sprintf( __( 'Ended %s ago', 'rdsco-pro-discount' ), human_time_diff( $c['end'], $now ) ) ) . ' · ';
										echo esc_html__( 'Sales:', 'rdsco-pro-discount' ) . ' ' . wp_kses_post( wc_price( $by_campaign[ $c['id'] ] ?? 0 ) );
									} elseif ( 'scheduled' === $c['_status'] ) {
										/* translators: %s: time until start, for example "3 days". */
										echo esc_html( sprintf( __( 'Starts in %s', 'rdsco-pro-discount' ), human_time_diff( $now, $c['start'] ) ) );
									} else {
										echo esc_html__( 'Sales:', 'rdsco-pro-discount' ) . ' ' . wp_kses_post( wc_price( $by_campaign[ $c['id'] ] ?? 0 ) );
									}
									?>
								</div>
							</th>
							<td><span data-status-chip class="rdsco-pd-chip rdsco-pd-chip--<?php echo esc_attr( $c['_status'] ); ?>"><?php echo esc_html( RDSCO_PD_Campaigns::status_label( $c['_status'] ) ); ?></span></td>
							<td>
								<?php foreach ( RDSCO_PD_Admin::summary_lines( $c ) as $line ) : ?>
									<div><?php echo esc_html( $line ); ?></div>
								<?php endforeach; ?>
							</td>
							<td>
								<div><?php esc_html_e( 'Start:', 'rdsco-pro-discount' ); ?> <?php echo esc_html( RDSCO_PD_Admin::date( $c['start'] ) ); ?></div>
								<div><?php esc_html_e( 'End:', 'rdsco-pro-discount' ); ?> <?php echo esc_html( $c['no_end'] ? __( 'No end date', 'rdsco-pro-discount' ) : RDSCO_PD_Admin::date( $c['end'] ) ); ?></div>
							</td>
							<td>
								<?php
								$badge = $c['badge_id'] ? wp_get_attachment_image_url( $c['badge_id'], 'thumbnail' ) : '';
								if ( $badge ) {
									echo '<img class="rdsco-pd-badge-thumb" src="' . esc_url( $badge ) . '" alt="' . esc_attr__( 'Campaign badge', 'rdsco-pro-discount' ) . '" />';
								} elseif ( RDSCO_PD_Settings::get( 'default_badge_id' ) ) {
									echo '<span class="rdsco-pd-muted">' . esc_html__( 'Default', 'rdsco-pro-discount' ) . '</span>';
								} else {
									echo '<span class="rdsco-pd-muted">' . esc_html__( 'None', 'rdsco-pro-discount' ) . '</span>';
								}
								?>
							</td>
							<td>
								<div class="rdsco-pd-row-actions">
									<a href="<?php echo esc_url( RDSCO_PD_Admin::url( 'edit', array( 'id' => $c['id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'rdsco-pro-discount' ); ?></a>
									<a href="<?php echo esc_url( RDSCO_PD_Admin::url( 'reports', array( 'campaign' => $c['id'] ) ) ); ?>"><?php esc_html_e( 'Report', 'rdsco-pro-discount' ); ?></a>
									<a href="<?php echo esc_url( RDSCO_PD_Admin::action_url( 'duplicate', $c['id'] ) ); ?>"><?php esc_html_e( 'Duplicate', 'rdsco-pro-discount' ); ?></a>
									<a class="rdsco-pd-danger rdsco-pd-confirm-delete" href="<?php echo esc_url( RDSCO_PD_Admin::action_url( 'delete', $c['id'] ) ); ?>"><?php esc_html_e( 'Delete', 'rdsco-pro-discount' ); ?></a>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<p class="rdsco-pd-muted">
			<?php
			echo esc_html(
				'newest' === RDSCO_PD_Settings::get( 'conflict' )
					? __( 'If a product is in two running campaigns, the newest campaign applies (change this in Settings).', 'rdsco-pro-discount' )
					: __( 'If a product is in two running campaigns, the larger discount applies (change this in Settings).', 'rdsco-pro-discount' )
			);
			?>
		</p>
	</section>
</div>
