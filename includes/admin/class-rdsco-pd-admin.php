<?php
/**
 * Admin pages and form handlers.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin menu, pages, assets and actions.
 */
class RDSCO_PD_Admin {

	const CAP = 'manage_woocommerce';

	/**
	 * Single instance.
	 *
	 * @var RDSCO_PD_Admin|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance.
	 *
	 * @return RDSCO_PD_Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ), 20 );
		add_action( 'admin_post_rdsco_pd_save_campaign', array( $this, 'save_campaign' ) );
		add_action( 'admin_post_rdsco_pd_campaign_action', array( $this, 'campaign_action' ) );
		add_action( 'admin_post_rdsco_pd_save_settings', array( $this, 'save_settings' ) );
		add_action( 'admin_post_rdsco_pd_export_csv', array( $this, 'export_csv' ) );
		add_action( 'wp_ajax_rdsco_pd_toggle_campaign', array( $this, 'ajax_toggle_campaign' ) );
	}

	/**
	 * Turns a campaign on or off from the campaign list switch.
	 */
	public function ajax_toggle_campaign() {
		check_ajax_referer( 'rdsco_pd_toggle', 'nonce' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'rdsco-pro-discount' ) ), 403 );
		}
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! RDSCO_PD_Campaigns::get( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Campaign not found.', 'rdsco-pro-discount' ) ), 404 );
		}
		RDSCO_PD_Campaigns::set_enabled( $id, ! empty( $_POST['enabled'] ) );
		$c      = RDSCO_PD_Campaigns::get( $id );
		$status = RDSCO_PD_Campaigns::status( $c );
		wp_send_json_success(
			array(
				'enabled' => (bool) $c['enabled'],
				'status'  => $status,
				'label'   => RDSCO_PD_Campaigns::status_label( $status ),
				'href'    => self::action_url( $c['enabled'] ? 'pause' : 'resume', $id ),
			)
		);
	}

	/**
	 * Admin menu.
	 */
	public function menu() {
		$svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M10.6 1.5H17a1.5 1.5 0 0 1 1.5 1.5v6.4a1.5 1.5 0 0 1-.44 1.06l-7.6 7.6a1.5 1.5 0 0 1-2.12 0L1.94 11.66a1.5 1.5 0 0 1 0-2.12l7.6-7.6A1.5 1.5 0 0 1 10.6 1.5zM14.5 4a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3zM7.2 8.6a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm3.6 2.8a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm.9-3.3-4.3 4.3.7.7 4.3-4.3z"/></svg>';
		$icon = 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		add_menu_page( __( 'Woo Pro Discounts', 'rdsco-pro-discount' ), __( 'Woo Pro Discounts', 'rdsco-pro-discount' ), self::CAP, 'rdsco-pd', array( $this, 'page_dashboard' ), $icon, 56 );
		add_submenu_page( 'rdsco-pd', __( 'Dashboard', 'rdsco-pro-discount' ), __( 'Dashboard', 'rdsco-pro-discount' ), self::CAP, 'rdsco-pd', array( $this, 'page_dashboard' ) );
		add_submenu_page( 'rdsco-pd', __( 'Campaigns', 'rdsco-pro-discount' ), __( 'Campaigns', 'rdsco-pro-discount' ), self::CAP, 'rdsco-pd-campaigns', array( $this, 'page_campaigns' ) );
		add_submenu_page( 'rdsco-pd', __( 'Add new campaign', 'rdsco-pro-discount' ), __( 'Add new', 'rdsco-pro-discount' ), self::CAP, 'rdsco-pd-edit', array( $this, 'page_edit' ) );
		add_submenu_page( 'rdsco-pd', __( 'Reports', 'rdsco-pro-discount' ), __( 'Reports', 'rdsco-pro-discount' ), self::CAP, 'rdsco-pd-reports', array( $this, 'page_reports' ) );
		add_submenu_page( 'rdsco-pd', __( 'Settings', 'rdsco-pro-discount' ), __( 'Settings', 'rdsco-pro-discount' ), self::CAP, 'rdsco-pd-settings', array( $this, 'page_settings' ) );
	}

	/**
	 * Whether the current screen is one of ours.
	 *
	 * @return string Page slug or ''.
	 */
	private function current_page() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return 0 === strpos( $page, 'rdsco-pd' ) ? $page : '';
	}

	/**
	 * Styles and scripts on our pages only.
	 */
	public function assets() {
		$page = $this->current_page();
		if ( '' === $page ) {
			return;
		}
		wp_enqueue_style( 'rdsco-pd-admin', RDSCO_PD_URL . 'assets/css/admin.css', array(), RDSCO_PD_VERSION );
		$deps = array( 'jquery' );
		if ( 'rdsco-pd-edit' === $page ) {
			if ( wp_script_is( 'selectWoo', 'registered' ) ) {
				$deps[] = 'selectWoo';
				wp_enqueue_style( 'woocommerce_admin_styles' );
			}
		}
		if ( in_array( $page, array( 'rdsco-pd-edit', 'rdsco-pd-settings' ), true ) ) {
			wp_enqueue_media();
		}
		if ( 'rdsco-pd-edit' === $page ) {
			wp_enqueue_style( 'wp-color-picker' );
			$deps[] = 'wp-color-picker';
		}
		wp_enqueue_script( 'rdsco-pd-admin', RDSCO_PD_URL . 'assets/js/admin.js', $deps, RDSCO_PD_VERSION, true );
		wp_localize_script(
			'rdsco-pd-admin',
			'rdscoPd',
			array(
				'currency'      => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				'chooseBadge'   => __( 'Choose a PNG badge', 'rdsco-pro-discount' ),
				'useBadge'      => __( 'Use this badge', 'rdsco-pro-discount' ),
				'searchCats'    => __( 'Search categories…', 'rdsco-pro-discount' ),
				'confirmDelete' => __( 'Delete this campaign? Its sales history stays in the reports.', 'rdsco-pro-discount' ),
				'sales'         => __( 'Sales', 'rdsco-pro-discount' ),
				'orders'        => __( 'Orders', 'rdsco-pro-discount' ),
				'discount'      => __( 'Discount given', 'rdsco-pro-discount' ),
				'chooseImage'   => __( 'Choose an image', 'rdsco-pro-discount' ),
				'useImage'      => __( 'Use this image', 'rdsco-pro-discount' ),
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'toggleNonce'   => wp_create_nonce( 'rdsco_pd_toggle' ),
				'toggleFailed'  => __( 'Could not change the campaign. Please reload the page and try again.', 'rdsco-pro-discount' ),
				/* translators: 1: width in pixels, 2: height in pixels. */
				'popupSize'     => __( 'Popup size: %1$d × %2$d px', 'rdsco-pro-discount' ),
				'previewEmpty'  => __( 'Type the top bar text above to see it here.', 'rdsco-pro-discount' ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Pages
	 * ------------------------------------------------------------------- */

	/**
	 * Loads a view file.
	 *
	 * @param string $view View name.
	 * @param array  $vars Variables for the view.
	 */
	private function view( $view, array $vars = array() ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'rdsco-pro-discount' ) );
		}
		extract( $vars ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		include RDSCO_PD_DIR . 'includes/admin/views/' . $view . '.php';
	}

	/**
	 * Dashboard.
	 */
	public function page_dashboard() {
		$this->view( 'dashboard' );
	}

	/**
	 * Campaign list.
	 */
	public function page_campaigns() {
		$this->view( 'campaigns' );
	}

	/**
	 * Add / edit campaign.
	 */
	public function page_edit() {
		$id       = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$campaign = $id ? RDSCO_PD_Campaigns::get( $id ) : null;
		if ( ! $campaign ) {
			$campaign = RDSCO_PD_Campaigns::defaults();
		}
		$this->view( 'edit', array( 'campaign' => $campaign ) );
	}

	/**
	 * Reports.
	 */
	public function page_reports() {
		$this->view( 'reports' );
	}

	/**
	 * Settings.
	 */
	public function page_settings() {
		$this->view( 'settings' );
	}

	/* ---------------------------------------------------------------------
	 * Helpers used by the views
	 * ------------------------------------------------------------------- */

	/**
	 * URL of one of our pages.
	 *
	 * @param string $page Page slug suffix ('' for the dashboard).
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $page = '', array $args = array() ) {
		$slug = '' === $page ? 'rdsco-pd' : 'rdsco-pd-' . $page;
		return add_query_arg( array_merge( array( 'page' => $slug ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * URL of a campaign action (pause, resume, duplicate, delete).
	 *
	 * @param string $do Action.
	 * @param int    $id Campaign id.
	 * @return string
	 */
	public static function action_url( $do, $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=rdsco_pd_campaign_action&do=' . $do . '&id=' . absint( $id ) ), 'rdsco_pd_campaign_' . $do . '_' . absint( $id ) );
	}

	/**
	 * Formats a timestamp in the site timezone.
	 *
	 * @param int $ts Unix time.
	 * @return string
	 */
	public static function date( $ts ) {
		return $ts ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) : '—';
	}

	/**
	 * Value for a datetime-local input.
	 *
	 * @param int $ts Unix time.
	 * @return string
	 */
	public static function input_date( $ts ) {
		return $ts ? wp_date( 'Y-m-d\TH:i', $ts ) : '';
	}

	/**
	 * Parses a datetime-local value in the site timezone.
	 *
	 * @param string $value Input value.
	 * @return int Unix time, or 0.
	 */
	public static function parse_date( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return 0;
		}
		try {
			return ( new DateTimeImmutable( $value, wp_timezone() ) )->getTimestamp();
		} catch ( Exception $e ) {
			return 0;
		}
	}

	/**
	 * Short summary lines of what a campaign discounts.
	 *
	 * @param array $c Campaign.
	 * @return string[] Plain text lines.
	 */
	public static function summary_lines( array $c ) {
		$lines = array();
		if ( 'tiered' === $c['method'] ) {
			$scope = array(
				'all'    => __( 'All products', 'rdsco-pro-discount' ),
				/* translators: %s: category names. */
				'only'   => sprintf( __( 'Only: %s', 'rdsco-pro-discount' ), RDSCO_PD_Campaigns::cat_names( $c['tier_cats'] ) ),
				/* translators: %s: category names. */
				'except' => sprintf( __( 'All except: %s', 'rdsco-pro-discount' ), RDSCO_PD_Campaigns::cat_names( $c['excluded_cats'] ) ),
			);
			$lines[] = $scope[ $c['scope'] ];
			$tiers   = array();
			foreach ( $c['tiers'] as $t ) {
				$from    = 'amount' === $c['tier_basis'] ? wp_strip_all_tags( wc_price( $t['from'] ) ) : sprintf( '%s×', number_format_i18n( $t['from'] ) );
				$tiers[] = $from . ' → ' . RDSCO_PD_Campaigns::amount_text( $t['type'], $t['amount'] );
			}
			/* translators: %s: list of tiers. */
			$lines[] = sprintf( __( 'Tiered: %s', 'rdsco-pro-discount' ), implode( ' · ', $tiers ) );
			return $lines;
		}
		if ( 'only' === $c['scope'] ) {
			foreach ( $c['rules'] as $rule ) {
				$lines[] = RDSCO_PD_Campaigns::cat_names( $rule['cats'] ) . ' → ' . RDSCO_PD_Campaigns::amount_text( $rule['type'], $rule['amount'] );
			}
			return $lines;
		}
		$amount = RDSCO_PD_Campaigns::amount_text( $c['simple_type'], $c['simple_amount'] );
		if ( 'all' === $c['scope'] ) {
			$lines[] = __( 'All products', 'rdsco-pro-discount' ) . ' → ' . $amount;
		} else {
			/* translators: 1: excluded categories, 2: discount. */
			$lines[] = sprintf( __( 'All except %1$s → %2$s', 'rdsco-pro-discount' ), RDSCO_PD_Campaigns::cat_names( $c['excluded_cats'] ), $amount );
		}
		return $lines;
	}

	/**
	 * Product category options for a select, with nesting shown by dashes.
	 *
	 * @param int[] $selected Selected ids.
	 * @return string HTML options.
	 */
	public static function category_options( array $selected ) {
		static $terms = null;
		if ( null === $terms ) {
			$terms = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => false,
					'orderby'    => 'name',
				)
			);
			$terms = is_wp_error( $terms ) ? array() : $terms;
		}
		$children = array();
		foreach ( $terms as $t ) {
			$children[ (int) $t->parent ][] = $t;
		}
		$html = '';
		$walk = static function ( $parent, $depth ) use ( &$walk, &$html, $children, $selected ) {
			foreach ( $children[ $parent ] ?? array() as $t ) {
				$html .= sprintf(
					'<option value="%d"%s>%s%s</option>',
					(int) $t->term_id,
					selected( in_array( (int) $t->term_id, $selected, true ), true, false ),
					esc_html( str_repeat( '— ', $depth ) ),
					esc_html( $t->name )
				);
				$walk( (int) $t->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );
		return $html;
	}

	/* ---------------------------------------------------------------------
	 * Handlers
	 * ------------------------------------------------------------------- */

	/**
	 * Stops unless the user may manage the shop.
	 */
	private function guard() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'rdsco-pro-discount' ) );
		}
	}

	/**
	 * Saves a campaign from the edit form.
	 */
	public function save_campaign() {
		$this->guard();
		check_admin_referer( 'rdsco_pd_save_campaign' );
		$in = isset( $_POST['campaign'] ) && is_array( $_POST['campaign'] ) ? wp_unslash( $_POST['campaign'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned in RDSCO_PD_Campaigns::normalize().

		$data = array(
			'id'               => absint( $in['id'] ?? 0 ),
			'title'            => $in['title'] ?? '',
			'note'             => $in['note'] ?? '',
			'post_status'      => ( isset( $_POST['save_as'] ) && 'draft' === $_POST['save_as'] ) ? 'draft' : 'publish',
			'enabled'          => ! empty( $in['enabled'] ),
			'start'            => self::parse_date( $in['start'] ?? '' ),
			'end'              => self::parse_date( $in['end'] ?? '' ),
			'no_end'           => ! empty( $in['no_end'] ),
			'method'           => $in['method'] ?? 'simple',
			'scope'            => $in['scope'] ?? 'only',
			'simple_type'      => $in['simple_type'] ?? 'percent',
			'simple_amount'    => $in['simple_amount'] ?? 0,
			'rules'            => array_values( (array) ( $in['rules'] ?? array() ) ),
			'excluded_cats'    => (array) ( $in['excluded_cats'] ?? array() ),
			'tier_cats'        => (array) ( $in['tier_cats'] ?? array() ),
			'tier_basis'       => $in['tier_basis'] ?? 'qty',
			'tier_count'       => $in['tier_count'] ?? 'quantity',
			'tiers'            => array_values( (array) ( $in['tiers'] ?? array() ) ),
			'tier_message'     => ! empty( $in['tier_message'] ),
			'tier_table'       => ! empty( $in['tier_table'] ),
			'include_children' => ! empty( $in['include_children'] ),
			'skip_on_sale'     => ! empty( $in['skip_on_sale'] ),
			'badge_id'         => absint( $in['badge_id'] ?? 0 ),
			'badge_position'   => $in['badge_position'] ?? '',
		) + RDSCO_PD_Promos::from_input( $in );
		if ( ! $data['start'] ) {
			$data['start'] = time();
		}

		$error = '';
		if ( ! $data['no_end'] && ( ! $data['end'] || $data['end'] <= $data['start'] ) ) {
			$error = 'dates';
		}
		$clean = RDSCO_PD_Campaigns::normalize( $data );
		if ( ! $error && 'simple' === $clean['method'] && 'only' === $clean['scope'] && ! $clean['rules'] ) {
			$error = 'rules';
		}
		if ( ! $error && 'simple' === $clean['method'] && 'only' !== $clean['scope'] && $clean['simple_amount'] <= 0 ) {
			$error = 'amount';
		}
		if ( ! $error && 'tiered' === $clean['method'] && ! $clean['tiers'] ) {
			$error = 'tiers';
		}
		if ( ! $error && 'tiered' === $clean['method'] && 'only' === $clean['scope'] && ! $clean['tier_cats'] ) {
			$error = 'cats';
		}
		if ( $error ) {
			// Keep what was typed as a draft so nothing is lost.
			$data['post_status'] = 'draft';
		}

		$id = RDSCO_PD_Campaigns::save( $data );
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		wp_safe_redirect(
			self::url(
				'edit',
				array(
					'id'  => $id,
					'msg' => $error ? 'err_' . $error : 'saved',
				)
			)
		);
		exit;
	}

	/**
	 * Pause, resume, duplicate or delete a campaign.
	 */
	public function campaign_action() {
		$this->guard();
		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'rdsco_pd_campaign_' . $do . '_' . $id );
		$msg = '';
		switch ( $do ) {
			case 'pause':
				RDSCO_PD_Campaigns::set_enabled( $id, false );
				$msg = 'paused';
				break;
			case 'resume':
				RDSCO_PD_Campaigns::set_enabled( $id, true );
				$msg = 'resumed';
				break;
			case 'duplicate':
				$new = RDSCO_PD_Campaigns::duplicate( $id );
				if ( $new && ! is_wp_error( $new ) ) {
					wp_safe_redirect(
						self::url(
							'edit',
							array(
								'id'  => $new,
								'msg' => 'duplicated',
							)
						)
					);
					exit;
				}
				break;
			case 'delete':
				RDSCO_PD_Campaigns::delete( $id );
				$msg = 'deleted';
				break;
		}
		wp_safe_redirect( self::url( 'campaigns', array( 'msg' => $msg ) ) );
		exit;
	}

	/**
	 * Saves the settings page.
	 */
	public function save_settings() {
		$this->guard();
		check_admin_referer( 'rdsco_pd_save_settings' );
		$in = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned in RDSCO_PD_Settings::save().
		RDSCO_PD_Settings::save( $in );
		RDSCO_PD_Campaigns::flush_cache();
		wp_safe_redirect( self::url( 'settings', array( 'msg' => 'saved' ) ) );
		exit;
	}

	/**
	 * Report filters from the request, with defaults.
	 *
	 * @param array $src Request data.
	 * @return array Keys: campaign (array|null), id, from, to, statuses, status_key.
	 */
	public static function report_filters( array $src ) {
		$campaigns = RDSCO_PD_Campaigns::all();
		$id        = isset( $src['campaign'] ) ? absint( $src['campaign'] ) : 0;
		$campaign  = null;
		foreach ( $campaigns as $c ) {
			if ( $c['id'] === $id ) {
				$campaign = $c;
			}
		}
		if ( ! $campaign ) {
			foreach ( $campaigns as $c ) {
				if ( 'active' === RDSCO_PD_Campaigns::status( $c ) ) {
					$campaign = $c;
					break;
				}
			}
		}
		if ( ! $campaign && $campaigns ) {
			$campaign = $campaigns[0];
		}
		$today   = wp_date( 'Y-m-d' );
		$re      = '/^\d{4}-\d{2}-\d{2}$/';
		$default = $campaign && $campaign['start'] ? wp_date( 'Y-m-d', $campaign['start'] ) : wp_date( 'Y-m-d', time() - 29 * DAY_IN_SECONDS );
		$from    = isset( $src['from'] ) && preg_match( $re, (string) $src['from'] ) ? (string) $src['from'] : $default;
		$end     = $campaign && ! $campaign['no_end'] && $campaign['end'] && $campaign['end'] < time() ? wp_date( 'Y-m-d', $campaign['end'] ) : $today;
		$to      = isset( $src['to'] ) && preg_match( $re, (string) $src['to'] ) ? (string) $src['to'] : $end;
		if ( $to < $from ) {
			$to = $from;
		}
		$key = isset( $src['statuses'] ) && in_array( $src['statuses'], array( 'paid', 'completed' ), true ) ? $src['statuses'] : RDSCO_PD_Settings::get( 'report_statuses' );
		return array(
			'campaigns'  => $campaigns,
			'campaign'   => $campaign,
			'id'         => $campaign ? $campaign['id'] : 0,
			'from'       => $from,
			'to'         => $to,
			'status_key' => $key,
			'statuses'   => 'completed' === $key ? array( 'completed' ) : array( 'completed', 'processing' ),
		);
	}

	/**
	 * Downloads the daily report as CSV.
	 */
	public function export_csv() {
		$this->guard();
		check_admin_referer( 'rdsco_pd_export_csv' );
		$f = self::report_filters( wp_unslash( $_GET ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is checked in report_filters().
		if ( ! $f['campaign'] ) {
			wp_die( esc_html__( 'No campaign to export.', 'rdsco-pro-discount' ) );
		}
		$rows = RDSCO_PD_Sales::daily( array( $f['id'] ), $f['from'], $f['to'], $f['statuses'] );
		$name = sanitize_file_name( 'campaign-' . $f['campaign']['title'] . '-' . $f['from'] . '-' . $f['to'] . '.csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fputcsv( $out, array( 'Date', 'Sales', 'Orders', 'Discount given' ), ',', '"', '' );
		foreach ( $rows as $r ) {
			fputcsv( $out, array( $r['day'], wc_format_decimal( $r['sales'], 2 ), $r['orders'], wc_format_decimal( $r['discount'], 2 ) ), ',', '"', '' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
