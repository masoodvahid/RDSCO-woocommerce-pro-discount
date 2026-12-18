<?php
/**
 * Campaign promotions: top bar, popup and floating icon.
 *
 * The Settings page turns each kind on and sets its size. Each campaign
 * then has its own content for every kind. On the storefront, the newest
 * running campaign that has content for a kind is the one shown.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

/**
 * Promotions: data shape, cleaning and storefront output.
 */
class RDSCO_PD_Promos {

	/**
	 * Single instance.
	 *
	 * @var RDSCO_PD_Promos|null
	 */
	private static $instance = null;

	/**
	 * Campaign chosen for each kind on this request.
	 *
	 * @var array<string,array|null>
	 */
	private $picked = array();

	/**
	 * Whether the top bar was already printed.
	 *
	 * @var bool
	 */
	private $topbar_done = false;

	/**
	 * Returns the single instance.
	 *
	 * @return RDSCO_PD_Promos
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks (storefront only).
	 */
	private function __construct() {
		if ( is_admin() ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_action( 'wp_body_open', array( $this, 'print_topbar' ), 1 );
		add_action( 'wp_footer', array( $this, 'print_footer' ), 5 );
	}

	/* ---------------------------------------------------------------------
	 * Data shape
	 * ------------------------------------------------------------------- */

	/**
	 * Promotion settings defaults (Settings page).
	 *
	 * @return array
	 */
	public static function settings_defaults() {
		return array(
			'promo_topbar'   => 0,
			'promo_popup'    => 0,
			'promo_floating' => 0,
			'tb_h_desktop'   => 48,
			'tb_h_tablet'    => 48,
			'tb_h_mobile'    => 56,
			'pp_w_desktop'   => 400,
			'pp_h_desktop'   => 400,
			'pp_w_tablet'    => 400,
			'pp_h_tablet'    => 400,
			'pp_w_mobile'    => 350,
			'pp_h_mobile'    => 400,
			'fi_max_w'       => 120,
			'fi_max_h'       => 120,
			'fi_position'    => 'bottom-right',
		);
	}

	/**
	 * Cleans promotion settings from the Settings form.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function clean_settings( array $input ) {
		$d   = self::settings_defaults();
		$out = array(
			'promo_topbar'   => empty( $input['promo_topbar'] ) ? 0 : 1,
			'promo_popup'    => empty( $input['promo_popup'] ) ? 0 : 1,
			'promo_floating' => empty( $input['promo_floating'] ) ? 0 : 1,
			'fi_position'    => array_key_exists( $input['fi_position'] ?? '', self::float_positions() ) ? $input['fi_position'] : $d['fi_position'],
		);
		foreach ( array( 'tb_h_desktop', 'tb_h_tablet', 'tb_h_mobile' ) as $key ) {
			$out[ $key ] = self::px( $input[ $key ] ?? $d[ $key ], 24, 300, $d[ $key ] );
		}
		foreach ( array( 'pp_w_desktop', 'pp_h_desktop', 'pp_w_tablet', 'pp_h_tablet', 'pp_w_mobile', 'pp_h_mobile' ) as $key ) {
			$out[ $key ] = self::px( $input[ $key ] ?? $d[ $key ], 100, 2000, $d[ $key ] );
		}
		foreach ( array( 'fi_max_w', 'fi_max_h' ) as $key ) {
			$out[ $key ] = self::px( $input[ $key ] ?? $d[ $key ], 24, 600, $d[ $key ] );
		}
		return $out;
	}

	/**
	 * Floating icon positions.
	 *
	 * @return array
	 */
	public static function float_positions() {
		return array(
			'bottom-right'  => __( 'Bottom right', 'rdsco-pro-discount' ),
			'bottom-center' => __( 'Bottom center', 'rdsco-pro-discount' ),
			'bottom-left'   => __( 'Bottom left', 'rdsco-pro-discount' ),
		);
	}

	/**
	 * Popup image positions (CSS background-position values).
	 *
	 * @return array
	 */
	public static function image_positions() {
		return array(
			'left top'      => __( 'Top left', 'rdsco-pro-discount' ),
			'center top'    => __( 'Top center', 'rdsco-pro-discount' ),
			'right top'     => __( 'Top right', 'rdsco-pro-discount' ),
			'left center'   => __( 'Middle left', 'rdsco-pro-discount' ),
			'center center' => __( 'Middle center', 'rdsco-pro-discount' ),
			'right center'  => __( 'Middle right', 'rdsco-pro-discount' ),
			'left bottom'   => __( 'Bottom left', 'rdsco-pro-discount' ),
			'center bottom' => __( 'Bottom center', 'rdsco-pro-discount' ),
			'right bottom'  => __( 'Bottom right', 'rdsco-pro-discount' ),
		);
	}

	/**
	 * Popup image fit options (CSS background-size values).
	 *
	 * @return array
	 */
	public static function image_fits() {
		return array(
			'cover'     => __( 'Fill the popup (crop edges)', 'rdsco-pro-discount' ),
			'contain'   => __( 'Show the whole image', 'rdsco-pro-discount' ),
			'auto'      => __( 'Original size', 'rdsco-pro-discount' ),
			'100% 100%' => __( 'Stretch to the popup size', 'rdsco-pro-discount' ),
		);
	}

	/**
	 * Top bar text effects.
	 *
	 * @return array
	 */
	public static function alignments() {
		return array(
			'left'   => __( 'Left', 'rdsco-pro-discount' ),
			'center' => __( 'Center', 'rdsco-pro-discount' ),
			'right'  => __( 'Right', 'rdsco-pro-discount' ),
		);
	}

	/**
	 * Effects between top bar lines.
	 *
	 * @return array
	 */
	public static function effects() {
		return array(
			'slide' => __( 'Slide (up)', 'rdsco-pro-discount' ),
			'fade'  => __( 'Fade', 'rdsco-pro-discount' ),
			'swipe' => __( 'Swipe (sideways)', 'rdsco-pro-discount' ),
		);
	}

	/**
	 * Per-campaign promotion defaults.
	 *
	 * @return array
	 */
	public static function campaign_defaults() {
		return array(
			'tb_enabled'    => false,
			'tb_bg'         => 'color',
			'tb_color'      => '#1d4ed8',
			'tb_grad_from'  => '#1d4ed8',
			'tb_grad_to'    => '#7c3aed',
			'tb_grad_angle' => 90,
			'tb_image_id'   => 0,
			'tb_repeat'     => false,
			'tb_repeat_dir' => 'x',
			'tb_img_opacity' => 100,
			'tb_img_width'  => 100,
			'tb_align'      => 'center',
			'tb_icon'       => false,
			'tb_icon_id'    => 0,
			'tb_text_color' => '#ffffff',
			'tb_text'       => '',
			'tb_effect'     => 'slide',
			'tb_speed'      => 4,
			'tb_countdown'  => true,
			'tb_link'       => '',
			'tb_new_tab'    => false,
			'pp_enabled'    => false,
			'pp_image_id'   => 0,
			'pp_fit'        => 'cover',
			'pp_pos'        => 'center center',
			'pp_repeat'     => false,
			'pp_repeat_dir' => 'both',
			'pp_bg'         => '#ffffff',
			'pp_link'       => '',
			'pp_new_tab'    => false,
			'pp_delay'      => 2,
			'pp_freq'       => 'session',
			'fi_enabled'    => false,
			'fi_image_id'   => 0,
			'fi_link'       => '',
			'fi_new_tab'    => false,
		);
	}

	/**
	 * Picks the promotion fields out of the campaign form. Checkboxes that
	 * are not ticked are not sent, so they become false here.
	 *
	 * @param array $in Raw campaign form input.
	 * @return array
	 */
	public static function from_input( array $in ) {
		$out = array();
		foreach ( self::campaign_defaults() as $key => $default ) {
			if ( is_bool( $default ) ) {
				$out[ $key ] = ! empty( $in[ $key ] );
			} elseif ( isset( $in[ $key ] ) ) {
				$out[ $key ] = $in[ $key ];
			}
		}
		return $out;
	}

	/**
	 * Cleans the promotion part of a campaign.
	 *
	 * @param array $d Raw campaign data (already merged with defaults).
	 * @return array
	 */
	public static function normalize_campaign( array $d ) {
		$def = self::campaign_defaults();
		$d   = wp_parse_args( $d, $def );
		return array(
			'tb_enabled'    => (bool) $d['tb_enabled'],
			'tb_bg'         => in_array( $d['tb_bg'], array( 'color', 'gradient', 'image' ), true ) ? $d['tb_bg'] : 'color',
			'tb_color'      => self::color( $d['tb_color'], $def['tb_color'] ),
			'tb_grad_from'  => self::color( $d['tb_grad_from'], $def['tb_grad_from'] ),
			'tb_grad_to'    => self::color( $d['tb_grad_to'], $def['tb_grad_to'] ),
			'tb_grad_angle' => max( 0, min( 360, (int) $d['tb_grad_angle'] ) ),
			'tb_image_id'   => absint( $d['tb_image_id'] ),
			'tb_repeat'     => (bool) $d['tb_repeat'],
			'tb_repeat_dir' => in_array( $d['tb_repeat_dir'], array( 'x', 'y', 'both' ), true ) ? $d['tb_repeat_dir'] : 'x',
			'tb_img_opacity' => max( 1, min( 100, (int) $d['tb_img_opacity'] ) ),
			'tb_img_width'  => max( 1, min( 100, (int) $d['tb_img_width'] ) ),
			'tb_align'      => array_key_exists( $d['tb_align'], self::alignments() ) ? $d['tb_align'] : 'center',
			'tb_icon'       => (bool) $d['tb_icon'],
			'tb_icon_id'    => $d['tb_icon_id'] && 'image/png' === get_post_mime_type( absint( $d['tb_icon_id'] ) ) ? absint( $d['tb_icon_id'] ) : 0,
			'tb_text_color' => self::color( $d['tb_text_color'], $def['tb_text_color'] ),
			'tb_text'       => wp_kses( (string) $d['tb_text'], self::allowed_html() ),
			'tb_effect'     => array_key_exists( $d['tb_effect'], self::effects() ) ? $d['tb_effect'] : 'slide',
			'tb_speed'      => max( 1, min( 60, (int) $d['tb_speed'] ) ),
			'tb_countdown'  => (bool) $d['tb_countdown'],
			'tb_link'       => esc_url_raw( (string) $d['tb_link'] ),
			'tb_new_tab'    => (bool) $d['tb_new_tab'],
			'pp_enabled'    => (bool) $d['pp_enabled'],
			'pp_image_id'   => absint( $d['pp_image_id'] ),
			'pp_fit'        => array_key_exists( $d['pp_fit'], self::image_fits() ) ? $d['pp_fit'] : 'cover',
			'pp_pos'        => array_key_exists( $d['pp_pos'], self::image_positions() ) ? $d['pp_pos'] : 'center center',
			'pp_repeat'     => (bool) $d['pp_repeat'],
			'pp_repeat_dir' => in_array( $d['pp_repeat_dir'], array( 'x', 'y', 'both' ), true ) ? $d['pp_repeat_dir'] : 'both',
			'pp_bg'         => self::color( $d['pp_bg'], $def['pp_bg'] ),
			'pp_link'       => esc_url_raw( (string) $d['pp_link'] ),
			'pp_new_tab'    => (bool) $d['pp_new_tab'],
			'pp_delay'      => max( 0, min( 120, (int) $d['pp_delay'] ) ),
			'pp_freq'       => in_array( $d['pp_freq'], array( 'session', 'day', 'always' ), true ) ? $d['pp_freq'] : 'session',
			'fi_enabled'    => (bool) $d['fi_enabled'],
			'fi_image_id'   => absint( $d['fi_image_id'] ),
			'fi_link'       => esc_url_raw( (string) $d['fi_link'] ),
			'fi_new_tab'    => (bool) $d['fi_new_tab'],
		);
	}

	/**
	 * HTML allowed in the top bar text.
	 *
	 * @param bool $links Keep links.
	 * @return array
	 */
	public static function allowed_html( $links = true ) {
		$tags = array(
			'p'      => array( 'style' => true ),
			'br'     => array(),
			'span'   => array( 'style' => true ),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'u'      => array(),
			's'      => array(),
			'del'    => array(),
		);
		if ( $links ) {
			$tags['a'] = array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			);
		}
		return $tags;
	}

	/**
	 * Splits the top bar text into lines. Each paragraph or line break in
	 * the editor is one line.
	 *
	 * @param string $html  Saved editor content.
	 * @param bool   $links Keep links inside lines.
	 * @return string[] Safe HTML lines.
	 */
	public static function lines( $html, $links = true ) {
		$html  = str_replace( array( "\r\n", "\r" ), "\n", (string) $html );
		$html  = preg_replace( '#<br\s*/?>#i', "\n", $html );
		$html  = preg_replace( '#</p>#i', "\n", $html );
		$html  = preg_replace( '#<p(\s[^>]*)?>#i', '', $html );
		$lines = array();
		foreach ( explode( "\n", $html ) as $line ) {
			$line = trim( force_balance_tags( wp_kses( $line, self::allowed_html( $links ) ) ) );
			if ( '' !== trim( str_replace( '&nbsp;', '', wp_strip_all_tags( $line ) ) ) ) {
				$lines[] = $line;
			}
		}
		return $lines;
	}

	/**
	 * Hex colour or the fallback.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Fallback colour.
	 * @return string
	 */
	private static function color( $value, $fallback ) {
		$hex = sanitize_hex_color( (string) $value );
		return $hex ? $hex : $fallback;
	}

	/**
	 * Whole pixel value within limits.
	 *
	 * @param mixed $value    Raw value.
	 * @param int   $min      Minimum.
	 * @param int   $max      Maximum.
	 * @param int   $fallback Used when empty.
	 * @return int
	 */
	private static function px( $value, $min, $max, $fallback ) {
		$value = absint( $value );
		return $value ? max( $min, min( $max, $value ) ) : $fallback;
	}

	/* ---------------------------------------------------------------------
	 * Which campaign is shown
	 * ------------------------------------------------------------------- */

	/**
	 * Whether a kind is switched on in the settings.
	 *
	 * @param string $kind topbar|popup|floating.
	 * @return bool
	 */
	public static function kind_on( $kind ) {
		return (bool) RDSCO_PD_Settings::get( 'promo_' . $kind );
	}

	/**
	 * Whether a campaign has usable content for a kind.
	 *
	 * @param array  $c    Campaign.
	 * @param string $kind topbar|popup|floating.
	 * @return bool
	 */
	public static function has_content( array $c, $kind ) {
		switch ( $kind ) {
			case 'topbar':
				return $c['tb_enabled'] && self::lines( $c['tb_text'] );
			case 'popup':
				return $c['pp_enabled'] && $c['pp_image_id'] && wp_get_attachment_image_url( $c['pp_image_id'], 'full' );
			case 'floating':
				return $c['fi_enabled'] && $c['fi_image_id'] && wp_get_attachment_image_url( $c['fi_image_id'], 'full' );
		}
		return false;
	}

	/**
	 * The running campaign shown for a kind: the newest one with content.
	 *
	 * @param string $kind topbar|popup|floating.
	 * @return array|null
	 */
	public function pick( $kind ) {
		if ( array_key_exists( $kind, $this->picked ) ) {
			return $this->picked[ $kind ];
		}
		$best = null;
		if ( self::kind_on( $kind ) && ! ( 'topbar' !== $kind && function_exists( 'is_checkout' ) && is_checkout() ) ) {
			$now = time();
			foreach ( RDSCO_PD_Campaigns::live() as $c ) {
				if ( 'active' !== RDSCO_PD_Campaigns::status( $c, $now ) || ! self::has_content( $c, $kind ) ) {
					continue;
				}
				if ( ! $best || array( $c['created'], $c['id'] ) > array( $best['created'], $best['id'] ) ) {
					$best = $c;
				}
			}
		}
		$this->picked[ $kind ] = $best;
		return $best;
	}

	/* ---------------------------------------------------------------------
	 * Storefront output
	 * ------------------------------------------------------------------- */

	/**
	 * Loads the script and the size rules when something will show.
	 */
	public function enqueue() {
		if ( ! $this->pick( 'topbar' ) && ! $this->pick( 'popup' ) && ! $this->pick( 'floating' ) ) {
			return;
		}
		wp_enqueue_script( 'rdsco-pd-frontend', RDSCO_PD_URL . 'assets/js/frontend.js', array(), RDSCO_PD_VERSION, true );
		wp_localize_script(
			'rdsco-pd-frontend',
			'rdscoPdFront',
			array(
				'endsIn' => __( 'Ends in', 'rdsco-pro-discount' ),
				'day'    => _x( 'd', 'short for days in the countdown', 'rdsco-pro-discount' ),
			)
		);
		$s   = RDSCO_PD_Settings::all();
		$css = sprintf(
			'.rdsco-pd-topbar{height:%1$dpx;--rdsco-pd-tb-h:%1$dpx}.rdsco-pd-popup{width:%4$dpx;height:%5$dpx}.rdsco-pd-float img{max-width:%10$dpx;max-height:%11$dpx}'
			. '@media (max-width:1024px){.rdsco-pd-topbar{height:%2$dpx;--rdsco-pd-tb-h:%2$dpx}.rdsco-pd-popup{width:%6$dpx;height:%7$dpx}}'
			. '@media (max-width:767px){.rdsco-pd-topbar{height:%3$dpx;--rdsco-pd-tb-h:%3$dpx}.rdsco-pd-popup{width:%8$dpx;height:%9$dpx}}',
			$s['tb_h_desktop'],
			$s['tb_h_tablet'],
			$s['tb_h_mobile'],
			$s['pp_w_desktop'],
			$s['pp_h_desktop'],
			$s['pp_w_tablet'],
			$s['pp_h_tablet'],
			$s['pp_w_mobile'],
			$s['pp_h_mobile'],
			$s['fi_max_w'],
			$s['fi_max_h']
		);
		wp_add_inline_style( 'rdsco-pd-frontend', $css );
	}

	/**
	 * CSS background for the top bar.
	 *
	 * @param array $c Campaign.
	 * @return string
	 */
	public static function topbar_background( array $c ) {
		$css = 'background-color:' . $c['tb_color'] . ';';
		if ( 'gradient' === $c['tb_bg'] ) {
			$css .= sprintf( 'background-image:linear-gradient(%ddeg,%s,%s);', $c['tb_grad_angle'], $c['tb_grad_from'], $c['tb_grad_to'] );
		}
		return $css;
	}

	/**
	 * CSS for the top bar's image layer, which sits over the background
	 * colour so its transparency can be set. Empty when there is no image.
	 *
	 * @param array $c Campaign.
	 * @return string
	 */
	public static function topbar_image_layer( array $c ) {
		if ( 'image' !== $c['tb_bg'] || ! $c['tb_image_id'] ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $c['tb_image_id'], 'full' );
		if ( ! $url ) {
			return '';
		}
		$map = array(
			'x'    => 'repeat-x',
			'y'    => 'repeat-y',
			'both' => 'repeat',
		);
		return 'background-image:url("' . esc_url( $url ) . '");'
			. 'background-size:' . (int) $c['tb_img_width'] . '% auto;'
			. 'background-repeat:' . ( $c['tb_repeat'] ? $map[ $c['tb_repeat_dir'] ] : 'no-repeat' ) . ';'
			. 'background-position:' . ( $c['tb_repeat'] ? 'left center' : 'center' ) . ';'
			. 'opacity:' . round( $c['tb_img_opacity'] / 100, 2 ) . ';';
	}

	/**
	 * The top bar's left icon, or ''.
	 *
	 * @param array $c Campaign.
	 * @return string
	 */
	private static function topbar_icon( array $c ) {
		if ( ! $c['tb_icon'] || ! $c['tb_icon_id'] ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $c['tb_icon_id'], 'medium' );
		return $url ? '<span class="rdsco-pd-topbar__icon"><img src="' . esc_url( $url ) . '" alt="" /></span>' : '';
	}

	/**
	 * Link attributes.
	 *
	 * @param string $url     URL.
	 * @param bool   $new_tab Open in a new tab.
	 * @return string
	 */
	private static function link_attrs( $url, $new_tab ) {
		return ' href="' . esc_url( $url ) . '"' . ( $new_tab ? ' target="_blank" rel="noopener"' : '' );
	}

	/**
	 * Data attributes for the time window, so cached pages still hide
	 * a promotion once its campaign has ended.
	 *
	 * @param array  $c    Campaign.
	 * @param string $kind Kind.
	 * @return string
	 */
	private static function window_attrs( array $c, $kind ) {
		return sprintf(
			' data-rdsco-pd-promo="%s" data-id="%d" data-end="%d"',
			esc_attr( $kind ),
			(int) $c['id'],
			$c['no_end'] ? 0 : (int) $c['end']
		);
	}

	/**
	 * Prints the top bar at the very top of the page.
	 */
	public function print_topbar() {
		if ( $this->topbar_done ) {
			return;
		}
		$c = $this->pick( 'topbar' );
		if ( ! $c ) {
			return;
		}
		$this->topbar_done = true;
		$html              = self::topbar_html( $c );
		if ( doing_action( 'wp_footer' ) ) {
			// Theme has no wp_body_open: the script moves the bar to the top.
			$html = str_replace( 'id="rdsco-pd-topbar"', 'id="rdsco-pd-topbar" data-move', $html );
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		wp_print_inline_script_tag( 'try{if(sessionStorage.getItem("rdsco_pd_tb_' . (int) $c['id'] . '")){var b=document.getElementById("rdsco-pd-topbar");b&&b.parentNode.removeChild(b);}}catch(e){}' );
	}

	/**
	 * Top bar markup.
	 *
	 * @param array $c Campaign.
	 * @return string
	 */
	public static function topbar_html( array $c ) {
		$linked = '' !== $c['tb_link'];
		$lines  = self::lines( $c['tb_text'], ! $linked );
		$html   = '';
		foreach ( $lines as $i => $line ) {
			$html .= '<div class="rdsco-pd-topbar__line' . ( 0 === $i ? ' is-active' : '' ) . '"' . ( $i ? ' aria-hidden="true"' : '' ) . '><span class="rdsco-pd-topbar__text">' . $line . '</span></div>';
		}
		$countdown = '';
		if ( $c['tb_countdown'] && ! $c['no_end'] && $c['end'] ) {
			$countdown = '<span class="rdsco-pd-topbar__countdown" data-countdown="' . (int) $c['end'] . '">'
				. esc_html__( 'Ends in', 'rdsco-pro-discount' ) . ' <b>' . esc_html( self::remaining( $c['end'] - time() ) ) . '</b></span>';
		}
		$tag   = $linked ? 'a' : 'div';
		$attrs = $linked ? self::link_attrs( $c['tb_link'], $c['tb_new_tab'] ) : '';
		$layer = self::topbar_image_layer( $c );
		$layer = $layer ? '<span class="rdsco-pd-topbar__bg" aria-hidden="true" style="' . esc_attr( $layer ) . '"></span>' : '';
		return sprintf(
			'<div id="rdsco-pd-topbar" class="rdsco-pd-topbar rdsco-pd-fx-%1$s rdsco-pd-topbar--%11$s" role="region" aria-label="%2$s" style="%3$s"%4$s data-speed="%5$d">'
			. '%12$s<%6$s class="rdsco-pd-topbar__inner"%7$s>%13$s<div class="rdsco-pd-topbar__lines">%8$s</div>%9$s</%6$s>'
			. '<button type="button" class="rdsco-pd-topbar__close" data-close aria-label="%10$s">&times;</button></div>',
			esc_attr( $c['tb_effect'] ),
			esc_attr( $c['title'] ),
			esc_attr( self::topbar_background( $c ) . 'color:' . $c['tb_text_color'] . ';' ),
			self::window_attrs( $c, 'topbar' ),
			(int) $c['tb_speed'],
			$tag,
			$attrs,
			$html,
			$countdown,
			esc_attr__( 'Close', 'rdsco-pro-discount' ),
			esc_attr( $c['tb_align'] ),
			$layer,
			self::topbar_icon( $c )
		);
	}

	/**
	 * Time left as "2d 04:12:33".
	 *
	 * @param int $seconds Seconds left.
	 * @return string
	 */
	public static function remaining( $seconds ) {
		$seconds = max( 0, (int) $seconds );
		$days    = intdiv( $seconds, DAY_IN_SECONDS );
		$rest    = $seconds % DAY_IN_SECONDS;
		$clock   = sprintf( '%02d:%02d:%02d', intdiv( $rest, 3600 ), intdiv( $rest % 3600, 60 ), $rest % 60 );
		return $days ? $days . _x( 'd', 'short for days in the countdown', 'rdsco-pro-discount' ) . ' ' . $clock : $clock;
	}

	/**
	 * CSS for the popup image.
	 *
	 * @param array $c Campaign.
	 * @return string
	 */
	public static function popup_background( array $c ) {
		$url = $c['pp_image_id'] ? wp_get_attachment_image_url( $c['pp_image_id'], 'full' ) : '';
		$map = array(
			'x'    => 'repeat-x',
			'y'    => 'repeat-y',
			'both' => 'repeat',
		);
		return 'background-color:' . $c['pp_bg'] . ';'
			. ( $url ? 'background-image:url("' . esc_url( $url ) . '");' : '' )
			. 'background-size:' . $c['pp_fit'] . ';background-position:' . $c['pp_pos'] . ';'
			. 'background-repeat:' . ( $c['pp_repeat'] ? $map[ $c['pp_repeat_dir'] ] : 'no-repeat' ) . ';';
	}

	/**
	 * Prints the popup and the floating icon; also the top bar for themes
	 * without the wp_body_open hook (the script moves it to the top).
	 */
	public function print_footer() {
		if ( ! $this->topbar_done ) {
			$this->print_topbar();
		}

		$c = $this->pick( 'popup' );
		if ( $c ) {
			$alt   = trim( (string) get_post_meta( $c['pp_image_id'], '_wp_attachment_image_alt', true ) );
			$alt   = '' !== $alt ? $alt : $c['title'];
			$tag   = '' !== $c['pp_link'] ? 'a' : 'div';
			$attrs = '' !== $c['pp_link'] ? self::link_attrs( $c['pp_link'], $c['pp_new_tab'] ) : ' role="img"';
			printf(
				'<dialog id="rdsco-pd-popup" class="rdsco-pd-popup" aria-label="%1$s"%2$s data-delay="%3$d" data-freq="%4$s">'
				. '<%5$s class="rdsco-pd-popup__media"%6$s style="%7$s" aria-label="%8$s"></%5$s>'
				. '<button type="button" class="rdsco-pd-popup__close" data-close aria-label="%9$s">&times;</button></dialog>',
				esc_attr( $c['title'] ),
				self::window_attrs( $c, 'popup' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in window_attrs().
				(int) $c['pp_delay'],
				esc_attr( $c['pp_freq'] ),
				$tag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed tag name.
				$attrs, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in link_attrs().
				esc_attr( self::popup_background( $c ) ),
				esc_attr( $alt ),
				esc_attr__( 'Close', 'rdsco-pro-discount' )
			);
		}

		$c = $this->pick( 'floating' );
		if ( $c ) {
			$img = wp_get_attachment_image(
				$c['fi_image_id'],
				'medium',
				false,
				array(
					'alt'      => $c['title'],
					'loading'  => 'lazy',
					'decoding' => 'async',
				)
			);
			$pos = RDSCO_PD_Settings::get( 'fi_position' );
			printf(
				'<div id="rdsco-pd-float" class="rdsco-pd-float rdsco-pd-float--%1$s"%2$s>%3$s<button type="button" class="rdsco-pd-float__close" data-close aria-label="%4$s">&times;</button></div>',
				esc_attr( $pos ),
				self::window_attrs( $c, 'floating' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in window_attrs().
				'' !== $c['fi_link'] ? '<a' . self::link_attrs( $c['fi_link'], $c['fi_new_tab'] ) . '>' . $img . '</a>' : $img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup and escaped link.
				esc_attr__( 'Close', 'rdsco-pro-discount' )
			);
		}
	}
}
