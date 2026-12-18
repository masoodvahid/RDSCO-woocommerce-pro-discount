<?php
/**
 * Discount engine.
 *
 * Simple campaigns change product prices through WooCommerce price filters,
 * so the shop, product page, cart, checkout and invoice all agree.
 * Tiered campaigns depend on the whole cart, so they are applied while the
 * cart totals are calculated.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

/**
 * Works out which discount applies to what.
 */
class RDSCO_PD_Engine {

	/**
	 * Single instance.
	 *
	 * @var RDSCO_PD_Engine|null
	 */
	private static $instance = null;

	/**
	 * Simple matches per product id for this request.
	 *
	 * @var array
	 */
	private $match_cache = array();

	/**
	 * Category ids per product id for this request.
	 *
	 * @var array
	 */
	private $cat_cache = array();

	/**
	 * Next-tier messages for the cart.
	 *
	 * @var array
	 */
	private $nudges = array();

	/**
	 * Cart products whose price this plugin set, keyed by object id.
	 *
	 * @var array
	 */
	private $touched = array();

	/**
	 * Returns the single instance.
	 *
	 * @return RDSCO_PD_Engine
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
		add_filter( 'woocommerce_product_get_price', array( $this, 'filter_price' ), 50, 2 );
		add_filter( 'woocommerce_product_variation_get_price', array( $this, 'filter_price' ), 50, 2 );
		add_filter( 'woocommerce_product_get_sale_price', array( $this, 'filter_sale_price' ), 50, 2 );
		add_filter( 'woocommerce_product_variation_get_sale_price', array( $this, 'filter_sale_price' ), 50, 2 );
		add_filter( 'woocommerce_variation_prices_price', array( $this, 'filter_variation_price' ), 50, 3 );
		add_filter( 'woocommerce_variation_prices_sale_price', array( $this, 'filter_variation_sale_price' ), 50, 3 );
		add_filter( 'woocommerce_get_variation_prices_hash', array( $this, 'variation_prices_hash' ), 50, 3 );
		add_filter( 'woocommerce_product_is_on_sale', array( $this, 'filter_is_on_sale' ), 50, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_cart_discounts' ), 50 );
	}

	/* ---------------------------------------------------------------------
	 * Campaign matching
	 * ------------------------------------------------------------------- */

	/**
	 * Campaigns running right now.
	 *
	 * @param string|null $method Only this method (simple|tiered).
	 * @return array[]
	 */
	public function active_campaigns( $method = null ) {
		$now = time();
		$out = array();
		foreach ( RDSCO_PD_Campaigns::live() as $c ) {
			if ( 'active' === RDSCO_PD_Campaigns::status( $c, $now ) && ( null === $method || $method === $c['method'] ) ) {
				$out[] = $c;
			}
		}
		return $out;
	}

	/**
	 * Category ids of a product (variations use their parent's).
	 *
	 * @param WC_Product $product Product.
	 * @return int[]
	 */
	public function product_cats( $product ) {
		$id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		if ( ! isset( $this->cat_cache[ $id ] ) ) {
			$this->cat_cache[ $id ] = array_map( 'intval', wc_get_product_cat_ids( $id ) );
		}
		return $this->cat_cache[ $id ];
	}

	/**
	 * Whether the product's own WooCommerce sale price is running.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	private function has_native_sale( $product ) {
		return '' !== (string) $product->get_sale_price( 'edit' ) && $product->is_on_sale( 'edit' );
	}

	/**
	 * Price before any campaign: the native sale price when running, else the regular price.
	 *
	 * @param WC_Product $product Product.
	 * @return float
	 */
	public function native_price( $product ) {
		if ( $this->has_native_sale( $product ) ) {
			return (float) $product->get_sale_price( 'edit' );
		}
		return (float) $product->get_regular_price( 'edit' );
	}

	/**
	 * Whether a campaign's scope covers a product.
	 *
	 * @param array      $c       Live campaign.
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public function campaign_covers( array $c, $product ) {
		if ( $c['skip_on_sale'] && $this->has_native_sale( $product ) ) {
			return false;
		}
		$cats = $this->product_cats( $product );
		switch ( $c['scope'] ) {
			case 'all':
				return true;
			case 'except':
				return ! array_intersect( $cats, $c['excluded_x'] );
			default:
				if ( 'tiered' === $c['method'] ) {
					return (bool) array_intersect( $cats, $c['tier_x'] );
				}
				foreach ( $c['rules_x'] as $rule_cats ) {
					if ( array_intersect( $cats, $rule_cats ) ) {
						return true;
					}
				}
				return false;
		}
	}

	/**
	 * Applies a discount to a price.
	 *
	 * @param float  $price  Price.
	 * @param string $type   percent|fixed.
	 * @param float  $amount Amount.
	 * @return float
	 */
	public static function discounted( $price, $type, $amount ) {
		$off = 'percent' === $type ? $price * $amount / 100 : $amount;
		return max( 0, round( $price - $off, wc_get_price_decimals() ) );
	}

	/**
	 * Picks the better of two candidates by the conflict setting.
	 *
	 * @param array|null $best      Current best: needs 'unit' and 'created'.
	 * @param array      $candidate Candidate.
	 * @return array
	 */
	private function better( $best, array $candidate ) {
		if ( null === $best ) {
			return $candidate;
		}
		if ( 'newest' === RDSCO_PD_Settings::get( 'conflict' ) && $candidate['campaign_id'] !== $best['campaign_id'] ) {
			// Newer campaign wins; campaigns made in the same second are told apart by id.
			$newer = array( $candidate['created'], $candidate['campaign_id'] ) > array( $best['created'], $best['campaign_id'] );
			return $newer ? $candidate : $best;
		}
		return $candidate['unit'] < $best['unit'] ? $candidate : $best;
	}

	/**
	 * Best simple discount for a product, or null.
	 *
	 * @param WC_Product $product Product.
	 * @return array|null Keys: campaign_id, campaign_title, created, rule, type, amount, base, regular, unit, method.
	 */
	public function simple_match( $product ) {
		if ( ! $product instanceof WC_Product || $product->is_type( array( 'variable', 'grouped' ) ) ) {
			return null;
		}
		$key = $product->get_id();
		if ( array_key_exists( $key, $this->match_cache ) ) {
			return $this->match_cache[ $key ];
		}
		$this->match_cache[ $key ] = null;

		$regular = (float) $product->get_regular_price( 'edit' );
		if ( $regular <= 0 ) {
			return null;
		}
		$base = $this->native_price( $product );
		$cats = $this->product_cats( $product );
		$best = null;

		foreach ( $this->active_campaigns( 'simple' ) as $c ) {
			if ( ! $this->campaign_covers( $c, $product ) ) {
				continue;
			}
			$options = array();
			if ( 'only' === $c['scope'] ) {
				foreach ( $c['rules'] as $i => $rule ) {
					if ( array_intersect( $cats, $c['rules_x'][ $i ] ) ) {
						$options[] = array( $rule['type'], $rule['amount'], RDSCO_PD_Campaigns::cat_names( $rule['cats'] ) );
					}
				}
			} elseif ( $c['simple_amount'] > 0 ) {
				$label     = 'all' === $c['scope'] ? __( 'All products', 'rdsco-pro-discount' ) : __( 'All except excluded', 'rdsco-pro-discount' );
				$options[] = array( $c['simple_type'], $c['simple_amount'], $label );
			}
			foreach ( $options as $opt ) {
				$unit = self::discounted( $regular, $opt[0], $opt[1] );
				if ( $unit >= $base ) {
					continue; // The product's own sale is already better.
				}
				$best = $this->better(
					$best,
					array(
						'campaign_id'    => $c['id'],
						'campaign_title' => $c['title'],
						'created'        => $c['created'],
						'rule'           => $opt[2],
						'type'           => $opt[0],
						'amount'         => $opt[1],
						'base'           => $base,
						'regular'        => $regular,
						'unit'           => $unit,
						'method'         => 'simple',
					)
				);
			}
		}

		$this->match_cache[ $key ] = $best;
		return $best;
	}

	/**
	 * Running tiered campaigns that cover a product.
	 *
	 * @param WC_Product $product Product (variable parents are fine).
	 * @return array[]
	 */
	public function tiered_for( $product ) {
		$out = array();
		foreach ( $this->active_campaigns( 'tiered' ) as $c ) {
			if ( $c['tiers'] && $this->campaign_covers( $c, $product ) ) {
				$out[] = $c;
			}
		}
		return $out;
	}

	/**
	 * The campaign whose badge a product shows: a simple campaign that
	 * discounts it, else the first tiered campaign covering it.
	 *
	 * @param WC_Product $product Product.
	 * @return array|null Campaign.
	 */
	public function badge_campaign( $product ) {
		$candidates = array();
		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child_id ) {
				$child = wc_get_product( $child_id );
				$m     = $child ? $this->simple_match( $child ) : null;
				if ( $m ) {
					$candidates[] = $m['campaign_id'];
					break;
				}
			}
		} else {
			$m = $this->simple_match( $product );
			if ( $m ) {
				$candidates[] = $m['campaign_id'];
			}
		}
		foreach ( $this->tiered_for( $product ) as $c ) {
			$candidates[] = $c['id'];
		}
		if ( ! $candidates ) {
			return null;
		}
		foreach ( RDSCO_PD_Campaigns::live() as $c ) {
			if ( (int) $c['id'] === (int) $candidates[0] ) {
				return $c;
			}
		}
		return null;
	}

	/* ---------------------------------------------------------------------
	 * Price filters (simple campaigns)
	 * ------------------------------------------------------------------- */

	/**
	 * Active price.
	 *
	 * @param string     $price   Price.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function filter_price( $price, $product ) {
		if ( '' === $price || null === $price ) {
			return $price;
		}
		$m = $this->simple_match( $product );
		if ( $m && $m['unit'] < (float) $price ) {
			return wc_format_decimal( $m['unit'] );
		}
		return $price;
	}

	/**
	 * Sale price.
	 *
	 * @param string     $sale    Sale price.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function filter_sale_price( $sale, $product ) {
		$m = $this->simple_match( $product );
		if ( $m && ( '' === (string) $sale || $m['unit'] < (float) $sale ) ) {
			return wc_format_decimal( $m['unit'] );
		}
		return $sale;
	}

	/**
	 * Variation price in the cached price ranges.
	 *
	 * @param string     $price     Price.
	 * @param WC_Product $variation Variation.
	 * @param WC_Product $parent    Parent product.
	 * @return string
	 */
	public function filter_variation_price( $price, $variation, $parent ) {
		unset( $parent );
		return $this->filter_price( $price, $variation );
	}

	/**
	 * Variation sale price in the cached price ranges.
	 *
	 * @param string     $sale      Sale price.
	 * @param WC_Product $variation Variation.
	 * @param WC_Product $parent    Parent product.
	 * @return string
	 */
	public function filter_variation_sale_price( $sale, $variation, $parent ) {
		unset( $parent );
		return $this->filter_sale_price( $sale, $variation );
	}

	/**
	 * Makes WooCommerce rebuild variation price caches when campaigns change.
	 *
	 * @param array      $hash         Hash parts.
	 * @param WC_Product $product      Product.
	 * @param bool       $for_display  For display.
	 * @return array
	 */
	public function variation_prices_hash( $hash, $product, $for_display ) {
		unset( $product, $for_display );
		$parts = array( RDSCO_PD_Settings::get( 'conflict' ) );
		foreach ( $this->active_campaigns( 'simple' ) as $c ) {
			$parts[] = $c['id'] . ':' . md5( wp_json_encode( array( $c['rules'], $c['scope'], $c['simple_type'], $c['simple_amount'], $c['excluded_cats'], $c['include_children'], $c['skip_on_sale'] ) ) );
		}
		$hash[] = 'rdsco_pd_' . md5( implode( '|', $parts ) );
		return $hash;
	}

	/**
	 * Marks discounted products as on sale.
	 *
	 * @param bool       $on_sale On sale.
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public function filter_is_on_sale( $on_sale, $product ) {
		if ( $on_sale ) {
			return true;
		}
		return null !== $this->simple_match( $product );
	}

	/* ---------------------------------------------------------------------
	 * Cart (tiered campaigns + notes for every discounted line)
	 * ------------------------------------------------------------------- */

	/**
	 * Finds the reached tier and the next one.
	 *
	 * @param array $tiers  Sorted tiers.
	 * @param float $metric Item count or amount.
	 * @return array{0: array|null, 1: array|null, 2: int} Reached tier, next tier, 1-based reached index.
	 */
	public static function find_tier( array $tiers, $metric ) {
		$reached = null;
		$next    = null;
		$index   = 0;
		foreach ( $tiers as $i => $tier ) {
			if ( $metric + 1e-9 >= $tier['from'] ) {
				$reached = $tier;
				$index   = $i + 1;
			} elseif ( null === $next ) {
				$next = $tier;
			}
		}
		return array( $reached, $next, $index );
	}

	/**
	 * Applies tiered discounts and records which campaign discounted each line.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public function apply_cart_discounts( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$this->nudges = array();
		$notes        = array();

		foreach ( $cart->get_cart() as $key => $item ) {
			unset( $cart->cart_contents[ $key ]['rdsco_pd'] );
			$m = $this->simple_match( $item['data'] );
			if ( $m ) {
				$m['discount_text'] = RDSCO_PD_Campaigns::amount_text( $m['type'], $m['amount'] );
				$notes[ $key ]      = $m;
			}
		}

		foreach ( $this->active_campaigns( 'tiered' ) as $c ) {
			if ( ! $c['tiers'] ) {
				continue;
			}
			$qualifying = array();
			$qty        = 0;
			$amount     = 0.0;
			$distinct   = array();
			foreach ( $cart->get_cart() as $key => $item ) {
				$product = $item['data'];
				if ( ! $this->campaign_covers( $c, $product ) ) {
					continue;
				}
				$qualifying[ $key ] = $this->native_price( $product );
				$qty               += (int) $item['quantity'];
				$amount            += $qualifying[ $key ] * (int) $item['quantity'];
				$distinct[ $item['product_id'] . ':' . $item['variation_id'] ] = true;
			}
			if ( ! $qualifying ) {
				continue;
			}
			if ( 'amount' === $c['tier_basis'] ) {
				$metric = $amount;
			} else {
				$metric = 'distinct' === $c['tier_count'] ? count( $distinct ) : $qty;
			}
			list( $tier, $next, $index ) = self::find_tier( $c['tiers'], $metric );

			if ( $next && $c['tier_message'] ) {
				$this->nudges[] = array(
					'campaign' => $c,
					'need'     => $next['from'] - $metric,
					'next'     => $next,
				);
			}
			if ( ! $tier ) {
				continue;
			}
			foreach ( $qualifying as $key => $base ) {
				$product   = $cart->cart_contents[ $key ]['data'];
				$candidate = array(
					'campaign_id'    => $c['id'],
					'campaign_title' => $c['title'],
					'created'        => $c['created'],
					/* translators: %d: tier number. */
					'rule'           => sprintf( __( 'Tier %d', 'rdsco-pro-discount' ), $index ),
					'type'           => $tier['type'],
					'amount'         => $tier['amount'],
					'base'           => $base,
					'regular'        => (float) $product->get_regular_price( 'edit' ),
					'unit'           => self::discounted( $base, $tier['type'], $tier['amount'] ),
					'method'         => 'tiered',
					'discount_text'  => RDSCO_PD_Campaigns::amount_text( $tier['type'], $tier['amount'] ),
				);
				if ( $candidate['unit'] >= $base ) {
					continue;
				}
				$notes[ $key ] = $this->better( $notes[ $key ] ?? null, $candidate );
			}
		}

		foreach ( $cart->get_cart() as $key => $item ) {
			$product = $item['data'];
			$oid     = spl_object_id( $product );
			$note    = $notes[ $key ] ?? null;
			if ( $note ) {
				$cart->cart_contents[ $key ]['rdsco_pd'] = $note;
			}
			if ( $note && 'tiered' === $note['method'] ) {
				$product->set_price( $note['unit'] );
				$this->touched[ $oid ] = true;
			} elseif ( isset( $this->touched[ $oid ] ) ) {
				// A tier is no longer reached: put back the price before the campaign.
				$product->set_price( $this->native_price( $product ) );
				unset( $this->touched[ $oid ] );
			}
		}
	}

	/**
	 * How far the current cart is toward a tiered campaign: qualifying item
	 * count or amount, the same way the cart discount measures it.
	 *
	 * @param array $c Tiered campaign.
	 * @return float
	 */
	public function cart_metric( array $c ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return 0.0;
		}
		$qty      = 0;
		$amount   = 0.0;
		$distinct = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$product = $item['data'];
			if ( ! $product instanceof WC_Product || ! $this->campaign_covers( $c, $product ) ) {
				continue;
			}
			$qty    += (int) $item['quantity'];
			$amount += $this->native_price( $product ) * (int) $item['quantity'];
			$distinct[ $item['product_id'] . ':' . $item['variation_id'] ] = true;
		}
		if ( 'amount' === $c['tier_basis'] ) {
			return $amount;
		}
		return (float) ( 'distinct' === $c['tier_count'] ? count( $distinct ) : $qty );
	}

	/**
	 * Messages about the next tier, set during the last cart calculation.
	 *
	 * @return array[]
	 */
	public function nudges() {
		return $this->nudges;
	}
}
