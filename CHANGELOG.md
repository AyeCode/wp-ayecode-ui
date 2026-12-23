# Changelog

All notable changes to the AyeCode UI will be documented in this file.

## [3.0.4-beta] - TBD
- `aui_block()` and `aui_unblock()` cover an element with a spinner while a request is in flight; calls stack, the cover follows the color mode and works inside or outside `.bsui` - ADDED
- `aui_choices_remote()` turns a Choices select into a search as you type picker; it is a separate script, registered as `aui-choices-remote` and loaded only by a screen that enqueues it - ADDED
- Conditional fields no longer need jQuery: `element_require` conditions are printed as written and read by a parser in `aui_conditional_fields()`, where they were turned into a jQuery script and run; a page without jQuery showed every conditional field at once - FIXED
- `aui_conditional_fields()` also applies field builder rules (`data-rule-*` attributes), which version 2 did and version 3 had dropped; a field hidden by a rule is marked `data-rule-hidden` and is not required - ADDED
- The clear button inside an input and a date picker used jQuery and did nothing on a page without it - FIXED
- Carousel dots: each dot button is 24px square, up from 16px, the smallest tap target accessibility checks accept; the dots look the same - FIXED

## [3.0.3-beta] - 2026-12-15
- Block editor and compatibility mode: dark mode rules for components (menu text, forms, buttons, tables, tabs, accordion, breadcrumb, popover, map) did not apply when the color mode was set on the page, because they only matched a mode set inside the wrapper; they now match both - FIXED
- Settings page: the help text under each setting was never shown, because the fields set it under a key the settings framework does not read; it now shows, and the Load Mode choices say what each one does - FIXED
- Plugin guard: a version 2 addon of GeoDirectory, UsersWP, GetPaid or BlockStrap is deactivated when its core is on version 3, with a notice listing what was stopped and why, its activation is refused until its version 3 build is installed, and it is activated again once that build arrives. Runs from `plugin-guard.php` with its own version negotiation; `ayecode_plugin_guard_*` filters and the `AYECODE_PLUGIN_GUARD_DISABLED` constant exempt a plugin or switch it off - ADDED
- A button in a custom color kept that color's fixed dark shade when hovered or focused, so a dark button that turns light in dark mode showed dark text on a dark ground after a tap; the hover and active shades are now the button's own variables and follow the recolor - FIXED
- Color mode circle transition reaches the far corner on phones; its radius was measured from the visible page, which is shorter than the area the transition covers while the address bar shows, so the last strip changed at once - FIXED
- Carousel component: `dots` takes `over`, which puts the dots on the slides in a pill at the bottom instead of in a row below them, and `dots_offset` (0 to 7, default 3) sets how far the pill sits from the bottom - ADDED
- Counter thousand separator: a dot, space, underline or apostrophe was ignored and the number always showed commas; the chosen separator is used - FIXED
- Reduced motion: the looping `animate-*` classes (blink, blinking, up-down, down-up, spin) stop, the hover icon animations (`animate-shake`, `animate-pulse` and the rest) and the hover zoom and move classes (`hover-zoom`, `hover-move-*`, `hover-effect-scale`, so the image and gallery zoom) do nothing, the image hover icon fades in without growing, and counters show their final number at once - FIXED
- Modal and offcanvas backdrop is lighter, 45% in place of 75%, and the blur behind an open modal is 3px in place of 10px; in dark mode the backdrop is black at 60% so the dialog still stands out from a dark page - CHANGED
- Open dropdown menus sit above sticky and fixed elements (`$zindex-dropdown` is 1035, was 1000), where they were hidden behind a sticky header or bar - FIXED
- `[data-sticky-element]` rule, which nothing sets any more - REMOVED
- Carousel component: `arrow_style` sets the look of the arrows: `solid` disc, `translucent` see-through disc or `plain` chevron with a soft shadow. Arrows over the slides (`edge`, `hover`) are now see-through by default; arrows above or below keep the solid disc - ADDED
- Carousel arrows: the icon turned white on the white button when hovered, so it vanished; it now keeps the body text colour - FIXED
- `row-cols-7` and `row-cols-8` classes at every breakpoint (`$grid-row-columns` is 8), and the carousel takes up to 8 slides per view, where it stopped at 6 - ADDED
- A design kit color named after a color the BlockStrap theme used to ship (purple, orange, cyan and the rest) gets its `.bg-*`, `.text-*`, `.btn-*` and other classes, including when its value matches the old default - FIXED
- Colors added in Global Styles or by a design kit get the subtle and emphasis classes (`.bg-*-subtle`, `.border-*-subtle`, `.text-*-emphasis`) and are offered with the subtle and emphasis colors in the block color pickers - ADDED
- Palette slugs that would overwrite a Bootstrap class (`muted`, `link`, `transparent`, `body` and similar) get no color classes; `SettingsOrchestrator::is_reserved_palette_slug()` reports them - ADDED
- Color Mode Transition setting (none, fade, circle from the switcher or diagonal wipe, circle by default) and `aui_color_mode_transition()` for light/dark switchers to animate the change with it, instant when reduced motion is asked for - ADDED
- Enhanced selects keep their Choices instance on the element as `select.auiChoices`, so other scripts can change the selection and have the visible label follow - ADDED
- Toast title and body are limited to the HTML Bootstrap allows in tooltips and popovers (`bootstrap.Tooltip.Default.allowList`) plus `data-*` attributes, with scripts, styles, event handlers and unsafe link targets removed - CHANGED
- Select fields in wp-admin keep the theme text color on hover and focus, where wp-admin forced dark text that was unreadable in dark mode - FIXED
- Success and warning buttons, outline buttons on hover and badges have white text again, where they had switched to black - CHANGED
- Toasts redesigned: a neutral, slightly see-through surface with the icon in a tinted square, a soft shadow and a short rise into place, in place of the tinted alert look - CHANGED
- A toast with a title and a body shows the body as muted text under the title - CHANGED
- Notification Style setting (default, inverted, solid or outline) and Notification Position setting (nine positions) for front end toasts - ADDED
- Toasts that hide by themselves show a line along the bottom that drains as the time runs out - ADDED
- `aui_toast()` takes an optional eighth argument, `{ placement: 'top-center' }`, to open one toast away from the site position - ADDED
- A toast shown with no time is timed by its type and length: errors stay until closed, warnings 8 seconds, others 4 to 10 seconds - CHANGED
- A toast time of `0` keeps the toast until it is closed, where it was treated as 3 seconds - FIXED
- A toast shown again under the same id is swapped where it sits instead of blinking out and back in - CHANGED
- Toasts fill the top or bottom of the screen on phones, and top positions sit below the admin bar - ADDED
- Hidden toasts are removed from the page instead of piling up - FIXED
- Success and info toasts are announced politely to screen readers, only errors and warnings interrupt - FIXED
- Toast close button label is translatable and the button is a normal size - FIXED
- Toast translucency faded the text as well as the background, and only applied when the first toast on the page had a type - FIXED
- `modal-dialog-bottom` class: a modal dialog placed at the bottom of the screen on phones rises into place from below - ADDED
- Map popup follows the color mode: the wrapper and tip take their colors from the theme instead of staying white in dark mode - FIXED
- Map popup text with no color of its own was white on a white popup - FIXED
- Map popup content sits flush with the popup edge, without the 1px inset Leaflet adds - FIXED
- Dropdowns inside the map popup are no longer cut off at the popup edge - FIXED
- Map popup and its tip sat 5px to the right of the marker; they are centered on it - FIXED
- Map popup close button is a round button on the top corner that follows the color mode, where it was a faint x outside the popup - CHANGED
- Map zoom, map type and full window buttons stay dark in dark mode, where they were inverted back to light - FIXED
- A toast with no body text no longer has extra space under its title - FIXED
- An image with both the zoom and darken hover effects fades back out of the darken, where it used to snap - FIXED
- aui_confirm() message follows the color mode instead of staying dark on a dark modal - FIXED
- Auto load mode loads the CSS and JS for Super Duper shortcodes and widgets, which were missed on any page without an AyeCode block - FIXED
- CSS and JS loaded from the footer in auto mode read the backend CSS and JS settings instead of the frontend ones - FIXED
- Test page at /?preview-aui for administrators: every Bootstrap component and AyeCode UI extra inside the active theme, with light, dark and CSS mode switches and the ayecode_ui_preview_sections filter for plugins to add their own, linked from Settings > AyeCode UI > Tools - ADDED
- aui() input, textarea and select with an input group addon on both sides nested one group inside another, which put the addons above and below the field - FIXED
- Checked switches showed a tick and no circle, since the wp-admin checkbox tick fix also applied to switches - FIXED
- Buttons and badges print their icon through aui()->icon_text() and take icon_position, icon_gap, icon_size and icon_color; the gap stays 2 unless one is passed - CHANGED
- aui()->icon_text(): prints an icon beside text with one gap class on the icon, an optional size and color, and no wrapper, so every block spaces and aligns its icons the same way - ADDED
- SVG icons honor the Font Awesome sizing classes (`fa-fw`, `fa-2xs` to `fa-2xl`, `fa-1x` to `fa-10x`), which had no styles behind them in SVG mode, and sit on Font Awesome's -0.125em vertical alignment instead of `middle`, which left them low beside capitals and digits - FIXED
- Entrance animations (aui-reveal with fade, fade up, fade down, fade from start or end and zoom in, plus aui-reveal-delay-*): a block waits in its start state and plays in once as it scrolls into view, in CSS with a small IntersectionObserver script; it only waits hidden when scripting is on, never in the block editor or for reduced motion, and blocks added by ajax are picked up by aui_init() - ADDED
- Backdrop blur classes (backdrop-blur-sm, backdrop-blur-md, backdrop-blur-lg) on a layer behind the content, so an offcanvas menu inside a blurred navbar still opens over the page, and no blur while a Transparent until scroll navbar is at the top - ADDED
- bg-opacity in 10% steps (adds 20, 30, 40, 60, 70, 80 and 90) - ADDED
- bg-opacity classes had no effect on the subtle background colors (bg-*-subtle) - FIXED
- Breakpoint border radius classes are only built for md and lg, the sizes the block settings use, so rounded-sm and rounded-lg are no longer read as breakpoint classes - CHANGED
- rounded-sm, rounded-lg, rounded-right and rounded-left from Bootstrap 4, still saved in older blocks and offered by the border radius type setting, had no radius or the wrong one - FIXED
- Leftover Finder icon font rules for fi-* classes, which nothing outputs - REMOVED
- Password show/hide button sits inside the field (password-toggle) and uses an SVG icon with a shared script, as the old jQuery toggle looked for an <i> tag that the Font Awesome SVG mode replaces, so the eye did not show there - FIXED
- bg-media-wrap, the wrapper class for a block background output as an image layer by Super Duper - ADDED
- Dynamic data picker takes a `returns` prop to list only tags that give that kind of value, such as number - ADDED
- Dynamic data picker selects with no value showed their first option as if it were chosen; they now show an empty option, labelled from the placeholder - FIXED
- Block editor icon picker and dynamic data buttons match the height of the input they sit beside - FIXED
- Iconbox translucent style (iconbox-translucent, a faint wash of the icon color that turns solid on hover) and the icon-box hover invert, both from the icon's own color in light and dark mode; replaces btn-translucent-* - ADDED
- SVG icons in an iconbox sit at the glyph size inside the box instead of filling it - FIXED
- text-shadow utility, for light text over an image - ADDED
- The unused Select2 locale script and AssetManager::select2_params() and select2_locale() - REMOVED
- Block settings that wrote classes with no styling work again: Scrollbars > IOS Style (scrollbars-ios, a thin scrollbar in light and dark mode), Background image > Fixed on iOS Safari (bg-image-fixed scrolls the image there, which iOS cannot fix), and the switch sizes from aui()->input( [ 'switch' => 'sm' ] ) (custom-switch-sm, md, lg and xl) - FIXED
- opacity-10, 15, 35, 65, 70, 80 and 90, offered by the block opacity setting but not compiled - FIXED
- Unused vendor styles dropped from the stylesheets: the Swiper, GLightbox, SimpleBar and noUiSlider skins (the slider and lightbox use Embla, ranges use the native form-range), the old Font Awesome icon picker and, from the compatibility and FSE bundles, the Select2 theme; also the Select2 and icon picker scripts and the stale framework CSS copies. About 9 KB less on the front end and 45 KB less in the compatibility and FSE bundles - REMOVED
- The Choices and flatpickr theme skins are compiled into choices.css and a new flatpickr.css (vendor styles plus skin, replacing flatpickr.min.css) instead of every bundle, so they load only with their scripts; about 14 KB less in each of the three main stylesheets - CHANGED
- Spacing steps 6 to 12 are generated only where the block margin and padding pickers use them: single-side margins and paddings (mt, me, mb, ms, pt, pe, pb, ps) at base, md and lg. The spacer scale is back to Bootstrap's 0 to 5, so every stock Bootstrap spacing, gap and gutter class is unchanged, while 6 to 12 on shorthands, gaps, gutters and the sm, xl and xxl sizes, and negative margins -6 to -12, are gone (a carousel arrow offset of -6 to -12 saved before now falls back to the default). About 43 KB less on the front end and 49 to 66 KB less in the compatibility and FSE bundles - REMOVED
- btn-*-subtle buttons for every theme color, built from Bootstrap's subtle background, border and emphasis text, so a subtle color picked for a button gets matching text and a hover state in light and dark mode - ADDED
- Carousel with autoplay or auto scroll whose slides all fit in view threw on start (the Embla plugins skip their setup on a single snap but still throw from play), and as the carousels start from one observer callback the throw left every carousel after it on the page dead until the observer fired again; the motor is not started with one snap, and a carousel that fails to start no longer stops the others - FIXED
- Developer note on the color system in docs/dev/COLORS.md: where colors come from, what the stylesheet mixes and what PHP writes, dark mode, added palette colors and design kits - ADDED
- In the compatibility and FSE stylesheets links took the compiled primary color instead of the info color, as the Bootstrap :root block those bundles print again at the end reset the link variables; the info mapping now sits in the runtime color partial, which loads after it - FIXED
- A custom secondary, light or dark color changed the button background but kept the compiled text color, so a dark custom secondary from the Customizer gave gray text on green at about 1.9:1; the button and text-bg text is picked by contrast as for the brand colors - FIXED
- Colors a design kit adds to the palette reach WordPress as theme colors, so they got no classes and were missing from the block color pickers; any palette color the BlockStrap theme does not define itself is now treated like a user added color, and added colors are also offered as outline options - FIXED
- Colors added to the Global Styles palette get the full set of classes a block color picker can produce (btn-, btn-outline-, text-, link-, bg-, text-bg-, border-), mixed from the color at runtime with contrast picked button text and the dark mode text tint, instead of buttons, links and alerts only - CHANGED
- Theme palette colors other than the eight theme colors (purple, gray, orange and the like) no longer have classes written for them, as no block color picker offers them; WordPress's own has-*-color classes still work. About 7.7 KB less inline CSS on a BlockStrap page - REMOVED
- btn-white, btn-black and btn-outline-white, offered by the block color pickers, had no styling on the front end; they are compiled into the stylesheet - FIXED
- css_overwrite() called with only a hex color wrote 0,0,0 as the RGB value - FIXED
- The generated CSS for primary, success, danger, warning and info is just the color variable plus, for a color other than the compiled default, white or dark button and text-bg text picked by contrast the way Bootstrap does; the stylesheet mixes every other shade. A custom brand color now gets the runtime hover, subtle and dark mode shades, the editor output for the default palette is 17 KB smaller, and a palette change in the editor previews live on every primary element - CHANGED
- A custom primary color no longer recolors the navbar hover and active links, the active breadcrumb, dropdown hover and a colored button hover shadow, which the default palette does not do - FIXED
- Brand color shades (button hover and active, subtle backgrounds and borders, emphasis text) are mixed from the base color in the browser with color-mix() instead of fixed at compile time, so a palette change, live in the editor or from the generated CSS, reaches every shade; secondary, light and dark keep their gray scale shades - CHANGED
- Brand colors used as text (text-*, link-*, outline buttons, links, emphasis) are lightened 30% in dark mode, where the base colors fell below 4.5:1 on the dark background (primary 3.6:1, info 3.6:1, danger 3.9:1; now 6:1 or more) - FIXED
- text-*, bg-*, text-bg-*, border-* and link-* for the brand colors, and links, read the color instead of the --bs-*-rgb triplet, so a Global Styles link color now applies to links - FIXED
- Generated color variables are set on :root and every [data-bs-theme] scope instead of html body, so the runtime shades read them and a custom color survives a nested color mode section - CHANGED
- A Global Styles link color pointing at a palette color that no longer exists is skipped instead of making every link inherit the text color - FIXED
- Default primary color darkened from #3993d5 to #2775b0, as white button text on it measured 3.3:1, below the WCAG AA 4.5:1 for button text; it now measures 4.9:1 - CHANGED
- The contrast threshold Bootstrap uses to pick white or dark text on a colored fill was lowered to 2, so success and warning buttons and text-bg classes had white text at 2.7:1 and 2.3:1; it is back to Bootstrap's 4.5, which gives them dark text - FIXED
- The default theme colors used to decide which palette colors to write out were still the Bootstrap 4 values while the stylesheet uses the v3 ones, so the editor and front end could show different colors; they now match the compiled stylesheet and the BlockStrap palette, compared case-insensitively - FIXED
- A changed primary color pulled every link to primary, through an `a` color rule and link variables on `html body` that outranked everything else, while the v3 design takes links from the info color; the link variables now follow info, and a Global Styles link color still takes precedence - FIXED
- Colors added to the Global Styles palette did not show in the block color pickers: the filter was added on a hook Super Duper v3 no longer fires, and only when BLOCKSTRAP_VERSION was defined, which it never is at plugins_loaded; they are added through sd_get_aui_colors and sd_get_aui_colors_flat once the theme has loaded - FIXED
- The Customizer section is no longer registered with the BlockStrap theme, which takes its colors from the Global Styles palette; hooking customize_register is what made WordPress show the Customize menu for the block theme - CHANGED
- Generated .link-{color} rules set color to the bare RGB triplet and button rules set --bs-btn-focus-shadow-rgb to a variable name, both invalid and dropped by the browser - FIXED
- The greedy nav "more" button, the time-ago clock and the icon picker placeholder were raw icon tags written by the inline script, so they rendered blank in Font Awesome SVG mode; they go through ayecode_get_icon() like the toast icons - FIXED
- The Bootstrap bundle loads with `defer` on the front end, taking 137 KB of script off the critical path (Lighthouse mobile first paint 0.75 s sooner on the bench landing page). Its inline set-up code moves from after the bundle to before it, which WordPress needs to honour the strategy; the code is all DOMContentLoaded listeners, so nothing changes for it. Attaching an "after" script or a blocking dependant to `bootstrap-js-bundle` makes WordPress fall back to a blocking tag, so inline code for the bundle should use the `before` position - CHANGED
- Checked checkboxes and radios in wp-admin rendered with no tick or dot: Bootstrap 5.3 draws the mark from a variable on .form-check-input, and wp-admin's `background` shorthand on input[type=checkbox]:checked outranked it and cleared the image - FIXED
- Performance section on the settings page, shown only when the BlockStrap theme and BlockStrap Blocks are active, with three switches, all off by default. Skip unused WordPress widgets: skips WordPress's 18 built-in widgets on visitor pages of the block theme, about 120 KB a page. Load only the blocks this site uses: registers only the core blocks ticked under Blocks to keep, defaulting to 54: the ones the theme, plugin, kits and GeoDirectory use plus List, List Item and Image, about 560 KB a page; a block met on the front end that is not ticked renders its saved HTML, is recorded, and the settings page and an admin notice offer a one click fix. Hide unused blocks in the editor: takes the core blocks that are not ticked out of the block inserter for every user, leaving other plugins' blocks and blocks already in a page alone. Admin, REST, AJAX, WP-CLI and Customizer previews always register everything - ADDED
- The Bootstrap 4 to 5 output conversion ran over every Super Duper block's output including the output of its children, which an enclosing block converts again, so a detail page scanned about 950 KB of HTML for a 280 KB page; a block with a Super Duper ancestor rendering is skipped and the outermost block converts the subtree once, 237 runs down to 9 on a detail page, output identical - CHANGED
- The icon picker configuration, which asks every icon library for its settings and scans the custom icons folder, was built on every visitor page; it is built in wp-admin, and on the front end only when a form has enqueued the picker - CHANGED
- Overlay classes are back: img-overlay, img-gradient-overlay and content-overlay, with the tint on a --bs-img-overlay-rgb custom property, and new mask-fade-x, mask-fade-start and mask-fade-end classes that fade an element's inline edges through a mask, direction aware, with the width on --bs-mask-fade - ADDED
- Carousel arrows arg takes bottom, a centred row below the slides with the dots between the two buttons - ADDED
- Carousel inside a carousel slide, such as an image slider in a listing card, takes its own swipes: the outer carousel ignores a drag that starts in a nested viewport - FIXED
- Carousel arrow_offset arg sets the margin between the edge arrows and the slide edges as a spacer step, negative to push them outside the carousel - ADDED
- Carousel edge_fade arg fades the slides into the background at the edges with the mask classes, across the peek strip or at both edges of a plain or scrolling carousel - ADDED
- Carousel peek with a centered slide: the first slide sat one gutter off center until it was scrolled past, as the row's negative margin started it before Embla's container; the margin now sits on the container - FIXED
- Carousel auto_scroll takes a negative speed to run the continuous scroll backward - ADDED
- Carousel arrows are round icon buttons on a body coloured disc, and the arrows arg takes edge, hover or end for their placement - CHANGED
- Carousel raw arg prints slides built and escaped by the caller without running them through kses - ADDED
- Carousel arrows can be printed anywhere on the page with Carousel::arrows() and 'arrows' => 'external', for a block's title row - ADDED
- Carousel peek arg shows the next slide in a strip of the given percent at the end, or split on both sides with align center, with no CSS of its own - ADDED
- Carousel auto_scroll arg for continuous scrolling, with Embla's auto scroll plugin added to the bundle - ADDED
- Carousels added to the block editor canvas after load were never started, as the editor rebuilds its iframe body under the script; the watcher now observes the document - FIXED
- Carousel slides past the first view hand their image sources to the script, which loads them one slide ahead as they come into view (lazy arg, on by default), and thumbnails use the browser's lazy loading - ADDED
- Lightbox gallery now runs on the Embla carousel (swipe, arrow keys) with Bootstrap's own arrows and indicators, lives in the carousel script and loads on demand on the first click, so pages no longer carry the gallery builder inline - CHANGED
- WP 7.0 breaks backend switches styles - FIXED
- Updated the toasts to be light/dark - CHANGED
- Updated the toast icons to use new AUI functions - CHANGED
- Escaped component output (button href/onclick/style, textarea and pagination classes, select option labels) - FIXED
- Added a capability check to the fix-admin settings handler - FIXED
- Added a sanitize callback to the settings registration - FIXED
- Validated theme colors before writing them into generated CSS - FIXED
- Package loader now returns instead of exiting when WordPress is absent, so it no longer kills composer CLI tooling in host repos - FIXED
- Embla Carousel v9 slider component, aui()->carousel(), loaded only when a carousel is rendered - ADDED
- Dynamic data picker loads its tags from the ayecode/v3/dynamic-data endpoint and falls back to a built-in list when it is missing - CHANGED
- Dynamic data picker configure pane for tag args and modifiers (date formats, meta keys, taxonomies, word limit, link, fallback) with a live result - ADDED
- Dynamic data picker can reopen an existing tag through the initialTag prop, and search now covers every group - ADDED
- dynamic-data-grammar.js, the JS twin of the Super Duper tag parser, with tests against the shared fixture file - ADDED
- Dynamic data picker shows a live preview of the tag rendered against the post being edited - ADDED
- Dynamic data button takes a getInitialTag prop so a field can open the tag at its caret, and no longer steals focus from that field - ADDED
- Sticky offset per screen size: the `--aui-sticky-top`, `--aui-sticky-top-md`, `--aui-sticky-top-lg`, `--aui-sticky-bottom-md` and `--aui-sticky-bottom-lg` properties Super Duper prints on a sticky block are applied from 601px, 768px and 992px, with the admin toolbar height added to the top offset - ADDED
- HTML popovers (`data-bs-toggle="popover-html"`) are sanitized by Bootstrap: basic markup from `bootstrap.Tooltip.Default.allowList` is kept, and inline styles, SVG, scripts and event handlers are removed, where the content was shown unfiltered - CHANGED
- Plugin guard asks before it acts on a site that came from the previous version: while the core's stored version (`version_option` in the product map) is older than 3 and old addons are active, nothing is deactivated and every admin page shows a notice with two choices, continue with version 3 (the old addons are deactivated as before) or go back (the latest previous release of the core is installed from WordPress.org and anything the guard had deactivated is activated again). Cores read `ayecode_plugin_guard_choice_pending` to hold their own upgrade until the choice is made. With no stored previous version, and after a fatal error, old addons are still deactivated at once - ADDED
- Lightbox fallback image and the icon picker preview are built so a URL or icon class containing quotes cannot be read as markup - FIXED
- Front end blocks: a block name is only recorded as seen when WordPress ships a core block of that name, where any name starting with `core/` in post content was stored - FIXED

## [3.0.2-beta] - 2026-05-18
- .text-justify class was removed in BS5.3, we added it back in - ADDED
- Several small style bug fixes - FIXED

## [3.0.1-beta] - 2026-04-22
- Refactored to meet the new AyeCode package standards - CHANGED

## [3.0.0-beta] - 2026-04-08
- Initial beta release

## General V3 changes
- Removed support for Bootstrap < 5.3
- Removed the use of jQuery for speed
- Full dark mode support
- Updated to Bootstrap 5.3
- Settings page now uses our new Settings Framework package
- Added a new frontend loading option for faster page loads



