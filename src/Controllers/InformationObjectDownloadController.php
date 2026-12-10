<?php

declare(strict_types=1);

/**
 * Information object download controller.
 *
 * @package OWC_Mijn_Services
 * @author  Yard | Digital Agency
 * @since   0.4.0
 */

namespace OWC\My_Services\Controllers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\My_Services\Services\InformatieObjectDownloadService;
use function OWC\ZGW\container;

/**
 * Information object download controller.
 *
 * @since 0.4.0
 */
class InformationObjectDownloadController
{
	public function handle(): void
	{
		$service = new InformatieObjectDownloadService();

		$file = $service->download_file_from_request();

		if (null === $file) {
			wp_die( __( 'Het informatieobject kon niet worden gedownload.', 'owc-mijn-services' ) );
		}

		$this->initiate_file_download( $file['name'], $file['content'] );
	}

	/**
	 * Sends the document straight from memory, so citizens' documents are never written to disk.
	 * The response contains personal data, so it must not be stored by browsers or shared caches.
	 *
	 * @since 0.24.0 Serves the document from memory and prevents caching.
	 */
	protected function initiate_file_download( string $name, string $content ): void
	{
		nocache_headers();
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
		header( 'Pragma: no-cache' );
		header( 'Content-Description: File Transfer' );
		header( 'Content-Type: application/octet-stream' );
		header( 'X-Content-Type-Options: nosniff' );
		header( sprintf( 'Content-Disposition: attachment; filename="%s"', $this->format_file_name( $name, $content ) ) );
		header( 'Content-Length: ' . strlen( $content ) );

		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary file contents.
		exit;
	}

	/**
	 * Adds an extension to the file name.
	 */
	protected function format_file_name( string $name, string $content ): string
	{
		$parts = array(
			$name,
			$this->get_file_extension( $content ),
		);

		return implode( '.', array_filter( $parts ) );
	}

	protected function get_file_extension( string $content ): string
	{
		$finfo    = finfo_open( FILEINFO_MIME_TYPE );
		$mimeType = finfo_buffer( $finfo, $content );

		if ( ! is_string( $mimeType ) || 1 > strlen( $mimeType )) {
			return '';
		}

		$mimeMap = container()->get( 'mime.mapping' );

		return is_array( $mimeMap ) ? ( $mimeMap[ $mimeType ] ?? '' ) : '';
	}
}
