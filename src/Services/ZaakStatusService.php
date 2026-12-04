<?php

declare(strict_types=1);

/**
 * Zaak status service.
 *
 * @package OWC_Mijn_Services
 * @author  Yard | Digital Agency
 * @since   NEXT
 */

namespace OWC\My_Services\Services;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\ZGW\Entities\Status;
use OWC\ZGW\Entities\Statustype;
use OWC\ZGW\Entities\Zaak;
use OWC\ZGW\Support\Collection;

/**
 * Builds the status step data of a 'Zaak', ready to be rendered by the view.
 *
 * A status type can occur 0, 1 or multiple times for a 'Zaak' (e.g. when a step back
 * occurs), while every individual status always has exactly one status type.
 *
 * @since NEXT
 */
class ZaakStatusService
{
	/**
	 * Builds the list of status steps for the given 'Zaak'.
	 *
	 * Every passed status is shown, including duplicates, sorted by date/time. When the
	 * last status is not the final status type, the final status type is appended as an
	 * open (not yet reached) step. When there are no statuses yet, the first status type
	 * is shown instead, also as an open step.
	 *
	 * When $filter_by_informeren is enabled, reached statuses whose statustype has
	 * 'informeren' explicitly set to false are hidden. The final status and the open step
	 * are always shown, since they anchor the overview: without them a citizen can't see
	 * where the process is heading or that it has been completed.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_steps( Zaak $zaak, bool $hide_volgnummers = false, bool $filter_by_informeren = false, bool $hide_status_steps_without_date = false ): array
	{
		$statustypen        = $zaak->zaaktype?->statustypen;
		$statustypen_by_url = self::map_statustypen_by_url( $statustypen );
		$volgnummers_by_url = self::normalize_volgnummers( $statustypen );
		$reached_statussen  = self::get_sorted_reached_statussen( $zaak, $statustypen_by_url );
		$statussen          = $filter_by_informeren ? self::filter_by_informeren( $reached_statussen, $statustypen_by_url ) : $reached_statussen;

		$steps = array();

		foreach ($statussen->all() as $index => $status) {
			$statustype_url = $status->getAttributeValue( 'statustype' );
			$volgnummer     = $hide_volgnummers ? null : ( $volgnummers_by_url[ $statustype_url ] ?? null );
			$steps[]        = self::build_checked_step( $index, $status, $statustypen_by_url[ $statustype_url ], $volgnummer );
		}

		if ($hide_status_steps_without_date) {
			return $steps;
		}

		$open_step = $reached_statussen->isEmpty()
			? self::build_first_statustype_step( $statustypen )
			: self::build_end_statustype_step( $reached_statussen, $statustypen_by_url, $statustypen );

		if (null !== $open_step) {
			$steps[] = $open_step;
		}

		return $steps;
	}

	/**
	 * Maps every statustype of the 'Zaak' zaaktype by its URL, so statuses can be linked
	 * to their statustype without triggering a lazy fetch per status.
	 *
	 * @return array<string, Statustype>
	 */
	private static function map_statustypen_by_url( ?Collection $statustypen ): array
	{
		$by_url = array();

		if ( ! $statustypen) {
			return $by_url;
		}

		foreach ($statustypen->all() as $statustype) {
			$by_url[ $statustype->url ] = $statustype;
		}

		return $by_url;
	}

	/**
	 * Maps every statustype URL to its 1-based position when sorted by 'volgnummer', so the
	 * shown volgnummers run 1, 2, 3, ... regardless of the numbering a supplier uses. Same
	 * approach as the ZaakSteps cast of the ZGW API library, which is no longer used here.
	 *
	 * @return array<string, int>
	 */
	private static function normalize_volgnummers( ?Collection $statustypen ): array
	{
		$volgnummers = array();

		if ( ! $statustypen) {
			return $volgnummers;
		}

		foreach (array_values( $statustypen->sortByAttribute( 'volgnummer' )->all() ) as $position => $statustype) {
			$volgnummers[ $statustype->url ] = $position + 1;
		}

		return $volgnummers;
	}

	/**
	 * Filters out statuses without a known statustype or date, then sorts the remainder by
	 * date/time.
	 *
	 * @param array<string, Statustype> $statustypen_by_url
	 */
	private static function get_sorted_reached_statussen( Zaak $zaak, array $statustypen_by_url ): Collection
	{
		$statussen = $zaak->statussen->filter(
			function ( $status ) use ( $statustypen_by_url ) {
				return isset( $statustypen_by_url[ $status->getAttributeValue( 'statustype' ) ] ) && $status->datumStatusGezet;
			}
		);

		return $statussen->sort(
			function ( $a, $b ) {
				return $a->datumStatusGezet->getTimestamp() <=> $b->datumStatusGezet->getTimestamp();
			}
		);
	}

	/**
	 * Filters out statuses whose statustype has 'informeren' explicitly set to false, except
	 * for the final status. Only use this for suppliers that reliably populate this field,
	 * since it would otherwise hide every status.
	 *
	 * @param Collection                $statussen
	 * @param array<string, Statustype> $statustypen_by_url
	 */
	private static function filter_by_informeren( Collection $statussen, array $statustypen_by_url ): Collection
	{
		return $statussen->filter(
			function ( $status ) use ( $statustypen_by_url ) {
				$statustype = $statustypen_by_url[ $status->getAttributeValue( 'statustype' ) ];

				return (bool) $statustype->getValue( 'isEindstatus', false ) || ! self::is_hidden_by_informeren( $statustype );
			}
		);
	}

	/**
	 * Defaults to shown when 'informeren' is missing, so statustypen are only hidden when
	 * explicitly set to false.
	 */
	private static function is_hidden_by_informeren( Statustype $statustype ): bool
	{
		return false === $statustype->getValue( 'informeren', true );
	}

	/**
	 * Builds a single step for a status that has already been reached.
	 */
	private static function build_checked_step( int $index, Status $status, Statustype $statustype, ?int $volgnummer ): array
	{
		return array(
			'id'     => 'step-' . $index,
			'title'  => $statustype->getValue( 'omschrijving', '' ),
			'status' => 'checked',
			'date'   => wp_date( get_option( 'date_format' ), $status->datumStatusGezet->getTimestamp() ),
			'meta'   => null === $volgnummer ? null : 'Volgnummer: ' . $volgnummer,
		);
	}

	/**
	 * Shows the first statustype as an open step, used when there are no statuses yet.
	 */
	private static function build_first_statustype_step( ?Collection $statustypen ): ?array
	{
		if ( ! $statustypen) {
			return null;
		}

		$first_statustype = $statustypen->sortByAttribute( 'volgnummer' )->first();

		if ( ! $first_statustype) {
			return null;
		}

		return self::build_open_step( 'step-first', $first_statustype );
	}

	/**
	 * Shows the final statustype as an open step, used when the last reached status is
	 * not the final status yet.
	 *
	 * @param array<string, Statustype> $statustypen_by_url
	 */
	private static function build_end_statustype_step( Collection $statussen, array $statustypen_by_url, ?Collection $statustypen ): ?array
	{
		if ( ! $statustypen) {
			return null;
		}

		$end_status              = $statussen->last();
		$last_reached_statustype = $end_status ? ( $statustypen_by_url[ $end_status->getAttributeValue( 'statustype' ) ] ?? null ) : null;

		if ($last_reached_statustype && (bool) $last_reached_statustype->getValue( 'isEindstatus', false )) {
			return null;
		}

		$end_statustype = $statustypen->first(
			function ( $key, Statustype $statustype ) {
				return (bool) $statustype->getValue( 'isEindstatus', false ) ? $statustype : null;
			}
		);

		if ( ! $end_statustype) {
			return null;
		}

		return self::build_open_step( 'step-end', $end_statustype );
	}

	private static function build_open_step( string $id, Statustype $statustype ): array
	{
		return array(
			'id'     => $id,
			'title'  => $statustype->getValue( 'omschrijving', '' ),
			'status' => 'not-checked',
			'date'   => null,
			'meta'   => null,
		);
	}
}
