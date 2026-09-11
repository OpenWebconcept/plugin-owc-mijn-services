<?php

declare(strict_types=1);

use DI\Container;
use OWC\My_Services\Settings\InformatieobjecttypeCatalog;
use OWC\My_Services\Settings\OptionsPageRegistrar;
use OWC\My_Services\Settings\Settings;
use OWC\My_Services\Settings\ZaaktypeStartDates;

return array(
	/**
	 * Specific client settings.
	 */
	'mz.enabled'                             => function ( Container $container ) {
		return (bool) $container->make( 'zgw.get-configured-client', array( 'mozart' ) );
	},
	'mz.api-client-settings'                 => function ( Container $container ) {
		return $container->make( 'zgw.get-configured-client', array( 'mozart' ) );
	},
	'ow.enabled'                             => function ( Container $container ) {
		return (bool) $container->make( 'zgw.get-configured-client', array( 'openwave' ) );
	},
	'ow.api-client-settings'                 => function ( Container $container ) {
		return $container->make( 'zgw.get-configured-client', array( 'openwave' ) );
	},
	'oz.enabled'                             => function ( Container $container ) {
		return (bool) $container->make( 'zgw.get-configured-client', array( 'openzaak' ) );
	},
	'oz.api-client-settings'                 => function ( Container $container ) {
		return $container->make( 'zgw.get-configured-client', array( 'openzaak' ) );
	},
	'xxllnc.enabled'                         => function ( Container $container ) {
		return (bool) $container->make( 'zgw.get-configured-client', array( 'xxllnc' ) );
	},
	'xxllnc.api-client-settings'             => function ( Container $container ) {
		return $container->make( 'zgw.get-configured-client', array( 'xxllnc' ) );
	},
	'dj.enabled'                             => function ( Container $container ) {
		return (bool) $container->make( 'zgw.get-configured-client', array( 'decosjoin' ) );
	},
	'dj.api-client-settings'                 => function ( Container $container ) {
		return $container->make( 'zgw.get-configured-client', array( 'decosjoin' ) );
	},
	'rx.enabled'                             => function ( Container $container ) {
		return (bool) $container->make( 'zgw.get-configured-client', array( 'rxmission' ) );
	},
	'rx.api-client-settings'                 => function ( Container $container ) {
		return $container->make( 'zgw.get-configured-client', array( 'rxmission' ) );
	},
	'procura.enabled'                        => function ( Container $container ) {
		return (bool) $container->make( 'zgw.get-configured-client', array( 'procura' ) );
	},
	'procura.api-client-settings'            => function ( Container $container ) {
		return $container->make( 'zgw.get-configured-client', array( 'procura' ) );
	},
	'enable-u.enabled'                       => function ( Container $container ) {
		return (bool) $container->make( 'zgw.get-configured-client', array( 'enable-u' ) );
	},
	'enable-u.api-client-settings'           => function ( Container $container ) {
		return $container->make( 'zgw.get-configured-client', array( 'enable-u' ) );
	},

	/**
	 * Generic client settings.
	 */
	'zgw.get-configured-client'              => function ( Container $container, string $type, string $name ) {
		$clients = $container->make( 'zgw.api.settings', array( 'zgw-api-configured-clients' ) ) ?: array();
		$clients = array_filter(
			$clients,
			function ( $client ) use ( $name ) {
				return $name === $client['client_type'];
			}
		);
		$client  = reset( $clients );

		return is_array( $client ) && 0 < count( $client ) ? $client : array();
	},
	'zgw.api-configured-clients'             => function ( Container $container ) {
		return $container->make( 'zgw.api.settings', array( 'zgw-api-configured-clients' ) );
	},
	'zgw.api.settings'                       => function ( Container $container, string $type, string $name ) {
		return Settings::make( 'zgw_api_settings' )->get( $name );
	},
	'zgw.settings'                           => function ( Container $container, string $type, string $name ) {
		return Settings::make( 'owc_mijn_services_settings' )->get( $name );
	},

	/**
	 * Display settings.
	 */
	'display.exclude-doc-docx'               => function ( Container $container ) {
		return (bool) $container->make( 'zgw.settings', array( 'owc-mijn-services-exclude-doc-docx' ) );
	},
	/**
	 * Allowed informatieobjecttypen, grouped per supplier, so filtering only applies to the
	 * supplier(s) for which informatieobjecttypen were actually selected.
	 *
	 * @return array<string, string[]>
	 */
	'display.allowed-informatieobjecttypen'  => function ( Container $container ) {
		$value = $container->make( 'zgw.settings', array( 'owc-mijn-services-allowed-informatieobjecttypen' ) );
		$urls  = is_array( $value ) ? array_values( array_filter( $value ) ) : array();

		if (array() === $urls) {
			return array();
		}

		return ( new InformatieobjecttypeCatalog() )->group_by_supplier( $urls );
	},
	/**
	 * Suppliers for which filtering zaken on zaaktype is supported. Zaaktype filtering is
	 * disabled by default, so a supplier only has it applied once explicitly selected here.
	 *
	 * @return string[]
	 */
	'display.zaaktype-filtering-suppliers'   => function ( Container $container ) {
		$value = $container->make( 'zgw.settings', array( 'owc-mijn-services-zaaktype-filtering-suppliers' ) );

		return is_array( $value ) ? array_values( array_filter( $value, 'is_string' ) ) : array();
	},
	/**
	 * Start date per zaaktype from which zaken are shown. For a supplier with zaaktype filtering
	 * that has any configured, only zaken of its configured zaaktypen are shown.
	 *
	 * @since 0.22.0
	 */
	'display.zaaktype-start-dates'           => function ( Container $container ) {
		return ZaaktypeStartDates::from_setting(
			$container->make( 'zgw.settings', array( OptionsPageRegistrar::ZAAKTYPE_START_DATES_FIELD_ID ) ),
			(array) $container->get( 'display.zaaktype-filtering-suppliers' )
		);
	},
	/**
	 * Suppliers whose Zaken API supports the 'einddatum__isnull' query filter (Zaken API 1.4+).
	 * Disabled by default, since suppliers on older versions may reject unknown query parameters.
	 *
	 * @return string[]
	 */
	'display.einddatum-filtering-suppliers'  => function ( Container $container ) {
		$value = $container->make( 'zgw.settings', array( 'owc-mijn-services-einddatum-filtering-suppliers' ) );

		return is_array( $value ) ? array_values( array_filter( $value, 'is_string' ) ) : array();
	},
	/**
	 * Suppliers excluded from restricting zaken to those where the authenticated user holds the
	 * 'initiator' role. Initiator filtering is enabled by default, so a supplier only skips it once
	 * explicitly selected here, e.g. one that doesn't fill 'omschrijvingGeneriek'.
	 *
	 * @return string[]
	 */
	'display.initiator-filtering-excluded'   => function ( Container $container ) {
		$value = $container->make( 'zgw.settings', array( 'owc-mijn-services-initiator-filtering-excluded-suppliers' ) );

		return is_array( $value ) ? array_values( array_filter( $value, 'is_string' ) ) : array();
	},
	'display.disable-production-checks'      => function ( Container $container ) {
		return (bool) $container->make( 'zgw.settings', array( 'owc-mijn-services-disable-production-checks' ) );
	},
	'display.disable-kvk-filtering'          => function ( Container $container ) {
		return (bool) $container->make( 'zgw.settings', array( 'owc-mijn-services-disable-kvk-filtering' ) );
	},
	'display.hide-volgnummers'               => function ( Container $container ) {
		return (bool) $container->make( 'zgw.settings', array( 'owc-mijn-services-hide-volgnummers' ) );
	},
	'display.hide-status-steps-without-date' => function ( Container $container ) {
		return (bool) $container->make( 'zgw.settings', array( 'owc-mijn-services-hide-status-steps-without-date' ) );
	},
	'display.filter-statussen-by-informeren' => function ( Container $container ) {
		return (bool) $container->make( 'zgw.settings', array( 'owc-mijn-services-filter-statussen-by-informeren' ) );
	},

	/**
	 * ZGW error logging.
	 */
	'message.logger.active'                  => function ( Container $container ) {
		return (bool) $container->make( 'zgw.settings', array( 'owc-mijn-services-enable-logging' ) );
	},
	'message.logger.path'                    => sprintf( '%s/owc-my-services-log.json', dirname( ABSPATH ) ),
	'message.logger'                         => function ( Container $container ) {
		$logger   = new \Monolog\Logger( 'owc_my_services_log' );
		$maxFiles = apply_filters( 'owcms::logger/rotating_filer_handler_max_files', OWC_MY_SERVICES_LOGGER_DEFAULT_MAX_FILES );

		$handler = ( new \Monolog\Handler\RotatingFileHandler(
			filename: $container->get( 'message.logger.path' ),
			maxFiles: is_int( $maxFiles ) && 0 < $maxFiles ? $maxFiles : OWC_MY_SERVICES_LOGGER_DEFAULT_MAX_FILES,
			level: \Monolog\Level::Debug
		) )->setFormatter( new \Monolog\Formatter\JsonFormatter() );

		$logger->pushHandler( $handler );
		$logger->pushProcessor( new \Monolog\Processor\IntrospectionProcessor() );

		return $logger;
	},

	'logger.zgw'                             => function ( Container $container ) {
		return new \OWC\My_Services\LoggerZGW( $container->get( 'message.logger' ) );
	},
);
