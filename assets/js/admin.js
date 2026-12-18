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

			var kind = $box.attr( 'data-media' );
			var type = $box.attr( 'data-media-type' ) || 'image/png';

			function set( id, url, full ) {
				$id.val( id || '' ).attr( 'data-full', full || '' );
				$img.attr( 'src', url || '' ).prop( 'hidden', ! url );
				$empty.prop( 'hidden', !! url );
				$remove.prop( 'hidden', ! url );
				if ( kind === 'badge' ) {
					$( '[data-preview-badge]' ).attr( 'src', url || '' ).prop( 'hidden', ! url );
				}
				$( document ).trigger( 'rdsco-pd-media', [ kind, url || '', full || '' ] );
			}

			$box.on( 'click', '[data-media-choose]', function ( e ) {
				e.preventDefault();
				if ( ! window.wp || ! wp.media ) {
					return;
				}
				if ( ! frame ) {
					var png = type === 'image/png';
					frame = wp.media( {
						title: png ? i18n.chooseBadge : i18n.chooseImage,
						button: { text: png ? i18n.useBadge : i18n.useImage },
						library: { type: type },
						multiple: false,
					} );
					frame.on( 'select', function () {
						var a = frame.state().get( 'selection' ).first().toJSON();
						var url = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
						set( a.id, url, a.url );
					} );
				}
				frame.open();
			} );

			$box.on( 'click', '[data-media-remove]', function ( e ) {
				e.preventDefault();
				set( '', '', '' );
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
	 * Promotions (campaign form): tabs, colours, previews
	 * ------------------------------------------------------------------ */
	var ALLOWED = { SPAN: 1, STRONG: 1, B: 1, EM: 1, I: 1, U: 1, S: 1, DEL: 1, A: 1 };

	// Keeps only simple formatting tags with a style, for the preview.
	function cleanHtml( html ) {
		var tpl = document.createElement( 'template' );
		tpl.innerHTML = html;
		( function walk( node ) {
			Array.prototype.slice.call( node.childNodes ).forEach( function ( child ) {
				if ( child.nodeType === 1 ) {
					walk( child );
					if ( ! ALLOWED[ child.tagName ] ) {
						while ( child.firstChild ) {
							node.insertBefore( child.firstChild, child );
						}
						node.removeChild( child );
						return;
					}
					Array.prototype.slice.call( child.attributes ).forEach( function ( at ) {
						if ( at.name !== 'style' ) {
							child.removeAttribute( at.name );
						}
					} );
				} else if ( child.nodeType !== 3 ) {
					node.removeChild( child );
				}
			} );
		} )( tpl.content );
		var div = document.createElement( 'div' );
		div.appendChild( tpl.content );
		return div.innerHTML;
	}

	function firstLine( html ) {
		var lines = String( html || '' )
			.replace( /<br\s*\/?>/gi, '\n' )
			.replace( /<\/p>/gi, '\n' )
			.replace( /<p(\s[^>]*)?>/gi, '' )
			.split( '\n' );
		for ( var i = 0; i < lines.length; i++ ) {
			var text = lines[ i ].replace( /<[^>]*>/g, '' ).replace( /&nbsp;/g, '' ).trim();
			if ( text ) {
				return lines[ i ];
			}
		}
		return '';
	}

	function field( name ) {
		var $f = $form.find( '[name="campaign[' + name + ']"]' );
		if ( $f.is( ':radio' ) ) {
			return $f.filter( ':checked' ).val();
		}
		if ( $f.is( ':checkbox' ) ) {
			return $f.is( ':checked' );
		}
		return $f.val();
	}

	function editorText() {
		var ed = window.tinymce && tinymce.get( 'rdsco_pd_tb_text' );
		if ( ed && ! ed.isHidden() ) {
			return ed.getContent();
		}
		return $( '#rdsco_pd_tb_text' ).val();
	}

	function repeatValue( on, dir ) {
		if ( ! on ) {
			return 'no-repeat';
		}
		return { x: 'repeat-x', y: 'repeat-y', both: 'repeat' }[ dir ] || 'repeat';
	}

	function mediaFull( key ) {
		return $form.find( '[data-media="' + key + '"] [data-media-id]' ).attr( 'data-full' ) || '';
	}

	function updateTopbarPreview() {
		var box = document.getElementById( 'rdsco-pd-tb-preview' );
		if ( ! box ) {
			return;
		}
		var bg = field( 'tb_bg' );
		var style = box.style;
		var layer = box.querySelector( '[data-tb-preview-bg]' ).style;
		style.backgroundColor = field( 'tb_color' );
		style.backgroundImage = '';
		layer.backgroundImage = '';
		if ( bg === 'gradient' ) {
			style.backgroundImage = 'linear-gradient(' + ( parseInt( field( 'tb_grad_angle' ), 10 ) || 0 ) + 'deg,' + field( 'tb_grad_from' ) + ',' + field( 'tb_grad_to' ) + ')';
		} else if ( bg === 'image' && mediaFull( 'topbar' ) ) {
			var rep = field( 'tb_repeat' ) === '1';
			var pct = function ( name ) {
				return Math.max( 1, Math.min( 100, parseInt( field( name ), 10 ) || 100 ) );
			};
			layer.backgroundImage = 'url("' + mediaFull( 'topbar' ).replace( /"/g, '%22' ) + '")';
			layer.backgroundRepeat = repeatValue( rep, field( 'tb_repeat_dir' ) );
			layer.backgroundSize = pct( 'tb_img_width' ) + '% auto';
			layer.backgroundPosition = rep ? 'left center' : 'center';
			layer.opacity = pct( 'tb_img_opacity' ) / 100;
		}
		style.color = field( 'tb_text_color' );
		var icon = box.querySelector( '[data-tb-preview-icon]' );
		var iconUrl = field( 'tb_icon' ) === '1' ? mediaFull( 'tbicon' ) : '';
		if ( iconUrl ) {
			icon.src = iconUrl;
		}
		icon.hidden = ! iconUrl;
		box.querySelector( '[data-tb-preview-text]' ).style.textAlign = field( 'tb_align' ) || 'center';
		var line = firstLine( editorText() );
		var $text = $( box ).find( '[data-tb-preview-text]' );
		if ( line ) {
			$text.removeClass( 'is-empty' ).html( cleanHtml( line ) );
		} else {
			$text.addClass( 'is-empty' ).text( i18n.previewEmpty || '' );
		}
		$( box ).find( '[data-tb-preview-countdown]' ).prop( 'hidden', ! field( 'tb_countdown' ) || field( 'no_end' ) );
	}

	function scalePopupBox() {
		var wrap = document.getElementById( 'rdsco-pd-pp-preview' );
		var box = wrap && wrap.querySelector( '[data-pp-box]' );
		if ( ! box || ! wrap.clientWidth ) {
			return;
		}
		var w = parseInt( box.style.width, 10 );
		var h = parseInt( box.style.height, 10 );
		var scale = Math.min( 1, ( wrap.clientWidth - 2 ) / w );
		box.style.transform = 'scale(' + scale + ')';
		wrap.style.height = Math.round( h * scale ) + 'px';
	}

	function updatePopupPreview() {
		var wrap = document.getElementById( 'rdsco-pd-pp-preview' );
		if ( ! wrap ) {
			return;
		}
		var box = wrap.querySelector( '[data-pp-box]' );
		var url = mediaFull( 'popup' );
		box.style.backgroundColor = field( 'pp_bg' );
		box.style.backgroundImage = url ? 'url("' + url.replace( /"/g, '%22' ) + '")' : '';
		box.style.backgroundSize = field( 'pp_fit' );
		box.style.backgroundPosition = field( 'pp_pos' );
		box.style.backgroundRepeat = repeatValue( field( 'pp_repeat' ) === '1', field( 'pp_repeat_dir' ) );
		var $dev = $( '[data-pp-device].is-active' );
		$( '[data-pp-size]' ).text( ( i18n.popupSize || '%1$d × %2$d' ).replace( '%1$d', $dev.data( 'w' ) ).replace( '%2$d', $dev.data( 'h' ) ) );
		scalePopupBox();
	}

	function updatePromoPreviews() {
		updateTopbarPreview();
		updatePopupPreview();
	}

	function initPromos() {
		if ( ! $( '#rdsco-pd-promos' ).length ) {
			return;
		}

		// Tabs.
		var $tabs = $( '#rdsco-pd-promos [role="tab"]' );
		function selectTab( $tab ) {
			$tabs.removeClass( 'is-active' ).attr( { 'aria-selected': 'false', tabindex: '-1' } );
			$tab.addClass( 'is-active' ).attr( { 'aria-selected': 'true', tabindex: '0' } );
			$( '#rdsco-pd-promos [role="tabpanel"]' ).prop( 'hidden', true );
			$( '#' + $tab.attr( 'aria-controls' ) ).prop( 'hidden', false );
			updatePromoPreviews();
		}
		$tabs.on( 'click', function () {
			selectTab( $( this ) );
		} );
		$tabs.on( 'keydown', function ( e ) {
			var $visible = $tabs.not( '[hidden]' );
			var i = $visible.index( this );
			if ( e.key === 'ArrowRight' || e.key === 'ArrowLeft' ) {
				e.preventDefault();
				var next = $visible.eq( ( i + ( e.key === 'ArrowRight' ? 1 : -1 ) + $visible.length ) % $visible.length );
				next.trigger( 'focus' );
				selectTab( next );
			}
		} );
		$tabs.filter( ':not(.is-active)' ).attr( 'tabindex', '-1' );

		// Colour pickers.
		if ( $.fn.wpColorPicker ) {
			$( '.rdsco-pd-color' ).wpColorPicker( {
				change: function () {
					setTimeout( updatePromoPreviews, 0 );
				},
				clear: function () {
					setTimeout( updatePromoPreviews, 0 );
				},
			} );
		}

		// Range + number pairs.
		$form.on( 'input change', '[data-sync]', function () {
			var key = this.getAttribute( 'data-sync' );
			$form.find( '[data-sync="' + key + '"]' ).not( this ).val( this.value );
			updateTopbarPreview();
		} );

		// Popup device sizes.
		$( document ).on( 'click', '[data-pp-device]', function () {
			$( '[data-pp-device]' ).removeClass( 'is-active' ).attr( 'aria-pressed', 'false' );
			$( this ).addClass( 'is-active' ).attr( 'aria-pressed', 'true' );
			var box = document.querySelector( '#rdsco-pd-pp-preview [data-pp-box]' );
			box.style.width = $( this ).data( 'w' ) + 'px';
			box.style.height = $( this ).data( 'h' ) + 'px';
			updatePopupPreview();
		} );

		// Images chosen in the media library.
		$( document ).on( 'rdsco-pd-media', function ( e, kind, url ) {
			if ( kind === 'floating' ) {
				$( '[data-fi-preview]' ).attr( 'src', url ).prop( 'hidden', ! url );
				$( '[data-fi-empty]' ).prop( 'hidden', !! url );
			}
			updatePromoPreviews();
		} );

		// Top bar text editor (visual and text modes).
		$( document ).on( 'tinymce-editor-init', function ( e, editor ) {
			if ( editor.id === 'rdsco_pd_tb_text' ) {
				editor.on( 'input keyup change NodeChange SetContent', updateTopbarPreview );
			}
		} );
		$( '#rdsco_pd_tb_text' ).on( 'input', updateTopbarPreview );

		$form.on( 'input change', 'input, select', updatePromoPreviews );
		$( window ).on( 'resize', scalePopupBox );
		updatePromoPreviews();
	}

	/* ------------------------------------------------------------------
	 * Campaign list: on / off switch
	 * ------------------------------------------------------------------ */
	function initSwitches() {
		$( document ).on( 'click', '[data-toggle-campaign]', function ( e ) {
			e.preventDefault();
			var $sw = $( this );
			if ( $sw.hasClass( 'is-busy' ) ) {
				return;
			}
			var on = $sw.attr( 'aria-checked' ) !== 'true';
			$sw.addClass( 'is-busy' ).attr( 'aria-checked', on ? 'true' : 'false' );
			$.post( i18n.ajaxUrl, {
				action: 'rdsco_pd_toggle_campaign',
				nonce: i18n.toggleNonce,
				id: $sw.attr( 'data-toggle-campaign' ),
				enabled: on ? 1 : 0,
			} )
				.done( function ( res ) {
					if ( ! res || ! res.success ) {
						$sw.attr( 'aria-checked', on ? 'false' : 'true' );
						window.alert( i18n.toggleFailed );
						return;
					}
					$sw.attr( { 'aria-checked': res.data.enabled ? 'true' : 'false', href: res.data.href } );
					$sw.closest( 'tr' ).find( '[data-status-chip]' )
						.attr( 'class', 'rdsco-pd-chip rdsco-pd-chip--' + res.data.status )
						.text( res.data.label );
				} )
				.fail( function () {
					$sw.attr( 'aria-checked', on ? 'false' : 'true' );
					window.alert( i18n.toggleFailed );
				} )
				.always( function () {
					$sw.removeClass( 'is-busy' );
				} );
		} );
		$( document ).on( 'keydown', '[data-toggle-campaign]', function ( e ) {
			if ( e.key === ' ' ) {
				e.preventDefault();
				$( this ).trigger( 'click' );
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
		var $settings = $( '#rdsco-pd-settings-form' );
		if ( $settings.length ) {
			applyToggles( $settings );
			$settings.on( 'change', '[data-toggle]', function () {
				applyToggles( $settings );
			} );
		}
		initMedia();
		initPromos();
		initSwitches();
		initCharts();
		$( document ).on( 'click', '.rdsco-pd-confirm-delete', function ( e ) {
			if ( ! window.confirm( i18n.confirmDelete ) ) {
				e.preventDefault();
			}
		} );
	} );
} )( jQuery );
