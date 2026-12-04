/**
 * SimplePress Admin — JavaScript
 *
 * Funcionalidades:
 * - Sincronización del sidebar con Alpine.js
 * - Auto-dismiss de notices (3s)
 * - Persistencia del estado del sidebar en localStorage
 * - Accesibilidad: gestión de foco en modal
 * - Helpers de Alpine.js para el plugin de medios
 *
 * Stack: Vanilla JS + Alpine.js (ya cargado vía enqueue).
 * Sin jQuery. Sin frameworks.
 *
 * @package SimplePress
 */

'use strict';

/* ── Inicialización ────────────────────────────────────────────────────── */

document.addEventListener( 'DOMContentLoaded', function () {

	SimplePress.init();

} );

const SimplePress = {

	init() {
		this.initNotices();
		this.initKeyboardNav();
		this.restoreAlpineState();
	},

	// ── Notices ────────────────────────────────────────────────────────── */

	/**
	 * Auto-dismiss de notices de éxito después de 4 segundos.
	 */
	initNotices() {
		const successAlerts = document.querySelectorAll( '.sp-alert-success' );
		successAlerts.forEach( function ( alert ) {
			setTimeout( function () {
				alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
				alert.style.opacity    = '0';
				alert.style.transform  = 'translateY(-8px)';
				setTimeout( function () { alert.remove(); }, 400 );
			}, 4000 );
		} );
	},

	// ── Teclado ────────────────────────────────────────────────────────── */

	/**
	 * Mejoras de navegación por teclado.
	 */
	initKeyboardNav() {
		// Saltar al contenido principal con Tab (si existe un skip link).
		document.addEventListener( 'keydown', function ( e ) {
			// Alt + S → ir al sidebar.
			if ( e.altKey && e.key === 's' ) {
				e.preventDefault();
				const firstNavLink = document.querySelector( '.sp-nav-link' );
				if ( firstNavLink ) firstNavLink.focus();
			}

			// Alt + M → ir al contenido principal.
			if ( e.altKey && e.key === 'm' ) {
				e.preventDefault();
				const mainContent = document.getElementById( 'sp-main-content' );
				if ( mainContent ) mainContent.focus();
			}
		} );
	},

	// ── Estado sidebar ─────────────────────────────────────────────────── */

	/**
	 * Persiste el estado del sidebar (abierto/cerrado) en localStorage.
	 * Alpine.js lee esto al inicializar.
	 */
	restoreAlpineState() {
		// Esperar a que Alpine.js esté listo.
		document.addEventListener( 'alpine:initialized', function () {
			const appEl = document.querySelector( '.sp-app' );
			if ( ! appEl ) return;

			// Escuchar cambios de estado del sidebar desde Alpine.
			appEl.addEventListener( 'sidebar-toggle', function ( e ) {
				try {
					localStorage.setItem( 'sp_sidebar_open', e.detail.open ? '1' : '0' );
				} catch ( err ) {
					// localStorage no disponible.
				}
			} );
		} );
	},

	// ── Utilidades ─────────────────────────────────────────────────────── */

	/**
	 * Muestra una notificación temporal en el topbar.
	 *
	 * @param {string} message Mensaje a mostrar.
	 * @param {string} type    Tipo: 'success' | 'danger'.
	 */
	showNotice( message, type = 'success' ) {
		const bar = document.querySelector( '.sp-notice-bar' ) || this.createNoticeBar();

		const alert = document.createElement( 'div' );
		alert.className = `sp-alert sp-alert-${type}`;
		alert.setAttribute( 'role', 'alert' );
		alert.setAttribute( 'aria-live', 'assertive' );

		const icon  = type === 'success' ? 'check-circle' : 'exclamation-circle';
		alert.innerHTML = `<i class="bi bi-${icon}" aria-hidden="true"></i> ${this.escapeHtml( message )}`;

		bar.appendChild( alert );

		if ( type === 'success' ) {
			setTimeout( function () {
				alert.style.opacity   = '0';
				alert.style.transform = 'translateY(-8px)';
				alert.style.transition = 'opacity .4s, transform .4s';
				setTimeout( function () { alert.remove(); }, 400 );
			}, 4000 );
		}
	},

	/**
	 * Crea el contenedor de notices si no existe.
	 * @returns {HTMLElement}
	 */
	createNoticeBar() {
		const bar       = document.createElement( 'div' );
		bar.className   = 'sp-notice-bar';
		bar.style.padding = '0 var(--sp-content-pad)';
		bar.style.paddingTop = '16px';

		const main = document.querySelector( '.sp-content' );
		if ( main ) {
			main.parentElement.insertBefore( bar, main );
		}
		return bar;
	},

	/**
	 * Escapa HTML para prevenir XSS en mensajes dinámicos.
	 * @param {string} str
	 * @returns {string}
	 */
	escapeHtml( str ) {
		const div = document.createElement( 'div' );
		div.appendChild( document.createTextNode( str ) );
		return div.innerHTML;
	},

	// ── AJAX helpers ───────────────────────────────────────────────────── */

	/**
	 * Realiza una petición AJAX al endpoint de WordPress.
	 *
	 * @param {string} action Acción de AJAX.
	 * @param {object} data   Datos adicionales.
	 * @returns {Promise<any>}
	 */
	async ajax( action, data = {} ) {
		if ( ! window.SimplePressData ) {
			throw new Error( 'SimplePressData no está definido.' );
		}

		const formData = new FormData();
		formData.append( 'action', action );
		formData.append( 'nonce', SimplePressData.nonce );

		Object.entries( data ).forEach( ( [ key, value ] ) => {
			formData.append( key, value );
		} );

		const response = await fetch( SimplePressData.ajaxUrl, {
			method: 'POST',
			body: formData,
		} );

		if ( ! response.ok ) {
			throw new Error( `HTTP error! status: ${response.status}` );
		}

		return response.json();
	},

};

/* ── Componentes Alpine.js adicionales ────────────────────────────────── */

/**
 * Componente Alpine para la vista de lista de contenido.
 * Gestiona el foco del modal cuando se abre/cierra.
 */
document.addEventListener( 'alpine:initialized', function () {

	// Gestionar foco cuando el modal de confirmación se abre.
	document.addEventListener( 'sp:modal-open', function ( e ) {
		const modal = document.querySelector( '.sp-modal' );
		if ( modal ) {
			const firstBtn = modal.querySelector( 'button, [href], [tabindex]' );
			if ( firstBtn ) {
				requestAnimationFrame( () => firstBtn.focus() );
			}
		}
	} );

} );

/* ── Accesibilidad: Role card toggles ─────────────────────────────────── */

/**
 * Sincroniza el estado visual de las tarjetas de rol con el checkbox interno.
 */
document.addEventListener( 'DOMContentLoaded', function () {

	const roleCards = document.querySelectorAll( '.sp-role-card' );

	roleCards.forEach( function ( card ) {
		const checkbox = card.querySelector( '.sp-role-checkbox' );
		if ( ! checkbox ) return;

		// Actualizar clase al cambiar el checkbox.
		checkbox.addEventListener( 'change', function () {
			card.classList.toggle( 'sp-role-card--active', checkbox.checked );
		} );

		// Actualizar al hacer clic en la tarjeta.
		card.addEventListener( 'click', function () {
			if ( ! checkbox.disabled ) {
				// El click en el label ya lo maneja el browser, solo actualizamos la clase.
				setTimeout( function () {
					card.classList.toggle( 'sp-role-card--active', checkbox.checked );
				}, 0 );
			}
		} );
	} );

} );
