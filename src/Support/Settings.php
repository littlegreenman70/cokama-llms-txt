<?php
/**
 * Stored settings. Allow-all crawlers add no extra robots.txt lines until the user chooses.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Support;

/**
 * Reads, sanitizes and upgrades plugin options.
 */
final class Settings {

	const OPTION         = 'cokama_ll_settings';
	const SCHEMA_VERSION = 1;

	/**
	 * Default settings for a new install.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		$crawlers = array();
		foreach ( array_keys( Crawlers::catalog() ) as $id ) {
			$crawlers[ $id ] = 'allow';
		}
		return array(
			'summary'         => self::tagline(),
			'extra'           => '',
			'exclude_noindex' => true,
			'use_cokama_llms' => false,
			'preset'          => Crawlers::PRESET_ALLOW_ALL,
			'crawlers'        => $crawlers,
			'sections'        => array(
				array(
					'id'             => 'pages',
					'title'          => __( 'Pages', 'cokama-llms-txt' ),
					'mode'           => 'query',
					'post_type'      => 'page',
					'max'            => 20,
					'top_level_only' => true,
					'items'          => array(),
				),
				array(
					'id'             => 'posts',
					'title'          => __( 'Posts', 'cokama-llms-txt' ),
					'mode'           => 'query',
					'post_type'      => 'post',
					'max'            => 20,
					'top_level_only' => false,
					'items'          => array(),
				),
			),
		);
	}

	/**
	 * Site title with entities decoded and tags stripped.
	 *
	 * @return string
	 */
	public static function site_name() {
		$name = function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'name' ) : '';
		return Sections::plain_text( $name );
	}

	/**
	 * Tagline with entities decoded and tags stripped.
	 *
	 * @return string
	 */
	public static function tagline() {
		$tagline = function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'description' ) : '';
		return Sections::plain_text( $tagline );
	}

	/**
	 * Public post types that may appear in llms.txt (not attachment).
	 *
	 * @return array<int,string>
	 */
	public static function allowed_post_types() {
		if ( ! function_exists( 'get_post_types' ) ) {
			return array( 'post', 'page' );
		}
		$types = get_post_types( array( 'public' => true ), 'names' );
		if ( ! is_array( $types ) ) {
			return array( 'page' );
		}
		unset( $types['attachment'] );
		$names = array_values( $types );
		return $names ? $names : array( 'page' );
	}

	/**
	 * Whether a post type may be queried into the public file.
	 *
	 * @param string $type Post type.
	 * @return bool
	 */
	public static function is_allowed_post_type( $type ) {
		return in_array( $type, self::allowed_post_types(), true );
	}

	/**
	 * Store defaults when the option is missing.
	 *
	 * @return void
	 */
	public static function defaults_if_missing() {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults(), '', false );
		}
	}

	/**
	 * Decode entities in saved text and drop the removed llms-full.txt setting.
	 *
	 * @return void
	 */
	public static function upgrade_stored() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			return;
		}
		if ( isset( $stored['schema'] ) && (int) $stored['schema'] >= self::SCHEMA_VERSION ) {
			return;
		}
		if ( isset( $stored['summary'] ) && is_string( $stored['summary'] ) ) {
			$decoded = Sections::plain_text( $stored['summary'] );
			if ( $decoded !== $stored['summary'] ) {
				$stored['summary'] = $decoded;
			}
		}
		if ( isset( $stored['extra'] ) && is_string( $stored['extra'] ) ) {
			$decoded = Sections::decode_entities_preserve_breaks( $stored['extra'] );
			if ( $decoded !== $stored['extra'] ) {
				$stored['extra'] = $decoded;
			}
		}
		if ( array_key_exists( 'full_enabled', $stored ) ) {
			unset( $stored['full_enabled'] );
		}
		$stored['schema'] = self::SCHEMA_VERSION;
		update_option( self::OPTION, $stored, false );
	}

	/**
	 * Merged settings for the current site.
	 *
	 * @return array<string,mixed>
	 */
	public static function get() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return self::merge( $stored );
	}

	/**
	 * Sanitize and persist settings, then drop the llms.txt cache.
	 *
	 * @param array<string,mixed> $input Input.
	 * @return array<string,mixed>
	 */
	public static function save( $input ) {
		$clean = self::sanitize( $input );
		update_option( self::OPTION, $clean, false );
		Rewrite::clear_cache();
		return $clean;
	}

	/**
	 * Sanitize posted settings.
	 *
	 * @param array<string,mixed> $input Input.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$d                      = self::defaults();
		$out                    = $d;
		$out['summary']         = isset( $input['summary'] ) ? sanitize_text_field( (string) $input['summary'] ) : $d['summary'];
		$out['extra']           = isset( $input['extra'] ) ? sanitize_textarea_field( (string) $input['extra'] ) : '';
		$out['exclude_noindex'] = ! isset( $input['exclude_noindex'] ) ? true : ! empty( $input['exclude_noindex'] );
		if ( array_key_exists( 'use_cokama_llms', $input ) || ! empty( $input['use_cokama_llms_present'] ) ) {
			$out['use_cokama_llms'] = ! empty( $input['use_cokama_llms'] );
		} else {
			$stored                 = get_option( self::OPTION, array() );
			$out['use_cokama_llms'] = is_array( $stored ) ? ! empty( $stored['use_cokama_llms'] ) : $d['use_cokama_llms'];
		}
		if ( isset( $input['schema'] ) ) {
			$out['schema'] = max( 0, (int) $input['schema'] );
		}
		$preset = isset( $input['preset'] ) ? sanitize_key( (string) $input['preset'] ) : Crawlers::PRESET_ALLOW_ALL;
		if ( ! isset( Crawlers::presets()[ $preset ] ) ) {
			$preset = Crawlers::PRESET_ALLOW_ALL;
		}
		$out['preset'] = $preset;
		if ( Crawlers::PRESET_CUSTOM !== $preset ) {
			$out['crawlers'] = Crawlers::apply_preset( $preset );
		} else {
			$crawlers = array();
			$posted   = isset( $input['crawlers'] ) && is_array( $input['crawlers'] ) ? $input['crawlers'] : array();
			foreach ( array_keys( Crawlers::catalog() ) as $id ) {
				$val             = isset( $posted[ $id ] ) ? sanitize_key( (string) $posted[ $id ] ) : 'allow';
				$crawlers[ $id ] = ( 'block' === $val ) ? 'block' : 'allow';
			}
			$out['crawlers'] = $crawlers;
		}
		$out['sections'] = self::sanitize_sections( isset( $input['sections'] ) ? $input['sections'] : $d['sections'] );
		return $out;
	}

	/**
	 * Sanitize section rows and reject non-public post types.
	 *
	 * @param mixed $sections Sections.
	 * @return array<int,array<string,mixed>>
	 */
	private static function sanitize_sections( $sections ) {
		if ( ! is_array( $sections ) ) {
			return self::defaults()['sections'];
		}
		$out      = array();
		$allowed  = self::allowed_post_types();
		$fallback = in_array( 'page', $allowed, true ) ? 'page' : $allowed[0];
		foreach ( $sections as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$title = isset( $row['title'] ) ? sanitize_text_field( (string) $row['title'] ) : '';
			if ( '' === $title ) {
				continue;
			}
			$mode  = isset( $row['mode'] ) && 'manual' === $row['mode'] ? 'manual' : 'query';
			$items = array();
			if ( isset( $row['items'] ) && is_array( $row['items'] ) ) {
				foreach ( $row['items'] as $item ) {
					if ( ! is_array( $item ) ) {
						continue;
					}
					$url = isset( $item['url'] ) ? esc_url_raw( (string) $item['url'] ) : '';
					if ( '' === $url ) {
						continue;
					}
					$items[] = array(
						'url'         => $url,
						'title'       => isset( $item['title'] ) ? sanitize_text_field( (string) $item['title'] ) : '',
						'description' => isset( $item['description'] ) ? sanitize_text_field( (string) $item['description'] ) : '',
					);
				}
			}
			$type = isset( $row['post_type'] ) ? sanitize_key( (string) $row['post_type'] ) : $fallback;
			if ( ! in_array( $type, $allowed, true ) ) {
				$type = $fallback;
			}
			$out[] = array(
				'id'             => isset( $row['id'] ) ? sanitize_key( (string) $row['id'] ) : uniqid( 'sec', false ),
				'title'          => $title,
				'mode'           => $mode,
				'post_type'      => $type,
				'max'            => isset( $row['max'] ) ? max( 1, min( 50, (int) $row['max'] ) ) : 20,
				'top_level_only' => ! empty( $row['top_level_only'] ),
				'items'          => $items,
			);
		}
		return $out ? $out : self::defaults()['sections'];
	}

	/**
	 * Merge stored values onto defaults and drop the removed full-file flag.
	 *
	 * @param array<string,mixed> $stored Stored.
	 * @return array<string,mixed>
	 */
	private static function merge( $stored ) {
		unset( $stored['full_enabled'] );
		$d   = self::defaults();
		$out = array_merge( $d, $stored );
		unset( $out['full_enabled'] );
		if ( empty( $out['crawlers'] ) || ! is_array( $out['crawlers'] ) ) {
			$out['crawlers'] = $d['crawlers'];
		} else {
			$out['crawlers'] = array_merge( $d['crawlers'], $out['crawlers'] );
		}
		if ( empty( $out['sections'] ) || ! is_array( $out['sections'] ) ) {
			$out['sections'] = $d['sections'];
		}
		return $out;
	}
}
