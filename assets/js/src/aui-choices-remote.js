/**
 * AyeCode UI remote search for a Choices select.
 *
 * This is the readable source. The file that loads is assets/js/aui-choices-remote.min.js.
 * It is registered as `aui-choices-remote` and enqueued only by a screen that has a picker.
 *
 * aui_choices_remote( select, {
 *     search: function ( term ) { return promise of [ { value, label, customProperties } ] },
 *     prompt: 'Type to search',
 *     searching: 'Searching...',
 *     no_results: 'Nothing found',
 * } );
 *
 * The select's own `data-select` options apply first, as they do for every other select.
 * The selected value is posted under the select's own name, and `data-allow-clear="true"`
 * lets a single select be emptied again.
 */
( function ( window ) {
	'use strict';

	/**
	 * Turns a select into a picker that searches as the user types.
	 *
	 * @param {Element}  select            The select element.
	 * @param {Object}   args              The search callback and the strings.
	 * @param {Function} args.search       Given the term, resolves to the choices to offer.
	 * @param {string}   args.prompt       Shown before anything is typed.
	 * @param {string}   args.searching    Shown while a search is in flight.
	 * @param {string}   args.no_results   Shown when a search finds nothing.
	 * @param {number}   [args.min_length] Characters typed before a search runs. Default 3.
	 * @param {number}   [args.delay]      Milliseconds to wait after the last key. Default 250.
	 * @return {Object|null} The Choices instance, also kept on `select.auiChoices`.
	 */
	window.aui_choices_remote = function ( select, args ) {
		if ( ! select || 'SELECT' !== select.tagName || 'undefined' === typeof window.Choices ) {
			return null;
		}

		if ( select.auiChoices && 'function' === typeof select.auiChoices.destroy ) {
			select.auiChoices.destroy();
		}

		var defaults = 'function' === typeof window.aui_get_choices_config ? window.aui_get_choices_config( select ) : {};
		var clear    = 'true' === String( select.getAttribute( 'data-allow-clear' ) );

		var choices = new window.Choices(
			select,
			Object.assign( {}, defaults, {
				allowHTML: false,
				searchEnabled: true,
				searchChoices: false,
				searchFloor: args.min_length || 3,
				shouldSort: false,
				removeItemButton: select.multiple || clear,
				duplicateItemsAllowed: false,
				searchPlaceholderValue: args.prompt,
				noChoicesText: args.prompt,
				noResultsText: args.no_results,
				loadingText: args.searching,
			} )
		);

		var timer   = null;
		var request = 0;

		var show = function ( list ) {
			choices.setChoices( list, 'value', 'label', true );
		};

		select.addEventListener( 'search', function ( event ) {
			var term = event.detail && event.detail.value ? event.detail.value : '';
			var mine = ++request;

			window.clearTimeout( timer );

			timer = window.setTimeout( function () {
				show( [ { value: '__aui_searching', label: args.searching, disabled: true } ] );

				Promise.resolve( args.search( term ) )
					.then( function ( list ) {
						// A later search has started, so this answer is stale.
						if ( mine !== request ) {
							return;
						}

						var taken = [].concat( choices.getValue( true ) ).map( String );

						choices.config.noChoicesText = args.no_results;

						show(
							( Array.isArray( list ) ? list : [] ).filter( function ( item ) {
								return -1 === taken.indexOf( String( item.value ) );
							} )
						);
					} )
					.catch( function () {
						if ( mine === request ) {
							show( [] );
						}
					} );
			}, args.delay || 250 );
		} );

		// Back to the prompt once the dropdown closes, so the next search starts clean.
		select.addEventListener( 'hideDropdown', function () {
			choices.config.noChoicesText = args.prompt;
		} );

		select.auiChoices = choices;

		return choices;
	};
} )( window );
