# OWC Mijn Services

OWC Mijn Services is a WordPress plugin built around custom Gutenberg blocks that integrate with ZGW (Zaakgericht Werken) APIs.
These blocks are the foundation of the plugin, allowing you to easily configure, and display data—directly within the WordPress block editor.

## Installation

The plugin requires [CMB2](https://wordpress.org/plugins/cmb2/): install and activate it first, as WordPress refuses to activate this plugin without it.

### Manual installation

1. Upload the 'owc-mijn-services' folder in to the `/wp-content/plugins/` directory.
2. `cd /wp-content/plugins/owc-mijn-services`
3. Run composer install, NPM asset build is in version control already.
4. Activate the plugin in via the WordPress admin.

### Composer installation

1. `composer source git@github.com:OpenWebconcept/plugin-owc-mijn-services.git`
2. `composer require plugin/owc-mijn-services`
3. `cd /wp-content/plugins/owc-mijn-services`
4. Run `composer install`, NPM asset build is in version control already.

### Configure your project

To use this plugin, make sure the following pages exist in your WordPress installation:

- A single page for a Zaak that contains the owc-my-services/zaak block.
- A single page for a Zaak download, no blocks required.
- A page (any type) that contains the owc-my-services/mijn-zaken block.

## Gutenberg blocks

### owc-my-services/zaak

This block displays all data for a single Zaak.
Selecting a ZGW API supplier is the only configuration required in the block settings.

### owc-my-services/mijn-zaken

This block displays an overview of all Zaken, filtered by the selected supplier and the social security number (BSN) of the currently logged-in citizen.

### NLDS Components

Both `owc-my-services/zaak` and `owc-my-services/mijn-zaken` blocks use components from the **NLDS (Nederlandse Design System)**.  

- The NLDS components are rendered on the server with Erling, and their CSS is loaded when a block is placed on the page.  
- The project should have NLDS design tokens available to ensure styling.  
- The compiled parts in `parts/` are in version control. After changing a `Component::render` call in `src`, run `composer install` and `npm ci`, then `npm run compile` to compile them again.  
- Interactive components, now only the tabs, run their own React code in the browser. `npm run compile` writes `resources/islands.js` for them, which `npm run build` turns into `build/islands/`, so compile before you build. That script contains the React version from `package.json`, so it doesn't depend on the one WordPress includes.  

#### Design tokens

`npm run build` ends with `npm run lint:css`, which uses stylelint with [`stylelint-declaration-strict-value`](https://github.com/AndyOGo/stylelint-declaration-strict-value) to check that the front-end CSS takes its colour, typography and spacing from design tokens. That CSS is the component stylesheets in `parts/`, plus any `style.css` of a block. A value passes when it is a CSS variable, or `calc()`, `min()`, `max()` or `clamp()` over variables without a length of its own. These pass as well:

- keywords such as `inherit`, `none`, `0` and `auto`;
- `currentColor` and `transparent` for colours, and the system colours of forced colours mode, such as `ButtonText`;
- the `-1px` margin of text that is only there for screen readers.

The admin and editor stylesheets are not checked, as the WordPress admin has no theme tokens.

Den Haag's own stylesheets have some fixed values. `stylelint.config.js` allows exactly these, per stylesheet, so any new fixed value fails the build:

| Stylesheet | Fixed value |
|---|---|
| alert, card, file, icons and process-steps | `.denhaag-icon { font-size: 1.5rem }`, the size of every icon |
| process-steps | `.denhaag-process-steps__step-header { gap: 16px }` and `.denhaag-process-steps__step-header--nested { gap: 24px }` |
| process-steps | `.denhaag-process-steps__step-meta { margin-inline-start: calc(var(--denhaag-step-marker-size) + 16px) }` and `.denhaag-process-steps__step-meta--nested { margin-inline-start: 48px }` |
| tab | `.nl-number-badge { font-size: max(var(--nl-number-badge-font-size), 1rem); line-height: 1 }`, from the NL Design System number badge that the tabs bring along, which the plugin does not show |

## Upgrading from 0.x to 1.0.0

Version 1.0.0 renders the NL Design System components on the server with Erling, instead of in the browser with React. Composer does not move a `^0.24` constraint to 1.0.0 by itself, so a site stays on 0.x until you change it.

- **PHP 8.3** or newer is required, instead of 8.1.
- **Composer:** the plugin now requires `achttienvijftien/erling`, which `composer install` brings in from Packagist.
- **Design tokens:** as before, the site's theme has to load NL Design System design tokens, for example one of the `@openwebconcept/theme-*` packages. The plugin only brings the stylesheets of the components themselves.
- **Front-end assets:** the blocks no longer have stylesheets of their own. Each component's stylesheet is enqueued, with an `erling-` handle, on the page that renders it. The zaak block has no front-end script any more. The mijn-zaken block loads a script only when it shows tabs, with its own copy of React in it.
- **Markup:** the components' HTML is now part of the page itself, so the empty `js-nlds-denhaag-tab-component` and `js-nlds-denhaag-case-card-component` elements are gone. Errors, and the message for having no zaken, use the Den Haag alert component instead of the `owc-mijn-services-error__heading` and `owc-mijn-services-error__message` elements. Headings and paragraphs use the NL Design System heading and paragraph components. Check custom CSS and scripts that target the old markup.
- **Overridden templates** (see [Customizing Template Paths](#customizing-template-paths)): compare them with the views in `src/Views`. An override can call `Component::render` for the same component with the same fixed props as the plugin's views. Other props need a part compiled by your theme, otherwise nothing is rendered and Erling logs a warning.

## Settings

All settings are available under **Settings > OWC Mijn Services** in the WordPress admin. By
default, only administrators can see or edit them.

- **Logboekinstellingen** — Enables logging of system activity and error messages, useful for
  troubleshooting. See [Logging](#logging) below for where the log files end up.
- **DOC- en DOCX-documenten uitsluiten** — Excludes `.doc` and `.docx` documents when fetching a
  zaak's documents.
- **Toegestane informatieobjecttypen** — Restricts which informatieobjecttypen may be used when
  fetching or downloading a zaak's documents. Leave the field empty to allow all types. See
  [Toegestane informatieobjecttypen](#toegestane-informatieobjecttypen) below.
- **Productiecontroles uitschakelen** — Disables the requirement to configure at least one of the
  "Filter op BSN" or "Filter op KVK" block attributes. Production checks are enabled by default.
- **Filtering op KVK uitschakelen** — Disables filtering by KVK number, for suppliers that don't
  support it. Users logged in via eHerkenning won't be able to retrieve zaken while this is off, if
  the block relies on KVK filtering.
- **Uitgebreide KVK-filtering inschakelen** — Additionally filters by RSIN or vestigingsnummer when
  filtering by KVK, if available. Not every supplier supports these extra filter parameters.

### Toegestane informatieobjecttypen

This field is a repeatable dropdown, grouped per configured ZGW supplier, listing that supplier's
informatieobjecttypen. Selected values are matched against the `informatieobjecttype` URL of a
zaak's documents.

- The list is fetched from each supplier's `informatieobjecttypen` endpoint and cached for 24
  hours, so opening the settings page doesn't have to wait on the ZGW API.
- A WP-Cron job runs daily at 04:00 to refresh the cache before anyone needs it.
- Use the **Informatieobjecttypen opnieuw ophalen** button below the field to clear the cache
  manually, forcing a fresh fetch on next use.
- See [Grant access to the "Toegestane informatieobjecttypen" setting for other roles](#grant-access-to-the-toegestane-informatieobjecttypen-setting-for-other-roles)
  to expose this one field to users without the `manage_options` capability.

## Logging

Enable logging to keep track of errors during communication with the ZGW supplier(s).

- Logs are written daily to `owc-my-services-log{-date}.json` in the parent directory of the WordPress installation (`dirname(ABSPATH)`) by default.
- A rotating file handler keeps up to 7 log files by default, deleting the oldest as needed.
- You can change the maximum number of log files using the filter described below.
- When the log directory does not exist or is not writable, file logging is disabled. If logging is enabled, a warning is passed to the `owcms::exception/intercept` action.

### Log directory

When WordPress is installed in a subdirectory (e.g. a Composer/Bedrock based setup), `dirname(ABSPATH)` resolves to the public webroot, which would make the log files publicly accessible. Make sure the log files are stored outside of the webroot by defining the log directory in your `wp-config.php` (or `config/application.php` in Bedrock):

```php
// OWC Mijn Services – Log directory (must exist and be writable, outside of the webroot)
define('OWC_MY_SERVICES_LOG_DIR', '/path/outside/webroot/logs');
```

The directory can also be changed using the filter described below.

![General settings example](./data/general-settings.png)

## Hooks

### Customizing Template Paths

You can customize the template paths by using the following filter in your theme or another plugin:

```php
add_filter('owcms::view/template-paths', function ($paths) {
    $paths[] = get_stylesheet_directory() . '/resources/views/owc-mijn-services';

    return $paths;
});
```

To prioritize your custom template path over the default ones, use this example:

```php
add_filter('owcms::view/template-paths', function ($paths) {
    $paths[] = get_stylesheet_directory() . '/resources/views/owc-mijn-services';

    return array_reverse($paths);
});
```

### Change the maximum number of log files

Use the following filter to alter the rotating file handler's max files setting:

```php
apply_filters('owcms::logger/rotating_filer_handler_max_files', OWC_MY_SERVICES_LOGGER_DEFAULT_MAX_FILES)
```

### Change the log directory

Use the following filter to alter the directory the log files are written to. The filter receives the value of the `OWC_MY_SERVICES_LOG_DIR` constant when defined, otherwise `dirname(ABSPATH)`:

```php
apply_filters('owcms::logger/log_directory', $directory)
```

Example:

```php
add_filter('owcms::logger/log_directory', function (string $directory): string {
    return dirname(ABSPATH, 2) . '/logs';
});
```

### Intercept exceptions for custom handling

Intercept exceptions caught by the plugin for additional processing or custom logging using this action:

```php
do_action('owcms::exception/intercept', $exception, $method)
```

The `$exception` parameter contains the caught exception object

### Restricting page access based on authentication requirements

Pages can be protected by enforcing specific authentication methods, such as **DigiD** and/or **eHerkenning**.
These access rules are configured through the **Security** metabox in the page editor.

By default, only the `page` post type supports access restrictions.
This can be customized using the following filter:

```php
apply_filters( 'owcms::gatekeeper/metabox_post_types', array( 'page' ) )
```

### Configure number of redirection posts as option

Defaults to fetching all posts for the configured post types.
Increase or limit this value when the query becomes too heavy by applying the filter below:

```php
apply_filters( 'owcms::gatekeeper/metabox_number_of_redirect_options', -1 )
```

### Grant access to the "Toegestane informatieobjecttypen" setting for other roles

The "Toegestane informatieobjecttypen" setting (Settings > OWC Mijn Services) restricts which
`informatieobjecttype` URLs are allowed when fetching and downloading a zaak's documents. By
default, only administrators can see or edit this setting.

Use this filter to grant access to users with a different capability instead:

```php
apply_filters( 'owcms::settings/allowed_informatieobjecttypen_capability', 'manage_options' )
```

When filtered to a capability other than `manage_options`, any user holding that capability can
open the settings page, but will see only this one field — every other setting on the page
remains restricted to administrators. Filtering the capability doesn't grant it to anyone; the
target role still needs to actually hold it, for example:

```php
add_filter('owcms::settings/allowed_informatieobjecttypen_capability', function () {
    return 'manage_informatieobjecttypen';
});

add_action('init', function () {
    $role = get_role('editor');

    if ($role && ! $role->has_cap('manage_informatieobjecttypen')) {
        $role->add_cap('manage_informatieobjecttypen');
    }
});
```
