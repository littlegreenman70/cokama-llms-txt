<?php
/**
 * Presets and robots.txt extras.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Tests\Unit;

use Cokama\LlmsTxt\Support\Crawlers;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Cokama\LlmsTxt\Support\Crawlers
 */
final class CrawlersTest extends TestCase {

	/**
	 * Allow-all adds no extra robots.txt lines when search engines are allowed.
	 *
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
	 * Block-training blocks trainers and leaves person-asked user agents allowed.
	 *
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
		$this->assertArrayHasKey( 'Perplexity-User', $map );
		$this->assertSame( 'allow', $map['Perplexity-User'] );
		$this->assertSame( 'allow', $map['Amazonbot'] );
		$extra = Crawlers::extra_robots( array( 'crawlers' => $map ), '1' );
		$this->assertStringContainsString( 'User-agent: GPTBot', $extra );
		$this->assertStringContainsString( 'Disallow: /', $extra );
		$this->assertStringNotContainsString( 'User-agent: ChatGPT-User', $extra );
	}

	/**
	 * Discouraging search engines adds Disallow for every listed AI crawler.
	 *
	 * @return void
	 */
	public function test_discourage_search_engines_blocks_all() {
		$map   = Crawlers::apply_preset( Crawlers::PRESET_ALLOW_ALL );
		$extra = Crawlers::extra_robots( array( 'crawlers' => $map ), '0' );
		$this->assertStringContainsString( 'User-agent: GPTBot', $extra );
		$this->assertStringContainsString( 'User-agent: ChatGPT-User', $extra );
	}

	/**
	 * Perplexity-User is a documented crawler, listed next to PerplexityBot.
	 *
	 * @return void
	 */
	public function test_catalog_includes_perplexity_user() {
		$catalog = Crawlers::catalog();
		$this->assertArrayHasKey( 'Perplexity-User', $catalog );
		$this->assertArrayHasKey( 'PerplexityBot', $catalog );
	}

	/**
	 * Full robots preview includes WordPress core lines plus extras.
	 *
	 * @return void
	 */
	public function test_full_robots_includes_core_file() {
		$map  = Crawlers::apply_preset( Crawlers::PRESET_ALLOW_ALL );
		$full = Crawlers::full_robots( array( 'crawlers' => $map ), '1' );
		$this->assertStringContainsString( 'User-agent: *', $full );
		$this->assertStringContainsString( 'Disallow: /wp-admin/', $full );
		$this->assertStringContainsString( 'Allow: /wp-admin/admin-ajax.php', $full );
	}
}
