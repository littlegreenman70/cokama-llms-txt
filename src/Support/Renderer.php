<?php
/**
 * Render llms.txt as Markdown from settings, site name and resolved sections.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Support;

/**
 * Pure Markdown renderer for /llms.txt.
 */
final class Renderer {

	/**
	 * Render the file body.
	 *
	 * @param array<string,mixed>            $settings  Settings.
	 * @param string                         $site_name Site name.
	 * @param array<int,array<string,mixed>> $sections  Resolved sections with items.
	 * @return string
	 */
	public static function render( $settings, $site_name, $sections ) {
		$lines   = array();
		$lines[] = '# ' . self::escape_heading( (string) $site_name );
		$summary = isset( $settings['summary'] ) ? trim( (string) $settings['summary'] ) : '';
		if ( '' !== $summary ) {
			$lines[] = '> ' . self::escape_quote( $summary );
		}
		$extra = isset( $settings['extra'] ) ? trim( (string) $settings['extra'] ) : '';
		if ( '' !== $extra ) {
			$lines[] = '';
			$lines[] = self::escape_paragraph( $extra );
		}
		foreach ( $sections as $section ) {
			$title = isset( $section['title'] ) ? trim( (string) $section['title'] ) : '';
			$items = isset( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
			if ( '' === $title ) {
				continue;
			}
			$lines[] = '';
			$lines[] = '## ' . self::escape_heading( $title );
			foreach ( $items as $item ) {
				$url   = isset( $item['url'] ) ? (string) $item['url'] : '';
				$label = isset( $item['title'] ) ? (string) $item['title'] : '';
				$desc  = isset( $item['description'] ) ? (string) $item['description'] : '';
				if ( '' === $url ) {
					continue;
				}
				if ( '' === $label ) {
					$label = $url;
				}
				$line = '- [' . self::escape_link_text( $label ) . '](' . self::escape_url( $url ) . ')';
				if ( '' !== trim( $desc ) ) {
					$line .= ': ' . self::escape_paragraph( $desc );
				}
				$lines[] = $line;
			}
		}
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Escape a heading, keeping # inside the text (for example C# Training).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function escape_heading( $text ) {
		$text = str_replace( array( "\n", "\r" ), array( ' ', ' ' ), $text );
		if ( 0 === strpos( $text, '#' ) ) {
			$text = '\\' . $text;
		}
		return $text;
	}

	/**
	 * Flatten newlines in a blockquote line.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function escape_quote( $text ) {
		return str_replace( array( "\n", "\r" ), array( ' ', ' ' ), $text );
	}

	/**
	 * Normalise paragraph newlines.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function escape_paragraph( $text ) {
		return str_replace( array( "\r\n", "\r" ), "\n", $text );
	}

	/**
	 * Escape square brackets in link labels.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function escape_link_text( $text ) {
		$text = str_replace( array( '[', ']' ), array( '\\[', '\\]' ), $text );
		return str_replace( array( "\n", "\r" ), array( ' ', ' ' ), $text );
	}

	/**
	 * Percent-encode parentheses and spaces in URLs.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function escape_url( $url ) {
		return str_replace( array( '(', ')', ' ' ), array( '%28', '%29', '%20' ), $url );
	}
}
