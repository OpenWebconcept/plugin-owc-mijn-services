<?php

declare(strict_types=1);

/**
 * Retrieve the Chamber of Commerce number (KVK) by integrating with eHerkenning authentication.
 *
 * @package OWC_Mijn_Services
 * @author  Yard | Digital Agency
 * @since   0.4.0
 */

namespace OWC\My_Services\Auth;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

/**
 * Retrieve the Chamber of Commerce number (KVK) by integrating with eHerkenning authentication.
 *
 * @since 0.4.0
 */
class eHerkenning
{
	public static function make(): self
	{
		return new static();
	}

	public function kvk(): string
	{
		$user_data = $this->getUserData();

		return ! is_null( $user_data ) ? $user_data->getKvk() : '';
	}

	/**
	 * @since 0.4.0
	 * @since 0.24.0 Returns an empty string when the identity provider does not supply it.
	 */
	public function vestigingsNummer(): string
	{
		return $this->get_optional_value( 'getVestigingsNummer' );
	}

	/**
	 * @since 0.4.0
	 * @since 0.24.0 Returns an empty string when the identity provider does not supply it.
	 */
	public function rsin(): string
	{
		return $this->get_optional_value( 'getRsin' );
	}

	/**
	 * Not every identity provider supplies the "vestigingsNummer" and RSIN, as they are not part of
	 * the eHerkenningUserDataInterface (e.g. the eHerkenning SAML plugin only supplies the KVK).
	 *
	 * @since 0.24.0
	 */
	private function get_optional_value( string $method ): string
	{
		$user_data = $this->getUserData();

		if ( is_null( $user_data ) || ! method_exists( $user_data, $method ) ) {
			return '';
		}

		$value = $user_data->$method();

		return is_string( $value ) ? $value : '';
	}

	private function getUserData(): mixed
	{
		if ( ! class_exists( '\OWC\IdpUserData\eHerkenningSession' )) {
			return null;
		}

		if ( ! \OWC\IdpUserData\eHerkenningSession::isLoggedIn() ) {
			return null;
		}

		$user_data = \OWC\IdpUserData\eHerkenningSession::getUserData();

		if ( ! $user_data instanceof \OWC\IdpUserData\eHerkenningUserDataInterface ) {
			return null;
		}

		return $user_data;
	}
}
