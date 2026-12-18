/* RDSCO WooCommerce Pro Discount — admin pages */
( function ( $ ) {
	'use strict';

	var i18n = window.rdscoPd || {};
	var rowCounter = Date.now();

	/* ------------------------------------------------------------------
	 * Show / hide parts of the campaign form
	 * ------------------------------------------------------------------ */
	function toggleState( $form ) {
		var state = {};
		$form.find( '[data-toggle]' ).each( function () {
			var key = this.getAttribute( 'data-toggle' );
			if ( this.type === 'checkbox' ) {
				state[ key ] = this.checked ? '1' : '0';
			} else if ( this.checked ) {
				state[ key ] = this.value;
			}
		} );
		return state;
	}

	function applyToggles( $form ) {
		var state = toggleState( $form );
		$form.find( '[data-show]' ).each( function () {
			var ok = this.getAttribute( 'data-show' ).split( /\s+/ ).every( function ( rule ) {
				var parts = rule.split( ':' );
				return parts[ 1 ].split( ',' ).indexOf( state[ parts[ 0 ] ] ) !== -1;
			} );
			this.hidden = ! ok;
		} );
	}

	/* ------------------------------------------------------------------
	 * Category pickers
	 * ------------------------------------------------------------------ */
	function initCats( $scope ) {
		if ( ! $.fn.selectWoo ) {
			return;
		}
		$scope.find( 'select.rdsco-pd-cats' ).each( function () {
			var $s = $( this );
			if ( $s.closest( 'template' ).length || $s.data( 'select2' ) ) {
				return;
			}
			$s.selectWoo( {
				width: '100%',
				placeholder: $s.data( 'placeholder' ) || i18n.searchCats,
				allowClear: false,
			} );
		} );
	}

	/* ------------------------------------------------------------------
	 * Repeatable rows (category rules, tiers)
	 * ------------------------------------------------------------------ */
	function initRepeaters( $form ) {
		$form.on( 'click', '[data-add]', function () {
			var name = this.getAttribute( 'data-add' );
			var tpl = document.getElementById( this.getAttribute( 'data-template' ) );
			var $target = $form.find( '[data-repeater="' + name + '"]' );
			if ( ! tpl || ! $target.length ) {
				return;
			}
			rowCounter++;
			var html = tpl.innerHTML.replace( /__i__/g, String( rowCounter ) );
			var $row = $( $.parseHTML( html.trim() ) );
			$target.append( $row );
			initCats( $row );
			$row.find( 'select, input' ).first().trigger( 'focus' );
			updatePreview();
		} );

		$form.on( 'click', '[data-remove]', function () {
			$( this ).closest( '[data-row]' ).remove();
			updatePreview();
		} );
	}

	/* ------------------------------------------------------------------
	 * Media picker for badges
	 * ------------------------------------------------------------------ */
	function initMedia() {
		$( '[data-media]' ).each( function () {
			var $box = $( this );
			var frame = null;
			var $id = $box.find( '[data-media-id]' );
			var $img = $box.find( '[data-media-preview]' );
			var $empty = $box.find( '[data-media-empty]' );
			var $remove = $box.find( '[data-media-remove]' );

			function set( id, url ) {
				$id.val( id || '' );
				$img.attr( 'src', url || '' ).prop( 'hidden', ! url );
				$empty.prop( 'hidden', !! url );
				$remove.prop( 'hidden', ! url );
				$( '[data-preview-badge]' ).attr( 'src', url || '' ).prop( 'hidden', ! url );
			}

			$box.on( 'click', '[data-media-choose]', function ( e ) {
				e.preventDefault();
				if ( ! window.wp || ! wp.media ) {
					return;
				}
				if ( ! frame ) {
					frame = wp.media( {
						title: i18n.chooseBadge,
						button: { text: i18n.useBadge },
						library: { type: 'image/png' },
						multiple: false,
					} );
					frame.on( 'select', function () {
						var a = frame.state().get( 'selection' ).first().toJSON();
						var url = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
						set( a.id, url );
					} );
				}
				frame.open();
			} );

			$box.on( 'click', '[data-media-remove]', function ( e ) {
				e.preventDefault();
				set( '', '' );
			} );
		} );
	}

	/* ------------------------------------------------------------------
	 * Live preview on the campaign form
	 * ------------------------------------------------------------------ */
	var $form = $( '#rdsco-pd-campaign-form' );

	function money( n ) {
		var cur = $( '#rdsco-pd-preview' ).data( 'currency' ) || '$';
		return cur + Number( n ).toFixed( 2 );
	}

	function discountText( type, amount ) {
		return type === 'fixed' ? money( amount ) : Number( amount ) + '%';
	}

	function apply( price, type, amount ) {
		var off = type === 'fixed' ? amount : ( price * amount ) / 100;
		return Math.max( 0, price - off );
	}

	function updatePreview() {
		var $out = $( '[data-preview-price]' );
		if ( ! $form.length || ! $out.length ) {
			return;
		}
		var state = toggleState( $form );
		var base = 100;
		var type = 'percent';
		var amount = 0;

		if ( state.method === 'tiered' ) {
			var parts = [];
			$form.find( '[data-repeater="tiers"] [data-row]' ).each( function () {
				var from = parseFloat( $( this ).find( 'input[name$="[from]"]' ).val() );
				var t = $( this ).find( 'select' ).val();
				var a = parseFloat( $( this ).find( 'input[name$="[amount]"]' ).val() );
				if ( from > 0 && a > 0 ) {
					parts.push( ( state.tier_basis === 'amount' ? money( from ) : from + '×' ) + ': ' + discountText( t, a ) );
				}
			} );
			$out.empty().append( $( '<strong>' ).text( money( base ) ) );
			if ( parts.length ) {
				$out.append( $( '<div class="rdsco-pd-preview__save">' ).text( parts.join( ' · ' ) ) );
			}
			return;
		}

		if ( state.scope === 'only' ) {
			var $first = $form.find( '[data-repeater="rules"] [data-row]' ).first();
			type = $first.find( 'select.rdsco-pd-type' ).val();
			amount = parseFloat( $first.find( '.rdsco-pd-amount' ).val() ) || 0;
		} else {
			type = $form.find( 'select[name="campaign[simple_type]"]' ).val();
			amount = parseFloat( $form.find( 'input[name="campaign[simple_amount]"]' ).val() ) || 0;
		}

		$out.empty();
		if ( amount > 0 ) {
			$out.append( $( '<del>' ).text( money( base ) ) )
				.append( ' ' )
				.append( $( '<strong>' ).text( money( apply( base, type, amount ) ) ) )
				.append( ' ' )
				.append( $( '<span class="rdsco-pd-preview__save">' ).text( 'Save ' + discountText( type, amount ) ) );
		} else {
			$out.append( $( '<strong>' ).text( money( base ) ) );
		}
	}

	/* ------------------------------------------------------------------
	 * Charts (plain SVG, no external library)
	 * ------------------------------------------------------------------ */
	var SVG = 'http://www.w3.org/2000/svg';

	function el( name, attrs ) {
		var node = document.createElementNS( SVG, name );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			node.setAttribute( k, attrs[ k ] );
		} );
		return node;
	}

	function niceMax( v ) {
		if ( v <= 0 ) {
			return 1;
		}
		var p = Math.pow( 10, Math.floor( Math.log10( v ) ) );
		var n = v / p;
		var step = n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10;
		return step * p;
	}

	function shortDate( day ) {
		var d = new Date( day + 'T00:00:00' );
		return d.toLocaleDateString( undefined, { month: 'short', day: 'numeric' } );
	}

	function drawChart( box ) {
		var data;
		try {
			data = JSON.parse( box.getAttribute( 'data-chart' ) || '[]' );
		} catch ( e ) {
			data = [];
		}
		var metric = box.getAttribute( 'data-metric' ) || 'sales';
		var type = box.getAttribute( 'data-type' ) || 'line';
		var cur = box.getAttribute( 'data-currency' ) || '$';
		var fmt = function ( v ) {
			return metric === 'orders' ? String( Math.round( v ) ) : cur + Number( v ).toLocaleString( undefined, { maximumFractionDigits: 2 } );
		};

		box.innerHTML = '';
		var w = box.clientWidth || 600;
		var h = box.clientHeight || 240;
		var padL = type === 'bars' ? 4 : 64;
		var padB = type === 'bars' ? 4 : 28;
		var padT = 10;
		var plotW = Math.max( 10, w - padL - 8 );
		var plotH = Math.max( 10, h - padT - padB );
		var values = data.map( function ( d ) {
			return Number( d[ metric ] ) || 0;
		} );
		var top = Math.max.apply( null, values.concat( [ 0 ] ) );
		// Order counts are whole numbers: keep every grid line on a whole number.
		var max = metric === 'orders' ? Math.max( 4, Math.ceil( top / 4 ) * 4 ) : niceMax( top );
		var svg = el( 'svg', { viewBox: '0 0 ' + w + ' ' + h, role: 'img', 'aria-label': box.getAttribute( 'aria-label' ) || 'Daily chart' } );
		var tip = document.createElement( 'div' );
		tip.className = 'rdsco-pd-chart__tip';
		tip.hidden = true;

		if ( type !== 'bars' ) {
			[ 0, 0.25, 0.5, 0.75, 1 ].forEach( function ( f ) {
				var y = padT + plotH - f * plotH;
				svg.appendChild( el( 'line', { x1: padL, x2: padL + plotW, y1: y, y2: y, stroke: f === 0 ? '#9ca3af' : '#e5e7eb' } ) );
				var label = el( 'text', { x: padL - 8, y: y + 4, 'text-anchor': 'end', 'font-size': 11, fill: '#4b5563' } );
				label.textContent = fmt( max * f );
				svg.appendChild( label );
			} );
		}

		var n = Math.max( 1, data.length );
		var stepX = plotW / n;
		var points = [];

		function showTip( i, x, y ) {
			var d = data[ i ];
			tip.innerHTML = '';
			var lines = [
				shortDate( d.day ),
				( i18n.sales || 'Sales' ) + ': ' + cur + Number( d.sales ).toFixed( 2 ),
				( i18n.orders || 'Orders' ) + ': ' + d.orders,
				( i18n.discount || 'Discount given' ) + ': ' + cur + Number( d.discount ).toFixed( 2 ),
			];
			lines.forEach( function ( t, k ) {
				if ( k ) {
					tip.appendChild( document.createElement( 'br' ) );
				}
				tip.appendChild( document.createTextNode( t ) );
			} );
			tip.style.left = ( x / w ) * 100 + '%';
			tip.style.top = y + 'px';
			tip.hidden = false;
		}

		data.forEach( function ( d, i ) {
			var v = values[ i ];
			var x = padL + stepX * i + stepX / 2;
			var y = padT + plotH - ( v / max ) * plotH;
			points.push( x + ',' + y );
			if ( type === 'bars' ) {
				var bw = Math.max( 2, stepX * 0.7 );
				var bar = el( 'rect', { x: x - bw / 2, y: y, width: bw, height: Math.max( 0, padT + plotH - y ), rx: 2, fill: i === data.length - 1 ? '#1d4ed8' : '#93a3b8' } );
				svg.appendChild( bar );
			}
			var hit = el( 'rect', { x: padL + stepX * i, y: padT, width: stepX, height: plotH, fill: 'transparent' } );
			hit.addEventListener( 'mouseenter', function () {
				showTip( i, x, y );
			} );
			hit.addEventListener( 'mouseleave', function () {
				tip.hidden = true;
			} );
			svg.appendChild( hit );
		} );

		if ( type !== 'bars' && data.length ) {
			var line = el( 'polyline', { points: points.join( ' ' ), fill: 'none', stroke: '#1d4ed8', 'stroke-width': 2.5, 'stroke-linejoin': 'round', 'pointer-events': 'none' } );
			svg.appendChild( line );
			data.forEach( function ( d, i ) {
				var xy = points[ i ].split( ',' );
				if ( data.length <= 62 ) {
					svg.appendChild( el( 'circle', { cx: xy[ 0 ], cy: xy[ 1 ], r: 3, fill: '#1d4ed8', 'pointer-events': 'none' } ) );
				}
			} );
			var every = Math.max( 1, Math.ceil( data.length / 8 ) );
			data.forEach( function ( d, i ) {
				if ( i % every === 0 || i === data.length - 1 ) {
					var t = el( 'text', { x: padL + stepX * i + stepX / 2, y: h - 8, 'text-anchor': 'middle', 'font-size': 11, fill: '#4b5563' } );
					t.textContent = shortDate( d.day );
					svg.appendChild( t );
				}
			} );
		}

		box.appendChild( svg );
		box.appendChild( tip );
	}

	function initCharts() {
		var boxes = document.querySelectorAll( '.rdsco-pd-chart[data-chart]' );
		boxes.forEach( drawChart );
		var timer;
		window.addEventListener( 'resize', function () {
			clearTimeout( timer );
			timer = setTimeout( function () {
				boxes.forEach( drawChart );
			}, 150 );
		} );
		$( document ).on( 'click', '[data-chart-metric]', function () {
			var metric = this.getAttribute( 'data-chart-metric' );
			$( '[data-chart-metric]' ).removeClass( 'is-active' ).attr( 'aria-pressed', 'false' );
			$( this ).addClass( 'is-active' ).attr( 'aria-pressed', 'true' );
			var chart = document.getElementById( 'rdsco-pd-report-chart' );
			if ( chart ) {
				chart.setAttribute( 'data-metric', metric );
				drawChart( chart );
			}
		} );
	}

	/* ------------------------------------------------------------------
	 * Boot
	 * ------------------------------------------------------------------ */
	$( function () {
		if ( $form.length ) {
			applyToggles( $form );
			$form.on( 'change', '[data-toggle]', function () {
				applyToggles( $form );
				updatePreview();
			} );
			$form.on( 'input change', 'input, select', updatePreview );
			initRepeaters( $form );
			initCats( $form );
			updatePreview();
		}
		initMedia();
		initCharts();
		$( document ).on( 'click', '.rdsco-pd-confirm-delete', function ( e ) {
			if ( ! window.confirm( i18n.confirmDelete ) ) {
				e.preventDefault();
			}
		} );
	} );
} )( jQuery );
