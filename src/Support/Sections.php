<?php
/**
 * Resolve sections into public items. Never include private or password-protected content.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Support;

/**
 * Builds the list of links for each llms.txt section.
 */
final class Sections {

	/**
	 * Resolve stored sections into titles and items.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return array<int,array<string,mixed>>
	 */
	public static function resolve( $settings ) {
		$out      = array();
		$sections = isset( $settings['sections'] ) && is_array( $settings['sections'] ) ? $settings['sections'] : array();
		$noindex  = ! empty( $settings['exclude_noindex'] );
		foreach ( $sections as $section ) {
			if ( ! is_array( $section ) ) {
				continue;
			}
			$title = isset( $section['title'] ) ? (string) $section['title'] : '';
			$mode  = isset( $section['mode'] ) ? (string) $section['mode'] : 'query';
			if ( 'manual' === $mode ) {
				$items = isset( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
			} else {
				$items = self::query_items( $section, $noindex );
			}
			$out[] = array(
				'title' => $title,
				'items' => $items,
			);
		}
		return $out;
	}

	/**
	 * Query public posts of an allowed type.
	 *
	 * @param array<string,mixed> $section Section.
	 * @param bool                $noindex Exclude noindex.
	 * @return array<int,array{url:string,title:string,description:string}>
	 */
	public static function query_items( $section, $noindex ) {
		$post_type = isset( $section['post_type'] ) ? (string) $section['post_type'] : 'page';
		if ( ! Settings::is_allowed_post_type( $post_type ) ) {
			return array();
		}
		$max = isset( $section['max'] ) ? (int) $section['max'] : 20;
		if ( $max < 1 ) {
			$max = 1;
		}
		if ( $max > 50 ) {
			$max = 50;
		}
		$args = array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'posts_per_page'         => $max,
			'has_password'           => false,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		);
		if ( ! empty( $section['top_level_only'] ) && 'page' === $post_type ) {
			$args['post_parent'] = 0;
			$args['orderby']     = 'menu_order title';
			$args['order']       = 'ASC';
		} else {
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
		}
		$query = new \WP_Query( $args );
		$items = array();
		$home  = function_exists( 'home_url' ) ? home_url( '/' ) : '/';
		if ( 'page' === $post_type && ! empty( $section['top_level_only'] ) ) {
			$items[] = array(
				'url'         => $home,
				'title'       => Settings::site_name() ? Settings::site_name() : 'Home',
				'description' => Settings::tagline(),
			);
		}
		foreach ( $query->posts as $post ) {
			if ( $noindex && self::is_noindex( (int) $post->ID ) ) {
				continue;
			}
			if ( ! empty( $post->post_password ) ) {
				continue;
			}
			if ( 'publish' !== $post->post_status ) {
				continue;
			}
			$items[] = array(
				'url'         => get_permalink( $post ),
				'title'       => self::plain_text( get_the_title( $post ) ),
				'description' => self::short_description( $post ),
			);
			if ( count( $items ) >= $max ) {
				break;
			}
		}
		return $items;
	}

	/**
	 * Whether Yoast or Rank Math marks the post noindex.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_noindex( $post_id ) {
		$yoast = get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true );
		if ( '1' === (string) $yoast ) {
			return true;
		}
		$rank = get_post_meta( $post_id, 'rank_math_robots', true );
		if ( is_array( $rank ) && in_array( 'noindex', $rank, true ) ) {
			return true;
		}
		if ( is_string( $rank ) && false !== strpos( $rank, 'noindex' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Excerpt or first sentence as plain text.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function short_description( $post ) {
		$excerpt = self::plain_text( (string) $post->post_excerpt );
		if ( '' !== $excerpt ) {
			return $excerpt;
		}
		$text = self::plain_text( (string) $post->post_content );
		if ( '' === $text ) {
			return '';
		}
		if ( preg_match( '/^(.{1,180}?[.!?])(\s|$)/u', $text, $m ) ) {
			return $m[1];
		}
		return function_exists( 'mb_substr' ) ? (string) mb_substr( $text, 0, 160 ) : substr( $text, 0, 160 );
	}

	/**
	 * Strip tags and decode HTML entities.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function plain_text( $text ) {
		$text = wp_strip_all_tags( $text );
		$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		$text = preg_replace( '/\s+/', ' ', $text );
		return is_string( $text ) ? trim( $text ) : '';
	}
}
