<?php
/**
 * Presets and robots.txt extras (LT5, LT6).
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Tests\Unit;

use IWorksIE\LlmsTxt\Support\Crawlers;
use PHPUnit\Framework\TestCase;

/**
 * @covers \IWorksIE\LlmsTxt\Support\Crawlers
 */
final class CrawlersTest extends TestCase {

	/**
	 * @return void
	 */
	public function test_allow_all_adds_nothing() {
		$map = Crawlers::apply_preset( Crawlers::PRESET_ALLOW_ALL );
		foreach ( $map as $choice ) {
			$this->assertSame( 'allow', $choice );
		}
		$extra = Crawlers::extra_robots( array( 'crawlers' => $map ), '1' );
		$this->assertSame( '', $extra );
	}

	/**
	 * @return void
	 */
	public function test_block_training_preset() {
		$map = Crawlers::apply_preset( Crawlers::PRESET_BLOCK_TRAINING );
		foreach ( Crawlers::training_ids() as $id ) {
			$this->assertSame( 'block', $map[ $id ], $id );
		}
		$this->assertSame( 'block', $map['ClaudeBot'] );
		$this->assertSame( 'allow', $map['OAI-SearchBot'] );
		$this->assertSame( 'allow', $map['ChatGPT-User'] );
		$this->assertSame( 'allow', $map['Claude-SearchBot'] );
		$this->assertSame( 'allow', $map['Claude-User'] );
		$this->assertSame( 'allow', $map['PerplexityBot'] );
		$this->assertSame( 'allow', $map['Amazonbot'] );
		$extra = Crawlers::extra_robots( array( 'crawlers' => $map ), '1' );
		$this->assertStringContainsString( 'User-agent: GPTBot', $extra );
		$this->assertStringContainsString( 'Disallow: /', $extra );
		$this->assertStringNotContainsString( 'User-agent: ChatGPT-User', $extra );
	}

	/**
	 * @return void
	 */
	public function test_discourage_search_engines_blocks_all() {
		$map   = Crawlers::apply_preset( Crawlers::PRESET_ALLOW_ALL );
		$extra = Crawlers::extra_robots( array( 'crawlers' => $map ), '0' );
		$this->assertStringContainsString( 'User-agent: GPTBot', $extra );
		$this->assertStringContainsString( 'User-agent: ChatGPT-User', $extra );
	}
}
