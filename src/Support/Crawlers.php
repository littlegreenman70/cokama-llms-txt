<?php
/**
 * Known AI crawlers, presets, and robots.txt output (LT5, LT6, LT7).
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Support;

/**
 * Crawler catalog.
 */
final class Crawlers {

	const PRESET_ALLOW_ALL      = 'allow_all';
	const PRESET_BLOCK_TRAINING = 'block_training';
	const PRESET_BLOCK_ALL      = 'block_all';
	const PRESET_CUSTOM         = 'custom';

	/**
	 * @return array<string,array{label:string,used_for:string}>
	 */
	public static function catalog() {
		return array(
			'GPTBot'             => array(
				'label'    => 'GPTBot',
				'used_for' => __( 'OpenAI training crawler', 'iworksie-llms-txt' ),
			),
			'OAI-SearchBot'      => array(
				'label'    => 'OAI-SearchBot',
				'used_for' => __( 'OpenAI search indexing', 'iworksie-llms-txt' ),
			),
			'ChatGPT-User'       => array(
				'label'    => 'ChatGPT-User',
				'used_for' => __( 'ChatGPT fetching a page when a person asks', 'iworksie-llms-txt' ),
			),
			'ClaudeBot'          => array(
				'label'    => 'ClaudeBot',
				'used_for' => __( 'Anthropic training crawler', 'iworksie-llms-txt' ),
			),
			'Claude-SearchBot'   => array(
				'label'    => 'Claude-SearchBot',
				'used_for' => __( 'Anthropic search indexing', 'iworksie-llms-txt' ),
			),
			'Claude-User'        => array(
				'label'    => 'Claude-User',
				'used_for' => __( 'Claude fetching a page when a person asks', 'iworksie-llms-txt' ),
			),
			'Google-Extended'    => array(
				'label'    => 'Google-Extended',
				'used_for' => __( 'Google Gemini / Vertex training', 'iworksie-llms-txt' ),
			),
			'Applebot-Extended'  => array(
				'label'    => 'Applebot-Extended',
				'used_for' => __( 'Apple Intelligence training', 'iworksie-llms-txt' ),
			),
			'PerplexityBot'      => array(
				'label'    => 'PerplexityBot',
				'used_for' => __( 'Perplexity search crawler', 'iworksie-llms-txt' ),
			),
			'CCBot'              => array(
				'label'    => 'CCBot',
				'used_for' => __( 'Common Crawl, used to train many models', 'iworksie-llms-txt' ),
			),
			'Bytespider'         => array(
				'label'    => 'Bytespider',
				'used_for' => __( 'ByteDance training crawler', 'iworksie-llms-txt' ),
			),
			'meta-externalagent' => array(
				'label'    => 'meta-externalagent',
				'used_for' => __( 'Meta AI training crawler', 'iworksie-llms-txt' ),
			),
			'Amazonbot'          => array(
				'label'    => 'Amazonbot',
				'used_for' => __( 'Amazon search and training crawler', 'iworksie-llms-txt' ),
			),
			'cohere-ai'          => array(
				'label'    => 'cohere-ai',
				'used_for' => __( 'Cohere training crawler', 'iworksie-llms-txt' ),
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
	 * @return array<string,string>
	 */
	public static function presets() {
		return array(
			self::PRESET_ALLOW_ALL      => __( 'Allow all', 'iworksie-llms-txt' ),
			self::PRESET_BLOCK_TRAINING => __( 'Allow AI search but block training', 'iworksie-llms-txt' ),
			self::PRESET_BLOCK_ALL      => __( 'Block all AI', 'iworksie-llms-txt' ),
			self::PRESET_CUSTOM         => __( 'Custom', 'iworksie-llms-txt' ),
		);
	}

	/**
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
			$lines[] = '# iWorks.ie llms.txt: search engines are discouraged on this site, so AI crawlers are asked not to fetch.';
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
		$lines[] = '# iWorks.ie llms.txt: well-behaved crawlers follow robots.txt; others may not. This does not remove content already collected.';
		foreach ( $blocked as $id ) {
			$lines[] = 'User-agent: ' . $id;
			$lines[] = 'Disallow: /';
		}
		return implode( "\n", $lines ) . "\n";
	}
}
