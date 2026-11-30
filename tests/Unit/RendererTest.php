<?php
/**
 * llms.txt Markdown rendering.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Tests\Unit;

use IWorksIE\LlmsTxt\Support\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * @covers \IWorksIE\LlmsTxt\Support\Renderer
 */
final class RendererTest extends TestCase {

	/**
	 * Headings keep an interior hash and empty titles fall back to the URL.
	 *
	 * @return void
	 */
	public function test_format_and_escaping() {
		$out = Renderer::render(
			array(
				'summary' => 'A tagline with > carets',
				'extra'   => "Paragraph one.\nParagraph two.",
			),
			'Site [Name]',
			array(
				array(
					'title' => 'C# Training',
					'items' => array(
						array(
							'url'         => 'https://example.com/a(b)',
							'title'       => 'Hello [World]',
							'description' => 'First sentence.',
						),
						array(
							'url'   => 'https://example.com/empty',
							'title' => '',
						),
					),
				),
			)
		);
		$this->assertStringContainsString( "# Site [Name]\n", $out );
		$this->assertStringContainsString( "> A tagline with > carets\n", $out );
		$this->assertStringContainsString( "## C# Training\n", $out );
		$this->assertStringContainsString( '- [Hello \\[World\\]](https://example.com/a%28b%29): First sentence.', $out );
		$this->assertStringContainsString( '- [https://example.com/empty](https://example.com/empty)', $out );
		$this->assertStringNotContainsString( '- [](', $out );
		$this->assertStringEndsWith( "\n", $out );
	}

	/**
	 * A leading hash in a heading is escaped so it is not a deeper heading.
	 *
	 * @return void
	 */
	public function test_leading_hash_in_heading_is_escaped() {
		$out = Renderer::render( array(), '#oops', array() );
		$this->assertStringContainsString( "# \\#oops\n", $out );
	}
}
