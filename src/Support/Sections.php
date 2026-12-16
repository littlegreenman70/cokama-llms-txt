<?php
/**
 * Resolve sections into public items. Never include private or password-protected content.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Support;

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
		$top_level = ! empty( $section['top_level_only'] ) && 'page' === $post_type;
		$front_id  = 0;
		if ( $top_level && 'page' === get_option( 'show_on_front' ) ) {
			$front_id = (int) get_option( 'page_on_front' );
		}
		$args = array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'posts_per_page'         => min( 200, max( $max * 10, $max ) ),
			'has_password'           => false,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		);
		if ( $top_level ) {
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
		if ( $top_level ) {
			$items[] = array(
				'url'         => $home,
				'title'       => Settings::site_name() ? Settings::site_name() : 'Home',
				'description' => Settings::tagline(),
			);
		}
		foreach ( $query->posts as $post ) {
			if ( $front_id && (int) $post->ID === $front_id ) {
				continue;
			}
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
		if ( '2' === (string) $yoast ) {
			return false;
		}
		$post = get_post( $post_id );
		if ( $post ) {
			$titles = get_option( 'wpseo_titles', array() );
			if ( is_array( $titles ) ) {
				$key = 'noindex-' . $post->post_type;
				if ( ! empty( $titles[ $key ] ) ) {
					return true;
				}
			}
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
		$excerpt = self::plain_text( self::strip_shortcode_markup( (string) $post->post_excerpt ) );
		if ( '' !== $excerpt ) {
			return self::cap_plain( $excerpt, 160 );
		}
		$text = self::plain_text( self::strip_shortcode_markup( (string) $post->post_content ) );
		if ( '' === $text ) {
			return '';
		}
		if ( preg_match( '/^(.{1,180}?[.!?])(\s|$)/u', $text, $m ) ) {
			return self::cap_plain( $m[1], 160 );
		}
		$cut = function_exists( 'mb_substr' ) ? (string) mb_substr( $text, 0, 160 ) : substr( $text, 0, 160 );
		return self::cap_plain( is_string( $cut ) ? $cut : '', 160 );
	}

	/**
	 * Remove registered and unregistered shortcode tags. Keep ordinary bracketed text.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function strip_shortcode_markup( $text ) {
		$text = (string) $text;
		if ( function_exists( 'strip_shortcodes' ) ) {
			$text = strip_shortcodes( $text );
		}
		$stripped = preg_replace_callback(
			'/\[(\/?)([A-Za-z][\w-]*)(\s[^\]]*)?\]/',
			static function ( $m ) {
				$tag        = $m[2];
				$has_attrs  = isset( $m[3] ) && '' !== trim( $m[3] );
				$is_close   = '/' === $m[1];
				$has_sep    = false !== strpos( $tag, '-' ) || false !== strpos( $tag, '_' );
				$all_lower  = strtolower( $tag ) === $tag;
				$looks_like = $is_close || $has_attrs || $has_sep || $all_lower;
				return $looks_like ? '' : $m[0];
			},
			$text
		);
		return is_string( $stripped ) ? $stripped : '';
	}

	/**
	 * Decode HTML entities and keep line breaks. Do not collapse whitespace.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function decode_entities_preserve_breaks( $text ) {
		$text = str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
		return html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Truncate plain text at a word boundary.
	 *
	 * @param string $text Text.
	 * @param int    $max  Maximum length.
	 * @return string
	 */
	public static function cap_plain( $text, $max = 160 ) {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return '';
		}
		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
		if ( $len <= $max ) {
			return $text;
		}
		$cut = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
		$cut = is_string( $cut ) ? $cut : '';
		if ( preg_match( '/^(.*)\s+\S*$/u', $cut, $m ) && '' !== trim( $m[1] ) ) {
			$cut = rtrim( $m[1], " \t.,;:" );
		}
		return $cut . '…';
	}

	/**
	 * Strip tags and decode HTML entities, keeping a space between block elements.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function plain_text( $text ) {
		$text = (string) $text;
		$text = preg_replace( '/<\/(p|div|h[1-6]|li|blockquote|td|th|tr|section|article|header|footer|ul|ol)>/i', ' ', $text );
		$text = is_string( $text ) ? $text : '';
		$text = preg_replace( '/<(br|hr)\s*\/?>/i', ' ', $text );
		$text = is_string( $text ) ? $text : '';
		$text = wp_strip_all_tags( $text );
		$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		$text = preg_replace( '/\s+/', ' ', $text );
		return is_string( $text ) ? trim( $text ) : '';
	}
}
