/* RDSCO WooCommerce Pro Discount — campaign promotions (top bar, popup, floating icon) */
( function () {
	'use strict';

	var t = window.rdscoPdFront || {};

	function now() {
		return Math.floor( Date.now() / 1000 );
	}

	function storage( kind ) {
		try {
			return kind === 'local' ? window.localStorage : window.sessionStorage;
		} catch ( e ) {
			return null;
		}
	}

	function read( kind, key ) {
		var s = storage( kind );
		try {
			return s ? s.getItem( key ) : null;
		} catch ( e ) {
			return null;
		}
	}

	function write( kind, key, value ) {
		var s = storage( kind );
		try {
			if ( s ) {
				s.setItem( key, value );
			}
		} catch ( e ) {}
	}

	function remove( el ) {
		if ( el && el.parentNode ) {
			el.parentNode.removeChild( el );
		}
	}

	// A cached page can outlive its campaign: hide promotions once it has ended.
	function ended( el ) {
		var end = parseInt( el.getAttribute( 'data-end' ), 10 ) || 0;
		return end > 0 && now() >= end;
	}

	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	function remaining( seconds ) {
		var d = Math.floor( seconds / 86400 );
		var h = Math.floor( ( seconds % 86400 ) / 3600 );
		var m = Math.floor( ( seconds % 3600 ) / 60 );
		var s = seconds % 60;
		var clock = pad( h ) + ':' + pad( m ) + ':' + pad( s );
		return d ? d + ( t.day || 'd' ) + ' ' + clock : clock;
	}

	/* Top bar ----------------------------------------------------------- */
	function topbar() {
		var bar = document.getElementById( 'rdsco-pd-topbar' );
		if ( ! bar ) {
			return;
		}
		if ( ended( bar ) ) {
			remove( bar );
			return;
		}
		if ( bar.hasAttribute( 'data-move' ) ) {
			document.body.insertBefore( bar, document.body.firstChild );
		}

		var timers = [];
		function close() {
			write( 'session', 'rdsco_pd_tb_' + bar.getAttribute( 'data-id' ), '1' );
			timers.forEach( clearInterval );
			remove( bar );
		}
		var btn = bar.querySelector( '[data-close]' );
		if ( btn ) {
			btn.addEventListener( 'click', close );
		}

		var countdown = bar.querySelector( '[data-countdown]' );
		if ( countdown ) {
			var end = parseInt( countdown.getAttribute( 'data-countdown' ), 10 );
			var out = countdown.querySelector( 'b' );
			var tick = function () {
				var left = end - now();
				if ( left <= 0 ) {
					timers.forEach( clearInterval );
					remove( bar );
					return;
				}
				out.textContent = remaining( left );
			};
			tick();
			timers.push( setInterval( tick, 1000 ) );
		}

		var lines = bar.querySelectorAll( '.rdsco-pd-topbar__line' );
		if ( lines.length < 2 ) {
			return;
		}
		var speed = Math.max( 1, parseInt( bar.getAttribute( 'data-speed' ), 10 ) || 4 ) * 1000;
		var index = 0;
		var paused = false;
		[ 'mouseenter', 'focusin' ].forEach( function ( ev ) {
			bar.addEventListener( ev, function () {
				paused = true;
			} );
		} );
		[ 'mouseleave', 'focusout' ].forEach( function ( ev ) {
			bar.addEventListener( ev, function () {
				paused = false;
			} );
		} );
		timers.push(
			setInterval( function () {
				if ( paused || document.hidden ) {
					return;
				}
				var current = lines[ index ];
				index = ( index + 1 ) % lines.length;
				var next = lines[ index ];
				current.classList.remove( 'is-active' );
				current.classList.add( 'is-leaving' );
				current.setAttribute( 'aria-hidden', 'true' );
				next.classList.remove( 'is-leaving' );
				next.classList.add( 'is-active' );
				next.removeAttribute( 'aria-hidden' );
				setTimeout( function () {
					current.classList.remove( 'is-leaving' );
				}, 700 );
			}, speed )
		);
	}

	/* Popup ------------------------------------------------------------- */
	function popup() {
		var dialog = document.getElementById( 'rdsco-pd-popup' );
		if ( ! dialog ) {
			return;
		}
		if ( ended( dialog ) || typeof dialog.showModal !== 'function' ) {
			remove( dialog );
			return;
		}
		var key = 'rdsco_pd_pp_' + dialog.getAttribute( 'data-id' );
		var freq = dialog.getAttribute( 'data-freq' );
		if ( freq === 'session' && read( 'session', key ) ) {
			return;
		}
		if ( freq === 'day' && Date.now() - ( parseInt( read( 'local', key ), 10 ) || 0 ) < 86400000 ) {
			return;
		}

		function close() {
			if ( dialog.open ) {
				dialog.close();
			}
		}
		dialog.querySelector( '[data-close]' ).addEventListener( 'click', close );
		// A click on the dark area around the popup closes it.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) {
				close();
			}
		} );

		var delay = Math.max( 0, parseInt( dialog.getAttribute( 'data-delay' ), 10 ) || 0 ) * 1000;
		setTimeout( function () {
			if ( ! document.body.contains( dialog ) || document.querySelector( 'dialog[open]' ) ) {
				return;
			}
			dialog.showModal();
			dialog.querySelector( '[data-close]' ).focus();
			if ( freq === 'session' ) {
				write( 'session', key, '1' );
			} else if ( freq === 'day' ) {
				write( 'local', key, String( Date.now() ) );
			}
		}, delay );
	}

	/* Floating icon ----------------------------------------------------- */
	function floating() {
		var icon = document.getElementById( 'rdsco-pd-float' );
		if ( ! icon ) {
			return;
		}
		var key = 'rdsco_pd_fi_' + icon.getAttribute( 'data-id' );
		if ( ended( icon ) || read( 'session', key ) ) {
			remove( icon );
			return;
		}
		icon.classList.add( 'is-ready' );
		icon.querySelector( '[data-close]' ).addEventListener( 'click', function () {
			write( 'session', key, '1' );
			remove( icon );
		} );
	}

	function boot() {
		topbar();
		popup();
		floating();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
