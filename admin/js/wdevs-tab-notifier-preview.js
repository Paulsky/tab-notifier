import jQuery from 'jquery';
import WtnAnimator from '../../includes/js/wdevs-tab-notifier-animator';

( function ( $ ) {
	'use strict';

	$( function () {
		const viewConfig = window.wdtanoData || {
			animation: 'rotating',
			speed: 500,
			messages: [],
		};

		const animator = new WtnAnimator( {
			animation: viewConfig.animation,
			speed: viewConfig.speed,
			messages: viewConfig.messages,
			preview: true,
		} );
	} );
} )( jQuery );
