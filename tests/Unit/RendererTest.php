<?php
/**
 * llms.txt rendering (LT2).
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
					'title' => 'Pages #1',
					'items' => array(
						array(
							'url'         => 'https://example.com/a(b)',
							'title'       => 'Hello [World]',
							'description' => 'First sentence.',
						),
					),
				),
			)
		);
		$this->assertStringContainsString( "# Site [Name]\n", $out );
		$this->assertStringContainsString( "> A tagline with > carets\n", $out );
		$this->assertStringContainsString( "## Pages 1\n", $out );
		$this->assertStringContainsString( '- [Hello \\[World\\]](https://example.com/a%28b%29): First sentence.', $out );
		$this->assertStringEndsWith( "\n", $out );
	}
}
