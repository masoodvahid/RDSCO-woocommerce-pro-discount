<?php
/**
 * Settings page.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

$active    = 'settings';
$s         = RDSCO_PD_Settings::all();
$update    = RDSCO_PD_Updater::instance()->status();
$badge_url = $s['default_badge_id'] ? wp_get_attachment_image_url( $s['default_badge_id'], 'medium' ) : '';

require __DIR__ . '/header.php';
?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rdsco-pd-form" id="rdsco-pd-settings-form">
		<input type="hidden" name="action" value="rdsco_pd_save_settings" />
		<?php wp_nonce_field( 'rdsco_pd_save_settings' ); ?>

		<div class="rdsco-pd-columns rdsco-pd-columns--even">
			<div class="rdsco-pd-columns__half">
				<section class="rdsco-pd-card">
					<h2><?php esc_html_e( 'Show discount amount on…', 'rdsco-pro-discount' ); ?></h2>
					<p class="rdsco-pd-muted"><?php esc_html_e( 'All are on by default. The discount itself always applies; these only control where the crossed-out price and the “Save” label are shown.', 'rdsco-pro-discount' ); ?></p>
					<label class="rdsco-pd-check"><input type="checkbox" name="settings[show_product]" value="1" <?php checked( $s['show_product'] ); ?> /> <?php esc_html_e( 'Product page', 'rdsco-pro-discount' ); ?></label>
					<label class="rdsco-pd-check"><input type="checkbox" name="settings[show_category]" value="1" <?php checked( $s['show_category'] ); ?> /> <?php esc_html_e( 'Category / shop pages', 'rdsco-pro-discount' ); ?></label>
					<label class="rdsco-pd-check"><input type="checkbox" name="settings[show_cart]" value="1" <?php checked( $s['show_cart'] ); ?> /> <?php esc_html_e( 'Cart', 'rdsco-pro-discount' ); ?></label>
					<label class="rdsco-pd-check"><input type="checkbox" name="settings[show_checkout]" value="1" <?php checked( $s['show_checkout'] ); ?> /> <?php esc_html_e( 'Checkout & final invoice (order emails)', 'rdsco-pro-discount' ); ?></label>
					<label class="rdsco-pd-field"><?php esc_html_e( 'Label format', 'rdsco-pro-discount' ); ?>
						<select name="settings[label_format]">
							<option value="save" <?php selected( $s['label_format'], 'save' ); ?>><?php esc_html_e( 'Save 20% / Save $5.00', 'rdsco-pro-discount' ); ?></option>
							<option value="minus" <?php selected( $s['label_format'], 'minus' ); ?>><?php esc_html_e( '-20% / -$5.00', 'rdsco-pro-discount' ); ?></option>
							<option value="yousave" <?php selected( $s['label_format'], 'yousave' ); ?>><?php esc_html_e( 'You save $20.00', 'rdsco-pro-discount' ); ?></option>
						</select>
					</label>
					<label class="rdsco-pd-field"><?php esc_html_e( 'When a product is in two running campaigns', 'rdsco-pro-discount' ); ?>
						<select name="settings[conflict]">
							<option value="larger" <?php selected( $s['conflict'], 'larger' ); ?>><?php esc_html_e( 'Apply the larger discount', 'rdsco-pro-discount' ); ?></option>
							<option value="newest" <?php selected( $s['conflict'], 'newest' ); ?>><?php esc_html_e( 'Apply the newest campaign', 'rdsco-pro-discount' ); ?></option>
						</select>
					</label>
					<label class="rdsco-pd-field"><?php esc_html_e( 'Orders counted as sales in reports', 'rdsco-pro-discount' ); ?>
						<select name="settings[report_statuses]">
							<option value="paid" <?php selected( $s['report_statuses'], 'paid' ); ?>><?php esc_html_e( 'Completed + Processing', 'rdsco-pro-discount' ); ?></option>
							<option value="completed" <?php selected( $s['report_statuses'], 'completed' ); ?>><?php esc_html_e( 'Completed only', 'rdsco-pro-discount' ); ?></option>
						</select>
					</label>
				</section>

				<section class="rdsco-pd-card">
					<h2><?php esc_html_e( 'Default badge', 'rdsco-pro-discount' ); ?></h2>
					<div class="rdsco-pd-badge-field">
						<div class="rdsco-pd-media" data-media="default-badge" data-media-type="image/png">
							<input type="hidden" name="settings[default_badge_id]" value="<?php echo esc_attr( $s['default_badge_id'] ); ?>" data-media-id />
							<button type="button" class="rdsco-pd-media__drop" data-media-choose>
								<img src="<?php echo esc_url( $badge_url ); ?>" alt="" data-media-preview <?php echo $badge_url ? '' : 'hidden'; ?> />
								<span data-media-empty <?php echo $badge_url ? 'hidden' : ''; ?>><?php esc_html_e( 'Upload PNG (Media Library)', 'rdsco-pro-discount' ); ?></span>
							</button>
							<button type="button" class="button-link rdsco-pd-danger" data-media-remove <?php echo $badge_url ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove badge', 'rdsco-pro-discount' ); ?></button>
						</div>
						<div class="rdsco-pd-badge-field__side">
							<label class="rdsco-pd-field"><?php esc_html_e( 'Badge size (px)', 'rdsco-pro-discount' ); ?>
								<input type="number" min="16" max="400" name="settings[badge_size]" value="<?php echo esc_attr( $s['badge_size'] ); ?>" />
							</label>
							<label class="rdsco-pd-field"><?php esc_html_e( 'Default position', 'rdsco-pro-discount' ); ?>
								<select name="settings[badge_position]">
									<?php foreach ( RDSCO_PD_Settings::positions() as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['badge_position'], $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						</div>
					</div>
					<label class="rdsco-pd-check"><input type="checkbox" name="settings[hide_sale_flash]" value="1" <?php checked( $s['hide_sale_flash'] ); ?> /> <?php esc_html_e( 'Hide WooCommerce’s “Sale!” label when a badge is shown', 'rdsco-pro-discount' ); ?></label>
					<p class="rdsco-pd-muted"><?php esc_html_e( 'Used when a campaign has no badge of its own. Leave empty to show no badge.', 'rdsco-pro-discount' ); ?></p>
				</section>
			</div>

			<div class="rdsco-pd-columns__half">
				<section class="rdsco-pd-card">
					<h2><?php esc_html_e( 'Updates from GitHub', 'rdsco-pro-discount' ); ?></h2>
					<dl class="rdsco-pd-facts">
						<dt><?php esc_html_e( 'Installed version', 'rdsco-pro-discount' ); ?></dt><dd><?php echo esc_html( $update['installed'] ); ?></dd>
						<dt><?php esc_html_e( 'Latest release', 'rdsco-pro-discount' ); ?></dt><dd><?php echo esc_html( $update['latest'] ? $update['latest'] : '—' ); ?></dd>
						<dt><?php esc_html_e( 'Last checked', 'rdsco-pro-discount' ); ?></dt><dd><?php echo esc_html( $update['checked'] ? RDSCO_PD_Admin::date( $update['checked'] ) : __( 'never', 'rdsco-pro-discount' ) ); ?></dd>
						<dt><?php esc_html_e( 'Repository', 'rdsco-pro-discount' ); ?></dt><dd><a href="<?php echo esc_url( 'https://github.com/' . RDSCO_PD_GITHUB_REPO ); ?>" target="_blank" rel="noopener">github.com/<?php echo esc_html( RDSCO_PD_GITHUB_REPO ); ?></a></dd>
					</dl>
					<?php if ( $update['error'] ) : ?>
						<p class="rdsco-pd-error"><?php echo esc_html( $update['error'] ); ?></p>
					<?php endif; ?>
					<div class="rdsco-pd-actions">
						<?php if ( current_user_can( 'update_plugins' ) ) : ?>
							<a class="rdsco-pd-btn" href="<?php echo esc_url( RDSCO_PD_Updater::check_url( 'settings' ) ); ?>"><?php esc_html_e( 'Check for updates now', 'rdsco-pro-discount' ); ?></a>
						<?php endif; ?>
						<?php if ( $update['has_update'] && current_user_can( 'update_plugins' ) ) : ?>
							<a class="rdsco-pd-btn rdsco-pd-btn--primary" href="<?php echo esc_url( $update['update_url'] ); ?>">
								<?php
								/* translators: %s: version number. */
								echo esc_html( sprintf( __( 'Update to %s', 'rdsco-pro-discount' ), $update['latest'] ) );
								?>
							</a>
						<?php endif; ?>
					</div>
					<p class="rdsco-pd-muted"><?php esc_html_e( '“Check now” always asks GitHub directly and skips every cache, so a new release shows at once.', 'rdsco-pro-discount' ); ?></p>
					<label class="rdsco-pd-field"><?php esc_html_e( 'Automatic check every', 'rdsco-pro-discount' ); ?>
						<select name="settings[update_interval]">
							<?php foreach ( array( 1, 6, 12, 24 ) as $hours ) : ?>
								<option value="<?php echo esc_attr( $hours ); ?>" <?php selected( (int) $s['update_interval'], $hours ); ?>>
									<?php
									/* translators: %d: number of hours. */
									echo esc_html( sprintf( _n( '%d hour', '%d hours', $hours, 'rdsco-pro-discount' ), $hours ) );
									?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="rdsco-pd-field"><?php esc_html_e( 'GitHub token (optional, for a private repository or rate limits)', 'rdsco-pro-discount' ); ?>
						<input type="password" name="settings[github_token]" value="" autocomplete="off" placeholder="<?php echo esc_attr( $s['github_token'] ? __( 'Saved — leave empty to keep it', 'rdsco-pro-discount' ) : __( 'Not set', 'rdsco-pro-discount' ) ); ?>" />
					</label>
					<?php if ( $s['github_token'] ) : ?>
						<label class="rdsco-pd-check"><input type="checkbox" name="settings[github_token_clear]" value="1" /> <?php esc_html_e( 'Remove the saved token', 'rdsco-pro-discount' ); ?></label>
					<?php endif; ?>
					<label class="rdsco-pd-check"><input type="checkbox" name="settings[auto_update]" value="1" <?php checked( $s['auto_update'] ); ?> /> <?php esc_html_e( 'Install updates automatically', 'rdsco-pro-discount' ); ?></label>
					<?php if ( $update['body'] ) : ?>
						<details class="rdsco-pd-details">
							<summary><?php esc_html_e( 'Changelog of latest release', 'rdsco-pro-discount' ); ?></summary>
							<pre><?php echo esc_html( $update['body'] ); ?></pre>
							<a href="<?php echo esc_url( $update['release_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open on GitHub', 'rdsco-pro-discount' ); ?></a>
						</details>
					<?php endif; ?>
				</section>

				<section class="rdsco-pd-card">
					<h2><?php esc_html_e( 'About', 'rdsco-pro-discount' ); ?></h2>
					<p>
						RDSCO WooCommerce Pro Discount<br />
						<?php esc_html_e( 'A product of Rahkar Digital Sharif', 'rdsco-pro-discount' ); ?><br />
						<?php esc_html_e( 'Author: Masood Vahid', 'rdsco-pro-discount' ); ?>
					</p>
				</section>
			</div>
		</div>

		<section class="rdsco-pd-card" id="rdsco-pd-promotions">
			<h2><?php esc_html_e( 'Campaign promotions', 'rdsco-pro-discount' ); ?></h2>
			<p class="rdsco-pd-muted"><?php esc_html_e( 'Turn on one, two or all three. Sizes are set here and are the same for every campaign; the content (text, images, links) is set inside each campaign. When several running campaigns have content for the same kind, the newest campaign is shown.', 'rdsco-pro-discount' ); ?></p>
			<div class="rdsco-pd-promo-kinds">
				<div class="rdsco-pd-promo-kind">
					<label class="rdsco-pd-check rdsco-pd-check--title"><input type="checkbox" name="settings[promo_topbar]" value="1" data-toggle="promo_topbar" <?php checked( $s['promo_topbar'] ); ?> /> <?php esc_html_e( 'Top bar', 'rdsco-pro-discount' ); ?></label>
					<p class="rdsco-pd-muted"><?php esc_html_e( 'A full-width bar above the site header with rotating text and an optional countdown.', 'rdsco-pro-discount' ); ?></p>
					<div data-show="promo_topbar:1">
						<p class="rdsco-pd-label-sm"><?php esc_html_e( 'Height (px)', 'rdsco-pro-discount' ); ?></p>
						<div class="rdsco-pd-grid-3">
							<?php foreach ( array( 'desktop' => __( 'Desktop', 'rdsco-pro-discount' ), 'tablet' => __( 'Tablet', 'rdsco-pro-discount' ), 'mobile' => __( 'Mobile', 'rdsco-pro-discount' ) ) as $dev => $dev_label ) : ?>
								<label class="rdsco-pd-field"><?php echo esc_html( $dev_label ); ?>
									<input type="number" min="24" max="300" name="settings[tb_h_<?php echo esc_attr( $dev ); ?>]" value="<?php echo esc_attr( $s[ 'tb_h_' . $dev ] ); ?>" />
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>

				<div class="rdsco-pd-promo-kind">
					<label class="rdsco-pd-check rdsco-pd-check--title"><input type="checkbox" name="settings[promo_popup]" value="1" data-toggle="promo_popup" <?php checked( $s['promo_popup'] ); ?> /> <?php esc_html_e( 'Popup', 'rdsco-pro-discount' ); ?></label>
					<p class="rdsco-pd-muted"><?php esc_html_e( 'A clickable image in a window over the page. Not shown on the checkout page.', 'rdsco-pro-discount' ); ?></p>
					<div data-show="promo_popup:1">
						<table class="rdsco-pd-size-table">
							<thead><tr><th scope="col"></th><th scope="col"><?php esc_html_e( 'Width (px)', 'rdsco-pro-discount' ); ?></th><th scope="col"><?php esc_html_e( 'Height (px)', 'rdsco-pro-discount' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( array( 'desktop' => __( 'Desktop', 'rdsco-pro-discount' ), 'tablet' => __( 'Tablet', 'rdsco-pro-discount' ), 'mobile' => __( 'Mobile', 'rdsco-pro-discount' ) ) as $dev => $dev_label ) : ?>
									<tr>
										<th scope="row"><?php echo esc_html( $dev_label ); ?></th>
										<td><input type="number" min="100" max="2000" name="settings[pp_w_<?php echo esc_attr( $dev ); ?>]" value="<?php echo esc_attr( $s[ 'pp_w_' . $dev ] ); ?>" aria-label="<?php echo esc_attr( $dev_label . ' ' . __( 'width', 'rdsco-pro-discount' ) ); ?>" /></td>
										<td><input type="number" min="100" max="2000" name="settings[pp_h_<?php echo esc_attr( $dev ); ?>]" value="<?php echo esc_attr( $s[ 'pp_h_' . $dev ] ); ?>" aria-label="<?php echo esc_attr( $dev_label . ' ' . __( 'height', 'rdsco-pro-discount' ) ); ?>" /></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						<p class="rdsco-pd-muted"><?php esc_html_e( 'On small screens the popup never gets wider or taller than the screen.', 'rdsco-pro-discount' ); ?></p>
					</div>
				</div>

				<div class="rdsco-pd-promo-kind">
					<label class="rdsco-pd-check rdsco-pd-check--title"><input type="checkbox" name="settings[promo_floating]" value="1" data-toggle="promo_floating" <?php checked( $s['promo_floating'] ); ?> /> <?php esc_html_e( 'Floating icon', 'rdsco-pro-discount' ); ?></label>
					<p class="rdsco-pd-muted"><?php esc_html_e( 'A small image that stays at the bottom of the screen while scrolling.', 'rdsco-pro-discount' ); ?></p>
					<div data-show="promo_floating:1">
						<div class="rdsco-pd-grid-2">
							<label class="rdsco-pd-field"><?php esc_html_e( 'Max width (px)', 'rdsco-pro-discount' ); ?>
								<input type="number" min="24" max="600" name="settings[fi_max_w]" value="<?php echo esc_attr( $s['fi_max_w'] ); ?>" />
							</label>
							<label class="rdsco-pd-field"><?php esc_html_e( 'Max height (px)', 'rdsco-pro-discount' ); ?>
								<input type="number" min="24" max="600" name="settings[fi_max_h]" value="<?php echo esc_attr( $s['fi_max_h'] ); ?>" />
							</label>
						</div>
						<label class="rdsco-pd-field"><?php esc_html_e( 'Position', 'rdsco-pro-discount' ); ?>
							<select name="settings[fi_position]">
								<?php foreach ( RDSCO_PD_Promos::float_positions() as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['fi_position'], $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</div>
				</div>
			</div>
		</section>

		<p><button type="submit" class="rdsco-pd-btn rdsco-pd-btn--primary"><?php esc_html_e( 'Save settings', 'rdsco-pro-discount' ); ?></button></p>
	</form>
</div>
