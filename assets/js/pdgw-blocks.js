( function () {
	'use strict';

	if (
		! window.wp ||
		! window.wp.plugins ||
		! window.wp.element ||
		! window.wc ||
		! window.wc.blocksCheckout ||
		! window.wc.wcSettings
	) {
		return;
	}

	var registerPlugin = window.wp.plugins.registerPlugin;
	var el = window.wp.element.createElement;
	var useState = window.wp.element.useState;
	var useEffect = window.wp.element.useEffect;
	var useRef = window.wp.element.useRef;
	var ExperimentalOrderMeta = window.wc.blocksCheckout.ExperimentalOrderMeta;
	var extensionCartUpdate = window.wc.blocksCheckout.extensionCartUpdate;
	var settings = window.wc.wcSettings.getSetting( 'pdgw-gift-wrap_data', {} );

	if ( ! ExperimentalOrderMeta || ! extensionCartUpdate || ! settings.enabled ) {
		return;
	}

	function GiftWrapPanel( props ) {
		var context = props.context || '';
		var extensions = props.extensions || {};
		var ext = extensions[ 'pdgw-gift-wrap' ] || {};

		if ( 'woocommerce/cart' === context && ! settings.showOnCart ) {
			return null;
		}
		if ( 'woocommerce/checkout' === context && ! settings.showOnCheckout ) {
			return null;
		}
		if ( false === ext.available ) {
			return null;
		}

		var serverEnabled = Boolean( ext.enabled );
		var serverMessage = 'string' === typeof ext.message ? ext.message : '';
		var feeText = 'string' === typeof ext.fee_text && ext.fee_text ? ext.fee_text : ( settings.feeText || '' );
		var maxLength = parseInt( settings.maxLength, 10 ) || 200;

		var enabledState = useState( serverEnabled );
		var enabled = enabledState[ 0 ];
		var setEnabled = enabledState[ 1 ];

		var messageState = useState( serverMessage );
		var message = messageState[ 0 ];
		var setMessage = messageState[ 1 ];

		var updatingState = useState( false );
		var isUpdating = updatingState[ 0 ];
		var setIsUpdating = updatingState[ 1 ];

		var debounceRef = useRef( null );
		var isTypingRef = useRef( false );

		useEffect(
			function () {
				setEnabled( serverEnabled );
			},
			[ serverEnabled ]
		);

		useEffect(
			function () {
				if ( ! isTypingRef.current ) {
					setMessage( serverMessage );
				}
			},
			[ serverMessage ]
		);

		useEffect(
			function () {
				return function () {
					if ( debounceRef.current ) {
						window.clearTimeout( debounceRef.current );
					}
				};
			},
			[]
		);

		function syncWithServer( nextEnabled, nextMessage ) {
			setIsUpdating( true );
			extensionCartUpdate( {
				namespace: 'pdgw-gift-wrap',
				data: {
					enabled: Boolean( nextEnabled ),
					message: nextEnabled ? String( nextMessage || '' ) : '',
				},
			} )
				.catch( function () {
					// Keep UI responsive even if a network error occurs.
				} )
				.finally( function () {
					setIsUpdating( false );
				} );
		}

		function handleToggle( event ) {
			var nextEnabled = Boolean( event.target.checked );
			setEnabled( nextEnabled );
			if ( debounceRef.current ) {
				window.clearTimeout( debounceRef.current );
			}
			syncWithServer( nextEnabled, nextEnabled ? message : '' );
		}

		function handleMessageChange( event ) {
			var nextMessage = String( event.target.value || '' ).slice( 0, maxLength );
			isTypingRef.current = true;
			setMessage( nextMessage );

			if ( debounceRef.current ) {
				window.clearTimeout( debounceRef.current );
			}
			debounceRef.current = window.setTimeout( function () {
				isTypingRef.current = false;
				syncWithServer( true, nextMessage );
			}, 450 );
		}

		function handleMessageBlur() {
			if ( debounceRef.current ) {
				window.clearTimeout( debounceRef.current );
				debounceRef.current = null;
			}
			if ( isTypingRef.current ) {
				isTypingRef.current = false;
				syncWithServer( enabled, message );
			}
		}

		return el(
			'div',
			{ className: 'pdgw-box pdgw-box--blocks' + ( isUpdating ? ' is-updating' : '' ) },
			el(
				'label',
				{ className: 'pdgw-toggle', htmlFor: 'pdgw-blocks-checkbox' },
				el( 'input', {
					id: 'pdgw-blocks-checkbox',
					type: 'checkbox',
					className: 'pdgw-checkbox',
					checked: enabled,
					disabled: isUpdating,
					onChange: handleToggle,
				} ),
				settings.imageUrl
					? el( 'img', {
						src: settings.imageUrl,
						alt: settings.checkboxLabel || 'Gift wrap',
						className: 'pdgw-thumb',
					} )
					: null,
				el( 'span', { className: 'pdgw-toggle-text' }, settings.checkboxLabel || 'Add gift wrap to this order' ),
				feeText ? el( 'span', { className: 'pdgw-fee-badge' }, feeText ) : null
			),
			enabled && settings.enableMessage
				? el(
					'div',
					{ className: 'pdgw-message-wrap' },
					el(
						'label',
						{ className: 'pdgw-message-label', htmlFor: 'pdgw-blocks-message' },
						settings.messageLabel || 'Gift message (optional)'
					),
					el( 'textarea', {
						id: 'pdgw-blocks-message',
						className: 'pdgw-textarea',
						rows: 3,
						maxLength: maxLength,
						placeholder: settings.messagePlaceholder || '',
						value: message,
						onChange: handleMessageChange,
						onBlur: handleMessageBlur,
					} ),
					el(
						'div',
						{ className: 'pdgw-char-counter', 'aria-live': 'polite' },
						String( message.length ) + ' / ' + String( maxLength ),
						isUpdating && settings.savingText
							? el( 'span', { className: 'pdgw-saving-indicator' }, ' · ' + settings.savingText )
							: null
					)
				)
				: null
		);
	}

	registerPlugin( 'pdgw-gift-wrap', {
		render: function () {
			return el( ExperimentalOrderMeta, null, el( GiftWrapPanel, null ) );
		},
		scope: 'woocommerce-checkout',
	} );
} )();
