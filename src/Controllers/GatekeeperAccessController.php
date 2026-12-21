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

				// A collection with context=edit only needs edit_posts, not permission to edit this post.
				unset( $data[ $field ]['raw'] );
			}
		}

		// SEO plugins add meta tags with a description taken from the content.
		unset( $data['yoast_head'], $data['yoast_head_json'] );

		$response->set_data( $data );

		return $response;
	}

	/**
	 * Leave gated pages out of the front end search results, which show their excerpt. The
	 * exclusion is part of the query, so the result count and the pagination stay correct.
	 *
	 * @since NEXT
	 */
	public function exclude_gated_posts_from_search( WP_Query $query ): void
	{
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}

		$excluded = $this->exclude_post_ids(
			array(
				'post__in'     => (array) $query->get( 'post__in' ),
				'post__not_in' => (array) $query->get( 'post__not_in' ),
			),
			$this->denied_gated_post_ids( false )
		);

		$query->set( 'post__in', $excluded['post__in'] );
		$query->set( 'post__not_in', $excluded['post__not_in'] );
	}

	/**
	 * Leave gated pages out of REST queries. Hiding their content in the response is not
	 * enough: with the search parameter a visitor could still test which words a page holds.
	 * Posts the user may edit stay included, so the block editor still finds them.
	 *
	 * @since NEXT
	 *
	 * @param array<string, mixed> $args
	 *
	 * @return array<string, mixed>
	 */
	public function exclude_gated_posts_from_rest_query( array $args ): array
	{
		return $this->exclude_post_ids( $args, $this->denied_gated_post_ids( true ) );
	}

	/**
	 * The post types that can be gated.
	 *
	 * @since NEXT
	 *
	 * @return string[]
	 */
	public function gated_post_types(): array
	{
		return (array) apply_filters( 'owcms::gatekeeper/metabox_post_types', array( 'page' ) );
	}

	/**
	 * Excludes post IDs from query arguments. WP_Query ignores post__not_in when post__in is
	 * set, so in that case the IDs are removed from post__in instead.
	 *
	 * @since NEXT
	 *
	 * @param array<string, mixed> $args
	 * @param int[]                $post_ids
	 *
	 * @return array<string, mixed>
	 */
	protected function exclude_post_ids( array $args, array $post_ids ): array
	{
		if ( array() === $post_ids ) {
			return $args;
		}

		$post_in = array_filter( array_map( 'intval', (array) ( $args['post__in'] ?? array() ) ) );

		if ( array() !== $post_in ) {
			$remaining = array_values( array_diff( $post_in, $post_ids ) );

			// An empty post__in means no restriction, so use an ID that does not exist.
			$args['post__in'] = array() === $remaining ? array( 0 ) : $remaining;

			return $args;
		}

		$args['post__not_in'] = array_values(
			array_unique( array_merge( array_map( 'intval', (array) ( $args['post__not_in'] ?? array() ) ), $post_ids ) )
		);

		return $args;
	}

	/**
	 * The IDs of the gated posts whose session requirement the current visitor does not meet.
	 * Only posts of the gated post types count, so a post type that is no longer gated is
	 * not affected by its old metadata. Gated posts are few, so this is a small query.
	 *
	 * @since NEXT
	 *
	 * @param bool $include_editable Whether to keep the posts the current user may edit.
	 *
	 * @return int[]
	 */
	protected function denied_gated_post_ids( bool $include_editable ): array
	{
		$denied_session_types = $this->denied_session_types();

		if ( array() === $denied_session_types ) {
			return array();
		}

		$post_ids = get_posts(
			array(
				'post_type'        => $this->gated_post_types(),
				'post_status'      => 'any',
				'fields'           => 'ids',
				'nopaging'         => true,
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_query'       => array(
					array(
						'key'     => 'owcms_protected_page_session_type',
						'value'   => $denied_session_types,
						'compare' => 'IN',
					),
				),
			)
		);

		$post_ids = array_map( 'intval', $post_ids );

		if ( $include_editable ) {
			$post_ids = array_filter( $post_ids, fn ( int $post_id ) => ! current_user_can( 'edit_post', $post_id ) );
		}

		return array_values( $post_ids );
	}

	/**
	 * The session requirements the current visitor does not meet.
	 *
	 * @since NEXT
	 *
	 * @return string[]
	 */
	protected function denied_session_types(): array
	{
		$has_digid       = '' !== DigiD::make()->bsn();
		$has_eherkenning = '' !== eHerkenning::make()->kvk();

		return array_keys(
			array_filter(
				array(
					'digid'       => ! $has_digid,
					'eherkenning' => ! $has_eherkenning,
					'both'        => ! $has_digid && ! $has_eherkenning,
					'none'        => $has_digid || $has_eherkenning,
				)
			)
		);
	}

	protected function validate_post_type( WP_Post $post ): bool
	{
		return in_array( $post->post_type, $this->gated_post_types(), true );
	}

	protected function validate_required_session( WP_Post $post ): bool
	{
		$session_type = (string) ( get_post_meta( $post->ID, 'owcms_protected_page_session_type', true ) ?: '' );

		// An unknown or empty session type means access is allowed.
		return ! in_array( $session_type, $this->denied_session_types(), true );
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
