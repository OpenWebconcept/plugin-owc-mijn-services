<?php

declare(strict_types=1);

/**
 * Options page registrar for settings.
 *
 * @package OWC_Mijn_Services
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\My_Services\Settings;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use CMB2_Field;
use OWC\My_Services\CMB2\SelectOptgroupType;
use OWC\My_Services\ContainerResolver;
use OWC\My_Services\Controllers\InformatieobjecttypenCacheController;
use OWC\My_Services\Controllers\ZaaktypenCacheController;
use OWC\My_Services\Services\LoggerService;
use OWC\My_Services\Settings\Adapters\ZaaktypeAdapter;
use OWC\My_Services\Traits\Supplier;

/**
 * Options page registrar for settings.
 *
 * @since 0.1.0
 */
class OptionsPageRegistrar
{
	use Supplier;

	/**
	 * @since 0.21.0
	 */
	public const ZAAKTYPE_START_DATES_FIELD_ID = 'owc-mijn-services-zaaktype-start-dates';

	/**
	 * Transient prefix (suffixed with the user ID) holding what the last save of the
	 * 'Startdatum per zaaktype' rows has to report, to show it as notices after the redirect.
	 *
	 * @since 0.21.0
	 */
	private const START_DATES_NOTICE_TRANSIENT = 'owcms-zaaktype-start-dates-notice-';

	/**
	 * Zaaktypen per filtering supplier, cached for the 'Startdatum per zaaktype' rows.
	 *
	 * @since 0.21.0
	 * @var array<string, array<string, string>>|null
	 */
	private ?array $zaaktype_catalog = null;

	/**
	 * Add settings fields.
	 */
	public function addSettingsFields(): void
	{
		if ( ! function_exists( 'new_cmb2_box' )) {
			LoggerService::log( 'error', 'CMB2 is not installed or activated. Settings fields cannot be added.' );

			return;
		}

		$allowed_settings_capability = self::get_allowed_settings_capability();

		$options = new_cmb2_box(
			array(
				'id'           => 'owc-mijn-services-settings',
				'title'        => __( 'OWC Mijn Services', 'owc-mijn-services' ),
				'object_types' => array( 'options-page' ),

				'option_key'   => 'owc_mijn_services_settings',
				'parent_slug'  => 'options-general.php',
				'capability'   => $allowed_settings_capability,
			)
		);

		// CMB2 saves every registered field, whether or not show_on_cb rendered it. Admin-only
		// fields are therefore also excluded from saving ('save_field'), otherwise a save by a
		// non-administrator would reset them because their values aren't submitted.
		$is_admin = current_user_can( 'manage_options' );

		$admin_only_show_on_cb = function () use ( $is_admin ) {
			return $is_admin;
		};

		$allowed_settings_show_on_cb = function () use ( $allowed_settings_capability ) {
			return current_user_can( 'manage_options' ) || current_user_can( $allowed_settings_capability );
		};

		$options->add_field(
			array(
				'name'            => __( 'Logboekinstellingen', 'owc-mijn-services' ),
				'desc'            => __( 'Schakel deze optie in om het loggen van systeemactiviteiten en foutmeldingen te activeren. Dit kan nuttig zijn voor het opsporen en oplossen van problemen binnen de plug-in.', 'owc-mijn-services' ),
				'id'              => 'owc-mijn-services-enable-logging',
				'type'            => 'checkbox',
				'sanitization_cb' => function ( $value ) {
					return $this->handle_unchecked_checkbox( $value );
				},
				'show_on_cb'      => $admin_only_show_on_cb,
				'save_field'      => $is_admin,
			)
		);

		$options->add_field(
			array(
				'name'            => __( 'DOC-, DOCX-, ODT-, ODS- en ODP-documenten uitsluiten', 'owc-mijn-services' ),
				'desc'            => __( 'Schakel deze optie in om DOC-, DOCX-, ODT-, ODS- en ODP-documenten niet op te halen bij het tonen van een zaak.', 'owc-mijn-services' ),
				'id'              => 'owc-mijn-services-exclude-doc-docx',
				'type'            => 'checkbox',
				'sanitization_cb' => function ( $value ) {
					return $this->handle_unchecked_checkbox( $value );
				},
				'show_on_cb'      => $admin_only_show_on_cb,
				'save_field'      => $is_admin,
			)
		);

		$options->add_field(
			array(
				'name'         => __( 'Toegestane informatieobjecttypen', 'owc-mijn-services' ),
				'desc'         => __( 'Selecteer de informatieobjecttypen die mogen worden gebruikt voor het ophalen van informatieobjecten bij een zaak. Laat dit veld leeg om alle informatieobjecten te tonen.', 'owc-mijn-services' ),
				'id'           => 'owc-mijn-services-allowed-informatieobjecttypen',
				'type'         => 'select',
				'render_class' => SelectOptgroupType::class,
				'options_cb'   => function () {
					return $this->get_informatieobjecttype_options();
				},
				'after'        => function () {
					( new InformatieobjecttypenCacheController() )->render_clear_cache_button();
				},
				'attributes'   => array(
					'class'            => 'cmb2_select owcms-informatieobjecttypen-select',
					'style'            => 'width: 100%;',
					'data-placeholder' => __( 'Zoek en selecteer informatieobjecttypen…', 'owc-mijn-services' ),
				),
				'show_on_cb'   => $allowed_settings_show_on_cb,
			)
		);

		$options->add_field(
			array(
				'name'              => __( 'Zaaktypefiltering ondersteunde leveranciers', 'owc-mijn-services' ),
				'desc'              => __( 'Selecteer de leveranciers waarvan de Zaken API filteren op zaaktype ondersteunt. Alleen voor geselecteerde leveranciers wordt gefilterd op de zaaktypen die in het \'Mijn zaken\'-blok zijn geselecteerd; voor niet geselecteerde leveranciers worden altijd alle zaken opgehaald.', 'owc-mijn-services' ),
				'id'                => 'owc-mijn-services-zaaktype-filtering-suppliers',
				'type'              => 'multicheck',
				'select_all_button' => false,
				'options_cb'        => function () {
					return $this->get_supplier_options();
				},
				'sanitization_cb'   => function ( $value ) {
					return is_array( $value ) ? array_values( array_filter( $value, 'is_string' ) ) : array();
				},
				'show_on_cb'        => $allowed_settings_show_on_cb,
			)
		);

		$options->add_field(
			array(
				'name'       => '', // Left blank to avoid duplicating the label_cb heading below.
				'desc'       => __( 'De zaaktypen die gebruikt worden voor de zaaktypefilter in het \'Mijn zaken\'-blok worden dagelijks automatisch ververst. Gebruik onderstaande knop om ze direct opnieuw op te halen.', 'owc-mijn-services' ),
				'id'         => 'owc-mijn-services-zaaktypen-cache',
				'type'       => 'title',
				'label_cb'   => function () {
					// 'title' fields have no label_cb by default, so restore it to match other rows.
					return sprintf( '<label>%s</label>', esc_html__( 'Zaaktypen', 'owc-mijn-services' ) );
				},
				'after'      => function () {
					( new ZaaktypenCacheController() )->render_refetch_button();
				},
				'show_on_cb' => $allowed_settings_show_on_cb,
			)
		);

		$start_dates_group = $options->add_field(
			array(
				'name'            => __( 'Startdatum per zaaktype', 'owc-mijn-services' ),
				'desc'            => __( 'Voeg een zaaktype toe en kies vanaf welke startdatum zaken van dat zaaktype getoond worden. Zodra voor een leverancier met zaaktypefiltering minimaal één zaaktype is ingesteld, worden van die leverancier op de hele website alleen nog zaken van de hier ingestelde zaaktypen getoond, vanaf de ingestelde startdatum. Dat geldt voor alle \'Mijn zaken\'-blokken (ook zonder zaaktypeselectie), voor de detailpagina van een zaak en voor downloads; in \'Mijn zaken\'-blokken kunnen dan alleen deze zaaktypen worden geselecteerd. Van leveranciers waarvoor hier niets is ingesteld, en van leveranciers zonder zaaktypefiltering, worden alle zaken getoond. Alleen zaaktypen van leveranciers met zaaktypefiltering zijn beschikbaar. Elk zaaktype kan maar één keer worden toegevoegd.', 'owc-mijn-services' ),
				'id'              => self::ZAAKTYPE_START_DATES_FIELD_ID,
				'type'            => 'group',
				'repeatable'      => true,
				'sanitization_cb' => function ( $rows ) {
					return $this->sanitize_zaaktype_start_dates( $rows );
				},
				'options'         => array(
					'group_title'   => __( 'Zaaktype {#}', 'owc-mijn-services' ),
					'add_button'    => __( 'Zaaktype toevoegen', 'owc-mijn-services' ),
					'remove_button' => __( 'Verwijderen', 'owc-mijn-services' ),
					'sortable'      => false,
				),
				'show_on_cb'      => $allowed_settings_show_on_cb,
			)
		);

		$options->add_group_field(
			$start_dates_group,
			array(
				'name'          => __( 'Zaaktype', 'owc-mijn-services' ),
				'id'            => ZaaktypeStartDates::KEY_ZAAKTYPE,
				'type'          => 'select',
				'render_class'  => SelectOptgroupType::class,
				'select_single' => true,
				'options_cb'    => function ( $field ) {
					return $this->get_zaaktype_start_date_options( $field );
				},
				'attributes'    => array(
					'class'            => 'cmb2_select owcms-zaaktype-select',
					'style'            => 'width: 100%;',
					'data-placeholder' => __( 'Zoek en selecteer een zaaktype…', 'owc-mijn-services' ),
				),
				'after_field'   => function () {
					$this->render_empty_zaaktype_catalog_hint();
				},
			)
		);

		$options->add_group_field(
			$start_dates_group,
			array(
				'name'        => __( 'Tonen vanaf', 'owc-mijn-services' ),
				'desc'        => __( 'Zaken met een startdatum vóór deze datum worden niet getoond.', 'owc-mijn-services' ),
				'id'          => ZaaktypeStartDates::KEY_START_DATE,
				'type'        => 'text_date',
				'date_format' => ZaaktypeStartDates::DATE_FORMAT,
				'attributes'  => array(
					'autocomplete' => 'off',
				),
			)
		);

		// Resolved from the selected zaaktype on save (see sanitize_zaaktype_start_dates()), so
		// the start date keeps applying to new versions of the zaaktype, even when the saved
		// version disappears from the ZTC. Registered as fields because CMB2 only saves the
		// registered sub fields of a group.
		foreach (array( ZaaktypeStartDates::KEY_IDENTIFICATIE, ZaaktypeStartDates::KEY_SUPPLIER ) as $resolved_field_id) {
			$options->add_group_field(
				$start_dates_group,
				array(
					'id'   => $resolved_field_id,
					'type' => 'hidden',
				)
			);
		}

		$options->add_field(
			array(
				'name'              => __( 'Einddatumfiltering ondersteunde leveranciers', 'owc-mijn-services' ),
				'desc'              => __( 'Selecteer de leveranciers waarvan de Zaken API (vanaf versie 1.4) filteren op \'einddatum__isnull\' ondersteunt. Voor geselecteerde leveranciers worden bij \'Alleen lopende zaken tonen\' in het \'Mijn zaken\'-blok direct alleen lopende zaken opgehaald; voor niet geselecteerde leveranciers worden de afgeronde zaken na het ophalen weggefilterd.', 'owc-mijn-services' ),
				'id'                => 'owc-mijn-services-einddatum-filtering-suppliers',
				'type'              => 'multicheck',
				'select_all_button' => false,
				'options_cb'        => function () {
					return $this->get_supplier_options();
				},
				'sanitization_cb'   => function ( $value ) {
					return is_array( $value ) ? array_values( array_filter( $value, 'is_string' ) ) : array();
				},
				'show_on_cb'        => $allowed_settings_show_on_cb,
			)
		);

		$options->add_field(
			array(
				'name'              => __( 'Initiatorrolfiltering uitschakelen', 'owc-mijn-services' ),
				'desc'              => __( 'Standaard worden alleen zaken getoond waarbij de ingelogde gebruiker de rol \'initiator\' heeft. Selecteer de leveranciers die dit niet ondersteunen, bijvoorbeeld omdat \'omschrijvingGeneriek\' van de rol niet wordt gevuld; voor geselecteerde leveranciers wordt niet op de initiatorrol gefilterd.', 'owc-mijn-services' ),
				'id'                => 'owc-mijn-services-initiator-filtering-excluded-suppliers',
				'type'              => 'multicheck',
				'select_all_button' => false,
				'options_cb'        => function () {
					return $this->get_supplier_options();
				},
				'sanitization_cb'   => function ( $value ) {
					return is_array( $value ) ? array_values( array_filter( $value, 'is_string' ) ) : array();
				},
				'show_on_cb'        => $admin_only_show_on_cb,
				'save_field'        => $is_admin,
			)
		);

		$options->add_field(
			array(
				'name'            => __( 'Productiecontroles uitschakelen', 'owc-mijn-services' ),
				'desc'            => __( 'Schakel deze optie in om de verplichting van het gebruik van de blokattributen \'Filter op BSN\' of \'Filter op KVK\' uit te zetten. Standaard zijn productiecontroles ingeschakeld en is minimaal één van beide filterattributen vereist.', 'owc-mijn-services' ),
				'id'              => 'owc-mijn-services-disable-production-checks',
				'type'            => 'checkbox',
				'sanitization_cb' => function ( $value ) {
					return $this->handle_unchecked_checkbox( $value );
				},
				'show_on_cb'      => $admin_only_show_on_cb,
				'save_field'      => $is_admin,
			)
		);

		$options->add_field(
			array(
				'name'            => __( 'Filtering op KVK uitschakelen', 'owc-mijn-services' ),
				'desc'            => __( 'Schakel deze optie in als de leverancier het filteren op KVK (eHerkenning) niet ondersteunt. Gebruikers die via eHerkenning zijn ingelogd kunnen dan geen zaken ophalen.', 'owc-mijn-services' ),
				'id'              => 'owc-mijn-services-disable-kvk-filtering',
				'type'            => 'checkbox',
				'sanitization_cb' => function ( $value ) {
					return $this->handle_unchecked_checkbox( $value );
				},
				'show_on_cb'      => $admin_only_show_on_cb,
				'save_field'      => $is_admin,
			)
		);

		$options->add_field(
			array(
				'name'            => __( 'Statusstappen zonder datum verbergen', 'owc-mijn-services' ),
				'desc'            => __( 'Schakel deze optie in om statusstappen zonder gezette datum te verbergen in het statusoverzicht van een zaak. Dit verbergt ook nog niet bereikte (toekomstige) stappen. Standaard worden alle statusstappen getoond.', 'owc-mijn-services' ),
				'id'              => 'owc-mijn-services-hide-status-steps-without-date',
				'type'            => 'checkbox',
				'sanitization_cb' => function ( $value ) {
					return $this->handle_unchecked_checkbox( $value );
				},
				'show_on_cb'      => $allowed_settings_show_on_cb,
			)
		);

		$options->add_field(
			array(
				'name'            => __( 'Volgnummers verbergen', 'owc-mijn-services' ),
				'desc'            => __( 'Schakel deze optie in om de volgnummers van statusstappen te verbergen in het statusoverzicht van een zaak. Standaard worden volgnummers getoond.', 'owc-mijn-services' ),
				'id'              => 'owc-mijn-services-hide-volgnummers',
				'type'            => 'checkbox',
				'sanitization_cb' => function ( $value ) {
					return $this->handle_unchecked_checkbox( $value );
				},
				'show_on_cb'      => $allowed_settings_show_on_cb,
			)
		);
	}

	/**
	 * Builds the list of informatieobjecttypen of all configured suppliers, grouped per supplier,
	 * to use as options for the SelectOptgroupType field.
	 *
	 * @return array<string, array<string, string>>
	 * @since 0.12.0
	 */
	private function get_informatieobjecttype_options(): array
	{
		return ( new InformatieobjecttypeCatalog() )->per_supplier();
	}

	/**
	 * Sanitizes the 'Startdatum per zaaktype' rows on save:
	 *
	 * 1. Resolves the identificatie and supplier of each row's zaaktype and stores them with
	 *    the row, overwriting whatever was submitted. The identificatie is shared by all versions
	 *    of a zaaktype, so the start date keeps applying after the zaaktype is re-versioned, even
	 *    when the saved version disappears from the ZTC or the zaaktypen cache is empty.
	 * 2. Removes rows without a zaaktype and date, e.g. removed rows.
	 * 3. Keeps a single row per zaaktype.
	 *
	 * Remembers removed duplicates, so a notice can explain them after the settings page redirect.
	 * Rows whose zaaktype can't be resolved are kept without identificatie and supplier; they're
	 * reported on the settings page as long as they exist, and resolved later by the daily
	 * zaaktypen cron (see ZaaktypeStartDateIdentities).
	 *
	 * @since 0.21.0
	 */
	private function sanitize_zaaktype_start_dates( mixed $rows ): mixed
	{
		if ( ! is_array( $rows )) {
			return $rows;
		}

		$catalog  = new ZaaktypeCatalog();
		$previous = $this->get_saved_zaaktype_identities();
		$keys     = array();

		foreach ($rows as $index => $row) {
			$url = is_array( $row ) ? trim( (string) ( $row[ ZaaktypeStartDates::KEY_ZAAKTYPE ] ?? '' ) ) : '';

			if ('' === $url) {
				// CMB2 doesn't clear the hidden fields of a removed row, and only drops empty rows
				// when they're the last one. So drop rows without any value entered here, and clear
				// the derived fields of the others, as without a zaaktype they don't apply.
				if ( ! is_array( $row ) || '' === trim( (string) ( $row[ ZaaktypeStartDates::KEY_START_DATE ] ?? '' ) )) {
					unset( $rows[ $index ] );

					continue;
				}

				$rows[ $index ][ ZaaktypeStartDates::KEY_IDENTIFICATIE ] = '';
				$rows[ $index ][ ZaaktypeStartDates::KEY_SUPPLIER ]      = '';

				continue;
			}

			// A zaaktype URL always belongs to the same identificatie, so when it can't be resolved
			// right now (e.g. the ZTC is unreachable), what was resolved on an earlier save still holds.
			$identity = $catalog->identify( $url ) ?? $previous[ $url ] ?? null;

			$rows[ $index ][ ZaaktypeStartDates::KEY_IDENTIFICATIE ] = $identity['identificatie'] ?? '';
			$rows[ $index ][ ZaaktypeStartDates::KEY_SUPPLIER ]      = $identity['supplier'] ?? '';

			if (null === $identity) {
				continue;
			}

			$keys[ $url ] = $identity['supplier'] . '|' . $identity['identificatie'];
		}

		$result = ZaaktypeStartDates::deduplicate_rows( array_values( $rows ), $keys );

		if (0 < $result['removed']) {
			set_transient(
				self::START_DATES_NOTICE_TRANSIENT . get_current_user_id(),
				array( 'removed' => $result['removed'] ),
				MINUTE_IN_SECONDS
			);
		}

		return $result['rows'];
	}

	/**
	 * Returns the identificatie and supplier saved with each zaaktype URL on the previous save.
	 *
	 * @since 0.21.0
	 *
	 * @return array<string, array{supplier: string, identificatie: string}>
	 */
	private function get_saved_zaaktype_identities(): array
	{
		$rows       = Settings::make( 'owc_mijn_services_settings' )->get( self::ZAAKTYPE_START_DATES_FIELD_ID );
		$identities = array();

		foreach (is_array( $rows ) ? $rows : array() as $row) {
			$url           = is_array( $row ) ? trim( (string) ( $row[ ZaaktypeStartDates::KEY_ZAAKTYPE ] ?? '' ) ) : '';
			$identificatie = is_array( $row ) ? trim( (string) ( $row[ ZaaktypeStartDates::KEY_IDENTIFICATIE ] ?? '' ) ) : '';

			if ('' !== $url && '' !== $identificatie) {
				$identities[ $url ] = array(
					'supplier'      => trim( (string) ( $row[ ZaaktypeStartDates::KEY_SUPPLIER ] ?? '' ) ),
					'identificatie' => $identificatie,
				);
			}
		}

		return $identities;
	}

	/**
	 * Shows notices on the settings page about the 'Startdatum per zaaktype' rows: after a save
	 * that removed duplicates, and as long as there are rows whose zaaktype couldn't be resolved.
	 *
	 * @since 0.21.0
	 */
	public function render_zaaktype_start_dates_notices(): void
	{
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if (null === $screen || 'settings_page_owc_mijn_services_settings' !== $screen->id) {
			return;
		}

		$this->render_removed_duplicates_notice();
		$this->render_unresolved_zaaktypen_notice();
	}

	/**
	 * @since 0.22.0
	 */
	private function render_removed_duplicates_notice(): void
	{
		$transient = self::START_DATES_NOTICE_TRANSIENT . get_current_user_id();
		$notice    = get_transient( $transient );

		if ( ! is_array( $notice )) {
			return;
		}

		delete_transient( $transient );

		$removed = (int) ( $notice['removed'] ?? 0 );

		if (0 === $removed) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %d: number of removed rows. */
					_n(
						'Bij \'Startdatum per zaaktype\' stond een zaaktype dubbel. Er is %d rij verwijderd; per zaaktype is de vroegste datum bewaard.',
						'Bij \'Startdatum per zaaktype\' stonden zaaktypen dubbel. Er zijn %d rijen verwijderd; per zaaktype is de vroegste datum bewaard.',
						$removed,
						'owc-mijn-services'
					),
					$removed
				)
			)
		);
	}

	/**
	 * @since 0.22.0
	 */
	private function render_unresolved_zaaktypen_notice(): void
	{
		$unresolved = ZaaktypeStartDates::resolve()->unresolved_urls();

		if (array() === $unresolved) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p><ul style="list-style: disc; padding-left: 1.5em;">',
			esc_html__( 'Van de volgende zaaktypen bij \'Startdatum per zaaktype\' kon de identificatie niet worden opgehaald. Zolang dat zo is, worden van leveranciers met zaaktypefiltering mogelijk minder zaken getoond. Er wordt dagelijks automatisch opnieuw geprobeerd; controleer anders de verbinding met de leverancier en haal de zaaktypen opnieuw op of sla de instellingen opnieuw op.', 'owc-mijn-services' )
		);

		foreach ($unresolved as $url) {
			printf( '<li><code>%s</code></li>', esc_html( $url ) );
		}

		echo '</ul></div>';
	}

	/**
	 * Builds the zaaktype options for a 'Startdatum per zaaktype' row, grouped per supplier.
	 *
	 * When the row's saved zaaktype is no longer offered, because it has since been superseded
	 * by a newer version, it is added under its supplier so the row keeps showing (and saving)
	 * its selection; the start date still applies to the latest version.
	 *
	 * @since 0.21.0
	 *
	 * @return array<string, array<string, string>|string>
	 */
	private function get_zaaktype_start_date_options( CMB2_Field $field ): array
	{
		$options = $this->get_zaaktype_catalog();
		$saved   = $field->value();

		if ( ! is_string( $saved ) || '' === $saved) {
			return $options;
		}

		foreach ($options as $supplier_name => $types) {
			if (isset( $types[ $saved ] )) {
				return $options;
			}

			$latest_url = ZaaktypeAdapter::url_migrations( $supplier_name )[ $saved ] ?? '';

			if ('' !== $latest_url && isset( $types[ $latest_url ] )) {
				/* translators: %s: zaaktype label. */
				$options[ $supplier_name ][ $saved ] = sprintf( __( '%s (oudere versie)', 'owc-mijn-services' ), $types[ $latest_url ] );

				return $options;
			}
		}

		// Unknown zaaktype, e.g. of a supplier for which zaaktype filtering has been disabled.
		$options[ $saved ] = $saved;

		return $options;
	}

	/**
	 * Returns the zaaktypen per filtering supplier offered in the 'Startdatum per zaaktype' rows.
	 *
	 * @since 0.24.1
	 *
	 * @return array<string, array<string, string>>
	 */
	private function get_zaaktype_catalog(): array
	{
		// Built once per request, as this runs for every row of the repeatable group.
		return $this->zaaktype_catalog ??= ( new ZaaktypeCatalog() )->per_filtering_supplier();
	}

	/**
	 * Explains below the zaaktype select of a 'Startdatum per zaaktype' row why it offers no
	 * zaaktypen: either no supplier is selected under 'Zaaktypefiltering ondersteunde
	 * leveranciers', or none of the selected suppliers has cached zaaktypen yet.
	 *
	 * @since 0.24.1
	 */
	private function render_empty_zaaktype_catalog_hint(): void
	{
		if (array() !== $this->get_zaaktype_catalog()) {
			return;
		}

		$message = array() === (array) ContainerResolver::make()->get( 'display.zaaktype-filtering-suppliers' )
			? __( 'Er zijn geen zaaktypen beschikbaar. Selecteer eerst bij \'Zaaktypefiltering ondersteunde leveranciers\' minimaal één leverancier en sla de instellingen op.', 'owc-mijn-services' )
			: __( 'Er zijn geen zaaktypen beschikbaar voor de leveranciers met zaaktypefiltering. Gebruik de knop \'Zaaktypen opnieuw ophalen\' om ze op te halen.', 'owc-mijn-services' );

		printf( '<p class="cmb2-metabox-description">%s</p>', esc_html( $message ) );
	}

	/**
	 * Builds the list of configured suppliers as a name => name map, to use as options for the
	 * supplier multicheck fields, such as 'Zaaktypefiltering ondersteunde leveranciers'.
	 *
	 * @return array<string, string>
	 * @since 0.17.0
	 */
	private function get_supplier_options(): array
	{
		$options = array();

		foreach ($this->get_configured_suppliers() as $supplier) {
			$options[ $supplier['name'] ] = $supplier['name'];
		}

		return $options;
	}

	private function handle_unchecked_checkbox( mixed $value ): ?string
	{
		if ( ! is_string( $value ) || 'on' !== $value) {
			return '0';
		}

		return $value;
	}

	/**
	 * Resolves the capability required to manage the non-administrator-only settings.
	 *
	 * @since 0.15.0
	 */
	public static function get_allowed_settings_capability(): string
	{
		/**
		 * Filters the capability required to manage the non-administrator-only settings.
		 *
		 * Defaults to 'manage_options', in which case only administrators can see or edit these
		 * settings. Filtering this to a different capability additionally exposes the settings
		 * page (and only these fields on it) to any user with that capability.
		 *
		 * @since 0.15.0
		 */
		$capability = apply_filters( 'owcms::settings/allowed_settings_capability', 'manage_options' );

		if ( has_filter( 'owcms::settings/allowed_informatieobjecttypen_capability' ) ) {
			/**
			 * Deprecated: use the `owcms::settings/allowed_settings_capability` filter instead,
			 * which now also governs the 'Statusstappen zonder datum verbergen' and
			 * 'Volgnummers verbergen' settings.
			 *
			 * @deprecated 0.15.0 Use `owcms::settings/allowed_settings_capability` instead.
			 */
			$capability = apply_filters_deprecated(
				'owcms::settings/allowed_informatieobjecttypen_capability',
				array( $capability ),
				'0.15.0',
				'owcms::settings/allowed_settings_capability'
			);
		}

		return $capability;
	}
}
