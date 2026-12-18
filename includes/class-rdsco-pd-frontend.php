<?php
/**
 * Storefront display: discount labels, badges, tier tables and saved rows.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows discounts to customers where the settings allow it.
 */
class RDSCO_PD_Frontend {

	/**
	 * Single instance.
	 *
	 * @var RDSCO_PD_Frontend|null
	 */
	private static $instance = null;

	/**
	 * Products that already got a badge on the single product page.
	 *
	 * @var array
	 */
	private $single_badge_done = array();

	/**
	 * Products whose badge was already put inside a Product Image block.
	 * In block themes WooCommerce also fires the classic loop hooks, so
	 * this stops a second badge.
	 *
	 * @var array<int,bool>
	 */
	private $block_badge_done = array();

	/**
	 * Returns the single instance.
	 *
	 * @return RDSCO_PD_Frontend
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
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );

		// Prices and labels on product and category pages.
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html' ), 50, 2 );

		// Badges.
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'loop_badge' ), 9 );
		add_filter( 'woocommerce_single_product_image_thumbnail_html', array( $this, 'single_badge' ), 50, 2 );
		add_filter( 'render_block_woocommerce/product-image', array( $this, 'block_badge' ), 10, 3 );
		add_filter( 'woocommerce_sale_flash', array( $this, 'sale_flash' ), 50, 3 );
		add_filter( 'render_block_woocommerce/product-sale-badge', array( $this, 'block_sale_flash' ), 10, 3 );

		// Tier table on the product page.
		add_action( 'woocommerce_single_product_summary', array( $this, 'tier_table' ), 25 );

		// Cart.
		add_filter( 'woocommerce_cart_item_price', array( $this, 'cart_item_price' ), 50, 3 );
		add_action( 'woocommerce_before_cart', array( $this, 'tier_nudges' ) );
		add_action( 'woocommerce_cart_totals_before_order_total', array( $this, 'cart_saved_row' ) );

		// Checkout, order pages, invoices and emails.
		add_action( 'woocommerce_review_order_before_order_total', array( $this, 'checkout_saved_row' ) );
		add_filter( 'woocommerce_get_order_item_totals', array( $this, 'order_totals_row' ), 50, 2 );
	}

	/**
	 * Storefront stylesheet.
	 */
	public function enqueue() {
		wp_enqueue_style( 'rdsco-pd-frontend', RDSCO_PD_URL . 'assets/css/frontend.css', array(), RDSCO_PD_VERSION );
	}

	/**
	 * Whether a display location is switched on in the settings.
	 *
	 * @param string $where product|category|cart|checkout.
	 * @return bool
	 */
	private function show( $where ) {
		return (bool) RDSCO_PD_Settings::get( 'show_' . $where );
	}

	/**
	 * Label for a discount, in the chosen format.
	 *
	 * @param string $type   percent|fixed.
	 * @param float  $amount Amount.
	 * @param float  $saved  Money saved per unit (for "You save").
	 * @return string Plain text.
	 */
	public static function label( $type, $amount, $saved ) {
		$text = RDSCO_PD_Campaigns::amount_text( $type, $amount );
		switch ( RDSCO_PD_Settings::get( 'label_format' ) ) {
			case 'minus':
				return '-' . $text;
			case 'yousave':
				/* translators: %s: money saved. */
				return sprintf( __( 'You save %s', 'rdsco-pro-discount' ), wp_strip_all_tags( wc_price( $saved ) ) );
			default:
				/* translators: %s: discount, for example 20% or $5.00. */
				return sprintf( __( 'Save %s', 'rdsco-pro-discount' ), $text );
		}
	}

	/**
	 * Price the customer sees for an amount, with the shop's tax display setting.
	 *
	 * @param WC_Product $product Product.
	 * @param float      $price   Price.
	 * @param string     $where   shop|cart.
	 * @return float
	 */
	private function display_price( $product, $price, $where = 'shop' ) {
		$incl = 'cart' === $where && WC()->cart ? WC()->cart->display_prices_including_tax() : 'incl' === get_option( 'woocommerce_tax_display_shop' );
		$args = array( 'price' => $price );
		return (float) ( $incl ? wc_get_price_including_tax( $product, $args ) : wc_get_price_excluding_tax( $product, $args ) );
	}

	/**
	 * Whether this price is for the main product of a single product page.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	private function is_main_product( $product ) {
		if ( ! is_product() ) {
			return false;
		}
		$main = get_queried_object_id();
		return $product->get_id() === $main || $product->get_parent_id() === $main;
	}

	/* ---------------------------------------------------------------------
	 * Prices and labels
	 * ------------------------------------------------------------------- */

	/**
	 * Adds the discount label, or hides the crossed-out price where turned off.
	 *
	 * @param string     $html    Price HTML.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function price_html( $html, $product ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $html;
		}
		$engine = RDSCO_PD_Engine::instance();
		$where  = $this->is_main_product( $product ) ? 'product' : 'category';
		$show   = $this->show( $where );
		$m      = $engine->simple_match( $product );

		if ( $m ) {
			if ( ! $show ) {
				return wc_price( wc_get_price_to_display( $product ) ) . $product->get_price_suffix();
			}
			$saved = $this->display_price( $product, $m['regular'] - $m['unit'] );
			return $html . ' <span class="rdsco-pd-label">' . esc_html( self::label( $m['type'], $m['amount'], $saved ) ) . '</span>';
		}

		if ( $show && $product->is_type( 'variable' ) ) {
			$label = $this->variable_label( $product );
			if ( '' !== $label ) {
				return $html . ' <span class="rdsco-pd-label">' . esc_html( $label ) . '</span>';
			}
		}

		if ( $show && 'category' === $where ) {
			$best = 0;
			foreach ( $engine->tiered_for( $product ) as $c ) {
				$best = max( $best, RDSCO_PD_Campaigns::max_percent( $c ) );
			}
			if ( $best > 0 ) {
				/* translators: %s: largest percentage, for example 40%. */
				$text = sprintf( __( 'Up to %s off', 'rdsco-pro-discount' ), wc_format_localized_decimal( (string) ( 0 + $best ) ) . '%' );
				return $html . ' <span class="rdsco-pd-label">' . esc_html( $text ) . '</span>';
			}
		}
		return $html;
	}

	/**
	 * Label for a variable product: "Save 20%" when every discounted
	 * variation gets the same discount, otherwise "Up to 25% off".
	 *
	 * @param WC_Product_Variable $product Product.
	 * @return string
	 */
	private function variable_label( $product ) {
		$engine = RDSCO_PD_Engine::instance();
		$kinds  = array();
		$best   = 0.0;
		$first  = null;
		foreach ( $product->get_visible_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			$m     = $child ? $engine->simple_match( $child ) : null;
			if ( ! $m || $m['regular'] <= 0 ) {
				continue;
			}
			$kinds[ $m['type'] . ':' . $m['amount'] ] = true;
			$best  = max( $best, ( $m['regular'] - $m['unit'] ) / $m['regular'] * 100 );
			$first = $first ? $first : array( $m, $child );
		}
		if ( ! $first ) {
			return '';
		}
		if ( 1 === count( $kinds ) ) {
			list( $m, $child ) = $first;
			return self::label( $m['type'], $m['amount'], $this->display_price( $child, $m['regular'] - $m['unit'] ) );
		}
		/* translators: %s: largest percentage, for example 40%. */
		return sprintf( __( 'Up to %s off', 'rdsco-pro-discount' ), wc_format_localized_decimal( (string) round( $best ) ) . '%' );
	}

	/* ---------------------------------------------------------------------
	 * Badges
	 * ------------------------------------------------------------------- */

	/**
	 * Badge markup for a product, or an empty string. Order: the campaign's
	 * badge, then the default badge from the settings, then nothing.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function badge_html( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$c = RDSCO_PD_Engine::instance()->badge_campaign( $product );
		if ( ! $c ) {
			return '';
		}
		$image_id = $c['badge_id'] ? $c['badge_id'] : (int) RDSCO_PD_Settings::get( 'default_badge_id' );
		$url      = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';
		if ( ! $url ) {
			return '';
		}
		$position = $c['badge_position'] ? $c['badge_position'] : RDSCO_PD_Settings::get( 'badge_position' );
		$size     = (int) RDSCO_PD_Settings::get( 'badge_size' );
		return sprintf(
			'<span class="rdsco-pd-badge rdsco-pd-pos-%1$s" style="width:%2$dpx"><img src="%3$s" alt="%4$s" loading="lazy" decoding="async" /></span>',
			esc_attr( RDSCO_PD_Settings::clean_position( $position ) ),
			$size,
			esc_url( $url ),
			esc_attr( $c['title'] )
		);
	}

	/**
	 * Badge in product lists (shop, category, related products).
	 */
	public function loop_badge() {
		global $product;
		if ( $product instanceof WC_Product && isset( $this->block_badge_done[ $product->get_id() ] ) ) {
			unset( $this->block_badge_done[ $product->get_id() ] );
			return;
		}
		echo $this->badge_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in badge_html().
	}

	/**
	 * Badge on the main image of the single product gallery. It sits inside
	 * the first slide, so gallery sliders move it with the image.
	 *
	 * @param string $html          Image HTML.
	 * @param int    $attachment_id Image id.
	 * @return string
	 */
	public function single_badge( $html, $attachment_id ) {
		global $product;
		if ( ! $product instanceof WC_Product || isset( $this->single_badge_done[ $product->get_id() ] ) ) {
			return $html;
		}
		$main = (int) $product->get_image_id();
		if ( $main && (int) $attachment_id !== $main ) {
			return $html;
		}
		$this->single_badge_done[ $product->get_id() ] = true;
		$badge = $this->badge_html( $product );
		$pos   = strpos( $html, '>' );
		if ( '' === $badge || false === $pos ) {
			return $html;
		}
		return substr_replace( $html, '>' . $badge, $pos, 1 );
	}

	/**
	 * Badge inside the Product Image block (block themes and product collections).
	 *
	 * @param string        $content Block HTML.
	 * @param array         $block   Parsed block.
	 * @param WP_Block|null $instance Block instance.
	 * @return string
	 */
	public function block_badge( $content, $block, $instance = null ) {
		unset( $block );
		$post_id = $instance && isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : get_the_ID();
		$product = $post_id ? wc_get_product( $post_id ) : null;
		$badge   = $product ? $this->badge_html( $product ) : '';
		if ( '' === $badge || '' === $content ) {
			return $content;
		}
		$pos = strpos( $content, '>' );
		if ( false === $pos ) {
			return $content;
		}
		$this->block_badge_done[ $product->get_id() ] = true;
		return substr_replace( $content, '>' . $badge, $pos, 1 );
	}

	/**
	 * Hides WooCommerce's "Sale!" flash when our badge is shown instead.
	 *
	 * @param string     $html    Flash HTML.
	 * @param WP_Post    $post    Post.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function sale_flash( $html, $post, $product ) {
		unset( $post );
		if ( RDSCO_PD_Settings::get( 'hide_sale_flash' ) && '' !== $this->badge_html( $product ) ) {
			return '';
		}
		return $html;
	}

	/**
	 * Hides the Product Sale Badge block when our badge is shown instead.
	 *
	 * @param string        $content  Block HTML.
	 * @param array         $block    Parsed block.
	 * @param WP_Block|null $instance Block instance.
	 * @return string
	 */
	public function block_sale_flash( $content, $block, $instance = null ) {
		unset( $block );
		if ( '' === $content || ! RDSCO_PD_Settings::get( 'hide_sale_flash' ) ) {
			return $content;
		}
		$post_id = $instance && isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : get_the_ID();
		$product = $post_id ? wc_get_product( $post_id ) : null;
		return $product && '' !== $this->badge_html( $product ) ? '' : $content;
	}

	/* ---------------------------------------------------------------------
	 * Tier table
	 * ------------------------------------------------------------------- */

	/**
	 * Shows each tiered campaign's tiers on the product page.
	 */
	public function tier_table() {
		global $product;
		if ( ! $product instanceof WC_Product || ! $this->show( 'product' ) ) {
			return;
		}
		$engine = RDSCO_PD_Engine::instance();
		foreach ( $engine->tiered_for( $product ) as $c ) {
			if ( ! $c['tier_table'] || ! $c['tiers'] ) {
				continue;
			}
			echo $this->tier_table_html( $c, $product, $engine->cart_metric( $c ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
		}
	}

	/**
	 * Plain-text money for labels.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	private static function money_text( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
	}

	/**
	 * Tier card markup for one campaign on the product page.
	 *
	 * @param array      $c       Tiered campaign.
	 * @param WC_Product $product Product shown.
	 * @param float      $metric  Current cart count or amount for this campaign.
	 * @return string
	 */
	public function tier_table_html( array $c, $product, $metric ) {
		$is_amount  = 'amount' === $c['tier_basis'];
		$tiers      = array_values( $c['tiers'] );
		$count      = count( $tiers );
		$show_price = ! $product->is_type( array( 'variable', 'grouped' ) ) && (float) $product->get_price( 'edit' ) > 0;
		$base       = $show_price ? RDSCO_PD_Engine::instance()->native_price( $product ) : 0;

		list( , $next, $reached ) = RDSCO_PD_Engine::find_tier( $tiers, $metric );

		$rows = '';
		foreach ( $tiers as $i => $tier ) {
			if ( $is_amount ) {
				/* translators: %s: cart amount, for example $100.00. */
				$from = sprintf( __( 'Spend %s+', 'rdsco-pro-discount' ), self::money_text( $tier['from'] ) );
			} else {
				$n        = (int) $tier['from'];
				$next_row = $i < $count - 1 ? (int) $tiers[ $i + 1 ]['from'] : 0;
				if ( ! $next_row ) {
					$label = number_format_i18n( $n ) . '+';
				} elseif ( $next_row > $n + 1 ) {
					$label = number_format_i18n( $n ) . '–' . number_format_i18n( $next_row - 1 );
				} else {
					$label = number_format_i18n( $n );
				}
				/* translators: %s: number of items, e.g. "2", "3+" or "2–4". */
				$from = sprintf( _n( 'Buy %s item', 'Buy %s items', ( 1 === $n && $next_row && $next_row <= 2 ) ? 1 : 2, 'rdsco-pro-discount' ), $label );
			}
			$current = ( $i + 1 === $reached );
			$best    = ( $i === $count - 1 );
			$classes = 'rdsco-pd-tiers__row' . ( $current ? ' is-current' : '' ) . ( $best ? ' is-best' : '' );
			$tag     = '';
			if ( $current ) {
				$tag = '<span class="rdsco-pd-tiers__tag rdsco-pd-tiers__tag--current">' . esc_html__( 'In your cart', 'rdsco-pro-discount' ) . '</span>';
			} elseif ( $best && $count > 1 ) {
				$tag = '<span class="rdsco-pd-tiers__tag">' . esc_html__( 'Best deal', 'rdsco-pro-discount' ) . '</span>';
			}
			$price = '';
			if ( $show_price ) {
				$unit = wc_get_price_to_display( $product, array( 'price' => RDSCO_PD_Engine::discounted( $base, $tier['type'], $tier['amount'] ) ) );
				/* translators: %s: price of one item. */
				$price = '<td class="rdsco-pd-tiers__price">' . esc_html( sprintf( __( '%s each', 'rdsco-pro-discount' ), self::money_text( $unit ) ) ) . '</td>';
			}
			$rows .= sprintf(
				'<tr class="%1$s"><th scope="row">%2$s%3$s</th>%4$s<td class="rdsco-pd-tiers__save"><span class="rdsco-pd-tiers__pill">%5$s</span></td></tr>',
				esc_attr( $classes ),
				esc_html( $from ),
				$tag,
				$price,
				/* translators: %s: discount, for example 20% or $5.00. */
				esc_html( sprintf( __( '%s off', 'rdsco-pro-discount' ), RDSCO_PD_Campaigns::amount_text( $tier['type'], $tier['amount'] ) ) )
			);
		}

		$foot = '';
		if ( $next && $metric > 0 ) {
			$need = $next['from'] - $metric;
			$deal = RDSCO_PD_Campaigns::amount_text( $next['type'], $next['amount'] );
			$foot = $is_amount
				/* translators: 1: amount still to spend, 2: discount. */
				? sprintf( __( 'Spend %1$s more to get %2$s off.', 'rdsco-pro-discount' ), self::money_text( $need ), $deal )
				/* translators: 1: number of items still to add, 2: discount. */
				: sprintf( _n( 'Add %1$s more item to get %2$s off.', 'Add %1$s more items to get %2$s off.', (int) ceil( $need ), 'rdsco-pro-discount' ), number_format_i18n( ceil( $need ) ), $deal );
		} elseif ( ! $next && $reached ) {
			$foot = __( 'Your cart already gets the best deal.', 'rdsco-pro-discount' );
		}

		$head_price = $show_price ? '<th scope="col">' . esc_html__( 'Price', 'rdsco-pro-discount' ) . '</th>' : '';
		return sprintf(
			'<div class="rdsco-pd-tiers" role="region" aria-label="%1$s"><div class="rdsco-pd-tiers__head"><span class="rdsco-pd-tiers__icon" aria-hidden="true">%%</span><div><p class="rdsco-pd-tiers__title">%2$s</p><p class="rdsco-pd-tiers__sub">%3$s</p></div></div>'
			. '<table class="rdsco-pd-tiers__table"><thead><tr><th scope="col">%4$s</th>%5$s<th scope="col">%6$s</th></tr></thead><tbody>%7$s</tbody></table>%8$s</div>',
			esc_attr( $c['title'] ),
			esc_html( $c['title'] ),
			esc_html( $is_amount ? __( 'Spend more, save more', 'rdsco-pro-discount' ) : __( 'Buy more, save more', 'rdsco-pro-discount' ) ),
			esc_html( $is_amount ? __( 'Cart total', 'rdsco-pro-discount' ) : __( 'Quantity', 'rdsco-pro-discount' ) ),
			$head_price,
			esc_html__( 'You save', 'rdsco-pro-discount' ),
			$rows,
			'' !== $foot ? '<p class="rdsco-pd-tiers__foot">' . esc_html( $foot ) . '</p>' : ''
		);
	}

	/* ---------------------------------------------------------------------
	 * Cart and checkout
	 * ------------------------------------------------------------------- */

	/**
	 * Crossed-out price and label on each discounted cart line.
	 *
	 * @param string $html Price HTML.
	 * @param array  $item Cart item.
	 * @param string $key  Cart item key.
	 * @return string
	 */
	public function cart_item_price( $html, $item, $key ) {
		unset( $key );
		if ( empty( $item['rdsco_pd'] ) || ! $this->show( 'cart' ) ) {
			return $html;
		}
		$note    = $item['rdsco_pd'];
		$product = $item['data'];
		$was     = $this->display_price( $product, $note['base'], 'cart' );
		$now     = $this->display_price( $product, $note['unit'], 'cart' );
		$label   = self::label( $note['type'], $note['amount'], $was - $now );
		if ( 'tiered' === $note['method'] ) {
			$label = $note['rule'] . ' · ' . $label;
		}
		return '<del>' . wc_price( $was ) . '</del> <ins>' . wc_price( $now ) . '</ins><br><small class="rdsco-pd-label">' . esc_html( $label ) . '</small>';
	}

	/**
	 * Money saved in the cart by campaigns, and the campaign names.
	 *
	 * @return array{0: float, 1: string[]}
	 */
	private function cart_saved() {
		$saved = 0.0;
		$names = array();
		if ( ! WC()->cart ) {
			return array( 0.0, array() );
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( empty( $item['rdsco_pd'] ) ) {
				continue;
			}
			$note   = $item['rdsco_pd'];
			$diff   = $this->display_price( $item['data'], $note['base'], 'cart' ) - $this->display_price( $item['data'], $note['unit'], 'cart' );
			$saved += max( 0, $diff ) * (int) $item['quantity'];
			$names[ $note['campaign_id'] ] = $note['campaign_title'];
		}
		return array( $saved, array_values( $names ) );
	}

	/**
	 * "Add 1 more item to get 40% off" messages.
	 */
	public function tier_nudges() {
		foreach ( RDSCO_PD_Engine::instance()->nudges() as $n ) {
			$discount = RDSCO_PD_Campaigns::amount_text( $n['next']['type'], $n['next']['amount'] );
			if ( 'amount' === $n['campaign']['tier_basis'] ) {
				/* translators: 1: money still needed, 2: discount, 3: campaign name. */
				$text = sprintf( __( 'Spend %1$s more to get %2$s off (%3$s).', 'rdsco-pro-discount' ), wp_strip_all_tags( wc_price( $n['need'] ) ), $discount, $n['campaign']['title'] );
			} else {
				$need = (int) ceil( $n['need'] );
				/* translators: 1: number of items, 2: discount, 3: campaign name. */
				$text = sprintf( _n( 'Add %1$s more item to get %2$s off (%3$s).', 'Add %1$s more items to get %2$s off (%3$s).', $need, 'rdsco-pro-discount' ), number_format_i18n( $need ), $discount, $n['campaign']['title'] );
			}
			echo '<div class="rdsco-pd-nudge" role="status">' . esc_html( $text ) . '</div>';
		}
	}

	/**
	 * "You save" row in the cart totals.
	 */
	public function cart_saved_row() {
		if ( ! $this->show( 'cart' ) ) {
			return;
		}
		list( $saved ) = $this->cart_saved();
		if ( $saved > 0 ) {
			echo '<tr class="rdsco-pd-saved"><th>' . esc_html__( 'You save', 'rdsco-pro-discount' ) . '</th><td data-title="' . esc_attr__( 'You save', 'rdsco-pro-discount' ) . '">' . wp_kses_post( wc_price( $saved ) ) . '</td></tr>';
		}
	}

	/**
	 * Campaign discount row on the checkout page.
	 */
	public function checkout_saved_row() {
		if ( ! $this->show( 'checkout' ) ) {
			return;
		}
		list( $saved, $names ) = $this->cart_saved();
		if ( $saved > 0 ) {
			/* translators: %s: campaign names. */
			$label = sprintf( __( 'Campaign discount (%s)', 'rdsco-pro-discount' ), implode( ', ', $names ) );
			echo '<tr class="rdsco-pd-saved"><th>' . esc_html( $label ) . '</th><td>−' . wp_kses_post( wc_price( $saved ) ) . '</td></tr>';
		}
	}

	/**
	 * Campaign discount row on order pages, invoices and order emails.
	 *
	 * @param array    $rows  Total rows.
	 * @param WC_Order $order Order.
	 * @return array
	 */
	public function order_totals_row( $rows, $order ) {
		if ( ! $this->show( 'checkout' ) || ! $order instanceof WC_Order ) {
			return $rows;
		}
		$saved = (float) $order->get_meta( '_rdsco_pd_saved' );
		if ( $saved <= 0 ) {
			return $rows;
		}
		$names = (string) $order->get_meta( '_rdsco_pd_campaigns' );
		$row   = array(
			/* translators: %s: campaign names. */
			'label' => $names ? sprintf( __( 'Campaign discount (%s):', 'rdsco-pro-discount' ), $names ) : __( 'Campaign discount:', 'rdsco-pro-discount' ),
			'value' => '−' . wc_price( $saved, array( 'currency' => $order->get_currency() ) ),
		);
		$out = array();
		foreach ( $rows as $key => $value ) {
			if ( 'order_total' === $key ) {
				$out['rdsco_pd_saved'] = $row;
			}
			$out[ $key ] = $value;
		}
		if ( ! isset( $out['rdsco_pd_saved'] ) ) {
			$out['rdsco_pd_saved'] = $row;
		}
		return $out;
	}
}
