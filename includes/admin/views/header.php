<?php
/**
 * Shared page header: brand, tabs and notices.
 *
 * @package RDSCO_Pro_Discount
 * @var string $active Active tab: dashboard|campaigns|edit|reports|settings.
 */

defined( 'ABSPATH' ) || exit;

$rdsco_tabs = array(
	'dashboard' => array( __( 'Dashboard', 'rdsco-pro-discount' ), RDSCO_PD_Admin::url() ),
	'campaigns' => array( __( 'Campaigns', 'rdsco-pro-discount' ), RDSCO_PD_Admin::url( 'campaigns' ) ),
	'edit'      => array( __( 'Add new', 'rdsco-pro-discount' ), RDSCO_PD_Admin::url( 'edit' ) ),
	'reports'   => array( __( 'Reports', 'rdsco-pro-discount' ), RDSCO_PD_Admin::url( 'reports' ) ),
	'settings'  => array( __( 'Settings', 'rdsco-pro-discount' ), RDSCO_PD_Admin::url( 'settings' ) ),
);

$rdsco_messages = array(
	'saved'       => array( 'success', __( 'Saved.', 'rdsco-pro-discount' ) ),
	'paused'      => array( 'success', __( 'Campaign paused.', 'rdsco-pro-discount' ) ),
	'resumed'     => array( 'success', __( 'Campaign turned back on.', 'rdsco-pro-discount' ) ),
	'deleted'     => array( 'success', __( 'Campaign deleted.', 'rdsco-pro-discount' ) ),
	'duplicated'  => array( 'success', __( 'Copy created as a draft. Check it and save to publish.', 'rdsco-pro-discount' ) ),
	'err_dates'   => array( 'error', __( 'Saved as draft: the end date must be after the start date (or tick “No end date”).', 'rdsco-pro-discount' ) ),
	'err_rules'   => array( 'error', __( 'Saved as draft: add at least one category rule with an amount.', 'rdsco-pro-discount' ) ),
	'err_amount'  => array( 'error', __( 'Saved as draft: enter a discount amount.', 'rdsco-pro-discount' ) ),
	'err_tiers'   => array( 'error', __( 'Saved as draft: add at least one tier with a “From” value and an amount.', 'rdsco-pro-discount' ) ),
	'err_cats'    => array( 'error', __( 'Saved as draft: choose the categories in this campaign.', 'rdsco-pro-discount' ) ),
);
$rdsco_msg = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<div class="rdsco-pd-wrap">
	<header class="rdsco-pd-header">
		<div class="rdsco-pd-header__top">
			<div class="rdsco-pd-brand">
				<img src="<?php echo esc_url( RDSCO_PD_URL . 'assets/images/icon.webp' ); ?>" alt="" width="48" height="48" />
				<div>
					<div class="rdsco-pd-brand__name"><?php esc_html_e( 'Woocommerce Pro Discount', 'rdsco-pro-discount' ); ?></div>
					<div class="rdsco-pd-brand__by">v<?php echo esc_html( RDSCO_PD_VERSION ); ?> · <?php esc_html_e( 'by Rahkar Digital Sharif (Masood Vahid)', 'rdsco-pro-discount' ); ?></div>
				</div>
			</div>
			<?php if ( 'edit' !== $active ) : ?>
				<a class="rdsco-pd-btn rdsco-pd-btn--primary" href="<?php echo esc_url( RDSCO_PD_Admin::url( 'edit' ) ); ?>">+ <?php esc_html_e( 'New campaign', 'rdsco-pro-discount' ); ?></a>
			<?php endif; ?>
		</div>
		<nav class="rdsco-pd-tabs" aria-label="<?php esc_attr_e( 'Pro Discount sections', 'rdsco-pro-discount' ); ?>">
			<?php foreach ( $rdsco_tabs as $rdsco_key => $rdsco_tab ) : ?>
				<a class="rdsco-pd-tab<?php echo $rdsco_key === $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $rdsco_tab[1] ); ?>"<?php echo $rdsco_key === $active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $rdsco_tab[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
	</header>
	<hr class="wp-header-end" />
	<?php if ( isset( $rdsco_messages[ $rdsco_msg ] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $rdsco_messages[ $rdsco_msg ][0] ); ?> inline rdsco-pd-notice"><p><?php echo esc_html( $rdsco_messages[ $rdsco_msg ][1] ); ?></p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['rdsco_pd_checked'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-info inline rdsco-pd-notice"><p><?php esc_html_e( 'Checked GitHub for updates just now.', 'rdsco-pro-discount' ); ?></p></div>
	<?php endif; ?>
