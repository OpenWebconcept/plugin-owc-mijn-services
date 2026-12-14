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
 * Points Erling at the component parts compiled into this plugin.
 */
class ErlingServiceProvider extends ServiceProvider
{
	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		add_filter( 'erling/locations', $this->add_parts_location( ... ) );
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
}
