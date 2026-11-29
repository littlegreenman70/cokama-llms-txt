<?php
/**
 * Stored settings. Allow-all crawlers and no extra robots.txt lines until the user chooses.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Support;

/**
 * Options.
 */
final class Settings {

	const OPTION = 'iwiell_settings';

	/**
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		$crawlers = array();
		foreach ( array_keys( Crawlers::catalog() ) as $id ) {
			$crawlers[ $id ] = 'allow';
		}
		$tagline = '';
		if ( function_exists( 'get_bloginfo' ) ) {
			$tagline = (string) get_bloginfo( 'description', 'display' );
		}
		return array(
			'summary'         => $tagline,
			'extra'           => '',
			'full_enabled'    => false,
			'exclude_noindex' => true,
			'use_iworks_llms' => false,
			'preset'          => Crawlers::PRESET_ALLOW_ALL,
			'crawlers'        => $crawlers,
			'sections'        => array(
				array(
					'id'             => 'pages',
					'title'          => 'Pages',
					'mode'           => 'query',
					'post_type'      => 'page',
					'max'            => 20,
					'top_level_only' => true,
					'items'          => array(),
				),
				array(
					'id'             => 'posts',
					'title'          => 'Posts',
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
	 * @return void
	 */
	public static function defaults_if_missing() {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults(), '', false );
		}
	}

	/**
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
	 * @param array<string,mixed> $input Input.
	 * @return array<string,mixed>
	 */
	public static function save( $input ) {
		$clean = self::sanitize( $input );
		update_option( self::OPTION, $clean, false );
		return $clean;
	}

	/**
	 * @param array<string,mixed> $input Input.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$d                      = self::defaults();
		$out                    = $d;
		$out['summary']         = isset( $input['summary'] ) ? sanitize_text_field( (string) $input['summary'] ) : $d['summary'];
		$out['extra']           = isset( $input['extra'] ) ? sanitize_textarea_field( (string) $input['extra'] ) : '';
		$out['full_enabled']    = ! empty( $input['full_enabled'] );
		$out['exclude_noindex'] = ! isset( $input['exclude_noindex'] ) ? true : ! empty( $input['exclude_noindex'] );
		$out['use_iworks_llms'] = ! empty( $input['use_iworks_llms'] );
		$preset                 = isset( $input['preset'] ) ? sanitize_key( (string) $input['preset'] ) : Crawlers::PRESET_ALLOW_ALL;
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
	 * @param mixed $sections Sections.
	 * @return array<int,array<string,mixed>>
	 */
	private static function sanitize_sections( $sections ) {
		if ( ! is_array( $sections ) ) {
			return self::defaults()['sections'];
		}
		$out = array();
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
			$out[] = array(
				'id'             => isset( $row['id'] ) ? sanitize_key( (string) $row['id'] ) : uniqid( 'sec', false ),
				'title'          => $title,
				'mode'           => $mode,
				'post_type'      => isset( $row['post_type'] ) ? sanitize_key( (string) $row['post_type'] ) : 'page',
				'max'            => isset( $row['max'] ) ? max( 1, min( 50, (int) $row['max'] ) ) : 20,
				'top_level_only' => ! empty( $row['top_level_only'] ),
				'items'          => $items,
			);
		}
		return $out ? $out : self::defaults()['sections'];
	}

	/**
	 * @param array<string,mixed> $stored Stored.
	 * @return array<string,mixed>
	 */
	private static function merge( $stored ) {
		$d   = self::defaults();
		$out = array_merge( $d, $stored );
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
