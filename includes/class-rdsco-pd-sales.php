<?php
/**
 * Sales tracking for reports.
 *
 * Each discounted order line is copied to a small table of our own, so
 * reports are fast and work with both order storage modes (HPOS and posts).
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

/**
 * Records campaign sales and answers report queries.
 */
class RDSCO_PD_Sales {

	const DB_VERSION        = '1';
	const DB_VERSION_OPTION = 'rdsco_pd_db_version';

	/**
	 * Single instance.
	 *
	 * @var RDSCO_PD_Sales|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance.
	 *
	 * @return RDSCO_PD_Sales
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
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_line_meta' ), 20, 4 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'sync_order_id' ), 20 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'sync_order' ), 20 );
		add_action( 'woocommerce_order_status_changed', array( $this, 'sync_order_id' ), 20 );
		add_action( 'woocommerce_delete_order', array( $this, 'delete_order_rows' ) );
		add_action( 'woocommerce_trash_order', array( $this, 'delete_order_rows' ) );
		add_action( 'woocommerce_untrash_order', array( $this, 'sync_order_id' ) );
		add_action( 'before_delete_post', array( $this, 'delete_order_post' ), 10, 2 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( $this, 'hidden_meta' ) );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'rdsco_pd_sales';
	}

	/**
	 * Creates or updates the table.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				order_id bigint(20) unsigned NOT NULL,
				item_id bigint(20) unsigned NOT NULL,
				campaign_id bigint(20) unsigned NOT NULL,
				product_id bigint(20) unsigned NOT NULL,
				rule_label varchar(191) NOT NULL DEFAULT '',
				qty int(11) NOT NULL DEFAULT 0,
				sales decimal(19,4) NOT NULL DEFAULT 0,
				discount decimal(19,4) NOT NULL DEFAULT 0,
				status varchar(32) NOT NULL DEFAULT '',
				order_date datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY order_id (order_id),
				KEY campaign_date (campaign_id, order_date)
			) {$charset};"
		);
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Installs the table after an update that needs it.
	 */
	public static function maybe_install() {
		if ( get_option( self::DB_VERSION_OPTION ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Hides our line item meta from admins and customers.
	 *
	 * @param string[] $keys Hidden keys.
	 * @return string[]
	 */
	public function hidden_meta( $keys ) {
		return array_merge( $keys, array( '_rdsco_pd_campaign', '_rdsco_pd_campaign_title', '_rdsco_pd_rule', '_rdsco_pd_base', '_rdsco_pd_unit' ) );
	}

	/**
	 * Copies the cart's discount note to the new order line.
	 *
	 * @param WC_Order_Item_Product $item     Order line.
	 * @param string                $cart_key Cart item key.
	 * @param array                 $values   Cart item.
	 * @param WC_Order              $order    Order.
	 */
	public function add_line_meta( $item, $cart_key, $values, $order ) {
		unset( $cart_key, $order );
		if ( empty( $values['rdsco_pd'] ) ) {
			return;
		}
		$note = $values['rdsco_pd'];
		$item->add_meta_data( '_rdsco_pd_campaign', (int) $note['campaign_id'], true );
		$item->add_meta_data( '_rdsco_pd_campaign_title', $note['campaign_title'], true );
		$item->add_meta_data( '_rdsco_pd_rule', $note['rule'], true );
		$item->add_meta_data( '_rdsco_pd_base', wc_format_decimal( $note['base'] ), true );
		$item->add_meta_data( '_rdsco_pd_unit', wc_format_decimal( $note['unit'] ), true );
	}

	/**
	 * Syncs an order by id.
	 *
	 * @param int $order_id Order id.
	 */
	public function sync_order_id( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order instanceof WC_Order && ! $order instanceof WC_Order_Refund ) {
			$this->sync_order( $order );
		}
	}

	/**
	 * Rewrites an order's rows and its saved-total meta.
	 *
	 * @param WC_Order $order Order.
	 */
	public function sync_order( $order ) {
		global $wpdb;
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$table = self::table();
		$wpdb->delete( $table, array( 'order_id' => $order->get_id() ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$created = $order->get_date_created();
		$date    = $created ? $created->date( 'Y-m-d H:i:s' ) : current_time( 'mysql' );
		$saved   = 0.0;
		$names   = array();

		foreach ( $order->get_items() as $item_id => $item ) {
			$campaign = (int) $item->get_meta( '_rdsco_pd_campaign' );
			if ( ! $campaign ) {
				continue;
			}
			$qty      = (int) $item->get_quantity();
			$base     = (float) $item->get_meta( '_rdsco_pd_base' );
			$unit     = (float) $item->get_meta( '_rdsco_pd_unit' );
			$discount = max( 0, ( $base - $unit ) * $qty );
			$saved   += $discount;
			$names[ $campaign ] = (string) $item->get_meta( '_rdsco_pd_campaign_title' );

			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array(
					'order_id'    => $order->get_id(),
					'item_id'     => $item_id,
					'campaign_id' => $campaign,
					'product_id'  => $item->get_product_id(),
					'rule_label'  => substr( (string) $item->get_meta( '_rdsco_pd_rule' ), 0, 191 ),
					'qty'         => $qty,
					'sales'       => (float) $item->get_total(),
					'discount'    => $discount,
					'status'      => $order->get_status(),
					'order_date'  => $date,
				),
				array( '%d', '%d', '%d', '%d', '%s', '%d', '%f', '%f', '%s', '%s' )
			);
		}

		if ( $saved > 0 ) {
			$saved = round( $saved, wc_get_price_decimals() );
			if ( (float) $order->get_meta( '_rdsco_pd_saved' ) !== $saved || $order->get_meta( '_rdsco_pd_campaigns' ) !== implode( ', ', $names ) ) {
				$order->update_meta_data( '_rdsco_pd_saved', $saved );
				$order->update_meta_data( '_rdsco_pd_campaigns', implode( ', ', $names ) );
				remove_action( 'woocommerce_order_status_changed', array( $this, 'sync_order_id' ), 20 );
				$order->save_meta_data();
				add_action( 'woocommerce_order_status_changed', array( $this, 'sync_order_id' ), 20 );
			}
		}
	}

	/**
	 * Removes an order's rows.
	 *
	 * @param int $order_id Order id.
	 */
	public function delete_order_rows( $order_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'order_id' => absint( $order_id ) ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Removes rows when an order stored as a post is deleted.
	 *
	 * @param int     $post_id Post id.
	 * @param WP_Post $post    Post.
	 */
	public function delete_order_post( $post_id, $post = null ) {
		if ( $post && 'shop_order' === $post->post_type ) {
			$this->delete_order_rows( $post_id );
		}
	}

	/* ---------------------------------------------------------------------
	 * Report queries
	 * ------------------------------------------------------------------- */

	/**
	 * SQL "IN (...)" list of statuses, already escaped.
	 *
	 * @param string[] $statuses Status slugs.
	 * @return string
	 */
	private static function status_in( array $statuses ) {
		global $wpdb;
		$statuses = $statuses ? $statuses : array( 'completed' );
		return implode( ',', array_map( static fn( $s ) => $wpdb->prepare( '%s', $s ), $statuses ) );
	}

	/**
	 * Totals for campaigns in a date range.
	 *
	 * @param int[]       $campaign_ids Campaign ids (empty = all).
	 * @param string|null $from         Y-m-d, inclusive.
	 * @param string|null $to           Y-m-d, inclusive.
	 * @param string[]    $statuses     Order statuses.
	 * @return array{sales: float, discount: float, items: int, orders: int}
	 */
	public static function totals( array $campaign_ids, $from, $to, array $statuses ) {
		global $wpdb;
		$where = self::where( $campaign_ids, $from, $to, $statuses );
		$row   = $wpdb->get_row( "SELECT COALESCE(SUM(sales),0) AS sales, COALESCE(SUM(discount),0) AS discount, COALESCE(SUM(qty),0) AS items, COUNT(DISTINCT order_id) AS orders FROM " . self::table() . " WHERE {$where}", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array(
			'sales'    => (float) ( $row['sales'] ?? 0 ),
			'discount' => (float) ( $row['discount'] ?? 0 ),
			'items'    => (int) ( $row['items'] ?? 0 ),
			'orders'   => (int) ( $row['orders'] ?? 0 ),
		);
	}

	/**
	 * Sales per campaign, all time.
	 *
	 * @param string[] $statuses Order statuses.
	 * @return float[] Keyed by campaign id.
	 */
	public static function sales_by_campaign( array $statuses ) {
		global $wpdb;
		$where = self::where( array(), null, null, $statuses );
		$rows  = $wpdb->get_results( "SELECT campaign_id, SUM(sales) AS sales FROM " . self::table() . " WHERE {$where} GROUP BY campaign_id", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( (array) $rows as $r ) {
			$out[ (int) $r['campaign_id'] ] = (float) $r['sales'];
		}
		return $out;
	}

	/**
	 * Sales per day, with every day in the range present.
	 *
	 * @param int[]    $campaign_ids Campaign ids (empty = all).
	 * @param string   $from         Y-m-d.
	 * @param string   $to           Y-m-d.
	 * @param string[] $statuses     Order statuses.
	 * @return array[] Each: day, sales, orders, discount.
	 */
	public static function daily( array $campaign_ids, $from, $to, array $statuses ) {
		global $wpdb;
		$where = self::where( $campaign_ids, $from, $to, $statuses );
		$rows  = $wpdb->get_results( "SELECT DATE(order_date) AS day, SUM(sales) AS sales, COUNT(DISTINCT order_id) AS orders, SUM(discount) AS discount FROM " . self::table() . " WHERE {$where} GROUP BY DATE(order_date)", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_day = array();
		foreach ( (array) $rows as $r ) {
			$by_day[ $r['day'] ] = $r;
		}
		$out  = array();
		$tz   = wp_timezone();
		$day  = new DateTimeImmutable( $from, $tz );
		$last = new DateTimeImmutable( $to, $tz );
		$max  = 731; // Two years at most.
		while ( $day <= $last && $max-- > 0 ) {
			$key   = $day->format( 'Y-m-d' );
			$out[] = array(
				'day'      => $key,
				'sales'    => isset( $by_day[ $key ] ) ? (float) $by_day[ $key ]['sales'] : 0.0,
				'orders'   => isset( $by_day[ $key ] ) ? (int) $by_day[ $key ]['orders'] : 0,
				'discount' => isset( $by_day[ $key ] ) ? (float) $by_day[ $key ]['discount'] : 0.0,
			);
			$day = $day->modify( '+1 day' );
		}
		return $out;
	}

	/**
	 * Totals per category rule or tier.
	 *
	 * @param int      $campaign_id Campaign id.
	 * @param string   $from        Y-m-d.
	 * @param string   $to          Y-m-d.
	 * @param string[] $statuses    Order statuses.
	 * @return array[] Each: rule_label, items, sales, discount.
	 */
	public static function by_rule( $campaign_id, $from, $to, array $statuses ) {
		global $wpdb;
		$where = self::where( array( (int) $campaign_id ), $from, $to, $statuses );
		return (array) $wpdb->get_results( "SELECT rule_label, SUM(qty) AS items, SUM(sales) AS sales, SUM(discount) AS discount FROM " . self::table() . " WHERE {$where} GROUP BY rule_label ORDER BY sales DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Builds the escaped WHERE clause.
	 *
	 * @param int[]       $campaign_ids Campaign ids.
	 * @param string|null $from         Y-m-d.
	 * @param string|null $to           Y-m-d.
	 * @param string[]    $statuses     Statuses.
	 * @return string
	 */
	private static function where( array $campaign_ids, $from, $to, array $statuses ) {
		global $wpdb;
		$parts = array( 'status IN (' . self::status_in( $statuses ) . ')' );
		$ids   = array_filter( array_map( 'absint', $campaign_ids ) );
		if ( $ids ) {
			$parts[] = 'campaign_id IN (' . implode( ',', $ids ) . ')';
		}
		if ( $from ) {
			$parts[] = $wpdb->prepare( 'order_date >= %s', $from . ' 00:00:00' );
		}
		if ( $to ) {
			$parts[] = $wpdb->prepare( 'order_date <= %s', $to . ' 23:59:59' );
		}
		return implode( ' AND ', $parts );
	}
}
