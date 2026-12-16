<?php
/**
 * Prompt 16 fixes: extra migration, shortcodes, home duplicate, conflicts, noindex, descriptions, save.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Tests\Integration;

use Cokama\LlmsTxt\Admin\Screens;
use Cokama\LlmsTxt\Plugin;
use Cokama\LlmsTxt\Support\Conflicts;
use Cokama\LlmsTxt\Support\Crawlers;
use Cokama\LlmsTxt\Support\Sections;
use Cokama\LlmsTxt\Support\Settings;
use WP_UnitTestCase;

/**
 * @covers \Cokama\LlmsTxt\Support\Settings
 * @covers \Cokama\LlmsTxt\Support\Sections
 * @covers \Cokama\LlmsTxt\Support\Conflicts
 * @covers \Cokama\LlmsTxt\Admin\Screens
 */
final class LlmsFixesTest extends WP_UnitTestCase {

	/**
	 * Extra text keeps line breaks and is migrated only once.
	 *
	 * @return void
	 */
	public function test_upgrade_stored_preserves_extra_line_breaks_once() {
		update_option(
			'cokama_ll_settings',
			array(
				'summary' => 'One line',
				'extra'   => "Line 1&amp;\n\nLine 2",
			)
		);
		Settings::upgrade_stored();
		$stored = get_option( 'cokama_ll_settings' );
		$this->assertSame( "Line 1&\n\nLine 2", $stored['extra'] );

		$stored['extra'] = "Keep\nbreaks";
		update_option( 'cokama_ll_settings', $stored );
		Settings::upgrade_stored();
		$again = get_option( 'cokama_ll_settings' );
		$this->assertSame( "Keep\nbreaks", $again['extra'] );
	}

	/**
	 * Shortcodes leave the public description; ordinary brackets stay.
	 *
	 * @return void
	 */
	public function test_short_description_strips_shortcodes_keeps_brackets() {
		add_shortcode(
			'gallery',
			static function () {
				return 'GALLERY_OUTPUT';
			}
		);
		$post               = new \WP_Post( (object) array() );
		$post->post_excerpt = '';
		$post->post_content = 'Hello [gallery ids="1"] and [contact-form-7 id="9"] then [World] and [2024].';
		$out                = Sections::short_description( $post );
		$this->assertStringNotContainsString( '[gallery', $out );
		$this->assertStringNotContainsString( '[contact-form-7', $out );
		$this->assertStringNotContainsString( 'GALLERY_OUTPUT', $out );
		$this->assertStringContainsString( '[World]', $out );
		$this->assertStringContainsString( '[2024]', $out );
	}

	/**
	 * A static front page is not listed again among top-level pages.
	 *
	 * @return void
	 */
	public function test_query_items_skips_static_front_page() {
		$this->set_permalink_structure( '/%postname%/' );
		$front = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_title'  => 'Front Unique',
				'post_status' => 'publish',
				'post_parent' => 0,
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_title'  => 'About Unique',
				'post_status' => 'publish',
				'post_parent' => 0,
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $front );
		$items = Sections::query_items(
			array(
				'post_type'      => 'page',
				'max'            => 20,
				'top_level_only' => true,
			),
			false
		);
		$titles = array();
		foreach ( $items as $item ) {
			$titles[] = $item['title'];
		}
		$front_hits = 0;
		foreach ( $titles as $title ) {
			if ( false !== strpos( $title, 'Front Unique' ) ) {
				$front_hits++;
			}
		}
		$this->assertSame( 0, $front_hits );
		$this->assertContains( 'About Unique', $titles );
	}

	/**
	 * AIOSEO and SEOPress are conflicts only when their llms.txt feature is on.
	 *
	 * @return void
	 */
	public function test_aioseo_and_seopress_conflict_only_when_llms_enabled() {
		if ( ! defined( 'AIOSEO_VERSION' ) ) {
			define( 'AIOSEO_VERSION', '1.0-test' );
		}
		if ( ! defined( 'SEOPRESS_VERSION' ) ) {
			define( 'SEOPRESS_VERSION', '1.0-test' );
		}
		update_option( 'aioseo_options', wp_json_encode( array( 'sitemap' => array( 'llms' => array( 'enable' => false ) ) ) ) );
		update_option( 'seopress_toggle', array() );
		update_option( 'seopress_pro_option_name', array() );
		$this->assertSame( '', Conflicts::other_plugin() );

		update_option( 'aioseo_options', wp_json_encode( array( 'sitemap' => array( 'llms' => array( 'enable' => true ) ) ) ) );
		$this->assertSame( 'All in One SEO', Conflicts::other_plugin() );

		update_option( 'aioseo_options', wp_json_encode( array( 'sitemap' => array( 'llms' => array( 'enable' => false ) ) ) ) );
		update_option( 'seopress_toggle', array( 'toggle-llms' => '1' ) );
		$this->assertSame( 'SEOPress', Conflicts::other_plugin() );
	}

	/**
	 * Noindex is applied before the max cap, including Yoast post-type noindex.
	 *
	 * @return void
	 */
	public function test_noindex_applied_before_max_and_yoast_post_type() {
		$keep = array();
		$skip = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$skip[] = self::factory()->post->create(
				array(
					'post_type'    => 'post',
					'post_title'   => 'Skip ' . $i,
					'post_status'  => 'publish',
					'post_date'    => gmdate( 'Y-m-d H:i:s', time() - $i ),
				)
			);
		}
		for ( $i = 0; $i < 2; $i++ ) {
			$keep[] = self::factory()->post->create(
				array(
					'post_type'    => 'post',
					'post_title'   => 'Keep ' . $i,
					'post_status'  => 'publish',
					'post_date'    => gmdate( 'Y-m-d H:i:s', time() - 10 - $i ),
				)
			);
		}
		foreach ( $skip as $id ) {
			update_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', '1' );
		}
		$items  = Sections::query_items( array( 'post_type' => 'post', 'max' => 2 ), true );
		$titles = wp_list_pluck( $items, 'title' );
		$this->assertCount( 2, $items );
		foreach ( $titles as $title ) {
			$this->assertStringStartsWith( 'Keep ', $title );
		}

		update_option( 'wpseo_titles', array( 'noindex-post' => true ) );
		$typed = Sections::query_items( array( 'post_type' => 'post', 'max' => 20 ), true );
		$this->assertSame( array(), $typed );
	}

	/**
	 * Descriptions keep spaces between blocks, truncate on words, and cap long excerpts.
	 *
	 * @return void
	 */
	public function test_descriptions_spacing_word_boundary_and_excerpt_cap() {
		$post               = new \WP_Post( (object) array() );
		$post->post_excerpt = '';
		$post->post_content = '<p>Hello</p><p>World from the site.</p>';
		$spaced             = Sections::short_description( $post );
		$this->assertStringContainsString( 'Hello World', $spaced );

		$long = 'alpha beta gamma delta epsilon zeta eta theta iota kappa lambda mu nu xi omicron pi rho sigma tau upsilon phi chi psi omega extra words beyond the cap here and then still more filler so the excerpt is longer than one hundred and sixty characters';
		$post->post_excerpt   = $long;
		$post->post_content   = '';
		$capped               = Sections::short_description( $post );
		$this->assertLessThanOrEqual( 180, strlen( $capped ) );
		$this->assertNotSame( $long, $capped );
		$this->assertMatchesRegularExpression( '/…$|\s\S+$/u', $capped );
	}

	/**
	 * Saving the llms form without the override checkbox keeps the stored value.
	 *
	 * @return void
	 */
	public function test_save_does_not_reset_use_instead_when_checkbox_absent() {
		Plugin::instance()->boot();
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		$current                     = Settings::defaults();
		$current['use_cokama_llms']  = true;
		$current['extra']            = 'Keep me';
		Settings::save( $current );

		$_POST                       = array();
		$_POST['_wpnonce']           = wp_create_nonce( 'cokama_ll_save' );
		$_REQUEST['_wpnonce']        = $_POST['_wpnonce'];
		$_POST['cokama_ll_tab']      = 'llms';
		$_POST['summary']            = 'Updated summary';
		$_POST['extra']              = 'Keep me';
		$_POST['exclude_noindex']    = '1';
		$_POST['sections']           = $current['sections'];
		add_filter(
			'wp_redirect',
			static function () {
				throw new \WPDieException( 'redirect' );
			}
		);
		try {
			( new Screens( Plugin::instance()->core() ) )->save();
		} catch ( \WPDieException $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Redirect after save.
		}
		$saved = Settings::get();
		$this->assertTrue( $saved['use_cokama_llms'] );
		$this->assertSame( 'Updated summary', $saved['summary'] );
	}

	/**
	 * The crawler form's first submit control is Save, not a preset.
	 *
	 * @return void
	 */
	public function test_robots_form_first_submit_saves_current_choices() {
		Plugin::instance()->boot();
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		$_GET['tab']      = 'robots';
		$_GET['_wpnonce'] = wp_create_nonce( 'cokama_ll_tab' );
		ob_start();
		( new Screens( Plugin::instance()->core() ) )->render();
		$html = ob_get_clean();
		unset( $_GET['tab'], $_GET['_wpnonce'] );
		if ( ! preg_match( '/id="cokama-ll-robots-form"(.*?)<\/form>/s', $html, $m ) ) {
			$this->fail( 'robots form missing' );
		}
		$form = $m[1];
		if ( ! preg_match( '/<(button|input)[^>]*type="submit"[^>]*>/i', $form, $btn ) ) {
			$this->fail( 'no submit in robots form' );
		}
		$this->assertStringNotContainsString( 'name="preset"', $btn[0] );
		$this->assertStringNotContainsString( 'allow_all', $btn[0] );
	}
}
