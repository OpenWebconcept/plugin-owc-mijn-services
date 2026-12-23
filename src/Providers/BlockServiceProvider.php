<?php

declare(strict_types=1);

/**
 * Register block service provider.
 *
 * @package OWC_Mijn_Services
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\My_Services\Providers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use DI\NotFoundException;
use OWC\My_Services\Blocks\MijnZaken;
use OWC\My_Services\Blocks\Zaak;
use OWC\My_Services\ContainerResolver;
use OWC\My_Services\Settings\Adapters\ZaaktypeAdapter;
use OWC\My_Services\Settings\ZaaktypeStartDates;
use WP_Block_Editor_Context;
use WP_Block_Type;
use OWC\My_Services\Traits\Supplier;

use function OWC\ZGW\apiClientManager;

/**
 * Register block service provider.
 *
 * @since 0.1.0
 */
class BlockServiceProvider extends ServiceProvider
{
	use Supplier;

	public const BLOCK_CATEGORY                         = 'owc-mijn-services';
	public const QUERY_VAR_SUPPLIER                     = 'owc-leverancier';
	public const QUERY_VAR_ZAAK_IDENTIFICATION          = 'owc-zaaknummer';
	public const QUERY_VAR_ZAAK_DOWNLOAD_IDENTIFICATION = 'owc-zaak-download-nummer';

	/**
	 * Characters allowed in the (encoded) zaak and download identifications, matching the rewrite rules.
	 *
	 * @since 0.24.0
	 */
	private const IDENTIFICATION_PATTERN = '/^[a-zA-Z0-9.-]+$/';

	public bool $zaak_client_options_inline_script_added = false;

	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		add_filter( 'query_vars', $this->add_query_vars( ... ) );
		add_action( 'init', $this->register_rewrite_rules( ... ) );
		add_action( 'init', $this->flush_rewrite_rules( ... ) );
		add_filter( 'block_categories_all', $this->register_block_category( ... ), 10, 2 );
		add_action( 'init', $this->register_blocks( ... ) );
		add_action( 'wp_enqueue_scripts', $this->enqueue_loader_style( ... ) );
		add_action( 'template_redirect', $this->maybe_handle_information_object_download( ... ) );
	}

	/**
	 * Whether the given (encoded) zaak or download identification only contains the characters the
	 * rewrite rules allow. The query vars are also accepted as plain query string parameters, which
	 * bypass the rewrite rules, and the identifications end up unencoded in ZGW API requests. A value
	 * containing e.g. '&' or '=' could otherwise add or override query parameters of those requests,
	 * such as the BSN filter.
	 *
	 * @since 0.24.0
	 */
	public static function is_valid_identification( string $identification ): bool
	{
		return 1 === preg_match( self::IDENTIFICATION_PATTERN, $identification );
	}

	public function add_query_vars( array $vars ): array
	{
		$vars[] = static::QUERY_VAR_SUPPLIER;
		$vars[] = static::QUERY_VAR_ZAAK_IDENTIFICATION;
		$vars[] = static::QUERY_VAR_ZAAK_DOWNLOAD_IDENTIFICATION;

		return $vars;
	}

	public function register_rewrite_rules(): void
	{
		add_rewrite_rule(
			'^zaak/([a-zA-Z0-9.-]+)/([a-zA-Z0-9-]+)/?$',
			'index.php?pagename=zaak&' . self::QUERY_VAR_ZAAK_IDENTIFICATION . '=$matches[1]&' . self::QUERY_VAR_SUPPLIER . '=$matches[2]',
			'top'
		);

		add_rewrite_rule(
			'^zaak-download/([a-zA-Z0-9.-]+)/([a-zA-Z0-9-\\.]+)/([a-zA-Z0-9-]+)/?$',
			'index.php?pagename=zaak-download&' . self::QUERY_VAR_ZAAK_DOWNLOAD_IDENTIFICATION . '=$matches[1]&' . self::QUERY_VAR_ZAAK_IDENTIFICATION . '=$matches[2]&' . self::QUERY_VAR_SUPPLIER . '=$matches[3]',
			'top'
		);
	}

	/**
	 * If the option is set to true on plugin activation, flush rewrite rules
	 * so the custom rewrite rules are registered.
	 *
	 * @since 0.2.0
	 */
	public function flush_rewrite_rules(): void
	{
		if ( ! get_option( 'owc_my_services_flush_rewrite_rules' )) {
			return;
		}

		flush_rewrite_rules();
		delete_option( 'owc_my_services_flush_rewrite_rules' );
	}

	public function register_block_category( array $block_categories, WP_Block_Editor_Context $block_editor_context ): array
	{
		$block_categories[] = array(
			'slug'  => self::BLOCK_CATEGORY,
			'title' => 'OWC Mijn Services',
		);

		return $block_categories;
	}

	public function register_blocks(): void
	{
		wp_register_style( 'owc-mijn-services-loader', owc_mijn_services_url( 'resources/css/loader.css' ), array(), \VERSION );

		$this->register_mijn_zaken_block();
		$this->register_single_zaak_block();
	}

	/**
	 * @since NEXT
	 */
	public function enqueue_loader_style(): void
	{
		if (str_contains( (string) get_post_field( 'post_content', null, 'raw' ), '"clientSideLoading":true' )) {
			wp_enqueue_style( 'owc-mijn-services-loader' );
		}
	}

	/**
	 * @since 0.4.2
	 */
	private function register_mijn_zaken_block(): void
	{
		$block_type = register_block_type(
			owc_mijn_services_asset_path( 'mijn-zaken' ),
			array(
				'render_callback' => array( new MijnZaken(), 'render' ),
				'category'        => self::BLOCK_CATEGORY,
				'attributes'      => array(
					'zaakClient'         => array(
						'type'    => 'string',
						'default' => '',
					),
					'zaakClients'        => array(
						'type'    => 'array',
						'default' => array(),
					),
					'zaaktypen'          => array(
						'type'    => 'object',
						'default' => array(),
					),
					'byBSN'              => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'byKVK'              => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'showTabs'           => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'showIdentification' => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'onlyCurrentZaken'   => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'perPage'            => array(
						'type'    => 'number',
						'default' => 10,
					),
					'orderBy'            => array(
						'type'    => 'string',
						'default' => 'startdatum',
					),
					'orderByDirection'   => array(
						'type'    => 'string',
						'default' => '-',
					),
					'clientSideLoading'  => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);

		if ( ! $block_type instanceof WP_Block_Type ) {
			return;
		}

		$this->preprare_and_add_client_options( $block_type );
		$this->add_zaaktype_options( $block_type );
	}

	/**
	 * @since 0.4.2
	 */
	private function register_single_zaak_block(): void
	{
		$block_type = register_block_type(
			owc_mijn_services_asset_path( 'zaak' ),
			array(
				'render_callback' => array( new Zaak(), 'render' ),
				'category'        => self::BLOCK_CATEGORY,
				'attributes'      => array(
					'zaakClient'  => array(
						'type'    => 'string',
						'default' => '',
					),
					'zaakClients' => array(
						'type'    => 'array',
						'default' => array(),
					),
					'byBSN'       => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'byKVK'       => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'clientSideLoading' => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);

		if ( ! $block_type instanceof WP_Block_Type ) {
			return;
		}

		$this->preprare_and_add_client_options( $block_type );
	}

	/**
	 * @since 0.4.2
	 */
	private function preprare_and_add_client_options( WP_Block_Type $block_type ): void
	{
		if (true === $this->zaak_client_options_inline_script_added ) {
			return;
		}

		$options = array_map(
			function ( $client ) {
				return array(
					'value' => $client['name'],
					'label' => $client['name'],
				);
			},
			$this->get_configured_suppliers()
		);

		$production_checks_enabled = ! ContainerResolver::make()->get( 'display.disable-production-checks' );
		$disable_kvk_filtering     = ContainerResolver::make()->get( 'display.disable-kvk-filtering' );

		$result_inline_script = wp_add_inline_script(
			$block_type->editor_script,
			'window.owcMyServices = window.owcMyServices || {}; window.owcMyServices.zaakClientOptions = ' . wp_json_encode( $options ) . '; window.owcMyServices.productionChecksEnabled = ' . wp_json_encode( $production_checks_enabled ) . '; window.owcMyServices.disableKVKFiltering = ' . wp_json_encode( $disable_kvk_filtering ) . ';',
			'before'
		);

		if ( ! $result_inline_script ) {
			return;
		}

		$this->zaak_client_options_inline_script_added = true;
	}

	/**
	 * Localizes the zaaktypen of every configured supplier that supports them, grouped
	 * per supplier, so the block editor can offer a per-supplier zaaktype filter.
	 *
	 * Skips suppliers not selected in the 'Zaaktypefiltering ondersteunde leveranciers' setting,
	 * and localizes nothing at all when no supplier is selected there, so the block editor never
	 * receives zaaktype options for a supplier it can't actually filter on.
	 *
	 * When zaaktypen are configured for a supplier under 'Startdatum per zaaktype', only those
	 * zaaktypen are offered for it, as zaken of other zaaktypen are never shown. Those
	 * restrictions are localized as well, so the block editor can explain them and point out
	 * selected zaaktypen that are no longer allowed.
	 *
	 * Only runs in wp-admin: the result is only ever read by the block editor, and the
	 * underlying zaaktypen are already cached in a transient (kept warm by a daily cron),
	 * so this stays cheap even though it runs on every editor screen load.
	 *
	 * @since 0.17.0
	 * @since 0.22.0 Only offers the zaaktypen configured for a supplier under 'Startdatum per zaaktype', if any.
	 */
	private function add_zaaktype_options( WP_Block_Type $block_type ): void
	{
		if ( ! is_admin() ) {
			return;
		}

		$filtering_suppliers = ContainerResolver::make()->get( 'display.zaaktype-filtering-suppliers' );

		if (array() === $filtering_suppliers) {
			return;
		}

		$start_dates  = ZaaktypeStartDates::resolve();
		$grouped      = array();
		$migrations   = array();
		$restrictions = array();

		foreach ($this->get_configured_suppliers() as $supplier) {
			if ( ! in_array( $supplier['name'], $filtering_suppliers, true )) {
				continue;
			}

			$allowed_urls = null;

			if ($start_dates->applies_to( $supplier['name'] )) {
				$allowed_urls = $start_dates->allowed_urls( $supplier['name'] );

				$restrictions[ $supplier['name'] ] = array(
					'configured'  => array() !== $start_dates->identificaties( $supplier['name'] ),
					'allowedUrls' => $allowed_urls,
				);
			}

			try {
				$client = apiClientManager()->getClient( $supplier['name'] );
			} catch (NotFoundException $e) {
				continue;
			}

			if ( ! $client->supports( 'zaaktypen' )) {
				continue;
			}

			$types = ( new ZaaktypeAdapter( $client, $supplier['name'] ) )->handle();

			if (isset( $restrictions[ $supplier['name'] ] )) {
				// Without the allowed URLs it's unknown which zaaktypen may be offered, so offer none.
				$types = array_intersect_key( $types, array_flip( $allowed_urls ?? array() ) );
			}

			if (array() === $types) {
				continue;
			}

			$grouped[ $supplier['name'] ] = array_map(
				function ( $url, $label ) {
					return array(
						'value' => $url,
						'label' => $label,
					);
				},
				array_keys( $types ),
				$types
			);

			$supplier_migrations = ZaaktypeAdapter::url_migrations( $supplier['name'] );

			if (array() !== $supplier_migrations) {
				$migrations[ $supplier['name'] ] = $supplier_migrations;
			}
		}

		wp_add_inline_script(
			$block_type->editor_script,
			'window.owcMyServices = window.owcMyServices || {}; window.owcMyServices.zaaktypeOptions = ' . wp_json_encode( $grouped ) . '; window.owcMyServices.zaaktypeUrlMigrations = ' . wp_json_encode( $migrations ) . '; window.owcMyServices.zaaktypeRestrictions = ' . wp_json_encode( (object) $restrictions ) . ';',
			'before'
		);
	}

	public function maybe_handle_information_object_download( string $template ): string
	{
		if (get_query_var( 'pagename' ) === 'zaak-download') {
			( new \OWC\My_Services\Controllers\InformationObjectDownloadController() )->handle();
		}

		return $template;
	}
}
