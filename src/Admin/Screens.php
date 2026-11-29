<?php
/**
 * Admin screens (LT1–LT7).
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Admin;

use IWorksIE\LlmsTxt\Support\Conflicts;
use IWorksIE\LlmsTxt\Support\Crawlers;
use IWorksIE\LlmsTxt\Support\Renderer;
use IWorksIE\LlmsTxt\Support\Rewrite;
use IWorksIE\LlmsTxt\Support\Sections;
use IWorksIE\LlmsTxt\Support\Settings;
use IWorksIE\LlmsTxt\Vendor\IWorksIE\Core\Core;

/**
 * Pages.
 */
final class Screens {

	/**
	 * @var Core
	 */
	private $core;

	/**
	 * @param Core $core Core.
	 */
	public function __construct( Core $core ) {
		$this->core = $core;
	}

	/**
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_post_iwiell_save', array( $this, 'save' ) );
	}

	/**
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'iworksie-llms-txt' ) );
		}
		$this->core->page()->render(
			array(
				'title'   => (string) $this->core->config( 'name' ),
				'version' => (string) $this->core->config( 'version' ),
				'tagline' => (string) $this->core->config( 'tagline' ),
				'tabs'    => array(
					'llms'   => __( 'llms.txt', 'iworksie-llms-txt' ),
					'robots' => __( 'AI crawlers', 'iworksie-llms-txt' ),
				),
			),
			function ( $active ) {
				if ( 'robots' === $active ) {
					$this->render_robots();
				} else {
					$this->render_llms();
				}
			}
		);
	}

	/**
	 * @return void
	 */
	private function render_llms() {
		$s         = Settings::get();
		$conflicts = Conflicts::all();
		$serving   = Conflicts::should_serve( $s );
		$name      = (string) get_bloginfo( 'name', 'display' );
		$preview   = Renderer::render( $s, $name, Sections::resolve( $s ) );
		echo '<div class="notice notice-error" id="iwiell-error" hidden></div>';
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Well-behaved crawlers follow robots.txt; others may not. This plugin does not remove content already collected, and it does not lock anything.', 'iworksie-llms-txt' ) . '</p></div>';
		foreach ( $conflicts as $row ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( $row['message'] ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="iwiell-llms-form">';
		echo '<input type="hidden" name="action" value="iwiell_save" />';
		echo '<input type="hidden" name="iwiell_tab" value="llms" />';
		wp_nonce_field( 'iwiell_save' );
		echo '<p><label>' . esc_html__( 'One-line summary', 'iworksie-llms-txt' ) . '<br />';
		echo '<input type="text" class="large-text" name="summary" value="' . esc_attr( (string) $s['summary'] ) . '" placeholder="' . esc_attr( (string) get_bloginfo( 'description', 'display' ) ) . '" /></label></p>';
		echo '<p><label>' . esc_html__( 'Optional paragraph', 'iworksie-llms-txt' ) . '<br />';
		echo '<textarea class="large-text" rows="3" name="extra">' . esc_textarea( (string) $s['extra'] ) . '</textarea></label></p>';
		$noindex_attr = checked( ! empty( $s['exclude_noindex'] ), true, false );
		$full_attr    = checked( ! empty( $s['full_enabled'] ), true, false );
		$use_attr     = checked( ! empty( $s['use_iworks_llms'] ), true, false );
		echo '<p><label><input type="checkbox" name="exclude_noindex" value="1"' . $noindex_attr . ' /> ' . esc_html__( 'Exclude pages and posts marked noindex in Yoast or Rank Math (on by default).', 'iworksie-llms-txt' ) . '</label></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><label><input type="checkbox" name="full_enabled" value="1"' . $full_attr . ' /> ' . esc_html__( 'Also serve /llms-full.txt (off by default).', 'iworksie-llms-txt' ) . '</label></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $conflicts ) {
			echo '<p><label><input type="checkbox" name="use_iworks_llms" value="1"' . $use_attr . ' /> ' . esc_html__( 'Use iWorks.ie\'s instead', 'iworksie-llms-txt' ) . '</label></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '<h2>' . esc_html__( 'Sections', 'iworksie-llms-txt' ) . '</h2>';
		echo '<div id="iwiell-sections">';
		foreach ( $s['sections'] as $i => $section ) {
			$this->render_section_row( $i, $section );
		}
		echo '</div>';
		echo '<p><button type="button" class="button" id="iwiell-add-section">' . esc_html__( 'Add section', 'iworksie-llms-txt' ) . '</button></p>';
		echo '<h2>' . esc_html__( 'Preview of llms.txt', 'iworksie-llms-txt' ) . '</h2>';
		echo '<pre id="iwiell-llms-preview" class="iwiell-preview">' . esc_html( $preview ) . '</pre>';
		if ( $serving ) {
			echo '<p><a href="' . esc_url( home_url( '/llms.txt' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View your llms.txt', 'iworksie-llms-txt' ) . '</a></p>';
		} else {
			echo '<p>' . esc_html__( 'This plugin is not serving /llms.txt yet (see the warnings above).', 'iworksie-llms-txt' ) . '</p>';
		}
		submit_button( __( 'Save llms.txt', 'iworksie-llms-txt' ) );
		echo '</form>';
	}

	/**
	 * @param int                 $i Index.
	 * @param array<string,mixed> $section Section.
	 * @return void
	 */
	private function render_section_row( $i, $section ) {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		echo '<div class="iwiell-section">';
		echo '<p><label>' . esc_html__( 'Section title', 'iworksie-llms-txt' ) . ' <input type="text" name="sections[' . esc_attr( (string) $i ) . '][title]" value="' . esc_attr( (string) $section['title'] ) . '" /></label> ';
		echo '<button type="button" class="button-link iwiell-remove-section">' . esc_html__( 'Remove', 'iworksie-llms-txt' ) . '</button></p>';
		$mode_query  = selected( $section['mode'], 'query', false );
		$mode_manual = selected( $section['mode'], 'manual', false );
		echo '<p><label>' . esc_html__( 'Source', 'iworksie-llms-txt' ) . ' <select name="sections[' . esc_attr( (string) $i ) . '][mode]">';
		echo '<option value="query"' . $mode_query . '>' . esc_html__( 'From a post type', 'iworksie-llms-txt' ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<option value="manual"' . $mode_manual . '>' . esc_html__( 'Manual links', 'iworksie-llms-txt' ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</select></label> ';
		echo '<label>' . esc_html__( 'Post type', 'iworksie-llms-txt' ) . ' <select name="sections[' . esc_attr( (string) $i ) . '][post_type]">';
		foreach ( $types as $type ) {
			$type_sel = selected( $section['post_type'], $type->name, false );
			echo '<option value="' . esc_attr( $type->name ) . '"' . $type_sel . '>' . esc_html( $type->labels->singular_name ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</select></label></p>';
		echo '<input type="hidden" name="sections[' . esc_attr( (string) $i ) . '][id]" value="' . esc_attr( (string) $section['id'] ) . '" />';
		echo '<input type="hidden" name="sections[' . esc_attr( (string) $i ) . '][max]" value="' . esc_attr( (string) $section['max'] ) . '" />';
		if ( ! empty( $section['top_level_only'] ) ) {
			echo '<input type="hidden" name="sections[' . esc_attr( (string) $i ) . '][top_level_only]" value="1" />';
		}
		if ( ! empty( $section['items'] ) && is_array( $section['items'] ) ) {
			foreach ( $section['items'] as $j => $item ) {
				echo '<p>' . esc_html__( 'Link', 'iworksie-llms-txt' ) . ' <input type="url" name="sections[' . esc_attr( (string) $i ) . '][items][' . esc_attr( (string) $j ) . '][url]" value="' . esc_attr( (string) $item['url'] ) . '" placeholder="' . esc_attr( home_url( '/' ) ) . '" /> ';
				echo '<input type="text" name="sections[' . esc_attr( (string) $i ) . '][items][' . esc_attr( (string) $j ) . '][title]" value="' . esc_attr( (string) $item['title'] ) . '" /> ';
				echo '<input type="text" name="sections[' . esc_attr( (string) $i ) . '][items][' . esc_attr( (string) $j ) . '][description]" value="' . esc_attr( (string) $item['description'] ) . '" /></p>';
			}
		}
		echo '<p><button type="button" class="button-link iwiell-add-link">' . esc_html__( 'Add link', 'iworksie-llms-txt' ) . '</button></p>';
		echo '</div>';
	}

	/**
	 * @return void
	 */
	private function render_robots() {
		$s      = Settings::get();
		$public = (string) get_option( 'blog_public', '1' );
		$extra  = Crawlers::extra_robots( $s, $public );
		$live   = home_url( '/robots.txt' );
		echo '<div class="notice notice-error" id="iwiell-error" hidden></div>';
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Well-behaved crawlers follow robots.txt; others may not. This does not remove content already collected. Installing this plugin with “Allow all” adds no extra robots.txt lines.', 'iworksie-llms-txt' ) . '</p></div>';
		if ( '0' === $public ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Search engines are discouraged on this site (Settings → Reading). AI crawlers are asked not to fetch either.', 'iworksie-llms-txt' ) . '</p></div>';
		}
		if ( Conflicts::physical_robots() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'A physical robots.txt file exists in the site root, so these rules will not appear on the live file.', 'iworksie-llms-txt' ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="iwiell-robots-form">';
		echo '<input type="hidden" name="action" value="iwiell_save" />';
		echo '<input type="hidden" name="iwiell_tab" value="robots" />';
		wp_nonce_field( 'iwiell_save' );
		echo '<p>';
		foreach ( Crawlers::presets() as $id => $label ) {
			if ( Crawlers::PRESET_CUSTOM === $id ) {
				continue;
			}
			echo '<button type="submit" class="button" name="preset" value="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</button> ';
		}
		echo '</p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Crawler', 'iworksie-llms-txt' ) . '</th><th>' . esc_html__( 'Used for', 'iworksie-llms-txt' ) . '</th><th>' . esc_html__( 'Allow', 'iworksie-llms-txt' ) . '</th><th>' . esc_html__( 'Block', 'iworksie-llms-txt' ) . '</th></tr></thead><tbody>';
		foreach ( Crawlers::catalog() as $id => $row ) {
			$choice = isset( $s['crawlers'][ $id ] ) ? $s['crawlers'][ $id ] : 'allow';
			echo '<tr><td><code>' . esc_html( $row['label'] ) . '</code></td><td>' . esc_html( $row['used_for'] ) . '</td>';
			$allow_attr = checked( $choice, 'allow', false );
			$block_attr = checked( $choice, 'block', false );
			echo '<td><input type="radio" name="crawlers[' . esc_attr( $id ) . ']" value="allow"' . $allow_attr . ' /></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<td><input type="radio" name="crawlers[' . esc_attr( $id ) . ']" value="block"' . $block_attr . ' /></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</tbody></table>';
		echo '<input type="hidden" name="preset_after" value="' . esc_attr( Crawlers::PRESET_CUSTOM ) . '" />';
		echo '<h2>' . esc_html__( 'Extra lines this plugin would add to robots.txt', 'iworksie-llms-txt' ) . '</h2>';
		echo '<pre id="iwiell-robots-preview" class="iwiell-preview">' . esc_html( $extra ? $extra : __( '(none. Allow all adds no extra lines.)', 'iworksie-llms-txt' ) ) . '</pre>';
		echo '<p><a href="' . esc_url( $live ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View the live robots.txt', 'iworksie-llms-txt' ) . '</a></p>';
		submit_button( __( 'Save crawler rules', 'iworksie-llms-txt' ) );
		echo '</form>';
	}

	/**
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'iworksie-llms-txt' ) );
		}
		check_admin_referer( 'iwiell_save' );
		$current = Settings::get();
		$tab     = isset( $_POST['iwiell_tab'] ) ? sanitize_key( wp_unslash( (string) $_POST['iwiell_tab'] ) ) : 'llms';
		if ( 'robots' === $tab ) {
			$preset = '';
			if ( isset( $_POST['preset'] ) ) {
				$preset = sanitize_key( wp_unslash( (string) $_POST['preset'] ) );
			}
			if ( $preset && isset( Crawlers::presets()[ $preset ] ) && Crawlers::PRESET_CUSTOM !== $preset ) {
				$current['preset']   = $preset;
				$current['crawlers'] = Crawlers::apply_preset( $preset );
			} else {
				$current['preset']   = Crawlers::PRESET_CUSTOM;
				$posted              = isset( $_POST['crawlers'] ) ? wp_unslash( $_POST['crawlers'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$current['crawlers'] = is_array( $posted ) ? $posted : array();
			}
		} else {
			$current['summary']         = isset( $_POST['summary'] ) ? wp_unslash( (string) $_POST['summary'] ) : $current['summary']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$current['extra']           = isset( $_POST['extra'] ) ? wp_unslash( (string) $_POST['extra'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$current['exclude_noindex'] = ! empty( $_POST['exclude_noindex'] );
			$current['full_enabled']    = ! empty( $_POST['full_enabled'] );
			$current['use_iworks_llms'] = ! empty( $_POST['use_iworks_llms'] );
			$sections                   = isset( $_POST['sections'] ) ? wp_unslash( $_POST['sections'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$current['sections']        = is_array( $sections ) ? $sections : $current['sections'];
		}
		Settings::save( $current );
		Rewrite::register();
		flush_rewrite_rules( false );
		wp_safe_redirect( admin_url( 'admin.php?page=iworksie-llms-txt&tab=' . $tab . '&saved=1' ) );
		exit;
	}
}
