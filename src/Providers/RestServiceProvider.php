<?php

declare(strict_types=1);

/**
 * Register REST service provider.
 *
 * @package OWC_Mijn_Services
 * @author  Yard | Digital Agency
 * @since   NEXT
 */

namespace OWC\My_Services\Providers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\My_Services\Rest\ZakenController;

/**
 * Register REST service provider.
 *
 * @since NEXT
 */
class RestServiceProvider extends ServiceProvider
{
	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		$controller = new ZakenController();

		add_action( 'rest_api_init', $controller->register_routes( ... ) );
		add_filter( 'rest_post_dispatch', $controller->prevent_caching( ... ), 10, 3 );
	}
}
