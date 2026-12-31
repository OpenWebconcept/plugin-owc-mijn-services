<?php
/**
 * Signed block settings.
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

/**
 * The block settings reach the REST endpoint through the browser. The signature keeps a visitor
 * from changing them. Signed settings stay valid for a day.
 *
 * @since 0.25.0
 */
class SignedConfig
{
	public static function sign( array $config ): string
	{
		$json = (string) wp_json_encode( $config + array( 'exp' => time() + DAY_IN_SECONDS ) );

        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Transport encoding, not obfuscation.
		return rtrim( strtr( base64_encode( $json ), '+/', '-_' ), '=' ) . '.' . self::signature( $json );
	}

	public static function verify( string $signed ): ?array
	{
		[ $payload, $signature ] = array_pad( explode( '.', $signed, 2 ), 2, '' );

        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Transport encoding, not obfuscation.
		$json = base64_decode( strtr( $payload, '-_', '+/' ), true );

		if (false === $json || ! hash_equals( self::signature( $json ), $signature )) {
			return null;
		}

		$config = json_decode( $json, true );

		return is_array( $config ) && time() < ( $config['exp'] ?? 0 ) ? $config : null;
	}

	private static function signature( string $json ): string
	{
		return hash_hmac( 'sha256', $json, wp_salt() );
	}
}
