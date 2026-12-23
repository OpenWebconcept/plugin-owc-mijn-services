<?php

declare(strict_types=1);

/**
 * Register Erling service provider.
 *
 * @package OWC_Mijn_Services
 */

namespace OWC\My_Services\Providers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

/**
 * Points Erling at the component parts compiled into this plugin, and registers the script of its interactive components.
 */
class ErlingServiceProvider extends ServiceProvider
{
	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		add_filter( 'erling/locations', $this->add_parts_location( ... ) );
		add_action( 'init', $this->register_islands_script( ... ) );
	}

	/**
	 * @inheritDoc
	 */
	public function boot(): void
	{
	}

	/**
	 * Add this plugin to the directories Erling looks for compiled parts in.
	 *
	 * @param string[] $locations
	 *
	 * @return string[]
	 */
	public function add_parts_location( array $locations ): array
	{
		$locations[] = OWC_MY_SERVICES_DIR_PATH . 'parts';

		return $locations;
	}

	/**
	 * Register the components' own script, which the compiled parts of interactive components enqueue by this handle.
	 */
	public function register_islands_script(): void
	{
		wp_register_script(
			'owc-mijn-services-islands',
			owc_mijn_services_asset_url( 'islands/islands.js' ),
			array(), // The script contains its own React, which must not be mixed with the one of WordPress.
			\VERSION,
			array( 'in_footer' => true )
		);
	}
}
