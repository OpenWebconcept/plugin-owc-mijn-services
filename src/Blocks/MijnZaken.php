<?php

declare(strict_types=1);

namespace OWC\My_Services\Blocks;

use Exception;
use WP_Block;

/**
 * @since 0.1.0
 */
class MijnZaken extends Block
{
	/**
	 * Whether the zaak identification is shown as the card subtitle.
	 *
	 * @since 0.21.0
	 */
	private bool $show_identification = false;

	/**
	 * @inheritDoc
	 */
	protected function render_block( array $attributes, string $block_content, WP_Block $block ): string
	{
		if ($this->is_block_editor()) {
			return owc_mijn_services_render_view(
				'owc-block-editor-placeholder',
				array(
					'title'       => __( 'Het persoonlijke zakenoverzicht', 'owc-mijn-services' ),
					'description' => __( 'Toont een overzicht van de zaken voor de ingelogde gebruiker.', 'owc-mijn-services' ),
				)
			);
		}

		$this->handle_filter_ordering( $attributes );

		$show_tabs          = (bool) ( $attributes['showTabs'] ?? true );
		$per_page           = (int) ( $attributes['perPage'] ?? 10 );
		$only_current_zaken = ! $show_tabs && (bool) ( $attributes['onlyCurrentZaken'] ?? false );

		// Filter while fetching, so completed zaken don't take up places of current zaken. For
		// suppliers that support it, the API filters on 'einddatum__isnull'; the predicate is a
		// safety net for the others. Further result pages are only fetched while fewer than perPage
		// current zaken have been found. Always (re)set, as the block instance is shared between renders.
		$this->only_current_zaken = $only_current_zaken;
		$this->zaak_predicate     = $only_current_zaken ? fn ( $zaak ) => false === $zaak->hasEndDate() : null;
		$this->required_zaken     = $only_current_zaken ? $per_page : 0;

		try {
			if ( 0 < count( $this->clients )) {
				$zaken = $this->get_zaken_from_clients();
			} else {
				$zaken = $this->get_zaken();
				// Supplier is needed for generation of the correct permalinks in the views.
				$zaken->map(
					function ( $zaak ) use ( $attributes ) {
						$zaak->setValue( 'supplier', $attributes['zaakClient'] ?? 'openzaak' );

						return $zaak;
					}
				);
			}
		} catch (Exception) {
			return owc_mijn_services_render_view( 'owc-error', array( 'message' => __( 'Er zijn geen zaken gevonden.', 'owc-mijn-services' ) ) );
		}

		if ( $zaken->isEmpty() ) {
			return owc_mijn_services_render_view(
				'owc-error',
				array(
					'message' => $only_current_zaken
						? __( 'U heeft op dit moment geen lopende zaken.', 'owc-mijn-services' )
						: __( 'Er zijn geen zaken gevonden.', 'owc-mijn-services' ),
					// Having no zaken is not an error, so this message gets the neutral look.
					'variant' => 'info',
				)
			);
		}

		$order = $this->resolve_order( $attributes );

		if (null !== $order) {
			[ $field, $reverse ] = $order;
			$zaken               = $zaken->sortByAttribute( $field, $reverse );
		}

		$zaken = $zaken->take( $per_page );

		$this->show_identification = (bool) ( $attributes['showIdentification'] ?? false );

		return owc_mijn_services_render_view(
			'owc-overview-zaken',
			array(
				'show_tabs'       => $show_tabs,
				'all_zaken'       => $this->filter_and_map_zaken( $zaken, fn () => true ),
				'current_zaken'   => $this->get_current_zaken( $zaken ),
				'completed_zaken' => $this->get_completed_zaken( $zaken ),
			)
		);
	}

	/**
	 * @since 0.4.2
	 */
	protected function handle_filter_ordering( array $attributes ): void
	{
		$order = $this->resolve_order( $attributes );

		if (null === $order) {
			return;
		}

		[ $field, $reverse ] = $order;

		$this->zaken_filter->orderBy( sprintf( '%s%s', $reverse ? '-' : '', $field ) );
	}

	/**
	 * Resolves the validated orderBy field and direction from the block attributes. Shared by
	 * handle_filter_ordering(), which applies it to the live API request, and render_block(),
	 * which re-applies it as a PHP-side sort after fetching: merging zaken from multiple
	 * zaaktypen and/or suppliers means each individual API request comes back correctly ordered,
	 * but the merged result as a whole is not, so it must be re-sorted before it's truncated to
	 * perPage.
	 *
	 * @since 0.17.0
	 *
	 * @return array{0: string, 1: bool}|null Tuple of [orderBy field, reverse], or null when no
	 *                                         ordering is configured.
	 */
	private function resolve_order( array $attributes ): ?array
	{
		if ( ! is_string( $attributes['orderBy'] ?? null ) || '' === $attributes['orderBy']) {
			return null;
		}

		$reverse = ! is_string( $attributes['orderByDirection'] ?? null ) || '-' === $attributes['orderByDirection'];

		return array( $attributes['orderBy'], $reverse );
	}

	/**
	 * @since 0.5.4
	 */
	protected function get_current_zaken( array $zaken ): array
	{
		return $this->filter_and_map_zaken(
			$zaken,
			fn ( $zaak ) => false === $zaak->hasEndDate()
		);
	}

	/**
	 * @since 0.5.4
	 */
	protected function get_completed_zaken( array $zaken ): array
	{
		return $this->filter_and_map_zaken(
			$zaken,
			fn ( $zaak ) => false !== $zaak->hasEndDate()
		);
	}

	/**
	 * @since 0.5.4
	 */
	private function filter_and_map_zaken( array $zaken, callable $predicate ): array
	{
		return array_values(
			array_map(
				array( $this, 'map_zaak' ),
				array_filter( $zaken, $predicate )
			)
		);
	}

	/**
	 * @since 0.5.4
	 */
	private function map_zaak( $zaak ): array
	{
		$title          = $zaak->title();
		$identification = (string) $zaak->getValue( 'identificatie', '' );

		return array(
			'appearance' => '',
			'title'      => $title,
			// Skip the subtitle when the title already falls back to the identification.
			'subTitle'   => $this->show_identification && $identification !== $title ? $identification : '',
			'context'    => $zaak->startDate( 'j F Y' ),
			'datetime'   => $zaak->startDate( 'Y-m-d' ),
			'href'       => $zaak->permalink(),
		);
	}
}
