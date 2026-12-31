<?php
/**
 * REST controller for loading zaken after the page has opened.
 *
 * @package OWC_Mijn_Services
 * @author  Yard | Digital Agency
 * @since   NEXT
 */

declare(strict_types=1);

namespace OWC\My_Services\Rest;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\My_Services\Blocks\MijnZaken;
use OWC\My_Services\Blocks\Zaak;
use OWC\My_Services\Providers\BlockServiceProvider;
use WP_Block;
use WP_Error;
use WP_HTTP_Response;
use WP_REST_Request;
use WP_REST_Server;

/**
 * The responses hold personal data of visitors who are not WordPress users. WordPress only sends
 * no-cache headers for its own users and allows any origin with credentials.
 *
 * @since 0.25.0
 */
class ZakenController
{
	public const REST_NAMESPACE = 'owc-mijn-services/v1';

	private const BLOCKS = array(
		'owc-my-services/mijn-zaken' => array(
			'route' => 'zaken',
			'class' => MijnZaken::class,
		),
		'owc-my-services/zaak'       => array(
			'route' => 'zaak',
			'class' => Zaak::class,
		),
	);

	public static function endpoint( string $block_name ): string
	{
		return rest_url( self::REST_NAMESPACE . '/' . self::BLOCKS[ $block_name ]['route'] );
	}

	public function register_routes(): void
	{
		foreach (self::BLOCKS as $block_name => $block) {
			register_rest_route(
				self::REST_NAMESPACE,
				'/' . $block['route'],
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => fn ( WP_REST_Request $request ) => $this->render( $block_name, $request ),
					'permission_callback' => $this->is_same_origin( ... ),
				)
			);
		}
	}

	public function prevent_caching( WP_HTTP_Response $response, WP_REST_Server $server, WP_REST_Request $request ): WP_HTTP_Response
	{
		if (str_starts_with( $request->get_route(), '/' . self::REST_NAMESPACE . '/' )) {
			$response->header( 'Cache-Control', 'no-store, private' );
		}

		return $response;
	}

	/**
	 * The session cookie has no SameSite attribute. Browsers always send Origin with a POST.
	 */
	public function is_same_origin( WP_REST_Request $request ): bool|WP_Error
	{
		$home       = wp_parse_url( home_url() );
		$origin     = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
		$fetch_site = $request->get_header( 'sec_fetch_site' );

		if (strtolower( $origin ) !== strtolower( (string) $request->get_header( 'origin' ) )) {
			return $this->invalid_request();
		}

		return null === $fetch_site || 'same-origin' === $fetch_site ? true : $this->invalid_request();
	}

	private function render( string $block_name, WP_REST_Request $request ): array|WP_Error
	{
		$config     = SignedConfig::verify( $this->string_param( $request, 'config' ) );
		$attributes = $config['attributes'] ?? null;
		$is_zaak    = Zaak::class === self::BLOCKS[ $block_name ]['class'];

		if (( $config['block'] ?? null ) !== $block_name || ! is_array( $attributes )) {
			return $this->invalid_request();
		}

		$context = array( 'release_session' => true );

		if ($is_zaak) {
			$context['identification'] = $this->string_param( $request, 'identification' );
			$context['supplier']       = $this->string_param( $request, 'supplier' );

			if ( ! $this->is_allowed_zaak( $context, $attributes )) {
				return array( 'html' => owc_mijn_services_render_view( 'owc-error', array( 'message' => __( 'De opgevraagde zaak is niet gevonden.', 'owc-mijn-services' ) ) ) );
			}
		}

		$block = new ( self::BLOCKS[ $block_name ]['class'] )();
		$html  = $block->render_content(
			$attributes,
			'',
			new WP_Block(
				array(
					'blockName' => $block_name,
					'attrs'     => $attributes,
				)
			),
			$context
		);

		if ( ! $block->is_logged_in()) {
			return new WP_Error( 'owcms_not_authenticated', __( 'Je moet ingelogd zijn om deze informatie te kunnen zien.', 'owc-mijn-services' ), array( 'status' => 401 ) );
		}

		return $is_zaak ? array(
			'html'  => $html,
			'title' => $block->get_title(),
		) : array( 'html' => $html );
	}

	/**
	 * A missing zaaknummer or supplier is left to the block, which has a message for it.
	 */
	private function is_allowed_zaak( array $context, array $attributes ): bool
	{
		if ('' === $context['identification'] || '' === $context['supplier']) {
			return true;
		}

		$suppliers = array_merge( (array) ( $attributes['zaakClients'] ?? array() ), array( $attributes['zaakClient'] ?? '' ) );

		return BlockServiceProvider::is_valid_identification( $context['identification'] ) && in_array( $context['supplier'], $suppliers, true );
	}

	private function string_param( WP_REST_Request $request, string $name ): string
	{
		$value = $request->get_param( $name );

		return is_string( $value ) ? $value : '';
	}

	private function invalid_request(): WP_Error
	{
		return new WP_Error( 'owcms_invalid_request', __( 'Ongeldig verzoek.', 'owc-mijn-services' ), array( 'status' => 400 ) );
	}
}
