# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Code Style

Run the WordPress coding standards linter against all PHP files:

```bash
vendor/bin/phpcs
```

Auto-fix correctable violations:

```bash
vendor/bin/phpcbf
```

Config is in `phpcs.xml.dist`. The text domain enforced for all i18n calls is `ayecode-connect`. The namespace for all classes is `AyeCode\UI`.

## Architecture

This package ships as both a standalone WordPress plugin (`wp-ayecode-ui.php`) and a Composer library dependency. The loading sequence is:

```
wp-ayecode-ui.php
  └── package-loader.php   (version negotiation + PSR-4 autoloader + instantiates Loader)
        └── src/Loader.php  (registers all WordPress hooks, no logic)
              ├── src/SettingsOrchestrator.php  (singleton, coordinates Settings + CSS_Generator + Admin + Customizer)
              ├── src/AssetManager.php          (singleton, registers + conditionally enqueues CSS/JS)
              ├── src/Admin.php                 (admin settings page)
              └── src/Customizer.php            (WordPress Customizer integration)
```

`package-loader.php` implements the **Double Negotiation** pattern: when multiple AyeCode plugins each bundle this package, only the highest version wins. Do not modify the negotiation logic — only edit the configuration block at the top of the closure.

### Public API

The only public entry point is the `aui()` singleton helper in `src/functions.php`, which returns the `AUI` class. Components are rendered via:

```php
echo aui()->input( $args );
echo aui()->button( $args );
echo aui()->alert( $args );
// etc.
```

Component classes live in `src/Components/` and must only use Bootstrap 5.3 utility classes for styling.

### Asset Loading Modes

Controlled by the `AUI_ASSETS_MODE` constant or the `aui_assets_mode` option:

| Mode | Behavior |
|------|----------|
| `auto` (default) | Lazy — enqueues only when AyeCode blocks are detected via `render_block` filter |
| `always` | Always enqueued (for themes) |
| `manual` | Never auto-enqueued; developer calls `wp_enqueue_style('ayecode-ui')` manually |

### SCSS

Source files are in `assets/scss/`. Each entry file there (the ones without a leading underscore) compiles to the file of the same name in `assets/css/`, for example `ayecode-ui.scss` to `assets/css/ayecode-ui.css`. The build is not checked into this repo: the developer's IDE runs a file watcher (Ruby Sass at `/usr/bin/sass`, compressed output) that rebuilds the CSS on save. Do not compile by hand while it is running. Edit the SCSS and report which file changed. Dart Sass produces different output, so do not use it to rebuild the committed CSS.

**Where SCSS changes go.** The folder is stock Bootstrap, the Finder skin, and our own files layered over both. Bootstrap and Finder are kept close to the originals so they can be re-imported. The full guide, the file ownership list, the re-import steps and the log of changes are in `assets/scss/bootstrap-changes.txt`. Read it before editing SCSS.

- A variable value (any Bootstrap or Finder `$variable`) goes in `assets/scss/_user-variables.scss`. It is imported first and everything below it uses `!default`, so a value set there wins. Never set it in `_variables.scss`, which is Finder's file.
- A CSS rule goes in `assets/scss/partials/`, which load after the skin and override it. Add a new partial and import it in `partials/_index.scss` when no existing one fits.
- Ours, edit freely: `_user-variables.scss`, `partials/`, `_color-runtime.scss`, `_skin-config.scss`, the entry files (`ayecode-ui*.scss`, `choices.scss`, `flatpickr.scss`, `universal-icon-picker.scss`), `components/_overlay.scss`, and `_index.scss`, `_bootstrap-stack.scss` and `_utilities-api.scss` in `1-frameworks/`.
- Not ours: `1-frameworks/bootstrap/`, `1-frameworks/flatpickr/`, the rest of `components/`, and the top-level `_variables.scss`, `_variables-dark.scss`, `_root.scss`, `_reboot.scss`, `_utilities.scss`, `_components.scss`, `_animations.scss` and `_fonts.scss`. Editing any of these, including adding a utility to `_utilities.scss`, needs the developer's approval first. Once approved, record it in `assets/scss/bootstrap-changes.txt` with the file, the change and the reason.

### Constants Defined by the Package Loader

- `AYECODE_UI_VERSION` — current loaded version string
- `AYECODE_UI_PLUGIN_DIR` — absolute path to the package root (trailing slash)
- `AYECODE_UI_PLUGIN_FILE` — absolute path to `wp-ayecode-ui.php`
