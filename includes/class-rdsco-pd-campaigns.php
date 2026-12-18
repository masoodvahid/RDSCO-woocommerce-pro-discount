<?php
/**
 * Campaign storage.
 *
 * Campaigns are stored as a private custom post type; all campaign settings
 * live in one post meta array that is cleaned by normalize().
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

/**
 * Campaign repository.
 */
class RDSCO_PD_Campaigns {

	const POST_TYPE = 'rdsco_pd_campaign';
	const META      = '_rdsco_pd_data';
	const CACHE_KEY = 'rdsco_pd_live_campaigns';

	/**
	 * Single instance.
	 *
	 * @var RDSCO_PD_Campaigns|null
	 */
	private static $instance = null;

	/**
	 * Live campaigns for this request.
	 *
	 * @var array|null
	 */
	private static $live = null;

	/**
	 * Returns the single instance.
	 *
	 * @return RDSCO_PD_Campaigns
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
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'flush_cache' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'flush_cache' ) );
		add_action( 'delete_product_cat', array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Registers the private post type.
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'           => __( 'Discount campaigns', 'rdsco-pro-discount' ),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);
	}

	/**
	 * Empty campaign with every default value.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'id'               => 0,
			'title'            => '',
			'note'             => '',
			'post_status'      => 'publish',
			'enabled'          => true,
			'start'            => 0,
			'end'              => 0,
			'no_end'           => false,
			'method'           => 'simple',
			'scope'            => 'only',
			'simple_type'      => 'percent',
			'simple_amount'    => 0,
			'rules'            => array(),
			'excluded_cats'    => array(),
			'tier_cats'        => array(),
			'tier_basis'       => 'qty',
			'tier_count'       => 'quantity',
			'tiers'            => array(),
			'tier_message'     => true,
			'tier_table'       => true,
			'include_children' => true,
			'skip_on_sale'     => false,
			'badge_id'         => 0,
			'badge_position'   => '',
			'created'          => 0,
		) + RDSCO_PD_Promos::campaign_defaults();
	}

	/**
	 * Cleans raw campaign data into the stored shape.
	 *
	 * @param array $raw Raw data.
	 * @return array
	 */
	public static function normalize( array $raw ) {
		$d = wp_parse_args( $raw, self::defaults() );

		$out                     = self::defaults();
		$out['id']               = absint( $d['id'] );
		$out['title']            = sanitize_text_field( (string) $d['title'] );
		$out['note']             = sanitize_textarea_field( (string) $d['note'] );
		$out['post_status']      = 'draft' === $d['post_status'] ? 'draft' : 'publish';
		$out['enabled']          = (bool) $d['enabled'];
		$out['start']            = max( 0, (int) $d['start'] );
		$out['end']              = max( 0, (int) $d['end'] );
		$out['no_end']           = (bool) $d['no_end'];
		$out['method']           = 'tiered' === $d['method'] ? 'tiered' : 'simple';
		$out['scope']            = in_array( $d['scope'], array( 'all', 'only', 'except' ), true ) ? $d['scope'] : 'only';
		$out['simple_type']      = self::clean_type( $d['simple_type'] );
		$out['simple_amount']    = self::clean_amount( $d['simple_amount'], $out['simple_type'] );
		$out['excluded_cats']    = self::clean_ids( $d['excluded_cats'] );
		$out['tier_cats']        = self::clean_ids( $d['tier_cats'] );
		$out['tier_basis']       = 'amount' === $d['tier_basis'] ? 'amount' : 'qty';
		$out['tier_count']       = 'distinct' === $d['tier_count'] ? 'distinct' : 'quantity';
		$out['tier_message']     = (bool) $d['tier_message'];
		$out['tier_table']       = (bool) $d['tier_table'];
		$out['include_children'] = (bool) $d['include_children'];
		$out['skip_on_sale']     = (bool) $d['skip_on_sale'];
		$out['badge_id']         = absint( $d['badge_id'] );
		$out['badge_position']   = '' === $d['badge_position'] ? '' : RDSCO_PD_Settings::clean_position( $d['badge_position'] );
		$out['created']          = max( 0, (int) $d['created'] );
		$out                     = array_merge( $out, RDSCO_PD_Promos::normalize_campaign( $d ) );

		$rules = array();
		foreach ( (array) $d['rules'] as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}
			$cats = self::clean_ids( $rule['cats'] ?? array() );
			$type = self::clean_type( $rule['type'] ?? 'percent' );
			$amt  = self::clean_amount( $rule['amount'] ?? 0, $type );
			if ( $cats && $amt > 0 ) {
				$rules[] = array(
					'cats'   => $cats,
					'type'   => $type,
					'amount' => $amt,
				);
			}
		}
		$out['rules'] = $rules;

		$tiers = array();
		foreach ( (array) $d['tiers'] as $tier ) {
			if ( ! is_array( $tier ) ) {
				continue;
			}
			$from = (float) wc_format_decimal( $tier['from'] ?? 0 );
			$type = self::clean_type( $tier['type'] ?? 'percent' );
			$amt  = self::clean_amount( $tier['amount'] ?? 0, $type );
			if ( $from > 0 && $amt > 0 ) {
				$tiers[] = array(
					'from'   => $from,
					'type'   => $type,
					'amount' => $amt,
				);
			}
		}
		usort(
			$tiers,
			static function ( $a, $b ) {
				return $a['from'] <=> $b['from'];
			}
		);
		$out['tiers'] = $tiers;

		return $out;
	}

	/**
	 * Discount type: percent or fixed.
	 *
	 * @param mixed $type Raw type.
	 * @return string
	 */
	private static function clean_type( $type ) {
		return 'fixed' === $type ? 'fixed' : 'percent';
	}

	/**
	 * Discount amount, with percentages capped at 100.
	 *
	 * @param mixed  $amount Raw amount.
	 * @param string $type   Discount type.
	 * @return float
	 */
	private static function clean_amount( $amount, $type ) {
		$value = max( 0, (float) wc_format_decimal( $amount ) );
		return 'percent' === $type ? min( 100, $value ) : $value;
	}

	/**
	 * List of positive integer ids.
	 *
	 * @param mixed $ids Raw ids.
	 * @return int[]
	 */
	private static function clean_ids( $ids ) {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
	}

	/**
	 * Loads one campaign.
	 *
	 * @param int $id Campaign id.
	 * @return array|null
	 */
	public static function get( $id ) {
		$post = get_post( absint( $id ) );
		if ( ! $post || self::POST_TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			return null;
		}
		return self::from_post( $post );
	}

	/**
	 * Builds a campaign array from its post.
	 *
	 * @param WP_Post $post Post.
	 * @return array
	 */
	private static function from_post( WP_Post $post ) {
		$data                = get_post_meta( $post->ID, self::META, true );
		$data                = is_array( $data ) ? $data : array();
		$data['id']          = $post->ID;
		$data['title']       = $post->post_title;
		$data['post_status'] = $post->post_status;
		$data['created']     = (int) get_post_time( 'U', true, $post );
		return self::normalize( $data );
	}

	/**
	 * Saves a campaign and returns its id.
	 *
	 * @param array $data Campaign data.
	 * @return int|WP_Error
	 */
	public static function save( array $data ) {
		$data = self::normalize( $data );
		$args = array(
			'post_type'   => self::POST_TYPE,
			'post_title'  => '' === $data['title'] ? __( '(no name)', 'rdsco-pro-discount' ) : $data['title'],
			'post_status' => $data['post_status'],
		);
		if ( $data['id'] && self::get( $data['id'] ) ) {
			$args['ID'] = $data['id'];
			$id         = wp_update_post( $args, true );
		} else {
			$id = wp_insert_post( $args, true );
		}
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$meta = $data;
		unset( $meta['id'], $meta['title'], $meta['post_status'], $meta['created'] );
		update_post_meta( $id, self::META, $meta );
		self::flush_cache();
		return (int) $id;
	}

	/**
	 * Deletes a campaign permanently. Its sales rows stay for history.
	 *
	 * @param int $id Campaign id.
	 */
	public static function delete( $id ) {
		if ( self::get( $id ) ) {
			wp_delete_post( absint( $id ), true );
			self::flush_cache();
		}
	}

	/**
	 * Copies a campaign as a paused draft.
	 *
	 * @param int $id Campaign id.
	 * @return int|WP_Error|null
	 */
	public static function duplicate( $id ) {
		$c = self::get( $id );
		if ( ! $c ) {
			return null;
		}
		/* translators: %s: campaign name. */
		$c['title']       = sprintf( __( '%s (copy)', 'rdsco-pro-discount' ), $c['title'] );
		$c['id']          = 0;
		$c['post_status'] = 'draft';
		return self::save( $c );
	}

	/**
	 * Turns a campaign on or off.
	 *
	 * @param int  $id      Campaign id.
	 * @param bool $enabled New state.
	 */
	public static function set_enabled( $id, $enabled ) {
		$c = self::get( $id );
		if ( $c ) {
			$c['enabled'] = (bool) $enabled;
			self::save( $c );
		}
	}

	/**
	 * Every campaign, newest first.
	 *
	 * @return array[]
	 */
	public static function all() {
		$posts = get_posts(
			array(
				'post_type'        => self::POST_TYPE,
				'post_status'      => array( 'publish', 'draft' ),
				'numberposts'      => -1,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => true,
			)
		);
		return array_map( array( __CLASS__, 'from_post' ), $posts );
	}

	/**
	 * Status of a campaign right now.
	 *
	 * @param array    $c   Campaign.
	 * @param int|null $now Unix time.
	 * @return string draft|paused|scheduled|expired|active
	 */
	public static function status( array $c, $now = null ) {
		$now = null === $now ? time() : $now;
		// A campaign whose end date has passed is expired, even when it is paused or a draft.
		if ( ! $c['no_end'] && $c['end'] && $c['end'] <= $now ) {
			return 'expired';
		}
		if ( 'draft' === $c['post_status'] ) {
			return 'draft';
		}
		if ( ! $c['enabled'] ) {
			return 'paused';
		}
		if ( $c['start'] && $c['start'] > $now ) {
			return 'scheduled';
		}
		return 'active';
	}

	/**
	 * Human label of a status.
	 *
	 * @param string $status Status slug.
	 * @return string
	 */
	public static function status_label( $status ) {
		$labels = array(
			'active'    => __( 'Active', 'rdsco-pro-discount' ),
			'scheduled' => __( 'Scheduled', 'rdsco-pro-discount' ),
			'expired'   => __( 'Expired', 'rdsco-pro-discount' ),
			'paused'    => __( 'Paused', 'rdsco-pro-discount' ),
			'draft'     => __( 'Draft', 'rdsco-pro-discount' ),
		);
		return $labels[ $status ] ?? $status;
	}

	/**
	 * Published, enabled campaigns that are not finished, with their
	 * category lists expanded to sub-categories. Cached until a campaign
	 * or category changes. Callers still check the time window.
	 *
	 * @return array[]
	 */
	public static function live() {
		if ( null !== self::$live ) {
			return self::$live;
		}
		$cached = get_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			self::$live = $cached;
			return self::$live;
		}
		$now  = time();
		$live = array();
		foreach ( self::all() as $c ) {
			if ( in_array( self::status( $c, $now ), array( 'active', 'scheduled' ), true ) ) {
				$c['rules_x'] = array();
				foreach ( $c['rules'] as $i => $rule ) {
					$c['rules_x'][ $i ] = self::expand_cats( $rule['cats'], $c['include_children'] );
				}
				$c['excluded_x'] = self::expand_cats( $c['excluded_cats'], $c['include_children'] );
				$c['tier_x']     = self::expand_cats( $c['tier_cats'], $c['include_children'] );
				$live[]          = $c;
			}
		}
		// Expire the cache when the next campaign starts or ends, so schedules switch on time.
		$ttl = DAY_IN_SECONDS;
		foreach ( $live as $c ) {
			foreach ( array( $c['start'], $c['no_end'] ? 0 : $c['end'] ) as $edge ) {
				if ( $edge > $now ) {
					$ttl = min( $ttl, $edge - $now );
				}
			}
		}
		set_transient( self::CACHE_KEY, $live, max( 30, $ttl ) );
		self::$live = $live;
		return $live;
	}

	/**
	 * Category ids plus, optionally, all their descendants.
	 *
	 * @param int[] $ids              Category ids.
	 * @param bool  $include_children Add descendants.
	 * @return int[]
	 */
	public static function expand_cats( array $ids, $include_children ) {
		$all = $ids;
		if ( $include_children ) {
			foreach ( $ids as $id ) {
				$children = get_term_children( $id, 'product_cat' );
				if ( is_array( $children ) ) {
					$all = array_merge( $all, $children );
				}
			}
		}
		return array_values( array_unique( array_map( 'intval', $all ) ) );
	}

	/**
	 * Clears the live campaign cache.
	 */
	public static function flush_cache() {
		delete_transient( self::CACHE_KEY );
		self::$live = null;
		if ( class_exists( 'WC_Cache_Helper' ) ) {
			// Variation price caches include our hash, but bump the product transient version too.
			WC_Cache_Helper::get_transient_version( 'product', true );
		}
	}

	/**
	 * Category names, comma separated.
	 *
	 * @param int[] $ids Category ids.
	 * @return string
	 */
	public static function cat_names( array $ids ) {
		$names = array();
		foreach ( $ids as $id ) {
			$term = get_term( $id, 'product_cat' );
			if ( $term && ! is_wp_error( $term ) ) {
				$names[] = $term->name;
			}
		}
		return implode( ', ', $names );
	}

	/**
	 * Short text of a discount, for example "20%" or "$5.00".
	 *
	 * @param string $type   percent|fixed.
	 * @param float  $amount Amount.
	 * @return string Plain text.
	 */
	public static function amount_text( $type, $amount ) {
		if ( 'percent' === $type ) {
			return wc_format_localized_decimal( (string) ( 0 + $amount ) ) . '%';
		}
		return wp_strip_all_tags( wc_price( $amount ) );
	}

	/**
	 * Largest percent a campaign can give, or 0 if it uses fixed amounts only.
	 *
	 * @param array $c Campaign.
	 * @return float
	 */
	public static function max_percent( array $c ) {
		$max = 0;
		if ( 'tiered' === $c['method'] ) {
			foreach ( $c['tiers'] as $t ) {
				if ( 'percent' === $t['type'] ) {
					$max = max( $max, $t['amount'] );
				}
			}
		}
		return $max;
	}
}
