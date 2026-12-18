<?php
/**
 * General settings storage.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes the plugin's general settings.
 */
class RDSCO_PD_Settings {

	const OPTION = 'rdsco_pd_settings';

	/**
	 * Cached settings for this request.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default values. Every "show on" location is on by default.
	 *
	 * @return array
	 */
	public static function defaults() {
		return self::base_defaults() + RDSCO_PD_Promos::settings_defaults();
	}

	/**
	 * Defaults of the general (non-promotion) settings.
	 *
	 * @return array
	 */
	private static function base_defaults() {
		return array(
			'show_product'      => 1,
			'show_category'     => 1,
			'show_cart'         => 1,
			'show_checkout'     => 1,
			'label_format'      => 'save',
			'conflict'          => 'larger',
			'default_badge_id'  => 0,
			'badge_size'        => 64,
			'badge_position'    => 'top-right',
			'hide_sale_flash'   => 1,
			'update_interval'   => 6,
			'github_token'      => '',
			'auto_update'       => 0,
			'report_statuses'   => 'paid',
		);
	}

	/**
	 * All settings merged with the defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Saves settings after cleaning them.
	 *
	 * @param array $input Raw input.
	 */
	public static function save( array $input ) {
		$current = self::all();
		$clean   = array(
			'show_product'     => empty( $input['show_product'] ) ? 0 : 1,
			'show_category'    => empty( $input['show_category'] ) ? 0 : 1,
			'show_cart'        => empty( $input['show_cart'] ) ? 0 : 1,
			'show_checkout'    => empty( $input['show_checkout'] ) ? 0 : 1,
			'label_format'     => in_array( $input['label_format'] ?? '', array( 'save', 'minus', 'yousave' ), true ) ? $input['label_format'] : 'save',
			'conflict'         => in_array( $input['conflict'] ?? '', array( 'larger', 'newest' ), true ) ? $input['conflict'] : 'larger',
			'default_badge_id' => absint( $input['default_badge_id'] ?? 0 ),
			'badge_size'       => max( 16, min( 400, absint( $input['badge_size'] ?? 64 ) ) ),
			'badge_position'   => self::clean_position( $input['badge_position'] ?? 'top-right' ),
			'hide_sale_flash'  => empty( $input['hide_sale_flash'] ) ? 0 : 1,
			'update_interval'  => in_array( (int) ( $input['update_interval'] ?? 6 ), array( 1, 6, 12, 24 ), true ) ? (int) $input['update_interval'] : 6,
			'github_token'     => isset( $input['github_token'] ) && '' !== trim( (string) $input['github_token'] ) ? sanitize_text_field( wp_unslash( $input['github_token'] ) ) : $current['github_token'],
			'auto_update'      => empty( $input['auto_update'] ) ? 0 : 1,
			'report_statuses'  => in_array( $input['report_statuses'] ?? '', array( 'paid', 'completed' ), true ) ? $input['report_statuses'] : 'paid',
		);
		if ( ! empty( $input['github_token_clear'] ) ) {
			$clean['github_token'] = '';
		}
		$clean += RDSCO_PD_Promos::clean_settings( $input );
		update_option( self::OPTION, $clean );
		self::$cache = null;
	}

	/**
	 * Allowed badge positions.
	 *
	 * @return array
	 */
	public static function positions() {
		return array(
			'top-right'    => __( 'Top right', 'rdsco-pro-discount' ),
			'top-left'     => __( 'Top left', 'rdsco-pro-discount' ),
			'bottom-right' => __( 'Bottom right', 'rdsco-pro-discount' ),
			'bottom-left'  => __( 'Bottom left', 'rdsco-pro-discount' ),
		);
	}

	/**
	 * Cleans a badge position value.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function clean_position( $value ) {
		return array_key_exists( $value, self::positions() ) ? $value : 'top-right';
	}

	/**
	 * Order statuses counted as sales in reports.
	 *
	 * @return string[] Status slugs without the wc- prefix.
	 */
	public static function report_statuses() {
		return 'completed' === self::get( 'report_statuses' ) ? array( 'completed' ) : array( 'completed', 'processing' );
	}
}
