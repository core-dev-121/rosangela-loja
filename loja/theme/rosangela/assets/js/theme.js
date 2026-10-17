/* Rosangela theme: menus, filters, home tabs, variation buttons, quantity steppers. */
( function () {
	'use strict';

	function onReady( fn ) {
		if ( document.readyState !== 'loading' ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	/* Off-canvas panels (menu drawer, mobile filters) */
	function panel( openSel, panelEl, closeSel, openClass ) {
		if ( ! panelEl ) {
			return;
		}
		var openers = document.querySelectorAll( openSel );
		function setOpen( open ) {
			if ( openClass ) {
				panelEl.classList.toggle( openClass, open );
			} else {
				panelEl.hidden = ! open;
			}
			document.body.classList.toggle( 'no-scroll', open );
			openers.forEach( function ( b ) {
				b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );
		}
		openers.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				setOpen( true );
			} );
		} );
		panelEl.querySelectorAll( closeSel ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				setOpen( false );
			} );
		} );
		panelEl.addEventListener( 'click', function ( e ) {
			if ( e.target === panelEl ) {
				setOpen( false );
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				setOpen( false );
			}
		} );
	}

	/* Home "Destaques" tabs: filter cards by top-level category */
	function tabs() {
		document.querySelectorAll( '[data-filter-target]' ).forEach( function ( bar ) {
			var list = document.querySelector( bar.getAttribute( 'data-filter-target' ) );
			if ( ! list ) {
				return;
			}
			bar.addEventListener( 'click', function ( e ) {
				var btn = e.target.closest( 'button[data-filter]' );
				if ( ! btn ) {
					return;
				}
				var f = btn.getAttribute( 'data-filter' );
				bar.querySelectorAll( 'button' ).forEach( function ( b ) {
					b.classList.toggle( 'on', b === btn );
				} );
				list.querySelectorAll( 'li.product' ).forEach( function ( li ) {
					var cats = ( li.getAttribute( 'data-cats' ) || '' ).split( ' ' );
					li.hidden = f !== '*' && cats.indexOf( f ) === -1;
				} );
			} );
		} );
	}

	/* Variation <select>s become buttons; the select stays the source of truth for WooCommerce. */
	function variationButtons() {
		document.querySelectorAll( '.variations_form' ).forEach( function ( form ) {
			form.querySelectorAll( 'select[name^="attribute_"]' ).forEach( function ( select ) {
				var wrap = document.createElement( 'div' );
				wrap.className = 'var-buttons';
				wrap.setAttribute( 'role', 'radiogroup' );
				select.after( wrap );
				select.classList.add( 'var-select-hidden' );

				function render() {
					wrap.innerHTML = '';
					Array.prototype.forEach.call( select.options, function ( opt ) {
						if ( ! opt.value ) {
							return;
						}
						var b = document.createElement( 'button' );
						b.type = 'button';
						b.textContent = opt.textContent;
						b.setAttribute( 'role', 'radio' );
						b.setAttribute( 'aria-checked', opt.value === select.value ? 'true' : 'false' );
						if ( opt.disabled ) {
							b.disabled = true;
						}
						b.addEventListener( 'click', function () {
							select.value = select.value === opt.value ? '' : opt.value;
							select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
							if ( window.jQuery ) {
								window.jQuery( select ).trigger( 'change' );
							}
						} );
						wrap.appendChild( b );
					} );
				}
				render();
				select.addEventListener( 'change', render );
				if ( window.jQuery ) {
					window.jQuery( form ).on( 'woocommerce_update_variation_values reset_data', render );
				}
			} );
		} );
	}

	/* − / + around quantity inputs */
	function quantitySteppers( root ) {
		( root || document ).querySelectorAll( '.quantity:not(.has-stepper)' ).forEach( function ( q ) {
			var input = q.querySelector( 'input.qty' );
			if ( ! input || input.type === 'hidden' ) {
				return;
			}
			q.classList.add( 'has-stepper' );
			function step( dir ) {
				var min = parseFloat( input.min ) || 0;
				var max = parseFloat( input.max ) || Infinity;
				var s = parseFloat( input.step ) || 1;
				var v = ( parseFloat( input.value ) || 0 ) + dir * s;
				input.value = Math.min( max, Math.max( min, v ) );
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				if ( window.jQuery ) {
					window.jQuery( input ).trigger( 'change' );
				}
			}
			var minus = document.createElement( 'button' );
			minus.type = 'button';
			minus.className = 'qty-btn';
			minus.textContent = '−';
			minus.setAttribute( 'aria-label', 'Diminuir' );
			minus.addEventListener( 'click', function () {
				step( -1 );
			} );
			var plus = minus.cloneNode( true );
			plus.textContent = '+';
			plus.setAttribute( 'aria-label', 'Aumentar' );
			plus.addEventListener( 'click', function () {
				step( 1 );
			} );
			q.insertBefore( minus, input );
			q.appendChild( plus );
		} );
	}

	/* Cookie consent: remember the choice, load measurement scripts only after "Aceitar". */
	function setConsent( value ) {
		document.cookie = 'rosangela_consent=' + value + ';path=/;max-age=' + 60 * 60 * 24 * 180 + ';SameSite=Lax' + ( location.protocol === 'https:' ? ';Secure' : '' );
	}
	function getConsent() {
		var m = document.cookie.match( /(?:^|; )rosangela_consent=(all|essential)/ );
		return m ? m[ 1 ] : '';
	}
	function loadAnalytics() {
		var cfg = window.rosangelaAnalytics;
		if ( ! cfg || window.rosangelaAnalyticsLoaded ) {
			return;
		}
		window.rosangelaAnalyticsLoaded = true;
		if ( cfg.ga4 ) {
			var s = document.createElement( 'script' );
			s.async = true;
			s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent( cfg.ga4 );
			document.head.appendChild( s );
			window.dataLayer = window.dataLayer || [];
			window.gtag = function () { window.dataLayer.push( arguments ); };
			window.gtag( 'js', new Date() );
			window.gtag( 'config', cfg.ga4 );
		}
		if ( cfg.pixel ) {
			/* Meta Pixel base code */
			! function ( f, b, e, v, n, t, s ) { if ( f.fbq ) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply( n, arguments ) : n.queue.push( arguments ); }; if ( ! f._fbq ) f._fbq = n; n.push = n; n.loaded = ! 0; n.version = '2.0'; n.queue = []; t = b.createElement( e ); t.async = ! 0; t.src = v; s = b.getElementsByTagName( e )[ 0 ]; s.parentNode.insertBefore( t, s ); }( window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js' );
			window.fbq( 'init', cfg.pixel );
			window.fbq( 'track', 'PageView' );
		}
	}
	function consent() {
		var box = document.getElementById( 'consent' );
		if ( getConsent() === 'all' ) {
			loadAnalytics();
		}
		if ( ! box ) {
			return;
		}
		box.hidden = !! getConsent();
		box.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '[data-consent]' );
			if ( ! btn ) {
				return;
			}
			setConsent( btn.getAttribute( 'data-consent' ) );
			box.hidden = true;
			if ( btn.getAttribute( 'data-consent' ) === 'all' ) {
				loadAnalytics();
			}
		} );
		document.querySelectorAll( '.consent-open' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				box.hidden = false;
			} );
		} );
	}

	onReady( function () {
		consent();
		panel( '.menu-btn', document.getElementById( 'drawer' ), '.drawer-close' );
		panel( '.filters-open', document.getElementById( 'filters' ), '.filters-close', 'open' );
		tabs();
		variationButtons();
		quantitySteppers();
		if ( window.jQuery ) {
			window.jQuery( document.body ).on( 'updated_cart_totals updated_wc_div', function () {
				quantitySteppers();
			} );
		}
	} );
} )();
