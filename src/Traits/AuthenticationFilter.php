<?php

declare(strict_types=1);

/**
 * Authentication filter trait.
 *
 * @package OWC_My_Services
 * @author  Yard | Digital Agency
 * @since   0.10.0
 */

namespace OWC\My_Services\Traits;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\My_Services\ContainerResolver;
use OWC\ZGW\Endpoints\Filter\ZakenFilter;
use OWC\ZGW\Entities\Attributes\SubjectType;
use OWC\ZGW\Entities\Rol;
use OWC\ZGW\Entities\Zaak;

/**
 * Authentication filter trait.
 *
 * @since 0.10.0
 */
trait AuthenticationFilter
{
	/**
	 * The expand resources needed to verify, without extra API calls, that a single
	 * zaak actually belongs to the authenticated user. Include on top of the resources
	 * already expanded by default (currently 'zaaktype' and 'status').
	 *
	 * @since 0.15.0
	 */
	protected const EXPAND_WITH_ROLLEN = array( 'zaaktype', 'status', 'rollen' );

	/**
	 * Applies exactly one KVK-based identification filter, preferring vestigingsNummer,
	 * then RSIN, so only one is ever active.
	 *
	 * The plain kvkNummer filter is not supported by every supplier and is deprecated,
	 * so it is no longer used.
	 */
	protected function add_kvk_filter( ZakenFilter $filter, string $rsin, string $vestigings_nummer ): bool
	{
		if ('' !== $vestigings_nummer) {
			$filter->add( 'rol__betrokkeneIdentificatie__vestiging__vestigingsNummer', $vestigings_nummer );

			return true;
		}

		if ('' !== $rsin) {
			$filter->add( 'rol__betrokkeneIdentificatie__nietNatuurlijkPersoon__innNnpId', $rsin );

			return true;
		}

		return false;
	}

	/**
	 * Whether zaken of the given supplier are restricted to those where the authenticated user holds
	 * the 'initiator' role, both in the API request ('rol__omschrijvingGeneriek') and in code
	 * (zaak_has_authenticated_initiator()).
	 *
	 * Enabled by default. Suppliers that don't support it, e.g. Decos JOIN, which leaves 'omschrijvingGeneriek'
	 * empty and doesn't support retrieving rollen per zaak, can be excluded through the
	 * 'Initiatorrolfiltering uitschakelen' setting.
	 *
	 * @since 0.19.1
	 */
	protected function should_verify_initiator_role( string $supplier_name ): bool
	{
		$excluded = array_map( 'strtolower', (array) ContainerResolver::make()->get( 'display.initiator-filtering-excluded' ) );

		return ! in_array( strtolower( $supplier_name ), $excluded, true );
	}

	/**
	 * Verifies that the given zaak has a role with 'omschrijvingGeneriek' 'initiator' whose
	 * betrokkene identification matches the authenticated user.
	 *
	 * The query filters used to retrieve a single zaak (byBsn/add_kvk_filter combined with
	 * a 'rol__omschrijvingGeneriek' filter) each match against the zaak's rollen independently,
	 * so they don't guarantee both conditions are satisfied by the same role. This performs
	 * that check in code instead, using the same identification precedence as add_kvk_filter,
	 * against roles already available on the zaak (see EXPAND_WITH_ROLLEN).
	 *
	 * A 'vestigingsNummer' is only unique in combination with the KVK number it belongs to, and the
	 * value in a role may have been supplied by whoever created the zaak, so a 'vestiging' role
	 * must match both the KVK number and the 'vestigingsNummer' of the session.
	 *
	 * @since 0.19.0
	 * @since 0.24.0 A 'vestiging' role must also match the KVK number of the session.
	 */
	protected function zaak_has_authenticated_initiator( Zaak $zaak, string $supplier_name, string $bsn, string $kvk, string $vestigings_nummer, string $rsin ): bool
	{
		if ( ! $this->should_verify_initiator_role( $supplier_name )) {
			return true;
		}

		if ('' !== $bsn && $zaak->isInitiatedBy( $bsn )) {
			return true;
		}

		if ( (bool) ContainerResolver::make()->get( 'display.disable-kvk-filtering' )) {
			return false;
		}

		if ('' !== $vestigings_nummer) {
			return '' !== $kvk && $this->zaak_has_initiator_role(
				$zaak,
				SubjectType::VESTIGING,
				array(
					'kvkNummer'        => $kvk,
					'vestigingsNummer' => $vestigings_nummer,
				)
			);
		}

		if ('' !== $rsin) {
			return $this->zaak_has_initiator_role( $zaak, SubjectType::NIET_NATUURLIJK_PERSOON, array( 'innNnpId' => $rsin ) );
		}

		return false;
	}

	/**
	 * Whether the zaak has an initiator role of the given type whose 'betrokkeneIdentificatie'
	 * contains all given values, keyed by property.
	 *
	 * @since 0.15.0
	 * @since 0.24.0 Matches multiple identification values.
	 */
	private function zaak_has_initiator_role( Zaak $zaak, SubjectType $betrokkene_type, array $identificatie ): bool
	{
		return $zaak->rollen->filter(
			function ( Rol $rol ) use ( $betrokkene_type, $identificatie ) {
				// ZGW entity property names below follow the ZGW API spec, not our naming convention.
				if ( ! $rol->isInitiator() || ! $rol->betrokkeneType?->is( $betrokkene_type )) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
					return false;
				}

				// Keys are compared case-insensitively, as some zaaksystemen deviate from the spec (e.g. 'kvknummer' instead of 'kvkNummer').
				$betrokkene_identificatie = array_change_key_case( (array) $rol->betrokkeneIdentificatie, CASE_LOWER ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

				foreach ($identificatie as $key => $value) {
					if (( $betrokkene_identificatie[ strtolower( $key ) ] ?? null ) !== $value) {
						return false;
					}
				}

				return true;
			}
		)->isNotEmpty();
	}
}
