<?php
/**
 * Admin preview script: debounce, stale responses, expired session, override checkbox.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
final class AdminJsTest extends TestCase {

	/**
	 * Preview is debounced, stale responses are ignored, and session expiry is exact.
	 *
	 * @return void
	 */
	public function test_preview_debounce_stale_and_expired_session() {
		$js = file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/admin.js' );
		$this->assertIsString( $js );
		$this->assertStringContainsString( 'window.setTimeout(runPreview, 300)', $js );
		$this->assertStringContainsString( 'if (seq !== previewSeq)', $js );
		$this->assertStringContainsString( "jqXHR.responseText.trim() === '-1'", $js );
		$this->assertStringNotContainsString( "indexOf('-1')", $js );
		$this->assertStringContainsString( 'if (form.use_cokama_llms)', $js );
		$this->assertStringNotContainsString( 'use_cokama_llms: form.use_cokama_llms ? form.use_cokama_llms.checked : false', $js );
	}
}
