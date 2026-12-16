<?php
/**
 * Known AI crawlers, presets, and robots.txt extra lines.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Support;

/**
 * Crawler catalog and robots.txt extras.
 */
final class Crawlers {

	const PRESET_ALLOW_ALL      = 'allow_all';
	const PRESET_BLOCK_TRAINING = 'block_training';
	const PRESET_BLOCK_ALL      = 'block_all';
	const PRESET_CUSTOM         = 'custom';

	/**
	 * Known crawlers shown on the AI crawlers screen.
	 *
	 * @return array<string,array{label:string,used_for:string}>
	 */
	public static function catalog() {
		return array(
			'GPTBot'             => array(
				'label'    => 'GPTBot',
				'used_for' => __( 'OpenAI training crawler', 'cokama-llms-txt' ),
			),
			'OAI-SearchBot'      => array(
				'label'    => 'OAI-SearchBot',
				'used_for' => __( 'OpenAI search indexing', 'cokama-llms-txt' ),
			),
			'ChatGPT-User'       => array(
				'label'    => 'ChatGPT-User',
				'used_for' => __( 'ChatGPT fetching a page when a person asks', 'cokama-llms-txt' ),
			),
			'ClaudeBot'          => array(
				'label'    => 'ClaudeBot',
				'used_for' => __( 'Anthropic training crawler', 'cokama-llms-txt' ),
			),
			'Claude-SearchBot'   => array(
				'label'    => 'Claude-SearchBot',
				'used_for' => __( 'Anthropic search indexing', 'cokama-llms-txt' ),
			),
			'Claude-User'        => array(
				'label'    => 'Claude-User',
				'used_for' => __( 'Claude fetching a page when a person asks', 'cokama-llms-txt' ),
			),
			'Google-Extended'    => array(
				'label'    => 'Google-Extended',
				'used_for' => __( 'Google Gemini / Vertex training', 'cokama-llms-txt' ),
			),
			'Applebot-Extended'  => array(
				'label'    => 'Applebot-Extended',
				'used_for' => __( 'Apple Intelligence training', 'cokama-llms-txt' ),
			),
			'PerplexityBot'      => array(
				'label'    => 'PerplexityBot',
				'used_for' => __( 'Perplexity search crawler', 'cokama-llms-txt' ),
			),
			'Perplexity-User'    => array(
				'label'    => 'Perplexity-User',
				'used_for' => __( 'Perplexity fetching a page when a person asks', 'cokama-llms-txt' ),
			),
			'CCBot'              => array(
				'label'    => 'CCBot',
				'used_for' => __( 'Common Crawl, used to train many models', 'cokama-llms-txt' ),
			),
			'Bytespider'         => array(
				'label'    => 'Bytespider',
				'used_for' => __( 'ByteDance training crawler', 'cokama-llms-txt' ),
			),
			'meta-externalagent' => array(
				'label'    => 'meta-externalagent',
				'used_for' => __( 'Meta AI training crawler', 'cokama-llms-txt' ),
			),
			'Amazonbot'          => array(
				'label'    => 'Amazonbot',
				'used_for' => __( 'Amazon search and training crawler', 'cokama-llms-txt' ),
			),
			'cohere-ai'          => array(
				'label'    => 'cohere-ai',
				'used_for' => __( 'Cohere training crawler', 'cokama-llms-txt' ),
			),
		);
	}

	/**
	 * Training crawlers blocked by the "Allow AI search but block training" preset.
	 *
	 * @return array<int,string>
	 */
	public static function training_ids() {
		return array(
			'GPTBot',
			'ClaudeBot',
			'Google-Extended',
			'Applebot-Extended',
			'CCBot',
			'Bytespider',
			'meta-externalagent',
			'cohere-ai',
		);
	}

	/**
	 * Preset ids and labels.
	 *
	 * @return array<string,string>
	 */
	public static function presets() {
		return array(
			self::PRESET_ALLOW_ALL      => __( 'Allow all', 'cokama-llms-txt' ),
			self::PRESET_BLOCK_TRAINING => __( 'Allow AI search but block training', 'cokama-llms-txt' ),
			self::PRESET_BLOCK_ALL      => __( 'Block all AI', 'cokama-llms-txt' ),
			self::PRESET_CUSTOM         => __( 'Custom', 'cokama-llms-txt' ),
		);
	}

	/**
	 * Map every crawler to allow or block for a named preset.
	 *
	 * @param string $preset Preset id.
	 * @return array<string,string>
	 */
	public static function apply_preset( $preset ) {
		$out = array();
		$ids = array_keys( self::catalog() );
		if ( self::PRESET_BLOCK_ALL === $preset ) {
			foreach ( $ids as $id ) {
				$out[ $id ] = 'block';
			}
			return $out;
		}
		if ( self::PRESET_BLOCK_TRAINING === $preset ) {
			$train = self::training_ids();
			foreach ( $ids as $id ) {
				$out[ $id ] = in_array( $id, $train, true ) ? 'block' : 'allow';
			}
			return $out;
		}
		foreach ( $ids as $id ) {
			$out[ $id ] = 'allow';
		}
		return $out;
	}

	/**
	 * Hook robots.txt filtering.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_filter( 'robots_txt', array( self::class, 'filter_robots' ), 20, 2 );
	}

	/**
	 * Append AI rules after WordPress's own output. Allow-all adds nothing (installing changes nothing).
	 *
	 * @param string $output      Current robots.txt.
	 * @param mixed  $blog_public blog_public option.
	 * @return string
	 */
	public static function filter_robots( $output, $blog_public ) {
		return $output . self::extra_robots( Settings::get(), (string) $blog_public );
	}

	/**
	 * Extra lines this plugin would add. Empty when every crawler is allowed and search engines are not discouraged.
	 *
	 * @param array<string,mixed> $settings    Settings.
	 * @param string              $blog_public blog_public ('1' or '0').
	 * @return string
	 */
	public static function extra_robots( $settings, $blog_public ) {
		$crawlers = isset( $settings['crawlers'] ) && is_array( $settings['crawlers'] ) ? $settings['crawlers'] : self::apply_preset( self::PRESET_ALLOW_ALL );
		if ( '0' === (string) $blog_public ) {
			$lines   = array();
			$lines[] = '';
			$lines[] = '# ' . __( 'Cokama llms.txt: search engines are discouraged on this site, so AI crawlers are asked not to fetch.', 'cokama-llms-txt' );
			foreach ( array_keys( self::catalog() ) as $id ) {
				$lines[] = 'User-agent: ' . $id;
				$lines[] = 'Disallow: /';
			}
			return implode( "\n", $lines ) . "\n";
		}
		$blocked = array();
		foreach ( $crawlers as $id => $choice ) {
			if ( 'block' === $choice && isset( self::catalog()[ $id ] ) ) {
				$blocked[] = $id;
			}
		}
		if ( ! $blocked ) {
			return '';
		}
		$lines   = array();
		$lines[] = '';
		$lines[] = '# ' . __( 'Cokama llms.txt: well-behaved crawlers follow robots.txt; others may not. This does not remove content already collected.', 'cokama-llms-txt' );
		foreach ( $blocked as $id ) {
			$lines[] = 'User-agent: ' . $id;
			$lines[] = 'Disallow: /';
		}
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * WordPress core robots.txt body before this plugin's extra lines.
	 *
	 * @param string $blog_public blog_public ('1' or '0').
	 * @return string
	 */
	public static function wordpress_core_robots( $blog_public ) {
		$output = "User-agent: *\n";
		if ( '0' === (string) $blog_public ) {
			$output .= "Disallow: /\n";
			return $output;
		}
		$site_url = function_exists( 'site_url' ) ? wp_parse_url( site_url() ) : array();
		$path     = ( is_array( $site_url ) && ! empty( $site_url['path'] ) ) ? $site_url['path'] : '';
		$output  .= 'Disallow: ' . $path . "/wp-admin/\n";
		$output  .= 'Allow: ' . $path . "/wp-admin/admin-ajax.php\n";
		return $output;
	}

	/**
	 * Full robots.txt this plugin would produce (core file plus extra lines).
	 *
	 * @param array<string,mixed> $settings    Settings.
	 * @param string              $blog_public blog_public ('1' or '0').
	 * @return string
	 */
	public static function full_robots( $settings, $blog_public ) {
		return self::wordpress_core_robots( $blog_public ) . self::extra_robots( $settings, $blog_public );
	}
}
