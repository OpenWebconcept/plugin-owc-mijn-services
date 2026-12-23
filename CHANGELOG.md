# Changelog

## [Unreleased]

-   Change: render the description lists of a zaak on the server with Erling instead of in the browser
-   Change: render the case cards of the zaken overview on the server with Erling instead of in the browser, and the card group around them by hand with its stylesheet from Erling
-   Change: render the status steps of a zaak on the server with Erling instead of in the browser
-   Change: render the tabs of the zaken overview on the server with Erling, after which the `Tabs` component of `@gemeente-denhaag/tab` takes them over in the browser, with React included in the script of the plugin
-   Change: load the stylesheets of the NL Design components through Erling, which removes the stylesheets of both blocks and the front-end script of the zaak block
-   Change: render the headings of a zaak, and the one shown when a zaak is not found, with the NL Design System heading component through Erling
-   Change: show errors and the message for having no zaken with the Den Haag alert component through Erling, as an error and as information
-   Change: render the paragraphs with the NL Design System paragraph component through Erling, instead of writing them by hand
-   Change: require PHP 8.3 or newer, as PHP 8.2 reaches its end of life on 31 December 2026 (`php` constraint `^8.1` to `^8.3`, `Requires PHP` header 8.1 to 8.3)
-   Change: require `achttienvijftien/erling` ^0.2 (v0.2.0, with `nikic/php-parser` v5.10.0) from Packagist
-   Chore: add `npm run compile`, which compiles the Erling parts in `parts/` from the `Component::render` calls in `src`
-   Chore: register the plugin's `parts` directory with Erling and leave it out of the coding standards check
-   Chore: add `npm run islands`, part of `npm run build`, which builds the script of the interactive components from the entry that `npm run compile` writes
-   Chore: add `react` and `react-dom` ^18.3.1, which `npm run islands` builds into that script
-   Chore: replace `@nl-design-system-candidate/heading-css` ^1.1.1 with `@nl-design-system-candidate/heading-react` ^1.1.8, which brings heading-css 2.0.0
-   Chore: add `@gemeente-denhaag/alert` ^4.1.7
-   Chore: replace `@nl-design-system-candidate/paragraph-css` ^2.1.1 with `@nl-design-system-candidate/paragraph-react` ^2.2.3, which brings paragraph-css 3.0.0
-   Chore: add `@gemeente-denhaag/step-marker` ^3.0.0 and `@gemeente-denhaag/icons` ^3.0.2, which the status steps use but which were only installed as dependencies of other packages
-   Chore: check in `npm run build` that the front-end CSS takes colour, typography and spacing from design tokens, with stylelint and `stylelint-declaration-strict-value` ^1.13.0, allowing only the fixed values Den Haag's stylesheets already have
-   Fix: drop `aria-labelledby` and `aria-describedby` from the file component, as `@gemeente-denhaag/file` 2.7.0 does, so the accessible name of a download link includes "Download" (WCAG 2.5.3)
-   Fix: update `@gemeente-denhaag/card` to ^5.2.2, `card-group` to ^2.1.8, `descriptionlist` to ^4.1.2, `file` to ^2.7.0, `process-steps` to ^4.3.6 and `tab` to ^3.4.2, and `step-marker` and `icons` to the ^3.1.3 and ^4.3.0 these use, so the case card and the tabs show a focus outline with the tokens of the OWC themes (WCAG 2.4.7)
-   Chore: allow in the design token check the minimum font size and the line height of the number badge, which `@gemeente-denhaag/tab` 3.4.2 brings into the tab stylesheet
-   Change: give the file component the markup of `@gemeente-denhaag/file` 2.7.0, with its new PDF icon, a separate space between the file name and its details, and its status element

## [v0.24.0] - 2026-12-10

-   Added: configurable log directory to keep log files outside the webroot
-   Fixed: reject zaak identifications that could inject ZGW API query parameters
-   Fixed: enforce download link rules and document ownership on zaak document downloads
-   Fixed: serve zaak document downloads from memory without caching
-   Fixed: match a vestiging initiator on both KVK number and vestigingsNummer
-   Fixed: empty vestigingsNummer and RSIN when the identity provider does not supply them
-   Fixed: match initiator identification keys case-insensitively

## [v0.23.1] - 2026-12-04

-   Fixed: admin-only settings reset on save by non-administrators

## [v0.23.0]  - 2026-11-23

-   Added: option to only show current zaken in mijn zaken block

## [v0.22.0] - 2026-11-19

-   Added: restrict zaken per supplier to zaaktypen configured with a start date

## [v0.21.0] - 2026-11-17

-   Added: also exclude odt, ods and odp documents with doc/docx exclusion setting
-   Added: option to show zaak identification as card subtitle
-   Added: filter zaken by start date per zaaktype

## [v0.20.0] - 2026-11-03

-   Added: filter zaken on zaaktype identifications

## [v0.19.3] - 2026-10-27

-   Fix: display bugs information objects

## [v0.19.2] - 2026-10-26

-   Fix: replace initiator filter hook with per-supplier setting

## [v0.19.1] - 2026-10-22

-   Fix: make initiator filter hookable to disable it until a better fix is available

## [v0.19.0] - 2026-10-07

-   Added: usage of Zaak extension and suspension
-   Added: filter zaken on role initiator
-   Change: show status as checked when date is present
-   Fix: only mark next status step as current when current step is checked
-   Fix: verify authenticated initiator role on zaken overview

## [v0.18.2] - 2026-10-06

-   Change: temporarily replace NL Design file component with a Blade copy to fix rendering issues

## [v0.18.1] - 2026-09-24

-   Fix: missing @since version annotations in Block (replace NEXT placeholders with 0.17.0)

## [v0.18.0] - 2026-09-23

-   Change: use correct File component props
-   Change: use creation date as fallback for last update date in File component

## [v0.17.0] - 2026-09-22

-   Added: use placeholder component in owc-my-services/zaak block
-   Added: filter zaken on configured Zaaktypen
-   Added: split informatieobjecttype filtering per supplier
-   Fix: bsnKvkMissing reads disableKVKFiltering one line before its const declaration
-   Fix: re-sort merged zaken by orderBy before truncating to perPage

## [v0.16.0] - 2026-09-09

-   Change: remove deprecated plain KVK-number filter, always filter by vestigingsNummer/RSIN when available
-   Change: remove 'Uitgebreide KVK-filtering inschakelen' setting (now always active)

## [v0.15.1] - 2026-09-07

-   Feat: tabs toggle, editor panel rework, empty-tab message

## [v0.15.0] - 2026-09-01

-   Change: enabled settings by filtered capability
-   Change: return type of Zaak macro endDate

## [v0.14.0] - 2026-08-19

-   Chore: update owc/zgw-api package
-   Change: swap order in kvk filter, 'vestigingsNummer' before 'RSIN'
-   Fix: add missing endDate to single zaak view
-   Fix: Zaak result macro

## [v0.13.3] - 2026-08-17

-   Added: hide 'volgnummers' on single page of a Zaak via setting

## [v0.13.2] - 2026-08-12

-   Added: hide status steps without date via setting
-   Change: avoid rescanning statussen collection each iteration

## [v0.13.1] - 2026-08-11

-   Perf: avoid extra API call by reading statustype url from raw attribute

## [v0.13.0] - 2026-08-07

-   Change: don't display tab button when Zaken are absent
-   Change: show default when zaak title is absent
-   Change: camelCase to snake_case
-   Change: don't display status steps without a date
-   Fix: multi-client inside block 'owc-my-services/zaak'

## [v0.12.3] - 2026-07-31

-   Fix: match download identification against informatieobject url as fallback

## [v0.12.2] - 2026-07-30

-   Chore: remove version attribute from composer.json

## [v0.12.1] - 2026-07-30

-   Chore: update deps + fix CVE-2026-45293

## [v0.12.0] - 2026-07-30

-   Added: replace manual informatieobjecttype URLs with a cached, supplier-grouped select field
-   Added: supplier EnableU

## [v0.11.0] - 2026-07-23

-   Added: filter information objects on type if setting is enabled

## [v0.10.0] - 2026-07-14

-   Change: kvk authentication filter params

## [v0.9.4] - 2026-06-03

-   Fix: use empty string prefix for ascending order direction

## [v0.9.3] - 2026-05-27

-   Fix: prevent uninitialized typed property errors in Block

## [v0.9.2] - 2026-05-22

-   Added: use macro for Zaak result in view
-   Style: remove FunctionDeclarationArgumentSpacing exclusion from PHPCS config + var casing

## [v0.9.1] - 2026-05-13

-   Fix: handle failure of Zaak resultaat retrieval inside new macro

## [v0.9.0] - 2026-05-08

-   Fix: block all zaken requests when no valid auth filter can be applied

## [v0.8.0] - 2026-04-23

-   Fix: decode encoded Zaak identification before requesting supplier
-   Added: force BSN or KVK filter when retrieving Zaken by config

## [v0.7.4] - 2026-04-20

-   Change: rewrite rules regex, support '.' used in Zaak and download IDs

## [v0.7.3] - 2026-04-20

-   Chore: add GitHub workflows

## [v0.7.2] - 2026-04-20

-   Change: rewrite rules regex, support numeric strings
-   Fix: statusUpdate check in owc-single-zaak-status blade partial

## [v0.7.1] - 2026-04-15

-   Fix: validation of zaakinformatie_objecten inside Block.php
-   Change: make orderby filter optional while fetching Zaken

## [v0.7.0] - 2026-04-14

-   Added: log exceptions using the LoggerService
-   Chore: update wordpress/scripts npm package
-   Added: multiple client selection

## [v0.6.2] - 2026-03-24

-   Fix: validation of ZGW suppliers
-   Chore: update dependencies

## [v0.6.1] - 2026-03-23

-   Fix: add missing block attributes mijn-zaken block

## [v0.6.0] - 2026-02-28

-   Chore: use tagged version of zgw-api package + update deps
-   Chore: add supplier Mozart

## [v0.5.4] - 2026-02-18

-   Change: overview zaken block with current and completed zaken

## [v0.5.3] - 2026-02-13

-   Added: exclude doc and docx files in single zaak block via setting

## [v0.5.2] - 2026-02-11

-   Change: current zaak process step should be checked, next is current step
-   Chore: update deps

## [v0.5.1] - 2026-02-09

-   Change: use native array_map instead of Illuminate collection map
-   Change: show general message when retrieving 'zaken' failed

## [v0.5.0] - 2026-02-04

-   Added: implement kvk usage
-   Chore: chore: add OpenWave
-   Fix: custom error message when no 'zaken' found for current logged in user

## [v0.4.4] - 2026-01-08

-   Fix: handle unhandled exception thrown after failing retrieving 'zaken'
-   Change: gatekeeper session type metabox option name

## [v0.4.3] - 2026-01-06

-   Fix: on change event when one client is configured as option in block settings

## [v0.4.2] - 2026-01-06

-   Added: use dynamic client options in block attributes and add order attributes

## [v0.4.1] - 2025-12-12

-   Change: use DigiD auth class instead of container defintion

## [v0.4.0] - 2025-11-24

-   Added: gatekeeper page protection by enforcing specific authentication methods

## [v0.3.0] - 2025-11-05

-   Added: implement frontend components using NLDS Den Haag design system

## [v0.2.0] - 2025-11-05

-   Added: flush rewrite rules after custom rules are registered
-   Fix: switch to MODE_AUTO to ensure Blade views are compiled on first load

## [v0.1.0] - 2025-10-22

-   Added: First commit
