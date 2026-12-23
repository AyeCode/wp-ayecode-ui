<?php defined( 'ABSPATH' ) || exit; ?>
<script>
	/**
	 * An AUI bootstrap adaptation of GreedyNav.js ( by Luke Jackson ).
	 *
	 * Simply add the class `greedy` to any <nav> menu and it will do the rest.
	 * Licensed under the MIT license - http://opensource.org/licenses/MIT
	 * @ver 0.0.1
	 */
	function aui_init_greedy_nav() {
		document.querySelectorAll('nav.greedy').forEach((nav) => {
			if (nav.classList.contains('being-greedy')) return;
			nav.classList.add('being-greedy', 'navbar-expand');

			nav.addEventListener('shown.bs.tab', (e) => {
				const menu = e.target.closest('.dropdown-menu.greedy-links');
				if (menu) {
					const greedy = e.target.closest('.greedy');
					greedy.querySelector('.greedy-btn.dropdown')
						.setAttribute('aria-expanded', 'false');
					menu.classList.replace('show', 'd-none');
				}
			});

			document.addEventListener('mousemove', (e) => {
				if (e.target.closest('.greedy-btn')) {
					document
						.querySelectorAll('.dropdown-menu.greedy-links')
						.forEach((m) => m.classList.remove('d-none'));
				}
			});

			// find our <ul>
			let vlinks = nav.querySelector('.navbar-nav');
			let extraDD = '', ddItemClass = 'greedy-nav-item';
			if (vlinks) {
				if (vlinks.classList.contains('being-greedy')) return;
				vlinks.classList.add('being-greedy', 'w-100');
				vlinks.classList.remove('overflow-hidden');
			} else {
				vlinks = nav.querySelector('.nav');
				if (!vlinks || vlinks.classList.contains('being-greedy')) return;
				vlinks.classList.add('being-greedy', 'w-100');
				vlinks.classList.remove('overflow-hidden');
				extraDD = ' mt-0 p-0 zi-5';
				ddItemClass += ' mt-0 me-0';
			}

			// stash originals
			Array.from(vlinks.children).forEach((li) => {
				li.dataset.originalItemClass = li.className;
				const a = li.querySelector('.nav-link');
				if (a) a.dataset.originalLinkClass = a.className;
			});

			// add the “more” button
			const moreLi = document.createElement('li');
			moreLi.className = 'nav-item list-unstyled ms-auto greedy-btn d-none dropdown';
			moreLi.innerHTML = `
		<button data-bs-toggle="dropdown"
				class="nav-link greedy-nav-link dropdown-toggle"
				role="button"
				aria-expanded="false">
		<?php echo ayecode_get_icon( 'fas fa-ellipsis-h' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed icon name, and the helper returns its own markup so it renders in SVG mode. ?>
		<span class="greedy-count badge bg-dark rounded-pill"></span>
		</button>
		<ul class="greedy-links dropdown-menu dropdown-menu-end${extraDD}"></ul>
	`;
			vlinks.appendChild(moreLi);

			const hlinks = nav.querySelector('ul.greedy-links');
			const btnLi  = moreLi;
			const btn    = moreLi.querySelector('button');

			// measure breakpoints
			let total = 0, breakWidths = [];
			Array.from(vlinks.children).forEach((li) => {
				total += li.getBoundingClientRect().width;
				breakWidths.push(total);
			});
			const numItems = breakWidths.length;

			function check() {
				const avail = vlinks.getBoundingClientRect().width - 10;
				let visible = vlinks.children.length;
				const needed = breakWidths[visible - 1];

				// overflow → push one into dropdown
				if (visible > 1 && needed > avail) {
					const li = vlinks.children[visible - 2];
					li.classList.remove('nav-item');
					li.classList.add(...ddItemClass.split(' '));

					if (!hlinks.children.length) {
						li.querySelector('a')
							.classList.add('w-100','dropdown-item','rounded-0','rounded-bottom','justify-content-start');
					} else {
						hlinks.querySelectorAll('a').forEach(x => x.classList.remove('rounded-top'));
						li.querySelector('a')
							.classList.add('w-100','dropdown-item','rounded-0','rounded-top','justify-content-start');
					}

					hlinks.insertBefore(li, hlinks.firstChild);
					visible--;
					return check();
				}

				// underflow → pop one back out
				if (avail > (breakWidths[visible] || 0)) {
					const li = hlinks.firstElementChild;
					if (li) {
						// restore <li> classes
						li.className = li.dataset.originalItemClass || '';
						// restore <a> classes
						const a = li.querySelector('a');
						if (a && a.dataset.originalLinkClass) {
							a.className = a.dataset.originalLinkClass;
						}
						vlinks.insertBefore(li, btnLi);
						visible++;
						return check();
					}
				}

				// update button count + toggle
				btn.querySelector('.greedy-count').textContent = numItems - visible;
				btnLi.classList.toggle('d-none', visible === numItems);
			}

			window.addEventListener('resize', check);
			check();
		});
	}


	/**
	 * Builds a configuration object for a single Choices.js instance.
	 * @param {HTMLElement} select - The <select> element to configure.
	 * @returns {object} The configuration object for Choices.js.
	 */
	function aui_get_choices_config(select) {
		const defaultOptions = {
			allowHTML: true,
			searchPlaceholderValue: 'Search...',
			removeItemButton: true,
			editItems: true,
			searchEnabled: false,
			shouldSort: false,
			itemSelectText: '',
			classNames: {
				containerInner: 'form-select',
			},
		};

		let userOptions = {};
		const dataAttr = select.getAttribute('data-select');
		if (dataAttr) {
			try {
				userOptions = JSON.parse(dataAttr);
			} catch (e) {
				console.error('Invalid JSON in data-select attribute:', e);
			}
		}

		let finalOptions = { ...defaultOptions, ...userOptions };

		const template = select.getAttribute('data-select-template');
		if (template) {
			finalOptions.callbackOnCreateTemplates = function (templateFn) {
				return {
					item: ({ classNames }, data) => {
						return templateFn(`
						<div class="${classNames.item} ${data.highlighted ? classNames.highlightedState : classNames.itemSelectable} ${data.placeholder ? classNames.placeholder : ''}" data-item data-id="${data.id}" data-value="${data.value}" ${data.active ? 'aria-selected="true"' : ''} ${data.disabled ? 'aria-disabled="true"' : ''} ${data.placeholder ? 'data-placeholder' : ''}>
							${data.placeholder || !data.customProperties?.selected ? data.label : data.customProperties.selected}
							${userOptions.removeItemButton === false ? '' : `<button type="button" class="choices__button" aria-label="Remove item" data-button></button>`}
						</div>
					`);
					},
					choice: ({ classNames }, data) => {
						return templateFn(`
						<div class="${classNames.item} ${classNames.itemChoice} ${data.disabled ? classNames.itemDisabled : classNames.itemSelectable} ${data.placeholder ? classNames.placeholder : ''}" data-select-text="${this.config.itemSelectText}" data-choice ${data.disabled ? 'data-choice-disabled aria-disabled="true"' : 'data-choice-selectable'} data-id="${data.id}" data-value="${data.value}" ${data.groupId > 0 ? 'role="treeitem"' : 'role="option"'}>
							<div>
								${data.label}
								${(() => {
							let output = '';
							if (data.customProperties) {
								for (const key in data.customProperties) {
									if (Object.prototype.hasOwnProperty.call(data.customProperties, key) && key !== 'selected') {
										output += data.customProperties[key];
									}
								}
							}
							return output;
						})()}
							</div>
						</div>
					`);
					},
				};
			};
		}

		return finalOptions;
	}

	/**
	 * Initiate Select2 items.  @todo we need to check and replicate functionality in current use cases.
	 */
	/**
	 * Finds and initializes all Choices.js select elements on the page.
	 */
	function aui_init_choices() {
		const selects = document.querySelectorAll('select.aui-select2:not([data-choice="active"])');
		if (selects.length === 0) return;

		selects.forEach((select) => {
			const config = aui_get_choices_config(select);
			// Kept on the element so other scripts can change the selection through it.
			select.auiChoices = new Choices(select, config);
		});
	}

	/**
	 * A function to convert a time value to a "ago" time text.
	 *
	 * @param selector string The .class selector
	 */
	function aui_time_ago(selector) {
		var aui_timeago_params = <?php echo self::timeago_locale(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;

		var templates = {
			prefix: aui_timeago_params.prefix_ago,
			suffix: aui_timeago_params.suffix_ago,
			seconds: aui_timeago_params.seconds,
			minute: aui_timeago_params.minute,
			minutes: aui_timeago_params.minutes,
			hour: aui_timeago_params.hour,
			hours: aui_timeago_params.hours,
			day: aui_timeago_params.day,
			days: aui_timeago_params.days,
			month: aui_timeago_params.month,
			months: aui_timeago_params.months,
			year: aui_timeago_params.year,
			years: aui_timeago_params.years
		};
		var template = function (t, n) {
			return templates[t] && templates[t].replace(/%d/i, Math.abs(Math.round(n)));
		};

		var timer = function (time) {
			if (!time)
				return;
			time = time.replace(/\.\d+/, ""); // remove milliseconds
			time = time.replace(/-/, "/").replace(/-/, "/");
			time = time.replace(/T/, " ").replace(/Z/, " UTC");
			time = time.replace(/([\+\-]\d\d)\:?(\d\d)/, " $1$2"); // -04:00 -> -0400
			time = new Date(time * 1000 || time);

			var now = new Date();
			var seconds = ((now.getTime() - time) * .001) >> 0;
			var minutes = seconds / 60;
			var hours = minutes / 60;
			var days = hours / 24;
			var years = days / 365;

			return templates.prefix + (
				seconds < 45 && template('seconds', seconds) ||
				seconds < 90 && template('minute', 1) ||
				minutes < 45 && template('minutes', minutes) ||
				minutes < 90 && template('hour', 1) ||
				hours < 24 && template('hours', hours) ||
				hours < 42 && template('day', 1) ||
				days < 30 && template('days', days) ||
				days < 45 && template('month', 1) ||
				days < 365 && template('months', days / 30) ||
				years < 1.5 && template('year', 1) ||
				template('years', years)
			) + templates.suffix;
		};

		var elements = document.getElementsByClassName(selector);
		if (selector && elements && elements.length) {
			for (var i in elements) {
				var $el = elements[i];
				if (typeof $el === 'object') {
					$el.innerHTML = <?php echo wp_json_encode( ayecode_get_icon( 'far fa-clock' ) . ' ' ); ?> + timer($el.getAttribute('title') || $el.getAttribute('datetime'));
				}
			}
		}

		// update time every minute
		setTimeout(function() {
			aui_time_ago(selector);
		}, 60000);

	}

	/**
	 * Initiate tooltips on the page.
	 */
	function aui_init_tooltips() {
		// initialize all tooltips
		document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el) {
			new bootstrap.Tooltip(el);
		});

		// initialize all popovers
		document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function(el) {
			new bootstrap.Popover(el);
		});

		// HTML popovers go through the Bootstrap sanitizer (bootstrap.Tooltip.Default.allowList),
		// so basic markup shows and inline styles, SVG, scripts and event handlers are removed.
		document.querySelectorAll('[data-bs-toggle="popover-html"]').forEach(function(el) {
			new bootstrap.Popover(el, {
				html: true
			});
		});

		// fix popover container compatibility
		document.querySelectorAll('[data-bs-toggle="popover"],[data-bs-toggle="popover-html"]').forEach(function(el) {
			el.addEventListener('inserted.bs.popover', function () {
				// collect all direct‐child .popover elements of <body>
				const popovers = Array.from(document.body.querySelectorAll(':scope > .popover'));
				if (!popovers.length) return;

				// wrap them in a single .bsui container
				const wrapper = document.createElement('div');
				wrapper.className = 'bsui';
				popovers.forEach(function(p) {
					wrapper.appendChild(p);
				});
				document.body.appendChild(wrapper);
			});
		});
	}


	/**
	 * Initiate flatpickrs on the page.
	 */
	$aui_doing_init_flatpickr = false;
	function aui_init_flatpickr(){
		if ( typeof flatpickr === "function" && !$aui_doing_init_flatpickr) {
			$aui_doing_init_flatpickr = true;
			<?php
			if ( ! empty( $flatpickr_locale ) ) {
				?>
				try{flatpickr.localize(<?php echo $flatpickr_locale; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>);}catch(err){console.log(err.message);}<?php } ?>
			document
				.querySelectorAll('input[data-aui-init="flatpickr"]:not(.flatpickr-input)')
				.forEach(function(el){
					flatpickr(el);
				});
		}
		$aui_doing_init_flatpickr = false;
	}


	// keep track of instances for cleanup
	var _aui_iconPickers = [];

	// Cache for loaded icon libraries data
	var _aui_iconLibrariesCache = null;

	/**
	 * Render an icon HTML from an icon class string.
	 * Handles both font icons (Font Awesome) and custom SVG icons.
	 *
	 * @param {string} iconClass - The icon class (e.g., 'fa-solid fa-home' or 'aui-icon-ayecode')
	 * @param {function} callback - Callback function that receives the HTML string
	 */
	async function aui_render_icon_from_class(iconClass, callback) {
		if (!iconClass || !iconClass.trim()) {
			callback(<?php echo wp_json_encode( ayecode_get_icon( 'fas fa-icons' ) ); ?>);
			return;
		}

		// The class comes from a field value and the result is set as HTML, so it
		// must not be able to close the attribute it is written into.
		// The quotes are written as \x22 and \x27: this file goes through the inline
		// script minifier, which reads a quote inside a regex as the start of a string.
		var escAttr = function(value) {
			return String(value).replace(/&/g, '&amp;').replace(/\x22/g, '&quot;').replace(/\x27/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
		};

		// Check if this is a custom icon (starts with aui-icon-)
		if (iconClass.startsWith('aui-icon-')) {
			// Extract the slug from the class
			var slug = iconClass.replace('aui-icon-', '');

			// Try to find the icon in the cached libraries data
			if (!_aui_iconLibrariesCache) {
				// Load icon libraries if not already cached
				try {
					var libraries = window.ayecodeFASettings?.libraries || [];
					var allIcons = {};

					// Fetch all libraries
					var promises = libraries.map(function(url) {
						return fetch(url)
							.then(function(response) { return response.json(); })
							.then(function(data) {
								var key = url.split('/').pop().replace('.json', '');
								allIcons[key] = data;
							})
							.catch(function(err) {
								console.warn('Failed to load icon library:', url, err);
							});
					});

					await Promise.all(promises);
					_aui_iconLibrariesCache = allIcons;
				} catch (error) {
					console.error('Error loading icon libraries:', error);
					callback('<i class="' + escAttr(iconClass) + '"></i>');
					return;
				}
			}

			// Search for the icon in all libraries
			var iconHtml = null;
			for (var libKey in _aui_iconLibrariesCache) {
				var library = _aui_iconLibrariesCache[libKey];
				if (library.icons && Array.isArray(library.icons)) {
					for (var i = 0; i < library.icons.length; i++) {
						var icon = library.icons[i];
						if (typeof icon === 'object' && icon.slug === slug) {
							// Found the custom icon - construct the image URL
							var uploadsUrl = window.ayecodeFASettings?.uploadsUrl || '';
							if (library['base-path'] && icon.file) {
								var iconUrl = uploadsUrl + '/' + library['base-path'] + '/' + icon.file;
								iconHtml = '<img src="' + escAttr(iconUrl) + '" alt="' + escAttr(slug) + '" style="width: 24px; height: 24px; object-fit: contain;">';
								break;
							}
						}
					}
				}
				if (iconHtml) break;
			}

			// If we found the icon, use it, otherwise fallback to font icon
			callback(iconHtml || '<i class="' + escAttr(iconClass) + '"></i>');
		} else {
			// Font icon (Font Awesome) - render as <i> tag
			callback('<i class="' + escAttr(iconClass) + '"></i>');
		}
	}

	/**
	 * Initializes all icon pickers on the page.
	 *
	 * Icon libraries are configured via window.ayecodeFASettings which is set via
	 * wp_add_inline_script in class-aui-asset-manager.php.
	 *
	 * To add custom icon libraries, use the 'aui_iconpicker_libraries' filter:
	 *
	 * add_filter('aui_iconpicker_libraries', function($libraries) {
	 *     $uploads = wp_upload_dir();
	 *     $libraries[] = $uploads['baseurl'] . '/ayecode-icon-cache/custom-icons.json';
	 *     return $libraries;
	 * });
	 *
	 * @param {string} [wrapperSelector] defaults to '.input-group'
	 * @param {boolean} [force] destroy & re-init if true
	 */
	function aui_init_iconpicker(wrapperSelector, force) {
		// Ensure the new picker class is available
		if (typeof AyeCodeIconPicker === 'undefined') return;

		var wrapSel = wrapperSelector || '.input-group';

		// Destroy existing if forced
		if (force) {
			_aui_iconPickers.forEach(function(p) { p.destroy && p.destroy(); });
			_aui_iconPickers = [];
			document.querySelectorAll('input[data-aui-init="iconpicker"]')
				.forEach(function(el) {
					el.classList.remove('iconpicker-input');
					delete el._iconPicker;
				});
		}

		// Init any new ones
		document.querySelectorAll('input[data-aui-init="iconpicker"]:not(.iconpicker-input)')
			.forEach(function(el) {
				// Find wrapper & addon trigger
				var wrapper = el.closest(wrapSel);
				var addon = wrapper && wrapper.querySelector('.input-group-addon, .input-group-text');
				if (!addon) return; // nothing to click

				// Give the trigger addon a stable ID for the picker to attach to
				if (!addon.id) {
					addon.id = 'iconpicker-trigger-' + Math.random().toString(36).substr(2, 9);
				}

				addon.classList.add('c-pointer');

				// Show initial icon using the helper function
				if (el.value.trim()) {
					aui_render_icon_from_class(el.value.trim(), function(iconHtml) {
						addon.innerHTML = iconHtml;
					});
				} else {
					addon.innerHTML = <?php echo wp_json_encode( ayecode_get_icon( 'fas fa-icons' ) ); ?>; // Fallback icon
				}

				// Instantiate our new AyeCodeIconPicker on the addon
				// The icon picker will automatically use window.ayecodeFASettings if available,
				// otherwise it will use its built-in defaults (Font Awesome libraries)
				var picker = new AyeCodeIconPicker('#' + addon.id, {
					// Define what happens when an icon is selected
					onSelect: function(jsonIconData) {
						// Update the hidden input's value
						el.value = jsonIconData.iconClass;
						// Update the visible addon's icon
						addon.innerHTML = jsonIconData.iconHtml;
						// Optional: Trigger a change event for other scripts to listen to
						el.dispatchEvent(new Event('change'));
					}
				});

				// Mark as initialized
				el.classList.add('iconpicker-input');
				el._iconPicker = picker;
				_aui_iconPickers.push(picker);
			});
	}


	function aui_modal_iframe($title,$url,$footer,$dismissible,$class,$dialog_class,$body_class,responsive){
		if(!$body_class){$body_class = 'p-0';}
		var wClass = 'text-center position-absolute w-100 text-dark overlay overlay-white p-0 m-0 d-flex justify-content-center align-items-center';
		var wStyle = '';
		var sStyle = '';
		var $body = "", sClass = "w-100 p-0 m-0";
		if (responsive) {
			$body += '<div class="embed-responsive embed-responsive-16by9 ratio ratio-16x9">';
			wClass += ' h-100';
			sClass += ' embed-responsive-item';
		} else {
			wClass += ' vh-100';
			sClass += ' vh-100';
			wStyle += ' height: 90vh !important;';
			sStyle += ' height: 90vh !important;';
		}
		$body += '<div class="ac-preview-loading ' + wClass + '" style="left:0;top:0;' + wStyle + '"><div class="spinner-border" role="status"></div></div>';
		$body += '<iframe id="embedModal-iframe" class="' + sClass + '" style="' + sStyle + '" src="" width="100%" height="100%" frameborder="0" allowtransparency="true"></iframe>';
		if (responsive) {
			$body += '</div>';
		}
		$m = aui_modal($title,$body,$footer,$dismissible,$class,$dialog_class,$body_class);

		const auiModal = document.getElementById('aui-modal');
		auiModal.addEventListener( 'shown.bs.modal', function ( e ) {
			// Get references to the iframe and loading indicator(s)
			const iframe = document.getElementById('embedModal-iframe');
			const loaders = document.querySelectorAll('.ac-preview-loading');

			// Show the loading indicator
			loaders.forEach(el => el.classList.add('d-flex'));
			// Set the iframe’s src
			iframe.src = $url;
			// Once the iframe has finished loading…
			iframe.addEventListener('load', () => {
				// Hide the loading indicator
				loaders.forEach(el => {
					el.classList.remove('d-flex');
					el.classList.add('d-none');
				});
			});
		});

		return $m;
	}

	function aui_modal($title, $body, $footer, $dismissible, $class, $dialog_class, $body_class) {
		// defaults
		if (!$class)        { $class = ''; }
		if (!$dialog_class) { $dialog_class = ''; }
		if (!$body)         { $body = '<div class="text-center"><div class="spinner-border" role="status"></div></div>'; }

		// remove any existing modal + backdrop
		document.querySelectorAll('.aui-modal').forEach(el => el.remove());
		document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
		document.body.style.overflow     = '';
		document.body.style.paddingRight = '';

		// build the modal HTML
		var $modal = '';
		$modal += '<div id="aui-modal" class="modal aui-modal fade shadow bsui ' + $class + '" tabindex="-1">';
		$modal +=   '<div class="modal-dialog modal-dialog-centered ' + $dialog_class + '">';
		$modal +=     '<div class="modal-content border-0 shadow">';

		// header
		if ($title) {
			$modal += '<div class="modal-header">';
			$modal +=   '<h5 class="modal-title">' + $title + '</h5>';
			if ($dismissible) {
				$modal += '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>';
			}
			$modal += '</div>';
		}

		// body
		$modal += '<div class="modal-body ' + $body_class + '">';
		$modal +=   $body;
		$modal += '</div>';

		// footer
		if ($footer) {
			$modal += '<div class="modal-footer">';
			$modal +=   $footer;
			$modal += '</div>';
		}

		$modal +=     '</div>'; // .modal-content
		$modal +=   '</div>';   // .modal-dialog
		$modal += '</div>';     // #aui-modal

		// append to body
		document.body.insertAdjacentHTML('beforeend', $modal);

		// init & show via Bootstrap 5
		const ayeModal = new bootstrap.Modal(document.querySelector('.aui-modal'), {});
		ayeModal.show();
	}


	/**
	 * Show / hide fields depending on conditions.
	 *
	 * Two kinds of condition can sit on a field, and both are applied:
	 * - `element_require`, set where the field is built and printed in data-element-require,
	 *   such as `[%type%]=="custom" && [%recurring%:checked]`
	 * - the rules a field builder saves, printed as data-rule-* attributes
	 *
	 * @param {string|Element|NodeList|Element[]} form The form, or a selector for one or more.
	 */
	function aui_conditional_fields(form) {
		let roots = [];

		if (typeof form === 'string') {
			roots = Array.from(document.querySelectorAll(form));
		} else if (form instanceof Element) {
			roots = [form];
		} else if (form && typeof form.length === 'number') {
			roots = Array.from(form);
		}

		roots.forEach((root) => {
			aui_cf_apply_rules(root);

			root.querySelectorAll('.aui-conditional-field[data-element-require]').forEach((el) => {
				const logic = aui_cf_parse_require(el.getAttribute('data-element-require'));

				// A condition that cannot be read leaves the field as it is.
				if (logic) {
					el.classList.toggle('d-none', !aui_cf_check_require(logic, root));
				}
			});
		});
	}

	const aui_cf_parsed = new Map();

	/**
	 * Read an element_require condition into groups of terms.
	 *
	 * The grammar is the one Super Duper reads for block settings: nested brackets, && binding
	 * tighter than ||, and ! before a term or a group. A term is `[%name%]`, `[%name%:checked]`
	 * or `[%name%] <operator> <value>`.
	 *
	 * @param {string} str The condition.
	 * @returns {object|null} Null when there is nothing to test.
	 */
	function aui_cf_parse_require(str) {
		if (!str || typeof str !== 'string' || !str.trim()) return null;
		if (aui_cf_parsed.has(str)) return aui_cf_parsed.get(str);

		// Conditions printed by code that still writes them the old way, as a script to run.
		// Quotes are written as \x22 and \x27 in these patterns: the inline script minifier reads a bare one as the start of a string.
		const source = str
			.replace(/jQuery\(form\)\.find\(\x27\[data-argument=\x22([\w-]+)\\?\x22\]\x27\)\.find\(\x27input:checked\x27\)\.val\(\)/g, '[%$1%:checked]')
			.replace(/jQuery\(form\)\.find\(\x27\[data-argument=\x22([\w-]+)\\?\x22\]\x27\)\.find\(\x27input,select,textarea\x27\)\.val\(\)/g, '[%$1%]');

		const tokenRe = /\s*(\[%([\w-]+)%(:checked)?\]|&&|\|\||===|!==|==|!=|<=|>=|<|>|!|\(|\)|\x22((?:[^\x22\\]|\\.)*)\x22|\x27((?:[^\x27\\]|\\.)*)\x27|-?\d+(?:\.\d+)?|[^\s()!&|=<>\x22\x27]+)/gy;
		const operators = /^(&&|\|\||===|!==|==|!=|<=|>=|<|>|!|\(|\))$/;
		const words = { 'true': true, 'false': false, 'null': null, 'undefined': undefined };
		const tokens = [];
		let m;

		while ((m = tokenRe.exec(source)) !== null) {
			if (m[2] !== undefined) {
				tokens.push({ type: 'field', name: m[2], checked: !!m[3] });
			} else if (m[4] !== undefined || m[5] !== undefined) {
				tokens.push({ type: 'value', value: m[4] !== undefined ? m[4] : m[5] });
			} else if (operators.test(m[1])) {
				tokens.push({ type: 'op', value: m[1] });
			} else if (/^-?\d/.test(m[1])) {
				tokens.push({ type: 'value', value: parseFloat(m[1]) });
			} else {
				tokens.push({ type: 'value', value: m[1] in words ? words[m[1]] : m[1] });
			}
			if (tokenRe.lastIndex >= source.length) break;
		}

		let pos = 0;
		const peek = () => tokens[pos];
		const isOp = (v) => peek() && peek().type === 'op' && peek().value === v;

		const parseTerm = () => {
			if (isOp('!')) {
				pos++;
				const inner = parseTerm();
				if (inner) inner.negate = !inner.negate;
				return inner;
			}
			if (isOp('(')) {
				pos++;
				const inner = parseOr();
				if (isOp(')')) pos++;
				// A group of one term is that term, so wrap it to keep a ! in front of the bracket apart from one inside it.
				return inner ? { operator: 'AND', conditions: [inner] } : null;
			}
			const tok = tokens[pos++];
			// A stray value or operator: skip it rather than hide the field over a typo.
			if (!tok || tok.type !== 'field') return null;

			const condition = { field: tok.name, checked: tok.checked, compare: '' };
			const next = peek();
			if (next && next.type === 'op' && /^(===|!==|==|!=|<=|>=|<|>)$/.test(next.value)) {
				pos++;
				const val = peek();
				condition.compare = next.value;
				condition.value = val && val.type === 'value' ? tokens[pos++].value : '';
			}
			return condition;
		};

		const parseList = (next, op, operator) => {
			const conditions = [];
			let term = next();
			if (term) conditions.push(term);
			while (isOp(op)) {
				pos++;
				term = next();
				if (term) conditions.push(term);
			}
			if (!conditions.length) return null;
			return conditions.length === 1 ? conditions[0] : { operator, conditions };
		};
		const parseAnd = () => parseList(parseTerm, '&&', 'AND');
		const parseOr = () => parseList(parseAnd, '||', 'OR');

		const logic = tokens.length ? parseOr() : null;
		aui_cf_parsed.set(str, logic);
		return logic;
	}

	/**
	 * What the field built with this argument_id holds: the value of its first input, or of its
	 * first ticked one for `:checked`. Undefined when there is none.
	 */
	function aui_cf_argument_value(root, name, checked) {
		const selector = checked ? 'input:checked' : 'input,select,textarea';

		for (const wrap of root.querySelectorAll('[data-argument="' + CSS.escape(name) + '"]')) {
			const input = wrap.matches(selector) ? wrap : wrap.querySelector(selector);

			if (input) {
				return input.tagName === 'SELECT' && input.multiple ? Array.from(input.selectedOptions, (option) => option.value) : input.value;
			}
		}

		return undefined;
	}

	/**
	 * Whether a parsed element_require condition is met inside a form.
	 */
	function aui_cf_check_require(logic, root) {
		let result;

		if (logic.conditions) {
			const results = logic.conditions.map((condition) => aui_cf_check_require(condition, root));
			result = logic.operator === 'OR' ? results.includes(true) : !results.includes(false);
		} else {
			const actual = aui_cf_argument_value(root, logic.field, logic.checked);
			const wanted = logic.value;

			// Loose on purpose: a number input holds "5", and a missing field equals null.
			/* eslint-disable eqeqeq */
			switch (logic.compare) {
				case '==': result = actual == wanted; break;
				case '!=': result = actual != wanted; break;
				case '===': result = actual === wanted; break;
				case '!==': result = actual !== wanted; break;
				case '>': result = actual > wanted; break;
				case '<': result = actual < wanted; break;
				case '>=': result = actual >= wanted; break;
				case '<=': result = actual <= wanted; break;
				default: result = Array.isArray(actual) ? actual.length > 0 : !!actual;
			}
			/* eslint-enable eqeqeq */
		}

		return logic.negate ? !result : result;
	}

	/**
	 * What a field holds, for the field builder rules. A field hidden by a rule counts as empty.
	 *
	 * @param {Element} wrap The field's wrapper, or its input.
	 * @returns {string[]}
	 */
	function aui_cf_rule_values(wrap) {
		const values = (input) => {
			if (input.type === 'checkbox' || input.type === 'radio') {
				return input.checked ? [input.value] : [];
			}
			return input.tagName === 'SELECT' ? Array.from(input.selectedOptions, (option) => option.value) : [input.value];
		};

		if (wrap.closest('[data-rule-hidden]')) {
			return [];
		}

		if (wrap.matches('input, select, textarea')) {
			return values(wrap).filter((value) => value.trim() !== '');
		}

		const choices = wrap.querySelectorAll('input[type="checkbox"], input[type="radio"]');
		let inputs = choices.length ? choices : wrap.querySelectorAll('input[name]:not([type="hidden"], [type="search"]), select[name], textarea[name]');

		// Uploads keep their files in a hidden input. Beside a control you can see, one only holds a default.
		if (!inputs.length) {
			inputs = wrap.querySelectorAll('input[type="hidden"][name]');
		}

		// A lone checkbox is a yes or no, and its "0" is a no.
		return Array.from(inputs).flatMap(values).map((value) => value.trim()).filter((value) => value !== '' && !(choices.length === 1 && value === '0'));
	}

	/**
	 * Whether one field builder rule is met.
	 */
	function aui_cf_rule_matches(condition, wanted, values) {
		wanted = wanted.trim();

		switch (condition) {
			case 'empty':
				return !values.length;
			case 'not empty':
				return values.length > 0;
			case 'equals to':
				return values.length ? values.includes(wanted) : wanted === '' || wanted === '0';
			case 'not equals':
				return !aui_cf_rule_matches('equals to', wanted, values);
			case 'greater than':
				return parseFloat(values[0]) > parseFloat(wanted);
			case 'less than':
				return parseFloat(values[0]) < parseFloat(wanted);
			case 'contains':
				return wanted.split(',').map((item) => item.trim()).filter(Boolean).some((item) => values.some((value) => value.includes(item)));
		}

		return false;
	}

	/**
	 * Whether a field's rules leave it visible: no hide rule is met, and a show rule is when there are any.
	 */
	function aui_cf_rule_visible(root, wrap) {
		const show = [];

		for (let i = 0; i < parseInt(wrap.getAttribute('data-has-rule'), 10); i++) {
			const key = wrap.getAttribute('data-rule-fie-' + i);
			// A field printed without a wrapper of ours, such as the title on the WordPress edit screen, is found by name.
			const other = key ? root.querySelector('[data-rule-key="' + CSS.escape(key) + '"]') || root.querySelector('[name="' + CSS.escape(key) + '"]') : null;

			// A rule about a field that is not in this form can be neither met nor broken.
			if (!other) {
				continue;
			}

			const met = aui_cf_rule_matches(wrap.getAttribute('data-rule-con-' + i), wrap.getAttribute('data-rule-val-' + i) || '', aui_cf_rule_values(other));

			if (wrap.getAttribute('data-rule-act-' + i) === 'hide') {
				if (met) {
					return false;
				}
			} else {
				show.push(met);
			}
		}

		return !show.length || show.includes(true);
	}

	/**
	 * Apply the field builder rules inside a form. A field they hide is marked data-rule-hidden
	 * and is no longer required, or the browser would refuse the form over an input nobody can see.
	 */
	function aui_cf_apply_rules(root) {
		const wraps = root.querySelectorAll('[data-has-rule]');

		// Hiding a field empties it for the rules that look at it, so go round until nothing moves.
		// Rules that contradict each other never settle, hence the limit.
		for (let pass = 0; pass <= wraps.length; pass++) {
			let changed = false;

			wraps.forEach((wrap) => {
				const visible = aui_cf_rule_visible(root, wrap);

				if (visible !== wrap.hasAttribute('data-rule-hidden')) {
					return;
				}

				wrap.toggleAttribute('data-rule-hidden', !visible);
				wrap.style.display = visible ? '' : 'none';
				wrap.querySelectorAll(visible ? '[data-rule-required]' : '[required]').forEach((input) => {
					input.required = visible;
					input.toggleAttribute('data-rule-required', !visible);
				});
				changed = true;
			});

			if (!changed) {
				break;
			}
		}
	}

	/**
	 * The clear button inside an input from aui()->input(): one listener on the document, so
	 * fields added later work too.
	 */
	document.addEventListener('click', (e) => {
		const button = e.target.closest ? e.target.closest('.aui-clear-input') : null;
		const group = button && button.parentElement ? button.parentElement.parentElement : null;

		if (!group) return;

		group.querySelectorAll('input').forEach((input) => {
			if (input._flatpickr) {
				// The date picker empties its own inputs and sends the change itself.
				input._flatpickr.clear();
			} else if (!input.classList.contains('flatpickr-input') && input.value !== '') {
				input.value = '';
				input.dispatchEvent(new Event('change', { bubbles: true }));
			}
		});
	});

	/**
	 * A function to determine if a element is on screen.
	 */
	// attach to Element.prototype so you can call element.aui_isOnScreen()
	Element.prototype.aui_isOnScreen = function() {

		var win = window;
		// get scroll offsets (fallback for older browsers)
		var scrollTop  = win.scrollY || document.documentElement.scrollTop;
		var scrollLeft = win.scrollX || document.documentElement.scrollLeft;

		// build the viewport bounds
		var viewport = {
			top:    scrollTop,
			left:   scrollLeft
		};
		viewport.right  = viewport.left + (win.innerWidth || document.documentElement.clientWidth);
		viewport.bottom = viewport.top  + (win.innerHeight || document.documentElement.clientHeight);

		// get element bounds (like offset() + outerWidth/outerHeight)
		var rect = this.getBoundingClientRect();
		var bounds = {
			left: rect.left + scrollLeft,
			top:  rect.top  + scrollTop
		};
		bounds.right  = bounds.left   + rect.width;
		bounds.bottom = bounds.top    + rect.height;


		return !(
			viewport.right  < bounds.left   ||
			viewport.left   > bounds.right  ||
			viewport.bottom < bounds.top    ||
			viewport.top    > bounds.bottom
		);
	};


	/**
	 * Maybe show multiple carousel items if set to do so.
	 *
	 * @deprecated 3.0.3 Use the Embla based carousel instead, aui()->carousel() in PHP or
	 *             .aui-carousel markup, which sets slides per view with row-cols classes.
	 *             Kept so existing .carousel-multiple-items markup keeps working.
	 */
	function aui_carousel_maybe_show_multiple_items($carousel) {
		var $items = {};
		var $item_count = 0;

		// maybe backup original slides
		if (!$carousel.querySelector('.carousel-inner-original')) {
			var origHTML = $carousel
				.querySelector('.carousel-inner')
				.innerHTML
				.replaceAll('carousel-item', 'not-carousel-item');
			$carousel.insertAdjacentHTML(
				'beforeend',
				'<div class="carousel-inner-original d-none">' +
				origHTML +
				'</div>'
			);
		}

		// collect each “not-carousel-item” into $items
		$carousel.querySelectorAll('.carousel-inner-original .not-carousel-item')
			.forEach(function(el) {
				$items[$item_count] = el.innerHTML;
				$item_count++;
			});

		// nothing to do?
		if (!$item_count) return;

		// SMALL SCREENS: restore original
		var vw = window.innerWidth || document.documentElement.clientWidth;
		if (vw <= 576) {
			var carouselInner = $carousel.querySelector('.carousel-inner');
			if (
				carouselInner.classList.contains('aui-multiple-items') &&
				$carousel.querySelector('.carousel-inner-original')
			) {
				carouselInner.classList.remove('aui-multiple-items');
				var restored = $carousel
					.querySelector('.carousel-inner-original')
					.innerHTML
					.replaceAll('not-carousel-item', 'carousel-item');
				carouselInner.innerHTML = restored;
				$carousel
					.querySelectorAll('.carousel-indicators li')
					.forEach(li => li.classList.remove('d-none'));
			}

			// LARGER SCREENS: rebuild grouped slides
		} else {
			var $md_count      = parseInt($carousel.getAttribute('data-limit_show'), 10)  || 0;
			var $md_cols_count = parseInt($carousel.getAttribute('data-cols_show'), 10)   || 0;
			var $new_items     = '';
			var $new_items_count = 0;
			var $new_item_count  = 0;
			var $closed = true;

			// loop through each original item by index
			for (var index = 0; index < $item_count; index++) {
				// close previous group?
				if (index !== 0 && Number.isInteger(index / $md_count)) {
					$new_items += '</div></div>';
					$closed = true;
				}
				// open a new carousel-item + row
				if (index === 0 || Number.isInteger(index / $md_count)) {
					var $row_cols_class = $md_cols_count
						? ' g-lg-4 g-3 row-cols-1 row-cols-lg-' + $md_cols_count
						: '';
					var $active = index === 0 ? 'active' : '';
					$new_items +=
						'<div class="carousel-item ' + $active + '">' +
						'<div class="row' + $row_cols_class + '">';
					$closed = false;
					$new_items_count++;
					$new_item_count = 0;
				}
				// add the actual content column
				$new_items += '<div class="col">' + $items[index] + '</div>';
				$new_item_count++;
			}

			// pad empty cols and close final group
			if (!$closed) {
				var $placeholder_count = $md_count - $new_item_count;
				while ($placeholder_count > 0) {
					$new_items += '<div class="col"></div>';
					$placeholder_count--;
				}
				$new_items += '</div></div>';
			}

			// replace inner with grouped slides
			var carouselInner = $carousel.querySelector('.carousel-inner');
			carouselInner.classList.add('aui-multiple-items');
			carouselInner.innerHTML = $new_items;

			// fix any lazy-load images in the active slide
			$carousel.querySelectorAll('.carousel-item.active img')
				.forEach(function(img) {
					var real_srcset = img.getAttribute('data-srcset');
					if (real_srcset && !img.getAttribute('srcset')) {
						img.setAttribute('srcset', real_srcset);
					}
					var real_src = img.getAttribute('data-src');
					if (real_src && !img.getAttribute('srcset')) {
						img.setAttribute('src', real_src);
					}
				});

			// hide extra indicators beyond the last slide
			var $hide_count = $new_items_count - 1;
			$carousel.querySelectorAll('.carousel-indicators li')
				.forEach(function(li, i) {
					if (i > $hide_count) li.classList.add('d-none');
				});
		}

		// fire the same custom event
		var evt = new Event('aui_carousel_multiple');
		window.dispatchEvent(evt);
	}


	/**
	 * Init Multiple item carousels.
	 *
	 * @deprecated 3.0.3 Replaced by the Embla based carousel, see aui_carousel_maybe_show_multiple_items().
	 */
	function aui_init_carousel_multiple_items() {
		// on resize, rerun for each carousel
		window.addEventListener('resize', function() {
			document.querySelectorAll('.carousel-multiple-items').forEach(function(el) {
				aui_carousel_maybe_show_multiple_items(el);
			});
		});

		// run now once on init
		document.querySelectorAll('.carousel-multiple-items').forEach(function(el) {
			aui_carousel_maybe_show_multiple_items(el);
		});
	}

	/**
	 * Converts Bootstrap 5 dropdowns to open on hover, while maintaining full keyboard
	 * accessibility. This script waits for the DOM to be fully loaded before running
	 * to prevent race conditions with Bootstrap's own initialization.
	 */
	function init_nav_sub_menus() {
		// Only run on non-touch devices
		if ('ontouchstart' in window || navigator.maxTouchPoints > 0) {
			return;
		}

		const dropdownTriggerList = document.querySelectorAll('[data-bs-toggle="dropdown"][data-bs-trigger="hover"]');

		dropdownTriggerList.forEach(dropdownTriggerEl => {
			// Get the Bootstrap instance *safely*
			const bsDropdown = bootstrap.Dropdown.getOrCreateInstance(dropdownTriggerEl);
			const parentNode = dropdownTriggerEl.parentNode;

			// --- Event Listeners ---

			dropdownTriggerEl.addEventListener('click', e => {
				if (e.currentTarget.getAttribute('href') === '#') {
					e.preventDefault();
				}
			});

			// Show on mouseover and call .blur() to prevent the focus ring
			dropdownTriggerEl.addEventListener('mouseover', () => {
				bsDropdown.show();
				dropdownTriggerEl.blur();
			});

			// Show on focus for keyboard users
			dropdownTriggerEl.addEventListener('focus', () => {
				bsDropdown.show();
			});

			// Hide when mouse leaves the entire dropdown component
			parentNode.addEventListener('mouseleave', () => {
				bsDropdown.hide();
			});

			// Hide when focus moves to another element outside the component
			parentNode.addEventListener('focusout', (e) => {
				// The check for e.relatedTarget prevents the programmatic .blur() from closing the dropdown
				if (e.relatedTarget && !parentNode.contains(e.relatedTarget)) {
					bsDropdown.hide();
				}
			});
		});

		// Add a single, global escape key handler
		document.addEventListener('keydown', e => {
			if (e.key === 'Escape') {
				document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
					const instance = bootstrap.Dropdown.getInstance(menu.previousElementSibling);
					if (instance) {
						instance.hide();
					}
				});
			}
		});
	}



	var aui_lightbox_params = <?php echo wp_json_encode( $this->lightbox_params() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;

	/**
	 * Load a script once and resolve when it has run.
	 */
	function aui_load_script(src) {
		return new Promise((resolve, reject) => {
			const script = document.createElement('script');
			script.src = src;
			script.async = true;
			script.onload = resolve;
			script.onerror = reject;
			document.head.appendChild(script);
		});
	}

	/**
	 * Fetch the carousel script, which carries the lightbox gallery, the first time it is
	 * needed. Pages with a carousel already have it. Later calls share the same promise.
	 */
	function aui_load_lightbox() {
		if (window.aui_lightbox_open) {
			return Promise.resolve();
		}

		if (!window.aui_lightbox_loading) {
			window.aui_carousel_i18n = window.aui_carousel_i18n || aui_lightbox_params.i18n;
			window.aui_lightbox_loading = aui_load_script(aui_lightbox_params.carousel);
		}

		return window.aui_lightbox_loading;
	}

	/**
	 * Open a lightbox when an embed item is clicked.
	 *
	 * The modal opens at once with a spinner; the gallery itself is built by
	 * aui_lightbox_open() in assets/js/aui-carousel.min.js once that has loaded.
	 */
	function aui_lightbox_embed(link, ele) {
		if (ele && ele.preventDefault) {
			ele.preventDefault();
		}

		// remove existing modal
		document.querySelectorAll('.aui-carousel-modal').forEach(el => el.remove());

		// create and append modal wrapper
		const modalHTML = `
		<div class="modal fade aui-carousel-modal bsui" id="aui-carousel-modal" tabindex="-1" role="dialog" data-bs-theme="light" aria-label="${aui_lightbox_params.i18n.lightbox}" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-xl mw-100">
			<div class="modal-content bg-transparent border-0 shadow-none">
			<button type="button" class="btn-close btn-close-white position-fixed" style="right:20px;top:10px;z-index:1056" data-bs-dismiss="modal" aria-label="${aui_lightbox_params.i18n.close}"></button>
			<div class="modal-body text-center text-light p-0">
				<div class="spinner-border" role="status"></div>
			</div>
			</div>
		</div>
		</div>`;
		document.body.insertAdjacentHTML('beforeend', modalHTML);

		const modalEl = document.getElementById('aui-carousel-modal');
		const ayeModal = new bootstrap.Modal(modalEl, {});
		ayeModal.show();

		aui_load_lightbox().then(() => {
			if (modalEl.isConnected && window.aui_lightbox_open) {
				window.aui_lightbox_open(link, modalEl);
			}
		}, () => {
			// The scripts did not arrive, so show the clicked image on its own.
			const href = link.getAttribute('href');
			if (modalEl.isConnected && href && !link.classList.contains('aui-lightbox-iframe')) {
				// Built as an element so the URL can never be read as markup.
				const img = document.createElement('img');
				img.src = href;
				img.alt = '';
				img.className = 'mw-100 rounded';
				img.style.maxHeight = '90vh';
				modalEl.querySelector('.modal-body').replaceChildren(img);
			}
		});
	}


	/**
	 * Init lightbox embed.
	 */
	function aui_init_lightbox_embed() {
		document
			.querySelectorAll('.aui-lightbox-image, .aui-lightbox-iframe')
			.forEach(el => {
				// overwrite any previous click handler exactly like `.off('click').on('click',…)`
				el.onclick = function(event) {
					aui_lightbox_embed(this, event);
				};
			});
	}


	/**
	 * Init modal iframe.
	 */
	function aui_init_modal_iframe() {
		document
			.querySelectorAll('.aui-has-embed, [data-aui-embed="iframe"]')
			.forEach(el => {
				// only bind once, and only if there's a data-embed-url
				const url = el.dataset.embedUrl;
				if (url && !el.classList.contains('aui-modal-iframed')) {
					el.classList.add('aui-modal-iframed');
					el.addEventListener('click', function(e) {
						aui_modal_iframe(
							'',
							url,
							'',
							true,
							'',
							'modal-lg',
							'aui-modal-iframe p-0',
							true
						);
						e.preventDefault();
						e.stopPropagation();
					});
				}
			});
	}


	/**
	 * Show a toast.
	 *
	 * @param {string}  $id          Element id. A toast shown again under the same id replaces the one on screen instead of stacking.
	 * @param {string}  $type        success, error, danger, info, warning or empty for no icon.
	 * @param {string}  $title       Title, or the whole message when there is no body. Simple HTML allowed, see aui_toast_safe_html().
	 * @param {string}  $title_small Small muted text beside the title, e.g. a time.
	 * @param {string}  $body        Body text. Simple HTML allowed, see aui_toast_safe_html().
	 * @param {number}  $time        Milliseconds on screen. 0 keeps it until closed. Left out, it is worked out from the type and the length of the text.
	 * @param {boolean} $can_close   Show a close button. Always shown when the toast does not hide by itself.
	 * @param {Object}  $args        Optional. placement: one of the aui_toast_defaults.placements keys, to open this toast somewhere other than the site position.
	 */
	// global flag
	var $aui_doing_toast = false;

	<?php
	$aui_toast_icons = [
		'success' => 'fas fa-check-circle',
		'danger'  => 'far fa-times-circle',
		'info'    => 'fas fa-info-circle',
		'warning' => 'fas fa-exclamation-triangle',
	];

	foreach ( $aui_toast_icons as $aui_toast_type => $aui_toast_icon ) {
		$aui_toast_icons[ $aui_toast_type ] = trim( preg_replace( '/\s*\R\s*|^\s*<\?xml.*?\?>\s*/s', ' ', ayecode_get_icon( $aui_toast_icon ) ) );
	}

	// The style and position settings are for the front end, wp-admin keeps the default look so save notices stay where they are expected.
	$aui_toast_defaults = [
		'style'      => is_admin() ? 'default' : \AyeCode\UI\Settings::instance()->get( 'toast_style', 'default' ),
		'placement'  => is_admin() ? 'bottom-end' : \AyeCode\UI\Settings::instance()->get( 'toast_position', 'bottom-end' ),
		'placements' => [
			'top-start'     => 'top-0 start-0',
			'top-center'    => 'top-0 start-50 translate-middle-x',
			'top-end'       => 'top-0 end-0',
			'middle-start'  => 'top-50 start-0 translate-middle-y',
			'middle-center' => 'top-50 start-50 translate-middle',
			'middle-end'    => 'top-50 end-0 translate-middle-y',
			'bottom-start'  => 'bottom-0 start-0',
			'bottom-center' => 'bottom-0 start-50 translate-middle-x',
			'bottom-end'    => 'bottom-0 end-0',
		],
		'icons'      => $aui_toast_icons,
		'close'      => __( 'Close', 'ayecode-connect' ),
	];
	?>
	var aui_toast_defaults = <?php echo wp_json_encode( $aui_toast_defaults ); ?>;

	var aui_color_mode_transition_style = <?php echo wp_json_encode( \AyeCode\UI\Settings::instance()->get( 'color_mode_transition', 'circle' ) ); ?>;
	var aui_color_mode_transition_count = 0;

	/**
	 * Animate a color mode change with the effect picked in the AyeCode UI settings.
	 *
	 * The switcher keeps its own logic and storage and hands the change over as a callback, which
	 * runs inside a view transition so the browser animates from a snapshot of the old page. With
	 * the setting on none, reduced motion asked for, or no view transition support, the change
	 * just happens.
	 *
	 * @param {Function}    apply  Makes the change, normally by setting data-bs-theme.
	 * @param {Event|Element} origin The click or the switcher, where the circle grows from. Without
	 *                               one the circle falls back to a fade, as for a system change.
	 */
	function aui_color_mode_transition(apply, origin) {
		var root = document.documentElement,
			style = aui_color_mode_transition_style,
			x, y, el, rect, transition, count, probe, height, bar;

		if ('none' === style || !document.startViewTransition || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			apply();
			return;
		}

		if ('circle' === style) {
			// A pointer click has a position; a keyboard one reports detail 0 and its coordinates mean nothing.
			if (origin && origin.detail && undefined !== origin.clientX) {
				x = origin.clientX;
				y = origin.clientY;
			} else {
				el = origin && origin.target ? origin.target : origin;

				if (el && el.getBoundingClientRect) {
					rect = el.getBoundingClientRect();
					x = rect.left + rect.width / 2;
					y = rect.top + rect.height / 2;
				}
			}

			if (undefined === x) {
				style = 'fade';
			} else {
				root.style.setProperty('--aui-mode-x', x + 'px');
				root.style.setProperty('--aui-mode-y', y + 'px');
				// On a phone the snapshot the circle clips also covers the strip under the address bar, so it
				// is taller than innerHeight while the bar shows, and the page may start below its top. The
				// large viewport height is the snapshot's height; the bar's height is added for the offset.
				probe = document.createElement('div');
				probe.style.cssText = 'position:fixed;top:0;width:0;height:100lvh;visibility:hidden;pointer-events:none';
				root.appendChild(probe);
				height = Math.max(window.innerHeight, probe.offsetHeight);
				probe.remove();
				bar = height - window.innerHeight;

				root.style.setProperty('--aui-mode-r', Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, height - y) + bar) + 'px');
			}
		}

		// A second switch before the first ends skips the first, so only the latest one clears up.
		count = ++aui_color_mode_transition_count;
		root.setAttribute('data-aui-mode-transition', style);
		transition = document.startViewTransition(apply);
		transition.finished.finally(function () {
			if (count === aui_color_mode_transition_count) {
				root.removeAttribute('data-aui-mode-transition');
			}
		});
	}

	/**
	 * Resolve what a caller passed to aui_block() to one element.
	 *
	 * @param {string|Element|Object} el A selector, an element or a jQuery object.
	 * @return {Element|null}
	 */
	function aui_block_target(el) {
		if (typeof el === 'string') { return document.querySelector(el); }
		if (el && el.nodeType === 1) { return el; }
		return el && el[0] && el[0].nodeType === 1 ? el[0] : null;
	}

	var aui_block_counts = new WeakMap();

	/**
	 * Cover an element with a spinner while something is in flight.
	 *
	 * Calls stack: an element blocked twice stays covered until it has been unblocked twice, so two
	 * requests on one element cannot free it for each other.
	 *
	 * @param {string|Element|Object} el      A selector, an element or a jQuery object.
	 * @param {string}                message Optional text for screen readers.
	 */
	function aui_block(el, message) {
		el = aui_block_target(el);
		if (!el) { return; }

		var count = aui_block_counts.get(el) || 0;
		aui_block_counts.set(el, count + 1);
		if (count) { return; }

		var overlay = document.createElement('div');
		var label = document.createElement('span');

		// Only a static element is moved, and only until it is unblocked.
		if (getComputedStyle(el).position === 'static') {
			overlay.aui_block_positioned = true;
			el.style.position = 'relative';
		}
		el.setAttribute('aria-busy', 'true');

		// Styled inline: admin screens scope Bootstrap to .bsui, and the element may sit outside it.
		// The overlay carries .bsui itself so the spinner inside it is styled either way.
		overlay.className = 'aui-block-ui bsui';
		overlay.style.cssText = 'position:absolute;inset:0;z-index:5;display:flex;align-items:center;justify-content:center;background:var(--bs-body-bg,Canvas);opacity:.75;cursor:progress';
		overlay.innerHTML = '<div class="spinner-border" role="status"></div>';
		label.className = 'visually-hidden';
		label.textContent = message || '<?php echo esc_js( __( 'Loading...', 'ayecode-connect' ) ); ?>';
		overlay.firstChild.appendChild(label);
		el.appendChild(overlay);
	}

	/**
	 * Remove the cover aui_block() added, once every call to it has been answered.
	 *
	 * @param {string|Element|Object} el A selector, an element or a jQuery object.
	 */
	function aui_unblock(el) {
		el = aui_block_target(el);
		if (!el) { return; }

		var count = aui_block_counts.get(el) || 0;
		if (count > 1) { aui_block_counts.set(el, count - 1); return; }
		aui_block_counts.delete(el);

		Array.prototype.slice.call(el.children).forEach(function (child) {
			if (!child.classList.contains('aui-block-ui')) { return; }
			if (child.aui_block_positioned) { el.style.position = ''; }
			child.remove();
		});
		el.removeAttribute('aria-busy');
	}

	/**
	 * Reduce toast text to the markup Bootstrap allows in tooltips and popovers.
	 *
	 * The tags and attributes come from bootstrap.Tooltip.Default.allowList, so one list rules all three
	 * and extending it there extends it here. On top of it toasts keep data-* attributes, which action
	 * buttons use. Other elements are unwrapped to their text and anything that can run is dropped.
	 *
	 * @param {string} html
	 * @return {string}
	 */
	function aui_toast_safe_html(html) {
		if (html == null || html === '') { return ''; }
		var list = (window.bootstrap && bootstrap.Tooltip && bootstrap.Tooltip.Default.allowList) || {};
		var drop = ['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'TEMPLATE', 'NOSCRIPT', 'SVG', 'MATH', 'FORM', 'LINK', 'META', 'BASE'];
		var links = ['href', 'src', 'srcset', 'cite', 'background', 'longdesc', 'poster', 'xlink:href'];
		var schemes = ['http:', 'https:', 'mailto:', 'tel:'];
		var allowed = function(rules, key) {
			return 0 === key.indexOf('data-') || rules.some(function(rule) {
				return rule instanceof RegExp ? rule.test(key) : rule === key;
			});
		};
		var doc = new DOMParser().parseFromString(String(html), 'text/html');
		var clean = function(node) {
			Array.prototype.slice.call(node.childNodes).forEach(function(child) {
				if (3 === child.nodeType) { return; }
				var name = 1 === child.nodeType ? child.nodeName.toLowerCase() : '';
				if (!name || drop.indexOf(name.toUpperCase()) > -1) {
					node.removeChild(child);
					return;
				}
				clean(child);
				if (!Object.prototype.hasOwnProperty.call(list, name) || '*' === name) {
					while (child.firstChild) { node.insertBefore(child.firstChild, child); }
					node.removeChild(child);
					return;
				}
				var rules = [].concat(list['*'] || [], list[name] || []);
				Array.prototype.slice.call(child.attributes).forEach(function(attr) {
					var key = attr.name.toLowerCase();
					if (!allowed(rules, key)) {
						child.removeAttribute(attr.name);
					} else if (links.indexOf(key) > -1) {
						// Browsers ignore whitespace and control characters inside a scheme, so judge the link without them.
						var url = attr.value.split('').filter(function(c) { return c.charCodeAt(0) > 32; }).join('');
						var colon = url.indexOf(':'), stop = url.search(new RegExp('[/?#]'));
						if (colon > -1 && (stop < 0 || colon < stop) && schemes.indexOf(url.slice(0, colon + 1).toLowerCase()) < 0) {
							child.removeAttribute(attr.name);
						}
					}
				});
				if ('_blank' === child.getAttribute('target')) {
					child.setAttribute('rel', 'noopener noreferrer');
				}
			});
		};
		clean(doc.body);
		return doc.body.innerHTML;
	}

	function aui_toast($id, $type, $title, $title_small, $body, $time, $can_close, $args) {
		if ($aui_doing_toast) {
			setTimeout(function() {
				aui_toast($id, $type, $title, $title_small, $body, $time, $can_close, $args);
			}, 500);
			return;
		}
		$aui_doing_toast = true;

		$title = aui_toast_safe_html($title);
		$body = aui_toast_safe_html($body);

		var d = aui_toast_defaults;
		var color = 'error' === $type ? 'danger' : $type;
		if (!d.icons[color]) { color = ''; }
		var urgent = 'danger' === color || 'warning' === color;

		// No time given: errors wait to be closed, warnings get longer, the rest get reading time for their length.
		if ($time == null || $time === '') {
			if ('danger' === color) {
				$time = 0;
			} else if ('warning' === color) {
				$time = 8000;
			} else {
				var probe = document.createElement('div');
				probe.innerHTML = $title + ' ' + $body;
				$time = Math.min(10000, 4000 + Math.max(0, probe.textContent.length - 40) * 50);
			}
		}
		$time = parseInt($time, 10) || 0;

		// A toast that stays must be closable.
		if ($time <= 0) { $can_close = true; }

		var placement = $args && d.placements[$args.placement] ? $args.placement : (d.placements[d.placement] ? d.placement : 'bottom-end');
		var solid = 'solid' === d.style && color;
		var from_top = 0 === placement.indexOf('top');

		// ensure the wrapper and the container for this placement exist
		var outer = document.getElementById('aui-toasts');
		if (!outer) {
			outer = document.createElement('div');
			outer.id = 'aui-toasts';
			outer.classList.add('bsui');
			document.body.appendChild(outer);
		}
		var container = outer.querySelector('[data-aui-placement="' + placement + '"]');
		if (!container) {
			container = document.createElement('div');
			// aui-toast-bottom-right is the original container class, kept for code that positions it.
			container.className = 'toast-container aui-toasts position-fixed p-3 ' + d.placements[placement] + ('bottom-end' === placement ? ' aui-toast-bottom-right' : '');
			container.setAttribute('data-aui-placement', placement);
			container.style.zIndex = 500000;
			outer.appendChild(container);
		}

		// build toast element
		// Solid and outline need a type to take their color from, without one they fall back to the default look.
		var outline = 'outline' === d.style && color, inverted = 'inverted' === d.style;
		// The default and inverted looks: the icon in a tinted square beside the text.
		var media = !solid && !outline;
		var uniqid = $id || 'aui-toast-' + Date.now();
		var toastEl = document.createElement('div');
		toastEl.id = uniqid;
		toastEl.className = 'toast fade bg-opacity-90 position-relative overflow-hidden ' + (solid ? 'text-bg-' + color + ' border-0' : 'bg-body' + (outline ? ' border-2 border-' + color : ' rounded-4 p-3'));
		if (inverted && media) {
			// The opposite color mode to the page as it is when the toast opens, so the toast and everything in it flips together.
			toastEl.setAttribute('data-bs-theme', 'dark' === document.documentElement.getAttribute('data-bs-theme') ? 'light' : 'dark');
			toastEl.className += ' text-body';
		}
		toastEl.setAttribute('role', urgent ? 'alert' : 'status');
		toastEl.setAttribute('aria-live', urgent ? 'assertive' : 'polite');
		toastEl.setAttribute('aria-atomic', 'true');

		var both = $title && $body;
		var row = document.createElement('div');
		if (media) {
			row.className = 'd-flex ' + (both ? 'align-items-start' : 'align-items-center');
		} else {
			row.className = both ? 'toast-header mb-1' + (solid ? ' text-reset' : '') : 'd-flex align-items-start';
		}

		if (color) {
			var iconEl = document.createElement('span');
			if (media) {
				iconEl.className = 'flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 p-2 me-3 fs-5 lh-1 bg-' + color + '-subtle text-' + color;
			} else {
				iconEl.className = 'flex-shrink-0 fs-5 lh-1 me-2' + (solid ? '' : ' text-' + color);
			}
			iconEl.setAttribute('aria-hidden', 'true');
			iconEl.innerHTML = d.icons[color];
			row.appendChild(iconEl);
		}

		// With a title and a body the title heads the toast, otherwise whichever is set is the whole message on one row.
		var textEl = document.createElement(both && !media ? 'span' : 'div');
		if (media) {
			textEl.className = 'flex-grow-1';
			var lead = document.createElement('div');
			lead.className = 'fw-semibold';
			lead.innerHTML = $title || $body || '';
			textEl.appendChild(lead);
			if (both) {
				var sub = document.createElement('div');
				sub.className = 'toast-body text-body-secondary';
				sub.innerHTML = $body;
				textEl.appendChild(sub);
			}
		} else {
			textEl.className = both ? 'fw-semibold me-auto' : 'toast-body flex-grow-1';
			textEl.innerHTML = $title || $body || '';
		}
		row.appendChild(textEl);

		if ($title_small) {
			var small = document.createElement('small');
			small.className = 'flex-shrink-0 ms-2 ' + (solid ? 'opacity-75' : 'text-body-secondary');
			small.textContent = $title_small;
			row.appendChild(small);
		}

		var btn = null;
		if ($can_close) {
			btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'btn-close flex-shrink-0 ms-2';
			btn.setAttribute('data-bs-dismiss', 'toast');
			btn.setAttribute('aria-label', d.close);
			row.appendChild(btn);
		}

		toastEl.appendChild(row);

		if (both && !media) {
			var bodyEl = document.createElement('div');
			bodyEl.className = 'toast-body';
			bodyEl.innerHTML = $body;
			toastEl.appendChild(bodyEl);
		}

		// A line along the bottom that drains while the toast counts down. Bootstrap restarts
		// the full delay when the pointer or focus leaves, so the line restarts with it.
		if ($time > 0 && toastEl.animate) {
			var bar = document.createElement('div');
			// No width class: w-100 is !important, which an animation cannot override.
			bar.style.width = '100%';
			bar.className = 'position-absolute bottom-0 start-0 pt-1 opacity-50 ' + (solid ? 'bg-white' : 'bg-' + (color && !outline ? color : 'secondary')); // neutral on outline, where a colored line would merge with the border
			bar.setAttribute('aria-hidden', 'true');
			toastEl.appendChild(bar);
			var drain = null;
			toastEl.addEventListener('shown.bs.toast', function() {
				drain = bar.animate([{ width: '100%' }, { width: '0%' }], { duration: $time, easing: 'linear', fill: 'forwards' });
			});
			['mouseover', 'focusin'].forEach(function(ev) {
				toastEl.addEventListener(ev, function() { if (drain) { drain.pause(); } });
			});
			['mouseout', 'focusout'].forEach(function(ev) {
				toastEl.addEventListener(ev, function() { if (drain) { drain.currentTime = 0; drain.play(); } });
			});
		}

		// The same id still on screen is swapped where it sits, so a repeat does not blink out and back in.
		var existing = $id ? document.getElementById($id) : null;
		var swap = existing && existing.parentNode === container && existing.classList.contains('show');
		if (swap) {
			existing.replaceWith(toastEl);
		} else if (from_top) {
			container.prepend(toastEl);
		} else {
			container.appendChild(toastEl);
		}
		if (existing) {
			var old = bootstrap.Toast.getInstance(existing);
			if (old) { old.dispose(); }
			existing.remove();
		}

		// On a solid toast the close button follows the text color rather than the page color mode.
		if (btn && solid) {
			var rgb = getComputedStyle(toastEl).color.match(/[\d.]+/g) || [0, 0, 0];
			btn.setAttribute('data-bs-theme', (rgb[0] * 299 + rgb[1] * 587 + rgb[2] * 114) / 1000 > 140 ? 'dark' : 'light');
		}

		var toast = bootstrap.Toast.getOrCreateInstance(toastEl, {
			animation: !swap,
			autohide: ($time > 0),
			delay: $time
		});

		// Once hidden a toast is finished with, so it does not pile up in the page.
		toastEl.addEventListener('hidden.bs.toast', function() {
			toast.dispose();
			toastEl.remove();
		});

		toast.show();
		setTimeout(function() { $aui_doing_toast = false; }, 500);
	}


	/**
	 * Animate a number.
	 */
	function aui_init_counters() {

		const animNum = EL => {
			if (EL._isAnimated) return;   // Animate only once!
			EL._isAnimated = true;

			const end      = parseFloat(EL.dataset.auiend);
			const start    = parseFloat(EL.dataset.auistart);
			// Reduced motion shows the final number straight away.
			const reduce   = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			const duration = reduce
				? 0
				: (EL.dataset.auiduration ? Math.abs(parseInt(EL.dataset.auiduration, 10)) : 2000);
			const seperator= EL.dataset.auisep || '';
			// The separator goes into innerHTML, so escape it.
			const sepHtml  = seperator.replace(/[&<>\x22\x27]/g, c => '&#' + c.charCodeAt(0) + ';');

			// “swing” easing ≈ easeInOut
			const easeSwing = p => 0.5 - Math.cos(p * Math.PI) / 2;

			let startTime = null;
			function step(timestamp) {
				if (!startTime) startTime = timestamp;
				const elapsed = timestamp - startTime;
				const progress= duration ? Math.min(elapsed / duration, 1) : 1;
				const eased   = easeSwing(progress);
				const nowVal  = start + (end - start) * eased;
				// build text + HTML
				const text    = seperator
					? Math.ceil(nowVal).toLocaleString('en-US')
					: Math.ceil(nowVal);
				// en-US groups with commas, swapped here for the chosen separator.
				const html    = seperator
					? text.split(',').map(n => `<span class="count">${n}</span>`).join(sepHtml)
					: text;
				EL.innerHTML = html;

				if (progress < 1) {
					requestAnimationFrame(step);
				}
			}

			requestAnimationFrame(step);
		};

		const inViewport = (entries, observer) => {
			entries.forEach(entry => {
				if (entry.isIntersecting) {
					animNum(entry.target);
				}
			});
		};

		// Observe all elements with [data-auicounter]
		document
			.querySelectorAll('[data-auicounter]')
			.forEach(EL => {
				const obs = new IntersectionObserver(inViewport);
				obs.observe(EL);
			});
	}



	/**
	 * Entrance animations (.aui-reveal): add .aui-revealed when a block first scrolls into
	 * view, which the CSS transitions in, then drop both classes so the block's own
	 * transitions apply again. One observer for the page, and observing a block twice is a
	 * no-op, so this is safe to call again after ajax content is added.
	 */
	var aui_reveal_observer = null;
	function aui_init_reveal() {
		const els = document.querySelectorAll('.aui-reveal:not(.aui-revealed)');
		if (!els.length) {
			return;
		}

		const reveal = (el) => {
			el.addEventListener('transitionend', function done(e) {
				if (e.target === el) {
					el.classList.remove('aui-reveal', 'aui-revealed');
					el.removeEventListener('transitionend', done);
				}
			});
			el.classList.add('aui-revealed');
		};

		if (!('IntersectionObserver' in window)) {
			els.forEach(reveal);
			return;
		}

		// Plays a little after the block's edge comes into view, so the movement is seen.
		aui_reveal_observer = aui_reveal_observer || new IntersectionObserver((entries, observer) => {
			entries.forEach((entry) => {
				if (entry.isIntersecting) {
					observer.unobserve(entry.target);
					reveal(entry.target);
				}
			});
		}, { rootMargin: '0px 0px -10% 0px' });

		els.forEach((el) => aui_reveal_observer.observe(el));
	}

	// Entrance animations start as soon as the page is parsed, not on load, so blocks on
	// the first screen are not held hidden while images load.
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', aui_init_reveal);
	} else {
		aui_init_reveal();
	}

	/**
	 * Initiate all AUI JS.
	 */
	function aui_init(){

		// init counters
		aui_init_counters();

		// entrance animations, for blocks added since the page loaded
		aui_init_reveal();

		// nav menu submenus
		// init_nav_sub_menus();

		// init tooltips
		aui_init_tooltips();

		// init select2
		// aui_init_select2();

		//init choices
		aui_init_choices();

		// init flatpickr
		aui_init_flatpickr();

		// init iconpicker
		aui_init_iconpicker();

		// init Greedy nav
		aui_init_greedy_nav();

		// Set times to time ago
		aui_time_ago('timeago');

		// init multiple item carousels
		aui_init_carousel_multiple_items();

		// init lightbox embeds
		aui_init_lightbox_embed();

		/* Init modal iframe */
		aui_init_modal_iframe();
	}

	// run on window loaded
	window.addEventListener('load', function() {
		aui_init();
	});

	/**
	 * Password show/hide buttons from aui()->input(): one listener on the document, so
	 * fields added later (modals, ajax forms) work too.
	 */
	document.addEventListener('click', function(e) {
		const btn = e.target.closest ? e.target.closest('.password-toggle-button') : null;
		const input = btn ? btn.parentElement.querySelector('input') : null;
		if (!input) {
			return;
		}
		const show = input.type === 'password';
		input.type = show ? 'text' : 'password';
		btn.setAttribute('aria-pressed', show ? 'true' : 'false');
		btn.querySelector('.password-toggle-show')?.classList.toggle('d-none', show);
		btn.querySelector('.password-toggle-hide')?.classList.toggle('d-none', !show);
	});



	window.addEventListener('DOMContentLoaded', () => {
		// nav menu submenus
		init_nav_sub_menus();
		init_nav_sub_menus(); // for some reason this only fully works when called twice, we need to check this // @todo
	});

	/* Fix modal background scroll on iOS mobile device */
	(function() {
		let auiInitIosDone = false;

		function aui_init_ios_modal_scroll() {
			if (auiInitIosDone) return;
			auiInitIosDone = true;

			const ua = navigator.userAgent.toLowerCase();
			const isiOS = /(iphone|ipod|ipad)/.test(ua);
			if (isiOS) {
				let pS = 0;
				const pM = parseFloat(getComputedStyle(document.body).marginTop);

				document.addEventListener('show.bs.modal', () => {
					pS = window.scrollY;
					Object.assign(document.body.style, {
						marginTop: `-${pS}px`,
						overflow: 'hidden',
						position: 'fixed'
					});
				});

				document.addEventListener('hidden.bs.modal', () => {
					Object.assign(document.body.style, {
						marginTop: `${pM}px`,
						overflow: 'visible',
						position: 'inherit'
					});
					window.scrollTo(0, pS);
				});
			}

		}

		// Self‐execute on DOM ready
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', aui_init_ios_modal_scroll);
		} else {
			aui_init_ios_modal_scroll();
		}
	})();


	/**
	 * Show a "confirm" dialog
	 *
	 * @param {string} message The message to display to the user
	 * @param {string} okButtonText OPTIONAL - The OK button text, defaults to "Yes"
	 * @param {string} cancelButtonText OPTIONAL - The Cancel button text, defaults to "No"
	 * @param isDelete
	 * @param large
	 * @returns {Q.Promise<boolean>} A promise of a boolean value
	 */
	var aui_confirm = function (message, okButtonText, cancelButtonText, isDelete, large) {
		okButtonText     = okButtonText     || 'Yes';
		cancelButtonText = cancelButtonText || 'Cancel';
		message          = message          || 'Are you sure?';
		var sizeClass    = large ? '' : 'modal-sm';
		var btnClass     = isDelete ? 'btn-danger' : 'btn-primary';

		// Simple “deferred” replacement
		deferred = {};
		deferred.promise = new Promise(function (resolve, reject) {
			deferred.resolve = resolve;
			deferred.reject  = reject;
		});

		// build the same markup
		var $body = '';
		$body += "<h3 class='h4 py-3 text-center'>" + message + "</h3>";
		$body += "<div class='d-flex'>";
		$body +=
			"<button class='btn btn-outline-secondary w-50 btn-round' data-bs-dismiss='modal' " +
			"onclick='deferred.resolve(false);'>" +
			cancelButtonText +
			'</button>';
		$body +=
			"<button class='btn " +
			btnClass +
			" ms-2 w-50 btn-round' data-bs-dismiss='modal' " +
			"onclick='deferred.resolve(true);'>" +
			okButtonText +
			'</button>';
		$body += '</div>';

		// call your existing function to show the modal
		aui_modal('', $body, '', false, '', sizeClass);

		// return the native Promise so callers can await it
		return deferred.promise;
	};


	/**
	 * Flip the color scheem on scroll
	 * @param $value
	 * @param $iframe
	 */
	function aui_flip_color_scheme_on_scroll($value, $iframe){
		if(!$value) $value = window.scrollY;

		var navbar = $iframe ?  $iframe.querySelector('.color-scheme-flip-on-scroll') : document.querySelector('.color-scheme-flip-on-scroll');
		if (navbar == null) return;

		let cs_original = navbar.dataset.cso;
		let cs_scroll = navbar.dataset.css;

		if (!cs_scroll && !cs_original) {
			if( navbar.classList.contains('navbar-light') ){
				cs_original = 'navbar-light';
				cs_scroll  = 'navbar-dark';
			}else if( navbar.classList.contains('navbar-dark') ){
				cs_original = 'navbar-dark';
				cs_scroll  = 'navbar-light';
			}

			navbar.dataset.cso = cs_original;
			navbar.dataset.css = cs_scroll;
		}

		if($value > 0 || navbar.classList.contains('nav-menu-open') ){
			navbar.classList.remove(cs_original);
			navbar.classList.add(cs_scroll);
		}else{
			navbar.classList.remove(cs_scroll);
			navbar.classList.add(cs_original);
		}
	}

	/**
	 * Add a window scrolled data element.
	 */
	window.onscroll = function () {
		aui_set_data_scroll();
		aui_flip_color_scheme_on_scroll();
	};

	/**
	 * Set scroll data element.
	 */
	function aui_set_data_scroll(){
		document.documentElement.dataset.scroll = window.scrollY;
	}

	// call data scroll function ASAP.
	aui_set_data_scroll();
	aui_flip_color_scheme_on_scroll();

	<?php
	// FSE tweaks.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads whether this is a site editor request, nothing is processed.
	if ( ! empty( $_REQUEST['postType'] ) || ! empty( $_REQUEST['canvas'] ) ) {
		?>
	function aui_fse_set_data_scroll() {
		let Iframe = document.getElementsByClassName("edit-site-visual-editor__editor-canvas");
		if( Iframe[0] === undefined ){ return; }
		let iframe_doc = Iframe[0].contentWindow ? Iframe[0].contentWindow.document : Iframe[0].contentDocument;
		Iframe[0].contentWindow.onscroll = function () {
			iframe_doc.documentElement.dataset.scroll = Iframe[0].contentWindow.scrollY;
			aui_flip_color_scheme_on_scroll(Iframe[0].contentWindow.scrollY,iframe_doc);
		};
	}

	setTimeout(function(){
		aui_fse_set_data_scroll();
	}, 3000);

	// fire when URL changes also.
	let FSElastUrl = location.href;
	new MutationObserver(() => {
		const url = location.href;
		if (url !== FSElastUrl) {
			FSElastUrl = url;
			aui_fse_set_data_scroll();
			// fire a second time incase of load delays.
			setTimeout(function(){
				aui_fse_set_data_scroll();
			}, 2000);
		}
	}).observe(document, {subtree: true, childList: true});


	/**
	 * Convert hex color to rgb values.
	 *
	 * @param hex
	 * @returns {string|null}
	 */
	function aui_fse_hexToRgb(hex) {
		var result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex.trim().substring(0, 7));
		return result ? parseInt(result[1], 16) +','+parseInt(result[2], 16)+','+parseInt(result[3], 16) : null;
	}

	/**
	 * update colors as the style colour pallet is changed
	 * @param $color
	 */
	function aui_fse_sync_site_colors($color) {
		// helper to grab the CSS custom-property from inside the site editor iframe
		const getColorHex = () => {
			const canvas = document.querySelector('.edit-site-visual-editor__editor-canvas');
			if (!canvas || !canvas.contentDocument) return '';
			const wrapper = canvas.contentDocument.querySelector('.editor-styles-wrapper');
			return wrapper
				? window.getComputedStyle(wrapper).getPropertyValue(`--wp--preset--color--${$color}`)
				: '';
		};

		// initial value
		let colorHex = getColorHex();

		// subscribe to WP data store changes
		wp.data.subscribe(() => {
			const newColorHex = getColorHex();

			// only update when it actually changes
			if (newColorHex && newColorHex !== colorHex) {
				const canvas = document.querySelector('.edit-site-visual-editor__editor-canvas');
				if (canvas && canvas.contentDocument) {
					const body = canvas.contentDocument.querySelector('body');
					if (body) {
						body.style.setProperty(
							`--bs-${$color}-rgb`,
							aui_fse_hexToRgb(newColorHex)
						);
					}
				}
			}

			// store for next comparison
			colorHex = newColorHex;
		});
	}


	/**
	 * update colors as the style colour pallet is changed
	 * @param $color
	 */
	function aui_fse_sync_site_typography(){
		const getGlobalStyles = () => {
			const { select } = wp.data;
			const settings = select('core/block-editor').getSettings();

			return ( settings && settings.styles && settings.styles[3].css ? settings.styles[3].css : null );
		};

		// set the initial styles
		let Styles = getGlobalStyles();

		wp.data.subscribe(() => {
			// get the current styles
			const newStyles = getGlobalStyles();

			// only do something if newStyles has changed.
			if( newStyles && Styles !== newStyles ) {
				// heading sizes
				aui_updateCssRule('body.editor-styles-wrapper h1', 'font-size', aui_parseCSS(newStyles, 'h1', 'font-size'));
				aui_updateCssRule('body.editor-styles-wrapper h2', 'font-size', aui_parseCSS(newStyles, 'h2', 'font-size'));
				aui_updateCssRule('body.editor-styles-wrapper h3', 'font-size', aui_parseCSS(newStyles, 'h3', 'font-size'));
				aui_updateCssRule('body.editor-styles-wrapper h4', 'font-size', aui_parseCSS(newStyles, 'h4', 'font-size'));
				aui_updateCssRule('body.editor-styles-wrapper h5', 'font-size', aui_parseCSS(newStyles, 'h5', 'font-size'));
				aui_updateCssRule('body.editor-styles-wrapper h6', 'font-size', aui_parseCSS(newStyles, 'h6', 'font-size'));

				// ALl Headings
				aui_updateCssRule('body.editor-styles-wrapper h1, body.editor-styles-wrapper h2, body.editor-styles-wrapper h3, body.editor-styles-wrapper h4, body.editor-styles-wrapper h5, body.editor-styles-wrapper h6', 'font-family', aui_parseCSS(newStyles, 'h1, h2, h3, h4, h5, h6', 'font-family'));

				// individual headings
				aui_updateCssRule('body.editor-styles-wrapper h1', 'font-family', aui_parseCSS(newStyles, 'h1{', 'font-family'));
				aui_updateCssRule('body.editor-styles-wrapper h2', 'font-family', aui_parseCSS(newStyles, 'h2{', 'font-family'));
				aui_updateCssRule('body.editor-styles-wrapper h3', 'font-family', aui_parseCSS(newStyles, 'h3{', 'font-family'));
				aui_updateCssRule('body.editor-styles-wrapper h4', 'font-family', aui_parseCSS(newStyles, 'h4{', 'font-family'));
				aui_updateCssRule('body.editor-styles-wrapper h5', 'font-family', aui_parseCSS(newStyles, 'h5{', 'font-family'));
				aui_updateCssRule('body.editor-styles-wrapper h6', 'font-family', aui_parseCSS(newStyles, 'h6{', 'font-family'));

				// color
				aui_updateCssRule('body.editor-styles-wrapper h1, body.editor-styles-wrapper h2, body.editor-styles-wrapper h3, body.editor-styles-wrapper h4, body.editor-styles-wrapper h5, body.editor-styles-wrapper h6', 'color', aui_parseCSS(newStyles, 'h1, h2, h3, h4, h5, h6', 'color'));

				aui_updateCssRule('body.editor-styles-wrapper h1', 'color', aui_parseCSS(newStyles, 'h1{', 'color'));
				aui_updateCssRule('body.editor-styles-wrapper h2', 'color', aui_parseCSS(newStyles, 'h2{', 'color'));
				aui_updateCssRule('body.editor-styles-wrapper h3', 'color', aui_parseCSS(newStyles, 'h3{', 'color'));
				aui_updateCssRule('body.editor-styles-wrapper h4', 'color', aui_parseCSS(newStyles, 'h4{', 'color'));
				aui_updateCssRule('body.editor-styles-wrapper h5', 'color', aui_parseCSS(newStyles, 'h5{', 'color'));
				aui_updateCssRule('body.editor-styles-wrapper h6', 'color', aui_parseCSS(newStyles, 'h6{', 'color'));



				//background
				aui_updateCssRule('body.editor-styles-wrapper h1, body.editor-styles-wrapper h2, body.editor-styles-wrapper h3, body.editor-styles-wrapper h4, body.editor-styles-wrapper h5, body.editor-styles-wrapper h6', 'background', aui_parseCSS(newStyles, 'h1, h2, h3, h4, h5, h6', 'background'));

				aui_updateCssRule('body.editor-styles-wrapper h1', 'background', aui_parseCSS(newStyles, 'h1{', 'background'));
				aui_updateCssRule('body.editor-styles-wrapper h2', 'background', aui_parseCSS(newStyles, 'h2{', 'background'));
				aui_updateCssRule('body.editor-styles-wrapper h3', 'background', aui_parseCSS(newStyles, 'h3{', 'background'));
				aui_updateCssRule('body.editor-styles-wrapper h4', 'background', aui_parseCSS(newStyles, 'h4{', 'background'));
				aui_updateCssRule('body.editor-styles-wrapper h5', 'background', aui_parseCSS(newStyles, 'h5{', 'background'));
				aui_updateCssRule('body.editor-styles-wrapper h6', 'background', aui_parseCSS(newStyles, 'h6{', 'background'));

			}

			// update the newStyles variable.
			Styles = newStyles;


		});
	}

	setTimeout(function(){
		aui_sync_admin_styles();
	}, 10000);

	function aui_sync_admin_styles(){
		aui_fse_sync_site_colors('primary');
		aui_fse_sync_site_colors('danger');
		aui_fse_sync_site_colors('warning');
		aui_fse_sync_site_colors('info');
		aui_fse_sync_site_typography();
	}



	function aui_parseCSS(cssString, selector, property) {
		// Split the CSS string on closing braces
		const rules = cssString.split('}');

		// Search for the selector and property
		for (let rule of rules) {
			if (rule.includes(selector) && rule.includes(property)) {
				// Extract the rule's content
				const ruleContent = rule.split('{')[1];

				// Split properties and search for the desired property
				const properties = ruleContent.split(';');
				for (let prop of properties) {
					if (prop.includes(property)) {
						// Extract and return the property value
						return prop.split(':')[1].trim();
					}
				}
			}
		}

		return null;
	}

	// Function to update a CSS rule
	function aui_updateCssRule(selector, property, value) {
		// find the inline‐CSS <style> in the site editor iframe
		var aui_inline_css, aui_inline_css_stylebook, styleSheet;

		var editorCanvas = document.querySelector('.edit-site-visual-editor__editor-canvas');
		if (editorCanvas && editorCanvas.contentDocument) {
			aui_inline_css = editorCanvas.contentDocument.getElementById('ayecode-ui-fse-inline-css');
		}

		// if not in the editor, try the style‐book iframe
		var styleBook = document.querySelector('.edit-site-style-book__iframe');
		if (styleBook && styleBook.contentDocument) {
			aui_inline_css_stylebook = styleBook.contentDocument.getElementById('ayecode-ui-fse-inline-css');
		}

		// choose the sheet
		if (aui_inline_css && aui_inline_css.sheet) {
			styleSheet = aui_inline_css.sheet;
		} else if (aui_inline_css_stylebook && aui_inline_css_stylebook.sheet) {
			styleSheet = aui_inline_css_stylebook.sheet;
		} else {
			return; // nothing to update
		}

		// get existing rules
		var rules = styleSheet.cssRules || styleSheet.rules;

		// try to find and update
		for (var i = 0; i < rules.length; i++) {
			if (rules[i].selectorText === selector) {
				rules[i].style[property] = value;
				return; // done
			}
		}

		// not found → insert new rule
		styleSheet.insertRule(
			selector + ' { ' + property + ': ' + value + '; }',
			rules.length
		);
	}


	<?php } ?>


</script>
