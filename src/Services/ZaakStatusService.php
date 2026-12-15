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
	 * last status is not the final status type, the statustypen of the zaaktype that still
	 * have to come are appended as open (not yet reached) steps, up to and including the
	 * final status type. When there are no statuses yet, every statustype is shown as an
	 * open step.
	 *
	 * Statustypen that were skipped (never reached, but with a lower volgnummer than the
	 * last reached status) are shown as open steps as well, inserted at their position in
	 * the volgnummer order: right before the first shown status with a higher volgnummer.
	 *
	 * When $filter_by_informeren is enabled, statuses, skipped and upcoming statustypen whose
	 * statustype has 'informeren' explicitly set to false are hidden. The final status is
	 * always shown, since it anchors the overview: without it a citizen can't see where the
	 * process is heading or that it has been completed.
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

		$skipped_statustypen = $hide_status_steps_without_date
			? array()
			: self::get_skipped_statustypen( $reached_statussen, $statustypen_by_url, $volgnummers_by_url, $statustypen, $filter_by_informeren );

		$steps = array();

		foreach ($statussen->all() as $index => $status) {
			$statustype_url = $status->getAttributeValue( 'statustype' );
			$position       = $volgnummers_by_url[ $statustype_url ] ?? 0;

			while ($skipped_statustypen && $volgnummers_by_url[ $skipped_statustypen[0]->url ] < $position) {
				$skipped_statustype = array_shift( $skipped_statustypen );
				$steps[]            = self::build_open_step( 'step-skipped-' . $volgnummers_by_url[ $skipped_statustype->url ], $skipped_statustype );
			}

			$volgnummer = $hide_volgnummers ? null : $volgnummers_by_url[ $statustype_url ] ?? null;
			$steps[]    = self::build_checked_step( $index, $status, $statustypen_by_url[ $statustype_url ], $volgnummer );
		}

		if ($hide_status_steps_without_date) {
			return $steps;
		}

		// Skipped statustypen whose following status is hidden by the informeren filter.
		foreach ($skipped_statustypen as $skipped_statustype) {
			$steps[] = self::build_open_step( 'step-skipped-' . $volgnummers_by_url[ $skipped_statustype->url ], $skipped_statustype );
		}

		return array_merge(
			$steps,
			self::build_upcoming_steps( $reached_statussen, $statustypen_by_url, $volgnummers_by_url, $statustypen, $filter_by_informeren )
		);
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
	 * Returns the statustypen that were skipped: never reached by any status, but with a
	 * lower volgnummer than the last reached status. Sorted by volgnummer.
	 *
	 * When $filter_by_informeren is enabled, statustypen with 'informeren' explicitly set
	 * to false are left out.
	 *
	 * @param array<string, Statustype> $statustypen_by_url
	 * @param array<string, int>        $volgnummers_by_url
	 *
	 * @return Statustype[]
	 */
	private static function get_skipped_statustypen( Collection $statussen, array $statustypen_by_url, array $volgnummers_by_url, ?Collection $statustypen, bool $filter_by_informeren ): array
	{
		$last_status = $statussen->last();

		if ( ! $statustypen || ! $last_status) {
			return array();
		}

		$last_reached_position = $volgnummers_by_url[ $last_status->getAttributeValue( 'statustype' ) ] ?? 0;
		$reached_urls          = array();

		foreach ($statussen->all() as $status) {
			$reached_urls[ $status->getAttributeValue( 'statustype' ) ] = true;
		}

		$skipped = array();

		foreach ($statustypen->sortByAttribute( 'volgnummer' )->all() as $statustype) {
			if (isset( $reached_urls[ $statustype->url ] ) || ( $volgnummers_by_url[ $statustype->url ] ?? 0 ) >= $last_reached_position) {
				continue;
			}

			if ($filter_by_informeren && self::is_hidden_by_informeren( $statustype )) {
				continue;
			}

			$skipped[] = $statustype;
		}

		return $skipped;
	}

	/**
	 * Builds open (not yet reached) steps for every statustype that still has to come,
	 * based on the zaaktype: all statustypen after the last reached status, sorted by
	 * 'volgnummer' and up to and including the final statustype. When there are no
	 * statuses yet, every statustype is shown as an open step.
	 *
	 * After a step back the last reached status determines the position, so statustypen
	 * that were reached before but come after that status are shown as open again.
	 *
	 * When $filter_by_informeren is enabled, upcoming statustypen with 'informeren'
	 * explicitly set to false are hidden as well, except for the final statustype.
	 *
	 * @param array<string, Statustype> $statustypen_by_url
	 * @param array<string, int>        $volgnummers_by_url
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function build_upcoming_steps( Collection $statussen, array $statustypen_by_url, array $volgnummers_by_url, ?Collection $statustypen, bool $filter_by_informeren ): array
	{
		if ( ! $statustypen) {
			return array();
		}

		$last_status             = $statussen->last();
		$last_reached_statustype = $last_status ? ( $statustypen_by_url[ $last_status->getAttributeValue( 'statustype' ) ] ?? null ) : null;

		if ($last_reached_statustype && (bool) $last_reached_statustype->getValue( 'isEindstatus', false )) {
			return array();
		}

		$last_reached_position = $last_reached_statustype ? ( $volgnummers_by_url[ $last_reached_statustype->url ] ?? 0 ) : 0;
		$steps                 = array();

		foreach ($statustypen->sortByAttribute( 'volgnummer' )->all() as $statustype) {
			if (( $volgnummers_by_url[ $statustype->url ] ?? 0 ) <= $last_reached_position) {
				continue;
			}

			$is_eindstatus = (bool) $statustype->getValue( 'isEindstatus', false );

			if ( ! $is_eindstatus && $filter_by_informeren && self::is_hidden_by_informeren( $statustype )) {
				continue;
			}

			$steps[] = self::build_open_step( 'step-upcoming-' . $volgnummers_by_url[ $statustype->url ], $statustype );

			if ($is_eindstatus) {
				break;
			}
		}

		return $steps;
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
