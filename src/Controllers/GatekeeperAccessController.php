<?php

declare(strict_types=1);

/**
 * Gatekeeper controller which handles access restrictions for pages.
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

use OWC\My_Services\Auth\DigiD;
use OWC\My_Services\Auth\eHerkenning;
use WP_Post;
use WP_Query;
use WP_REST_Response;

/**
 * Gatekeeper access controller.
 *
 * @since 0.4.0
 */
class GatekeeperAccessController
{
	public function handle_gatekeeper_restrictions(): void
	{
		global $post;

		if ( ! $post instanceof WP_Post || ! $this->validate_post_type( $post ) ) {
			return;
		}

		if ( $this->validate_required_session( $post ) ) {
			return;
		}

		$redirect_post_id = (int) ( get_post_meta( $post->ID, 'owcms_protected_page_redirect_post_id', true ) ?: 0 );

		$this->redirect_to_post( $redirect_post_id );
	}

	/**
	 * Whether the current visitor meets the session requirement of a post. Posts of
	 * types without the gatekeeper metabox are never gated.
	 *
	 * @since NEXT
	 */
	public function can_view( WP_Post $post ): bool
	{
		return ! $this->validate_post_type( $post ) || $this->validate_required_session( $post );
	}

	/**
	 * The REST API serves the same pages as the front end, so hide the content of a gated
	 * page there too, the same way WordPress hides the content of a password protected post.
	 * Users who may edit the page keep the full response, so the block editor still works.
	 *
	 * @since NEXT
	 */
	public function protect_rest_response( WP_REST_Response $response, WP_Post $post ): WP_REST_Response
	{
		if ( $this->can_view( $post ) || current_user_can( 'edit_post', $post->ID ) ) {
			return $response;
		}

		$data = $response->get_data();

		if ( ! is_array( $data ) ) {
			return $response;
		}

		foreach ( array( 'content', 'excerpt' ) as $field ) {
			if ( isset( $data[ $field ] ) && is_array( $data[ $field ] ) ) {
				$data[ $field ]['rendered']  = '';
				$data[ $field ]['protected'] = true;
			}
		}

		// SEO plugins add meta tags with a description taken from the content.
		unset( $data['yoast_head'], $data['yoast_head_json'] );

		$response->set_data( $data );

		return $response;
	}

	/**
	 * Leave gated pages out of the front end search results, which show their excerpt.
	 *
	 * @since NEXT
	 *
	 * @param WP_Post[] $posts
	 *
	 * @return WP_Post[]
	 */
	public function exclude_from_search_results( array $posts, WP_Query $query ): array
	{
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return $posts;
		}

		return array_values(
			array_filter(
				$posts,
				fn ( $post ) => ! $post instanceof WP_Post || $this->can_view( $post )
			)
		);
	}

	protected function validate_post_type( WP_Post $post ): bool
	{
		$allowed_post_types = apply_filters( 'owcms::gatekeeper/metabox_post_types', array( 'page' ) );

		return in_array( $post->post_type, $allowed_post_types, true );
	}

	protected function validate_required_session( WP_Post $post ): bool
	{
		$session_type = (string) ( get_post_meta( $post->ID, 'owcms_protected_page_session_type', true ) ?: '' );

		return match ($session_type) {
			'digid' => '' !== DigiD::make()->bsn(), // User has DigiD session.
			'eherkenning' => '' !== eHerkenning::make()->kvk(), // User has eHerkenning session.
			'both' => '' !== DigiD::make()->bsn() || '' !== eHerkenning::make()->kvk(), // User has either DigiD or eHerkenning session.
			'none' => '' === DigiD::make()->bsn() && '' === eHerkenning::make()->kvk(), // User has neither DigiD nor eHerkenning session.
			default => true, // No condition met means access is allowed.
		};
	}

	protected function redirect_to_post( int $post_id ): void
	{
		$redirect_url = $post_id ? get_permalink( $post_id ) : false;

		if ( false === $redirect_url || ! wp_http_validate_url( $redirect_url ) ) {
			wp_safe_redirect( home_url() );
			exit;
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}
}
