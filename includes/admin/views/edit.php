<?php
/**
 * Add / edit campaign page.
 *
 * @package RDSCO_Pro_Discount
 * @var array $campaign Campaign data.
 */

defined( 'ABSPATH' ) || exit;

$active = 'edit';
$c      = $campaign;
$is_new = ! $c['id'];
if ( $is_new ) {
	$c['start'] = time();
	$c['end']   = time() + WEEK_IN_SECONDS;
}
$status    = $is_new ? '' : RDSCO_PD_Campaigns::status( $c );
$rules     = $c['rules'] ? $c['rules'] : array(
	array(
		'cats'   => array(),
		'type'   => 'percent',
		'amount' => '',
	),
);
$tiers     = $c['tiers'] ? $c['tiers'] : array(
	array(
		'from'   => 1,
		'type'   => 'percent',
		'amount' => '',
	),
	array(
		'from'   => 2,
		'type'   => 'percent',
		'amount' => '',
	),
);
$badge_url = $c['badge_id'] ? wp_get_attachment_image_url( $c['badge_id'], 'medium' ) : '';
$currency  = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );

/**
 * Prints a percent/fixed select.
 *
 * @param string $name     Field name.
 * @param string $selected Selected value.
 * @param string $label    Accessible label.
 */
$type_select = static function ( $name, $selected, $label ) use ( $currency ) {
	printf(
		'<select name="%1$s" aria-label="%2$s" class="rdsco-pd-type"><option value="percent"%3$s>%4$s</option><option value="fixed"%5$s>%6$s</option></select>',
		esc_attr( $name ),
		esc_attr( $label ),
		selected( $selected, 'percent', false ),
		esc_html__( 'Percentage (%)', 'rdsco-pro-discount' ),
		selected( $selected, 'fixed', false ),
		/* translators: %s: currency symbol. */
		esc_html( sprintf( __( 'Fixed amount (%s)', 'rdsco-pro-discount' ), $currency ) )
	);
};

require __DIR__ . '/header.php';
?>
	<h1 class="rdsco-pd-title"><?php echo esc_html( $is_new ? __( 'Add new campaign', 'rdsco-pro-discount' ) : __( 'Edit campaign', 'rdsco-pro-discount' ) ); ?></h1>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rdsco-pd-form" id="rdsco-pd-campaign-form">
		<input type="hidden" name="action" value="rdsco_pd_save_campaign" />
		<input type="hidden" name="campaign[id]" value="<?php echo esc_attr( $c['id'] ); ?>" />
		<?php wp_nonce_field( 'rdsco_pd_save_campaign' ); ?>

		<div class="rdsco-pd-columns">
			<div class="rdsco-pd-columns__main">

				<section class="rdsco-pd-card">
					<h2>1 · <?php esc_html_e( 'Basics', 'rdsco-pro-discount' ); ?></h2>
					<label class="rdsco-pd-field"><?php esc_html_e( 'Campaign name', 'rdsco-pro-discount' ); ?>
						<input type="text" name="campaign[title]" value="<?php echo esc_attr( $c['title'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Winter Sale', 'rdsco-pro-discount' ); ?>" required />
					</label>
					<label class="rdsco-pd-field"><?php esc_html_e( 'Internal note (optional)', 'rdsco-pro-discount' ); ?>
						<textarea name="campaign[note]" rows="3" placeholder="<?php esc_attr_e( 'Only visible to admins', 'rdsco-pro-discount' ); ?>"><?php echo esc_textarea( $c['note'] ); ?></textarea>
					</label>
				</section>

				<section class="rdsco-pd-card">
					<h2>2 · <?php esc_html_e( 'Schedule', 'rdsco-pro-discount' ); ?></h2>
					<div class="rdsco-pd-grid-2">
						<label class="rdsco-pd-field"><?php esc_html_e( 'Start date & time', 'rdsco-pro-discount' ); ?>
							<input type="datetime-local" name="campaign[start]" value="<?php echo esc_attr( RDSCO_PD_Admin::input_date( $c['start'] ) ); ?>" />
						</label>
						<label class="rdsco-pd-field" data-show="no_end:0"><?php esc_html_e( 'End date & time', 'rdsco-pro-discount' ); ?>
							<input type="datetime-local" name="campaign[end]" value="<?php echo esc_attr( RDSCO_PD_Admin::input_date( $c['end'] ) ); ?>" />
						</label>
					</div>
					<label class="rdsco-pd-check"><input type="checkbox" name="campaign[no_end]" value="1" data-toggle="no_end" <?php checked( $c['no_end'] ); ?> /> <?php esc_html_e( 'No end date (runs until paused)', 'rdsco-pro-discount' ); ?></label>
					<p class="rdsco-pd-muted">
						<?php
						/* translators: %s: timezone name. */
						echo esc_html( sprintf( __( 'Times use the site timezone from Settings → General (%s).', 'rdsco-pro-discount' ), wp_timezone_string() ) );
						?>
					</p>
				</section>

				<section class="rdsco-pd-card">
					<h2>3 · <?php esc_html_e( 'Which products get the discount', 'rdsco-pro-discount' ); ?></h2>
					<p class="rdsco-pd-muted"><?php esc_html_e( 'Pick the method and the scope, then set the amounts.', 'rdsco-pro-discount' ); ?></p>

					<fieldset class="rdsco-pd-choices">
						<legend><?php esc_html_e( 'Discount method', 'rdsco-pro-discount' ); ?></legend>
						<label class="rdsco-pd-choice"><input type="radio" name="campaign[method]" value="simple" data-toggle="method" <?php checked( $c['method'], 'simple' ); ?> />
							<span><strong><?php esc_html_e( 'Simple discount', 'rdsco-pro-discount' ); ?></strong><small><?php esc_html_e( 'Fixed % or amount off each product, always', 'rdsco-pro-discount' ); ?></small></span></label>
						<label class="rdsco-pd-choice"><input type="radio" name="campaign[method]" value="tiered" data-toggle="method" <?php checked( $c['method'], 'tiered' ); ?> />
							<span><strong><?php esc_html_e( 'Tiered discount', 'rdsco-pro-discount' ); ?></strong><small><?php esc_html_e( 'Bigger discount for more items or a bigger cart', 'rdsco-pro-discount' ); ?></small></span></label>
					</fieldset>

					<fieldset class="rdsco-pd-choices rdsco-pd-choices--3">
						<legend><?php esc_html_e( 'Apply to', 'rdsco-pro-discount' ); ?></legend>
						<label class="rdsco-pd-choice"><input type="radio" name="campaign[scope]" value="all" data-toggle="scope" <?php checked( $c['scope'], 'all' ); ?> />
							<span><strong><?php esc_html_e( 'All products', 'rdsco-pro-discount' ); ?></strong><small><?php esc_html_e( 'One amount for the whole store', 'rdsco-pro-discount' ); ?></small></span></label>
						<label class="rdsco-pd-choice"><input type="radio" name="campaign[scope]" value="only" data-toggle="scope" <?php checked( $c['scope'], 'only' ); ?> />
							<span><strong><?php esc_html_e( 'Only selected categories', 'rdsco-pro-discount' ); ?></strong><small><?php esc_html_e( 'A different amount per category', 'rdsco-pro-discount' ); ?></small></span></label>
						<label class="rdsco-pd-choice"><input type="radio" name="campaign[scope]" value="except" data-toggle="scope" <?php checked( $c['scope'], 'except' ); ?> />
							<span><strong><?php esc_html_e( 'All categories except selected', 'rdsco-pro-discount' ); ?></strong><small><?php esc_html_e( 'One amount, with exclusions', 'rdsco-pro-discount' ); ?></small></span></label>
					</fieldset>

					<div class="rdsco-pd-sub" data-show="scope:except">
						<label class="rdsco-pd-field"><?php esc_html_e( 'Excluded categories (no discount)', 'rdsco-pro-discount' ); ?>
							<select name="campaign[excluded_cats][]" class="rdsco-pd-cats" multiple data-placeholder="<?php esc_attr_e( 'Search categories…', 'rdsco-pro-discount' ); ?>"><?php echo RDSCO_PD_Admin::category_options( $c['excluded_cats'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in category_options(). ?></select>
						</label>
						<p class="rdsco-pd-muted"><?php esc_html_e( 'Every product counts unless it belongs to an excluded category.', 'rdsco-pro-discount' ); ?></p>
					</div>

					<div class="rdsco-pd-sub" data-show="method:simple scope:all,except">
						<div class="rdsco-pd-grid-2">
							<label class="rdsco-pd-field"><?php esc_html_e( 'Type', 'rdsco-pro-discount' ); ?>
								<?php $type_select( 'campaign[simple_type]', $c['simple_type'], __( 'Discount type', 'rdsco-pro-discount' ) ); ?>
							</label>
							<label class="rdsco-pd-field"><?php esc_html_e( 'Amount', 'rdsco-pro-discount' ); ?>
								<input type="number" step="any" min="0" name="campaign[simple_amount]" value="<?php echo esc_attr( $c['simple_amount'] ? $c['simple_amount'] : '' ); ?>" class="rdsco-pd-amount" />
							</label>
						</div>
					</div>

					<div class="rdsco-pd-sub" data-show="method:tiered scope:only">
						<label class="rdsco-pd-field"><?php esc_html_e( 'Categories in this campaign', 'rdsco-pro-discount' ); ?>
							<select name="campaign[tier_cats][]" class="rdsco-pd-cats" multiple data-placeholder="<?php esc_attr_e( 'Search categories…', 'rdsco-pro-discount' ); ?>"><?php echo RDSCO_PD_Admin::category_options( $c['tier_cats'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in category_options(). ?></select>
						</label>
						<p class="rdsco-pd-muted"><?php esc_html_e( 'Only products from these categories count toward a tier, and only they get the discount.', 'rdsco-pro-discount' ); ?></p>
					</div>

					<div class="rdsco-pd-sub" data-show="method:simple scope:only">
						<p class="rdsco-pd-muted"><?php esc_html_e( 'Each row = one or more categories with its own type and amount.', 'rdsco-pro-discount' ); ?></p>
						<div class="rdsco-pd-rules" data-repeater="rules">
							<div class="rdsco-pd-rules__head" aria-hidden="true">
								<span><?php esc_html_e( 'Categories', 'rdsco-pro-discount' ); ?></span><span><?php esc_html_e( 'Type', 'rdsco-pro-discount' ); ?></span><span><?php esc_html_e( 'Amount', 'rdsco-pro-discount' ); ?></span><span></span>
							</div>
							<?php foreach ( $rules as $i => $rule ) : ?>
								<div class="rdsco-pd-rule" data-row>
									<select name="campaign[rules][<?php echo (int) $i; ?>][cats][]" class="rdsco-pd-cats" multiple aria-label="<?php esc_attr_e( 'Categories', 'rdsco-pro-discount' ); ?>" data-placeholder="<?php esc_attr_e( 'Search categories…', 'rdsco-pro-discount' ); ?>"><?php echo RDSCO_PD_Admin::category_options( $rule['cats'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in category_options(). ?></select>
									<?php $type_select( 'campaign[rules][' . (int) $i . '][type]', $rule['type'], __( 'Discount type', 'rdsco-pro-discount' ) ); ?>
									<input type="number" step="any" min="0" name="campaign[rules][<?php echo (int) $i; ?>][amount]" value="<?php echo esc_attr( $rule['amount'] ); ?>" class="rdsco-pd-amount" aria-label="<?php esc_attr_e( 'Amount', 'rdsco-pro-discount' ); ?>" />
									<button type="button" class="rdsco-pd-btn rdsco-pd-btn--icon" data-remove aria-label="<?php esc_attr_e( 'Remove row', 'rdsco-pro-discount' ); ?>">✕</button>
								</div>
							<?php endforeach; ?>
						</div>
						<template id="rdsco-pd-rule-tpl">
							<div class="rdsco-pd-rule" data-row>
								<select name="campaign[rules][__i__][cats][]" class="rdsco-pd-cats" multiple aria-label="<?php esc_attr_e( 'Categories', 'rdsco-pro-discount' ); ?>" data-placeholder="<?php esc_attr_e( 'Search categories…', 'rdsco-pro-discount' ); ?>"><?php echo RDSCO_PD_Admin::category_options( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in category_options(). ?></select>
								<?php $type_select( 'campaign[rules][__i__][type]', 'percent', __( 'Discount type', 'rdsco-pro-discount' ) ); ?>
								<input type="number" step="any" min="0" name="campaign[rules][__i__][amount]" value="" class="rdsco-pd-amount" aria-label="<?php esc_attr_e( 'Amount', 'rdsco-pro-discount' ); ?>" />
								<button type="button" class="rdsco-pd-btn rdsco-pd-btn--icon" data-remove aria-label="<?php esc_attr_e( 'Remove row', 'rdsco-pro-discount' ); ?>">✕</button>
							</div>
						</template>
						<button type="button" class="rdsco-pd-btn" data-add="rules" data-template="rdsco-pd-rule-tpl">+ <?php esc_html_e( 'Add category rule', 'rdsco-pro-discount' ); ?></button>
					</div>

					<div class="rdsco-pd-tiers-box" data-show="method:tiered">
						<h3><?php esc_html_e( 'Tiers', 'rdsco-pro-discount' ); ?></h3>
						<fieldset class="rdsco-pd-choices">
							<legend><?php esc_html_e( 'Tier is reached by', 'rdsco-pro-discount' ); ?></legend>
							<label class="rdsco-pd-choice rdsco-pd-choice--inline"><input type="radio" name="campaign[tier_basis]" value="qty" data-toggle="tier_basis" <?php checked( $c['tier_basis'], 'qty' ); ?> /> <strong><?php esc_html_e( 'Number of items in cart', 'rdsco-pro-discount' ); ?></strong></label>
							<label class="rdsco-pd-choice rdsco-pd-choice--inline"><input type="radio" name="campaign[tier_basis]" value="amount" data-toggle="tier_basis" <?php checked( $c['tier_basis'], 'amount' ); ?> /> <strong>
								<?php
								/* translators: %s: currency symbol. */
								echo esc_html( sprintf( __( 'Cart amount (%s)', 'rdsco-pro-discount' ), $currency ) );
								?>
							</strong></label>
						</fieldset>
						<label class="rdsco-pd-field" data-show="tier_basis:qty"><?php esc_html_e( 'How items are counted', 'rdsco-pro-discount' ); ?>
							<select name="campaign[tier_count]">
								<option value="quantity" <?php selected( $c['tier_count'], 'quantity' ); ?>><?php esc_html_e( 'Total quantity (2 × same product = 2 items)', 'rdsco-pro-discount' ); ?></option>
								<option value="distinct" <?php selected( $c['tier_count'], 'distinct' ); ?>><?php esc_html_e( 'Different products only', 'rdsco-pro-discount' ); ?></option>
							</select>
						</label>

						<div class="rdsco-pd-table-wrap">
							<table class="rdsco-pd-table rdsco-pd-table--form">
								<thead>
									<tr>
										<th scope="col" style="width:34%">
											<span data-show="tier_basis:qty"><?php esc_html_e( 'From (items)', 'rdsco-pro-discount' ); ?></span>
											<span data-show="tier_basis:amount">
												<?php
												/* translators: %s: currency symbol. */
												echo esc_html( sprintf( __( 'From (cart %s)', 'rdsco-pro-discount' ), $currency ) );
												?>
											</span>
										</th>
										<th scope="col" style="width:32%"><?php esc_html_e( 'Discount type', 'rdsco-pro-discount' ); ?></th>
										<th scope="col" style="width:22%"><?php esc_html_e( 'Amount', 'rdsco-pro-discount' ); ?></th>
										<th scope="col" style="width:12%"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'rdsco-pro-discount' ); ?></span></th>
									</tr>
								</thead>
								<tbody data-repeater="tiers">
									<?php foreach ( $tiers as $i => $tier ) : ?>
										<tr data-row>
											<td><input type="number" step="any" min="0" name="campaign[tiers][<?php echo (int) $i; ?>][from]" value="<?php echo esc_attr( $tier['from'] ); ?>" aria-label="<?php esc_attr_e( 'Tier starts at', 'rdsco-pro-discount' ); ?>" /></td>
											<td><?php $type_select( 'campaign[tiers][' . (int) $i . '][type]', $tier['type'], __( 'Tier discount type', 'rdsco-pro-discount' ) ); ?></td>
											<td><input type="number" step="any" min="0" name="campaign[tiers][<?php echo (int) $i; ?>][amount]" value="<?php echo esc_attr( $tier['amount'] ); ?>" class="rdsco-pd-amount" aria-label="<?php esc_attr_e( 'Tier amount', 'rdsco-pro-discount' ); ?>" /></td>
											<td><button type="button" class="rdsco-pd-btn rdsco-pd-btn--icon" data-remove aria-label="<?php esc_attr_e( 'Remove tier', 'rdsco-pro-discount' ); ?>">✕</button></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<template id="rdsco-pd-tier-tpl">
							<tr data-row>
								<td><input type="number" step="any" min="0" name="campaign[tiers][__i__][from]" value="" aria-label="<?php esc_attr_e( 'Tier starts at', 'rdsco-pro-discount' ); ?>" /></td>
								<td><?php $type_select( 'campaign[tiers][__i__][type]', 'percent', __( 'Tier discount type', 'rdsco-pro-discount' ) ); ?></td>
								<td><input type="number" step="any" min="0" name="campaign[tiers][__i__][amount]" value="" class="rdsco-pd-amount" aria-label="<?php esc_attr_e( 'Tier amount', 'rdsco-pro-discount' ); ?>" /></td>
								<td><button type="button" class="rdsco-pd-btn rdsco-pd-btn--icon" data-remove aria-label="<?php esc_attr_e( 'Remove tier', 'rdsco-pro-discount' ); ?>">✕</button></td>
							</tr>
						</template>
						<button type="button" class="rdsco-pd-btn" data-add="tiers" data-template="rdsco-pd-tier-tpl">+ <?php esc_html_e( 'Add tier', 'rdsco-pro-discount' ); ?></button>
						<p class="rdsco-pd-note"><?php esc_html_e( 'The highest tier reached applies to every qualifying item in the cart. Example: with tiers 1 item 20%, 2 items 30%, 3 items 40%, a customer with 3 qualifying items gets 40% off all three.', 'rdsco-pro-discount' ); ?></p>
						<label class="rdsco-pd-check"><input type="checkbox" name="campaign[tier_message]" value="1" <?php checked( $c['tier_message'] ); ?> /> <?php esc_html_e( 'Show “add 1 more item to get 40%” message in the cart', 'rdsco-pro-discount' ); ?></label>
						<label class="rdsco-pd-check"><input type="checkbox" name="campaign[tier_table]" value="1" <?php checked( $c['tier_table'] ); ?> /> <?php esc_html_e( 'Show the tier table on the product page', 'rdsco-pro-discount' ); ?></label>
					</div>

					<div class="rdsco-pd-divider">
						<label class="rdsco-pd-check"><input type="checkbox" name="campaign[include_children]" value="1" <?php checked( $c['include_children'] ); ?> /> <?php esc_html_e( 'Include sub-categories automatically', 'rdsco-pro-discount' ); ?></label>
						<label class="rdsco-pd-check"><input type="checkbox" name="campaign[skip_on_sale]" value="1" <?php checked( $c['skip_on_sale'] ); ?> /> <?php esc_html_e( 'Skip products that already have a WooCommerce sale price', 'rdsco-pro-discount' ); ?></label>
					</div>
				</section>

				<section class="rdsco-pd-card">
					<h2>4 · <?php esc_html_e( 'Product badge', 'rdsco-pro-discount' ); ?></h2>
					<div class="rdsco-pd-badge-field">
						<div class="rdsco-pd-media" data-media="badge" data-media-type="image/png">
							<input type="hidden" name="campaign[badge_id]" value="<?php echo esc_attr( $c['badge_id'] ); ?>" data-media-id />
							<button type="button" class="rdsco-pd-media__drop" data-media-choose>
								<img src="<?php echo esc_url( $badge_url ); ?>" alt="" data-media-preview <?php echo $badge_url ? '' : 'hidden'; ?> />
								<span data-media-empty <?php echo $badge_url ? 'hidden' : ''; ?>><?php esc_html_e( 'Upload PNG (Media Library)', 'rdsco-pro-discount' ); ?></span>
							</button>
							<button type="button" class="button-link rdsco-pd-danger" data-media-remove <?php echo $badge_url ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove badge', 'rdsco-pro-discount' ); ?></button>
						</div>
						<div class="rdsco-pd-badge-field__side">
							<label class="rdsco-pd-field"><?php esc_html_e( 'Badge position on product image', 'rdsco-pro-discount' ); ?>
								<select name="campaign[badge_position]">
									<option value=""><?php esc_html_e( 'Default from Settings', 'rdsco-pro-discount' ); ?></option>
									<?php foreach ( RDSCO_PD_Settings::positions() as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $c['badge_position'], $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<p class="rdsco-pd-note"><?php esc_html_e( 'Fallback order: 1. this campaign’s badge → 2. default badge from Settings → 3. no badge shown.', 'rdsco-pro-discount' ); ?></p>
						</div>
					</div>
				</section>

				<?php require __DIR__ . '/edit-promos.php'; ?>
			</div>

			<aside class="rdsco-pd-columns__side">
				<section class="rdsco-pd-card">
					<h2><?php esc_html_e( 'Publish', 'rdsco-pro-discount' ); ?></h2>
					<label class="rdsco-pd-check"><input type="checkbox" name="campaign[enabled]" value="1" <?php checked( $c['enabled'] ); ?> /> <?php esc_html_e( 'Campaign enabled', 'rdsco-pro-discount' ); ?></label>
					<?php if ( $status ) : ?>
						<p><?php esc_html_e( 'Current status:', 'rdsco-pro-discount' ); ?> <span class="rdsco-pd-chip rdsco-pd-chip--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( RDSCO_PD_Campaigns::status_label( $status ) ); ?></span></p>
					<?php endif; ?>
					<button type="submit" name="save_as" value="publish" class="rdsco-pd-btn rdsco-pd-btn--primary rdsco-pd-btn--block"><?php esc_html_e( 'Save campaign', 'rdsco-pro-discount' ); ?></button>
					<button type="submit" name="save_as" value="draft" class="rdsco-pd-btn rdsco-pd-btn--block" formnovalidate><?php esc_html_e( 'Save as draft', 'rdsco-pro-discount' ); ?></button>
					<?php if ( ! $is_new ) : ?>
						<p class="rdsco-pd-side-links">
							<a href="<?php echo esc_url( RDSCO_PD_Admin::url( 'reports', array( 'campaign' => $c['id'] ) ) ); ?>"><?php esc_html_e( 'View report', 'rdsco-pro-discount' ); ?></a>
							<a class="rdsco-pd-danger rdsco-pd-confirm-delete" href="<?php echo esc_url( RDSCO_PD_Admin::action_url( 'delete', $c['id'] ) ); ?>"><?php esc_html_e( 'Delete campaign', 'rdsco-pro-discount' ); ?></a>
						</p>
					<?php endif; ?>
				</section>
				<section class="rdsco-pd-card rdsco-pd-card--dashed">
					<h2><?php esc_html_e( 'Live preview', 'rdsco-pro-discount' ); ?></h2>
					<div class="rdsco-pd-preview" id="rdsco-pd-preview" data-currency="<?php echo esc_attr( $currency ); ?>">
						<div class="rdsco-pd-preview__image">
							<span><?php esc_html_e( 'Sample product image', 'rdsco-pro-discount' ); ?></span>
							<img class="rdsco-pd-preview__badge" alt="" data-preview-badge src="<?php echo esc_url( $badge_url ); ?>" <?php echo $badge_url ? '' : 'hidden'; ?> />
						</div>
						<div class="rdsco-pd-preview__price" data-preview-price></div>
					</div>
				</section>
			</aside>
		</div>
	</form>
</div>
