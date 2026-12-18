<?php
/**
 * Campaign form: promotions card (Topbar / Popup / Floating icon designs).
 *
 * @package RDSCO_Pro_Discount
 * @var array $c Campaign data.
 */

defined( 'ABSPATH' ) || exit;

$s     = RDSCO_PD_Settings::all();
$kinds = array(
	'topbar'   => __( 'Topbar Design', 'rdsco-pro-discount' ),
	'popup'    => __( 'Popup Design', 'rdsco-pro-discount' ),
	'floating' => __( 'Floating Icon Design', 'rdsco-pro-discount' ),
);
$on    = array_filter(
	array_keys( $kinds ),
	static function ( $kind ) {
		return RDSCO_PD_Promos::kind_on( $kind );
	}
);
$first = $on ? reset( $on ) : '';

/**
 * Prints a media picker block.
 *
 * @param string $name  Field name.
 * @param int    $id    Attachment id.
 * @param string $key   Preview key.
 * @param string $empty Empty text.
 * @param string $type  Media library type, such as image or image/png.
 */
$media_field = static function ( $name, $id, $key, $empty, $type = 'image' ) {
	$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
	?>
	<div class="rdsco-pd-media rdsco-pd-media--wide" data-media="<?php echo esc_attr( $key ); ?>" data-media-type="<?php echo esc_attr( $type ); ?>">
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $id ? $id : '' ); ?>" data-media-id data-full="<?php echo esc_url( $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '' ); ?>" />
		<button type="button" class="rdsco-pd-media__drop" data-media-choose>
			<img src="<?php echo esc_url( $url ); ?>" alt="" data-media-preview <?php echo $url ? '' : 'hidden'; ?> />
			<span data-media-empty <?php echo $url ? 'hidden' : ''; ?>><?php echo esc_html( $empty ); ?></span>
		</button>
		<button type="button" class="button-link rdsco-pd-danger" data-media-remove <?php echo $url ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove image', 'rdsco-pro-discount' ); ?></button>
	</div>
	<?php
};

/**
 * Prints a colour field.
 *
 * @param string $name  Field name.
 * @param string $value Colour.
 * @param string $label Label.
 */
$color_field = static function ( $name, $value, $label ) {
	// The colour picker hides the text of a wrapping <label>, so the label stands apart.
	$id = 'rdsco-pd-' . preg_replace( '/[^a-z0-9]+/', '-', strtolower( $name ) );
	printf(
		'<div class="rdsco-pd-field"><label for="%4$s">%1$s</label><input type="text" id="%4$s" class="rdsco-pd-color" name="%2$s" value="%3$s" data-default-color="%3$s" /></div>',
		esc_html( $label ),
		esc_attr( $name ),
		esc_attr( $value ),
		esc_attr( trim( $id, '-' ) )
	);
};

/**
 * Prints link + new-tab fields.
 *
 * @param string $prefix  Field prefix (tb|pp|fi).
 * @param string $url     Link.
 * @param bool   $new_tab New tab.
 * @param string $label   Label.
 */
$link_fields = static function ( $prefix, $url, $new_tab, $label ) {
	?>
	<label class="rdsco-pd-field"><?php echo esc_html( $label ); ?>
		<input type="url" name="campaign[<?php echo esc_attr( $prefix ); ?>_link]" value="<?php echo esc_attr( $url ); ?>" placeholder="https://" />
	</label>
	<label class="rdsco-pd-check"><input type="checkbox" name="campaign[<?php echo esc_attr( $prefix ); ?>_new_tab]" value="1" <?php checked( $new_tab ); ?> /> <?php esc_html_e( 'Open the link in a new tab', 'rdsco-pro-discount' ); ?></label>
	<?php
};

$repeat_dirs = array(
	'x'    => __( 'Horizontal (X)', 'rdsco-pro-discount' ),
	'y'    => __( 'Vertical (Y)', 'rdsco-pro-discount' ),
	'both' => __( 'Both (X and Y)', 'rdsco-pro-discount' ),
);
?>
<section class="rdsco-pd-card" id="rdsco-pd-promos">
	<h2>5 · <?php esc_html_e( 'Promotions', 'rdsco-pro-discount' ); ?></h2>
	<?php if ( ! $on ) : ?>
		<p class="rdsco-pd-muted">
			<?php esc_html_e( 'Top bar, popup and floating icon are all turned off.', 'rdsco-pro-discount' ); ?>
			<a href="<?php echo esc_url( RDSCO_PD_Admin::url( 'settings' ) . '#rdsco-pd-promotions' ); ?>"><?php esc_html_e( 'Turn them on in Settings', 'rdsco-pro-discount' ); ?></a>
		</p>
	<?php else : ?>
		<p class="rdsco-pd-muted"><?php esc_html_e( 'What this campaign shows while it runs. Sizes come from Settings.', 'rdsco-pro-discount' ); ?></p>
	<?php endif; ?>

	<div class="rdsco-pd-tabs-ui" role="tablist" aria-label="<?php esc_attr_e( 'Promotion designs', 'rdsco-pro-discount' ); ?>" <?php echo $on ? '' : 'hidden'; ?>>
		<?php foreach ( $kinds as $kind => $label ) : ?>
			<button type="button" role="tab" class="rdsco-pd-tab<?php echo $kind === $first ? ' is-active' : ''; ?>" id="rdsco-pd-tab-<?php echo esc_attr( $kind ); ?>" aria-controls="rdsco-pd-panel-<?php echo esc_attr( $kind ); ?>" aria-selected="<?php echo $kind === $first ? 'true' : 'false'; ?>" <?php echo in_array( $kind, $on, true ) ? '' : 'hidden'; ?>><?php echo esc_html( $label ); ?></button>
		<?php endforeach; ?>
	</div>

	<?php /* ------------------------------ Top bar ------------------------------ */ ?>
	<div class="rdsco-pd-tab-panel" role="tabpanel" id="rdsco-pd-panel-topbar" aria-labelledby="rdsco-pd-tab-topbar" <?php echo 'topbar' === $first ? '' : 'hidden'; ?>>
		<label class="rdsco-pd-check rdsco-pd-check--title"><input type="checkbox" name="campaign[tb_enabled]" value="1" data-toggle="tb_enabled" <?php checked( $c['tb_enabled'] ); ?> /> <?php esc_html_e( 'Show a top bar for this campaign', 'rdsco-pro-discount' ); ?></label>
		<div data-show="tb_enabled:1">
			<h3><?php esc_html_e( 'Background', 'rdsco-pro-discount' ); ?></h3>
			<fieldset class="rdsco-pd-choices rdsco-pd-choices--3">
				<legend class="screen-reader-text"><?php esc_html_e( 'Background type', 'rdsco-pro-discount' ); ?></legend>
				<?php foreach ( array( 'color' => __( 'Color', 'rdsco-pro-discount' ), 'gradient' => __( 'Gradient', 'rdsco-pro-discount' ), 'image' => __( 'Image', 'rdsco-pro-discount' ) ) as $val => $label ) : ?>
					<label class="rdsco-pd-choice rdsco-pd-choice--inline"><input type="radio" name="campaign[tb_bg]" value="<?php echo esc_attr( $val ); ?>" data-toggle="tb_bg" <?php checked( $c['tb_bg'], $val ); ?> /> <strong><?php echo esc_html( $label ); ?></strong></label>
				<?php endforeach; ?>
			</fieldset>
			<div class="rdsco-pd-grid-3">
				<div data-show="tb_bg:color,image"><?php $color_field( 'campaign[tb_color]', $c['tb_color'], __( 'Background color', 'rdsco-pro-discount' ) ); ?></div>
				<div data-show="tb_bg:gradient"><?php $color_field( 'campaign[tb_grad_from]', $c['tb_grad_from'], __( 'Gradient start', 'rdsco-pro-discount' ) ); ?></div>
				<div data-show="tb_bg:gradient"><?php $color_field( 'campaign[tb_grad_to]', $c['tb_grad_to'], __( 'Gradient end', 'rdsco-pro-discount' ) ); ?></div>
				<label class="rdsco-pd-field" data-show="tb_bg:gradient"><?php esc_html_e( 'Angle (degrees)', 'rdsco-pro-discount' ); ?>
					<span class="rdsco-pd-range">
						<input type="range" min="0" max="360" step="1" value="<?php echo esc_attr( $c['tb_grad_angle'] ); ?>" data-sync="tb_grad_angle" aria-label="<?php esc_attr_e( 'Gradient angle', 'rdsco-pro-discount' ); ?>" />
						<input type="number" min="0" max="360" name="campaign[tb_grad_angle]" value="<?php echo esc_attr( $c['tb_grad_angle'] ); ?>" data-sync="tb_grad_angle" />
					</span>
				</label>
			</div>
			<div class="rdsco-pd-sub" data-show="tb_bg:image">
				<?php $media_field( 'campaign[tb_image_id]', $c['tb_image_id'], 'topbar', __( 'Choose a background image (pattern or full image)', 'rdsco-pro-discount' ) ); ?>
				<fieldset class="rdsco-pd-choices">
					<legend><?php esc_html_e( 'Repeat the image?', 'rdsco-pro-discount' ); ?></legend>
					<label class="rdsco-pd-choice rdsco-pd-choice--inline"><input type="radio" name="campaign[tb_repeat]" value="0" data-toggle="tb_repeat" <?php checked( ! $c['tb_repeat'] ); ?> /> <span><strong><?php esc_html_e( 'No', 'rdsco-pro-discount' ); ?></strong><small><?php esc_html_e( 'One image fills the whole bar', 'rdsco-pro-discount' ); ?></small></span></label>
					<label class="rdsco-pd-choice rdsco-pd-choice--inline"><input type="radio" name="campaign[tb_repeat]" value="1" data-toggle="tb_repeat" <?php checked( $c['tb_repeat'] ); ?> /> <span><strong><?php esc_html_e( 'Yes', 'rdsco-pro-discount' ); ?></strong><small><?php esc_html_e( 'Tile it like a pattern', 'rdsco-pro-discount' ); ?></small></span></label>
				</fieldset>
				<label class="rdsco-pd-field" data-show="tb_repeat:1"><?php esc_html_e( 'Repeat direction', 'rdsco-pro-discount' ); ?>
					<select name="campaign[tb_repeat_dir]">
						<?php foreach ( $repeat_dirs as $val => $label ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $c['tb_repeat_dir'], $val ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<div class="rdsco-pd-grid-2">
					<label class="rdsco-pd-field"><?php esc_html_e( 'Image opacity (%)', 'rdsco-pro-discount' ); ?>
						<span class="rdsco-pd-range">
							<input type="range" min="1" max="100" step="1" value="<?php echo esc_attr( $c['tb_img_opacity'] ); ?>" data-sync="tb_img_opacity" aria-label="<?php esc_attr_e( 'Image opacity', 'rdsco-pro-discount' ); ?>" />
							<input type="number" min="1" max="100" name="campaign[tb_img_opacity]" value="<?php echo esc_attr( $c['tb_img_opacity'] ); ?>" data-sync="tb_img_opacity" />
						</span>
						<small class="rdsco-pd-muted"><?php esc_html_e( '100% is solid. Lower lets the background color show through.', 'rdsco-pro-discount' ); ?></small>
					</label>
					<label class="rdsco-pd-field"><?php esc_html_e( 'Image width (% of the bar)', 'rdsco-pro-discount' ); ?>
						<span class="rdsco-pd-range">
							<input type="range" min="1" max="100" step="1" value="<?php echo esc_attr( $c['tb_img_width'] ); ?>" data-sync="tb_img_width" aria-label="<?php esc_attr_e( 'Image width', 'rdsco-pro-discount' ); ?>" />
							<input type="number" min="1" max="100" name="campaign[tb_img_width]" value="<?php echo esc_attr( $c['tb_img_width'] ); ?>" data-sync="tb_img_width" />
						</span>
						<small class="rdsco-pd-muted"><?php esc_html_e( 'For a repeating pattern this is the width of one tile.', 'rdsco-pro-discount' ); ?></small>
					</label>
				</div>
			</div>

			<h3><?php esc_html_e( 'Text', 'rdsco-pro-discount' ); ?></h3>
			<p class="rdsco-pd-note"><?php esc_html_e( 'Each line of text is shown once, then the next line comes in with the effect you pick below. Press Enter to start a new line. Use the toolbar to change the color and size of any word.', 'rdsco-pro-discount' ); ?></p>
			<?php
			wp_editor(
				$c['tb_text'],
				'rdsco_pd_tb_text',
				array(
					'textarea_name' => 'campaign[tb_text]',
					'textarea_rows' => 4,
					'media_buttons' => false,
					'teeny'         => false,
					'editor_height' => 130,
					'quicktags'     => array( 'buttons' => 'strong,em,link' ),
					'tinymce'       => array(
						'toolbar1'         => 'bold,italic,underline,strikethrough,forecolor,fontsizeselect,link,unlink,removeformat,undo,redo',
						'toolbar2'         => '',
						'fontsize_formats' => '11px 12px 13px 14px 15px 16px 18px 20px 22px 24px 28px 32px',
						'block_formats'    => 'Paragraph=p',
					),
				)
			);
			?>
			<fieldset class="rdsco-pd-field rdsco-pd-gap-top">
				<legend><?php esc_html_e( 'Text alignment', 'rdsco-pro-discount' ); ?></legend>
				<div class="rdsco-pd-align">
					<?php foreach ( RDSCO_PD_Promos::alignments() as $val => $label ) : ?>
						<label><input type="radio" name="campaign[tb_align]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $c['tb_align'], $val ); ?> /> <span class="rdsco-pd-align__icon rdsco-pd-align__icon--<?php echo esc_attr( $val ); ?>" aria-hidden="true"><i></i><i></i><i></i></span> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<div class="rdsco-pd-grid-3 rdsco-pd-gap-top">
				<?php $color_field( 'campaign[tb_text_color]', $c['tb_text_color'], __( 'Default text color', 'rdsco-pro-discount' ) ); ?>
				<label class="rdsco-pd-field"><?php esc_html_e( 'Effect between lines', 'rdsco-pro-discount' ); ?>
					<select name="campaign[tb_effect]">
						<?php foreach ( RDSCO_PD_Promos::effects() as $val => $label ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $c['tb_effect'], $val ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="rdsco-pd-field"><?php esc_html_e( 'Seconds per line', 'rdsco-pro-discount' ); ?>
					<input type="number" min="1" max="60" name="campaign[tb_speed]" value="<?php echo esc_attr( $c['tb_speed'] ); ?>" />
				</label>
			</div>
			<label class="rdsco-pd-check"><input type="checkbox" name="campaign[tb_countdown]" value="1" <?php checked( $c['tb_countdown'] ); ?> /> <?php esc_html_e( 'Show a countdown to the end of the campaign', 'rdsco-pro-discount' ); ?></label>
			<p class="rdsco-pd-muted" data-show="no_end:1"><?php esc_html_e( 'This campaign has no end date, so no countdown is shown.', 'rdsco-pro-discount' ); ?></p>

			<h3><?php esc_html_e( 'Icon', 'rdsco-pro-discount' ); ?></h3>
			<fieldset class="rdsco-pd-choices">
				<legend><?php esc_html_e( 'Show an icon on the left of the bar?', 'rdsco-pro-discount' ); ?></legend>
				<label class="rdsco-pd-choice rdsco-pd-choice--inline"><input type="radio" name="campaign[tb_icon]" value="0" data-toggle="tb_icon" <?php checked( ! $c['tb_icon'] ); ?> /> <strong><?php esc_html_e( 'No', 'rdsco-pro-discount' ); ?></strong></label>
				<label class="rdsco-pd-choice rdsco-pd-choice--inline"><input type="radio" name="campaign[tb_icon]" value="1" data-toggle="tb_icon" <?php checked( $c['tb_icon'] ); ?> /> <span><strong><?php esc_html_e( 'Yes', 'rdsco-pro-discount' ); ?></strong><small><?php esc_html_e( 'A logo or symbol, as a PNG', 'rdsco-pro-discount' ); ?></small></span></label>
			</fieldset>
			<div class="rdsco-pd-sub" data-show="tb_icon:1">
				<?php $media_field( 'campaign[tb_icon_id]', $c['tb_icon_id'], 'tbicon', __( 'Upload a PNG icon (Media Library)', 'rdsco-pro-discount' ), 'image/png' ); ?>
				<p class="rdsco-pd-muted"><?php esc_html_e( 'The icon is scaled to fit the bar height. A transparent PNG looks best.', 'rdsco-pro-discount' ); ?></p>
			</div>

			<h3><?php esc_html_e( 'Link', 'rdsco-pro-discount' ); ?></h3>
			<?php $link_fields( 'tb', $c['tb_link'], $c['tb_new_tab'], __( 'Top bar link (the whole bar is clickable)', 'rdsco-pro-discount' ) ); ?>

			<h3><?php esc_html_e( 'Preview', 'rdsco-pro-discount' ); ?></h3>
			<div class="rdsco-pd-topbar-preview" id="rdsco-pd-tb-preview" style="height:<?php echo (int) $s['tb_h_desktop']; ?>px;--rdsco-pd-tb-h:<?php echo (int) $s['tb_h_desktop']; ?>px">
				<span class="rdsco-pd-topbar-preview__bg" data-tb-preview-bg aria-hidden="true"></span>
				<img class="rdsco-pd-topbar-preview__icon" src="" alt="" data-tb-preview-icon hidden />
				<div class="rdsco-pd-topbar-preview__text" data-tb-preview-text></div>
				<span class="rdsco-pd-topbar-preview__countdown" data-tb-preview-countdown><?php esc_html_e( 'Ends in', 'rdsco-pro-discount' ); ?> <b>2d 04:12:33</b></span>
				<span class="rdsco-pd-topbar-preview__close" aria-hidden="true">&times;</span>
			</div>
			<p class="rdsco-pd-muted">
				<?php
				/* translators: 1: desktop height, 2: tablet height, 3: mobile height. */
				echo esc_html( sprintf( __( 'Height from Settings: desktop %1$dpx · tablet %2$dpx · mobile %3$dpx. The preview shows the first line.', 'rdsco-pro-discount' ), $s['tb_h_desktop'], $s['tb_h_tablet'], $s['tb_h_mobile'] ) );
				?>
			</p>
		</div>
	</div>

	<?php /* ------------------------------ Popup ------------------------------ */ ?>
	<div class="rdsco-pd-tab-panel" role="tabpanel" id="rdsco-pd-panel-popup" aria-labelledby="rdsco-pd-tab-popup" <?php echo 'popup' === $first ? '' : 'hidden'; ?>>
		<label class="rdsco-pd-check rdsco-pd-check--title"><input type="checkbox" name="campaign[pp_enabled]" value="1" data-toggle="pp_enabled" <?php checked( $c['pp_enabled'] ); ?> /> <?php esc_html_e( 'Show a popup for this campaign', 'rdsco-pro-discount' ); ?></label>
		<div data-show="pp_enabled:1">
			<h3><?php esc_html_e( 'Full clickable image', 'rdsco-pro-discount' ); ?></h3>
			<div class="rdsco-pd-promo-split">
				<div>
					<?php $media_field( 'campaign[pp_image_id]', $c['pp_image_id'], 'popup', __( 'Choose the popup image', 'rdsco-pro-discount' ) ); ?>
					<label class="rdsco-pd-field"><?php esc_html_e( 'Image size in the popup', 'rdsco-pro-discount' ); ?>
						<select name="campaign[pp_fit]">
							<?php foreach ( RDSCO_PD_Promos::image_fits() as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $c['pp_fit'], $val ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<fieldset class="rdsco-pd-field">
						<legend><?php esc_html_e( 'Image position', 'rdsco-pro-discount' ); ?></legend>
						<div class="rdsco-pd-pos-grid">
							<?php foreach ( RDSCO_PD_Promos::image_positions() as $val => $label ) : ?>
								<label title="<?php echo esc_attr( $label ); ?>"><input type="radio" name="campaign[pp_pos]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $c['pp_pos'], $val ); ?> /><span class="screen-reader-text"><?php echo esc_html( $label ); ?></span></label>
							<?php endforeach; ?>
						</div>
					</fieldset>
					<fieldset class="rdsco-pd-choices">
						<legend><?php esc_html_e( 'Repeat the image?', 'rdsco-pro-discount' ); ?></legend>
						<label class="rdsco-pd-choice rdsco-pd-choice--inline"><input type="radio" name="campaign[pp_repeat]" value="0" data-toggle="pp_repeat" <?php checked( ! $c['pp_repeat'] ); ?> /> <strong><?php esc_html_e( 'No', 'rdsco-pro-discount' ); ?></strong></label>
						<label class="rdsco-pd-choice rdsco-pd-choice--inline"><input type="radio" name="campaign[pp_repeat]" value="1" data-toggle="pp_repeat" <?php checked( $c['pp_repeat'] ); ?> /> <strong><?php esc_html_e( 'Yes', 'rdsco-pro-discount' ); ?></strong></label>
					</fieldset>
					<label class="rdsco-pd-field" data-show="pp_repeat:1"><?php esc_html_e( 'Repeat direction', 'rdsco-pro-discount' ); ?>
						<select name="campaign[pp_repeat_dir]">
							<?php foreach ( $repeat_dirs as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $c['pp_repeat_dir'], $val ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<?php $color_field( 'campaign[pp_bg]', $c['pp_bg'], __( 'Color around the image', 'rdsco-pro-discount' ) ); ?>
				</div>
				<div>
					<div class="rdsco-pd-segmented rdsco-pd-segmented--sm" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'rdsco-pro-discount' ); ?>">
						<?php foreach ( array( 'desktop' => __( 'Desktop', 'rdsco-pro-discount' ), 'tablet' => __( 'Tablet', 'rdsco-pro-discount' ), 'mobile' => __( 'Mobile', 'rdsco-pro-discount' ) ) as $dev => $dev_label ) : ?>
							<button type="button" class="<?php echo 'desktop' === $dev ? 'is-active' : ''; ?>" aria-pressed="<?php echo 'desktop' === $dev ? 'true' : 'false'; ?>" data-pp-device="<?php echo esc_attr( $dev ); ?>" data-w="<?php echo (int) $s[ 'pp_w_' . $dev ]; ?>" data-h="<?php echo (int) $s[ 'pp_h_' . $dev ]; ?>"><?php echo esc_html( $dev_label ); ?></button>
						<?php endforeach; ?>
					</div>
					<div class="rdsco-pd-popup-preview" id="rdsco-pd-pp-preview">
						<div class="rdsco-pd-popup-preview__box" data-pp-box style="width:<?php echo (int) $s['pp_w_desktop']; ?>px;height:<?php echo (int) $s['pp_h_desktop']; ?>px">
							<span class="rdsco-pd-popup-preview__close" aria-hidden="true">&times;</span>
						</div>
					</div>
					<p class="rdsco-pd-muted" data-pp-size></p>
				</div>
			</div>

			<h3><?php esc_html_e( 'Link', 'rdsco-pro-discount' ); ?></h3>
			<?php $link_fields( 'pp', $c['pp_link'], $c['pp_new_tab'], __( 'Where the image takes the shopper', 'rdsco-pro-discount' ) ); ?>

			<h3><?php esc_html_e( 'When to show', 'rdsco-pro-discount' ); ?></h3>
			<div class="rdsco-pd-grid-2">
				<label class="rdsco-pd-field"><?php esc_html_e( 'Open after (seconds)', 'rdsco-pro-discount' ); ?>
					<input type="number" min="0" max="120" name="campaign[pp_delay]" value="<?php echo esc_attr( $c['pp_delay'] ); ?>" />
				</label>
				<label class="rdsco-pd-field"><?php esc_html_e( 'How often', 'rdsco-pro-discount' ); ?>
					<select name="campaign[pp_freq]">
						<option value="session" <?php selected( $c['pp_freq'], 'session' ); ?>><?php esc_html_e( 'Once per visit', 'rdsco-pro-discount' ); ?></option>
						<option value="day" <?php selected( $c['pp_freq'], 'day' ); ?>><?php esc_html_e( 'Once a day', 'rdsco-pro-discount' ); ?></option>
						<option value="always" <?php selected( $c['pp_freq'], 'always' ); ?>><?php esc_html_e( 'On every page', 'rdsco-pro-discount' ); ?></option>
					</select>
				</label>
			</div>
		</div>
	</div>

	<?php /* ------------------------------ Floating icon ------------------------------ */ ?>
	<div class="rdsco-pd-tab-panel" role="tabpanel" id="rdsco-pd-panel-floating" aria-labelledby="rdsco-pd-tab-floating" <?php echo 'floating' === $first ? '' : 'hidden'; ?>>
		<label class="rdsco-pd-check rdsco-pd-check--title"><input type="checkbox" name="campaign[fi_enabled]" value="1" data-toggle="fi_enabled" <?php checked( $c['fi_enabled'] ); ?> /> <?php esc_html_e( 'Show a floating icon for this campaign', 'rdsco-pro-discount' ); ?></label>
		<div data-show="fi_enabled:1">
			<div class="rdsco-pd-promo-split">
				<div>
					<?php $media_field( 'campaign[fi_image_id]', $c['fi_image_id'], 'floating', __( 'Choose the icon image (PNG with transparency works best)', 'rdsco-pro-discount' ) ); ?>
					<dl class="rdsco-pd-facts">
						<dt><?php esc_html_e( 'Max width', 'rdsco-pro-discount' ); ?></dt><dd><?php echo (int) $s['fi_max_w']; ?>px</dd>
						<dt><?php esc_html_e( 'Max height', 'rdsco-pro-discount' ); ?></dt><dd><?php echo (int) $s['fi_max_h']; ?>px</dd>
						<dt><?php esc_html_e( 'Position', 'rdsco-pro-discount' ); ?></dt><dd><?php echo esc_html( RDSCO_PD_Promos::float_positions()[ $s['fi_position'] ] ?? '' ); ?></dd>
					</dl>
					<p class="rdsco-pd-muted">
						<?php esc_html_e( 'Size and position are the same for every campaign.', 'rdsco-pro-discount' ); ?>
						<a href="<?php echo esc_url( RDSCO_PD_Admin::url( 'settings' ) . '#rdsco-pd-promotions' ); ?>"><?php esc_html_e( 'Change in Settings', 'rdsco-pro-discount' ); ?></a>
					</p>
					<?php $link_fields( 'fi', $c['fi_link'], $c['fi_new_tab'], __( 'Icon link', 'rdsco-pro-discount' ) ); ?>
				</div>
				<div>
					<div class="rdsco-pd-float-preview rdsco-pd-float-preview--<?php echo esc_attr( $s['fi_position'] ); ?>" id="rdsco-pd-fi-preview">
						<span class="rdsco-pd-float-preview__page" aria-hidden="true"></span>
						<img alt="" data-fi-preview style="max-width:<?php echo (int) $s['fi_max_w']; ?>px;max-height:<?php echo (int) $s['fi_max_h']; ?>px" <?php echo $c['fi_image_id'] ? 'src="' . esc_url( (string) wp_get_attachment_image_url( $c['fi_image_id'], 'medium' ) ) . '"' : 'hidden'; ?> />
						<span class="rdsco-pd-float-preview__empty" data-fi-empty <?php echo $c['fi_image_id'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Your icon appears here', 'rdsco-pro-discount' ); ?></span>
					</div>
					<p class="rdsco-pd-muted"><?php esc_html_e( 'Preview at real size, as on a page.', 'rdsco-pro-discount' ); ?></p>
				</div>
			</div>
		</div>
	</div>
</section>
