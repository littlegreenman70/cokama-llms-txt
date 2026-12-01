<?php
/**
 * Admin screens for llms.txt sections and AI crawler rules.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Admin;

use Cokama\LlmsTxt\Support\Conflicts;
use Cokama\LlmsTxt\Support\Crawlers;
use Cokama\LlmsTxt\Support\Renderer;
use Cokama\LlmsTxt\Support\Sections;
use Cokama\LlmsTxt\Support\Settings;
use Cokama\LlmsTxt\Vendor\Cokama\Core\Core;

/**
 * Renders the llms.txt and AI crawlers admin pages.
 */
final class Screens {

	/**
	 * Shared tools-core instance.
	 *
	 * @var Core
	 */
	private $core;

	/**
	 * Store the shared core.
	 *
	 * @param Core $core Core.
	 */
	public function __construct( Core $core ) {
		$this->core = $core;
	}

	/**
	 * Hook the save handler.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_post_cokama_ll_save', array( $this, 'save' ) );
	}

	/**
	 * Render the plugin admin page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'cokama-llms-txt' ) );
		}
		$this->core->page()->render(
			array(
				'title'   => (string) $this->core->config( 'name' ),
				'version' => (string) $this->core->config( 'version' ),
				'tagline' => (string) $this->core->config( 'tagline' ),
				'tabs'    => array(
					'llms'   => __( 'llms.txt', 'cokama-llms-txt' ),
					'robots' => __( 'AI crawlers', 'cokama-llms-txt' ),
				),
			),
			function ( $active ) {
				if ( isset( $_GET['saved'] ) && '1' === sanitize_text_field( wp_unslash( (string) $_GET['saved'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag from our redirect.
					echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'cokama-llms-txt' ) . '</p></div>';
				}
				if ( 'robots' === $active ) {
					$this->render_robots();
				} else {
					$this->render_llms();
				}
			}
		);
	}

	/**
	 * Render the llms.txt editor tab.
	 *
	 * @return void
	 */
	private function render_llms() {
		$s         = Settings::get();
		$conflicts = Conflicts::all();
		$serving   = Conflicts::should_serve( $s );
		$name      = Settings::site_name();
		$preview   = Renderer::render( $s, $name, Sections::resolve( $s ) );
		echo '<div class="notice notice-error" id="cokama-ll-error" hidden></div>';
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Well-behaved crawlers follow robots.txt; others may not. This plugin does not remove content already collected, and it does not lock anything.', 'cokama-llms-txt' ) . '</p></div>';
		foreach ( $conflicts as $row ) {
			$class = 'subdirectory' === $row['id'] ? 'notice notice-error' : 'notice notice-warning';
			echo '<div class="' . esc_attr( $class ) . '"><p>' . esc_html( $row['message'] ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="cokama-ll-llms-form">';
		echo '<input type="hidden" name="action" value="cokama_ll_save" />';
		echo '<input type="hidden" name="cokama_ll_tab" value="llms" />';
		wp_nonce_field( 'cokama_ll_save' );
		echo '<p><label>' . esc_html__( 'One-line summary', 'cokama-llms-txt' ) . '<br />';
		echo '<input type="text" class="large-text" name="summary" value="' . esc_attr( (string) $s['summary'] ) . '" placeholder="' . esc_attr( Settings::tagline() ) . '" /></label></p>';
		echo '<p><label>' . esc_html__( 'Optional paragraph', 'cokama-llms-txt' ) . '<br />';
		echo '<textarea class="large-text" rows="3" name="extra">' . esc_textarea( (string) $s['extra'] ) . '</textarea></label></p>';
		echo '<p><label><input type="checkbox" name="exclude_noindex" value="1"';
		if ( ! empty( $s['exclude_noindex'] ) ) {
			echo ' checked="checked"';
		}
		echo ' /> ' . esc_html__( 'Exclude pages and posts marked noindex in Yoast or Rank Math (on by default).', 'cokama-llms-txt' ) . '</label></p>';
		if ( $conflicts ) {
			echo '<input type="hidden" name="use_cokama_llms_present" value="1" />';
			echo '<p><label><input type="checkbox" name="use_cokama_llms" value="1"';
			if ( ! empty( $s['use_cokama_llms'] ) ) {
				echo ' checked="checked"';
			}
			echo ' /> ' . esc_html__( 'Use Cokama\'s instead', 'cokama-llms-txt' ) . '</label></p>';
		}
		echo '<h2>' . esc_html__( 'Sections', 'cokama-llms-txt' ) . '</h2>';
		echo '<div id="cokama-ll-sections">';
		foreach ( $s['sections'] as $i => $section ) {
			$this->render_section_row( $i, $section );
		}
		echo '</div>';
		echo '<p><button type="button" class="button" id="cokama-ll-add-section">' . esc_html__( 'Add section', 'cokama-llms-txt' ) . '</button></p>';
		echo '<h2>' . esc_html__( 'Preview of llms.txt', 'cokama-llms-txt' ) . '</h2>';
		echo '<pre id="cokama-ll-llms-preview" class="cokama-ll-preview">' . esc_html( $preview ) . '</pre>';
		if ( $serving ) {
			echo '<p><a href="' . esc_url( home_url( '/llms.txt' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View your llms.txt', 'cokama-llms-txt' ) . '</a></p>';
		} else {
			echo '<p>' . esc_html__( 'This plugin is not serving /llms.txt yet (see the warnings above).', 'cokama-llms-txt' ) . '</p>';
		}
		submit_button( __( 'Save llms.txt', 'cokama-llms-txt' ) );
		echo '</form>';
	}

	/**
	 * Render one section editor.
	 *
	 * @param int                 $i       Index.
	 * @param array<string,mixed> $section Section.
	 * @return void
	 */
	private function render_section_row( $i, $section ) {
		$i = (int) $i;
		echo '<div class="cokama-ll-section">';
		echo '<p class="cokama-ll-section-toolbar">';
		echo '<button type="button" class="button cokama-ll-section-up">' . esc_html__( 'Move section up', 'cokama-llms-txt' ) . '</button> ';
		echo '<button type="button" class="button cokama-ll-section-down">' . esc_html__( 'Move section down', 'cokama-llms-txt' ) . '</button> ';
		echo '<button type="button" class="button-link cokama-ll-remove-section">' . esc_html__( 'Remove', 'cokama-llms-txt' ) . '</button>';
		echo '</p>';
		echo '<p><label>' . esc_html__( 'Section title', 'cokama-llms-txt' ) . ' <input type="text" name="sections[' . esc_attr( (string) $i ) . '][title]" value="' . esc_attr( (string) $section['title'] ) . '" /></label></p>';
		echo '<p><label>' . esc_html__( 'Source', 'cokama-llms-txt' ) . ' <select name="sections[' . esc_attr( (string) $i ) . '][mode]">';
		echo '<option value="query"';
		if ( 'query' === $section['mode'] ) {
			echo ' selected="selected"';
		}
		echo '>' . esc_html__( 'From a post type', 'cokama-llms-txt' ) . '</option>';
		echo '<option value="manual"';
		if ( 'manual' === $section['mode'] ) {
			echo ' selected="selected"';
		}
		echo '>' . esc_html__( 'Manual links', 'cokama-llms-txt' ) . '</option>';
		echo '</select></label> ';
		echo '<label>' . esc_html__( 'Post type', 'cokama-llms-txt' ) . ' <select name="sections[' . esc_attr( (string) $i ) . '][post_type]">';
		foreach ( Settings::allowed_post_types() as $name ) {
			$type = get_post_type_object( $name );
			if ( ! $type ) {
				continue;
			}
			echo '<option value="' . esc_attr( $type->name ) . '"';
			if ( $section['post_type'] === $type->name ) {
				echo ' selected="selected"';
			}
			echo '>' . esc_html( $type->labels->singular_name ) . '</option>';
		}
		echo '</select></label></p>';
		echo '<input type="hidden" name="sections[' . esc_attr( (string) $i ) . '][id]" value="' . esc_attr( (string) $section['id'] ) . '" />';
		echo '<input type="hidden" name="sections[' . esc_attr( (string) $i ) . '][max]" value="' . esc_attr( (string) $section['max'] ) . '" />';
		if ( ! empty( $section['top_level_only'] ) ) {
			echo '<input type="hidden" name="sections[' . esc_attr( (string) $i ) . '][top_level_only]" value="1" />';
		}
		echo '<div class="cokama-ll-links">';
		if ( ! empty( $section['items'] ) && is_array( $section['items'] ) ) {
			foreach ( $section['items'] as $j => $item ) {
				$this->render_link_row( $i, (int) $j, $item );
			}
		}
		echo '</div>';
		echo '<p><button type="button" class="button-link cokama-ll-add-link">' . esc_html__( 'Add link', 'cokama-llms-txt' ) . '</button></p>';
		echo '</div>';
	}

	/**
	 * Render one manual link row.
	 *
	 * @param int                 $i    Section index.
	 * @param int                 $j    Link index.
	 * @param array<string,mixed> $item Link.
	 * @return void
	 */
	private function render_link_row( $i, $j, $item ) {
		$i = (int) $i;
		$j = (int) $j;
		echo '<div class="cokama-ll-link">';
		echo '<p>';
		echo '<label>' . esc_html__( 'Link URL', 'cokama-llms-txt' ) . ' <input type="url" name="sections[' . esc_attr( (string) $i ) . '][items][' . esc_attr( (string) $j ) . '][url]" value="' . esc_attr( (string) $item['url'] ) . '" placeholder="' . esc_attr( home_url( '/' ) ) . '" /></label> ';
		echo '<label>' . esc_html__( 'Link title', 'cokama-llms-txt' ) . ' <input type="text" name="sections[' . esc_attr( (string) $i ) . '][items][' . esc_attr( (string) $j ) . '][title]" value="' . esc_attr( (string) $item['title'] ) . '" /></label> ';
		echo '<label>' . esc_html__( 'Link description', 'cokama-llms-txt' ) . ' <input type="text" name="sections[' . esc_attr( (string) $i ) . '][items][' . esc_attr( (string) $j ) . '][description]" value="' . esc_attr( (string) $item['description'] ) . '" /></label> ';
		echo '<button type="button" class="button cokama-ll-link-up">' . esc_html__( 'Move link up', 'cokama-llms-txt' ) . '</button> ';
		echo '<button type="button" class="button cokama-ll-link-down">' . esc_html__( 'Move link down', 'cokama-llms-txt' ) . '</button> ';
		echo '<button type="button" class="button-link cokama-ll-remove-link">' . esc_html__( 'Remove', 'cokama-llms-txt' ) . '</button>';
		echo '</p>';
		echo '</div>';
	}

	/**
	 * Render the AI crawlers tab.
	 *
	 * @return void
	 */
	private function render_robots() {
		$s      = Settings::get();
		$public = (string) get_option( 'blog_public', '1' );
		$full   = Crawlers::full_robots( $s, $public );
		$live   = home_url( '/robots.txt' );
		echo '<div class="notice notice-error" id="cokama-ll-error" hidden></div>';
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Well-behaved crawlers follow robots.txt; others may not. This does not remove content already collected. “Allow all” adds no extra robots.txt lines unless “Discourage search engines” is on, in which case this plugin also asks the listed AI crawlers not to fetch.', 'cokama-llms-txt' ) . '</p></div>';
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'ChatGPT-User, Claude-User and Perplexity-User fetch pages because a person asked, and those companies say robots.txt may not apply, so Block on those rows is weaker. Blocking Google-Extended does not keep a site out of Google’s AI Overviews, which use ordinary Googlebot. llms.txt is a community proposal and few AI companies say they read it.', 'cokama-llms-txt' ) . '</p></div>';
		if ( '0' === $public ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Search engines are discouraged on this site (Settings → Reading). AI crawlers are asked not to fetch either.', 'cokama-llms-txt' ) . '</p></div>';
		}
		if ( Conflicts::physical_robots() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'A physical robots.txt file exists in the site root, so these rules will not appear on the live file.', 'cokama-llms-txt' ) . '</p></div>';
		}
		if ( Conflicts::home_in_subdirectory() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'This site’s home URL is in a subdirectory. Crawlers only read /llms.txt and /robots.txt at the domain root, so these rules will not be seen.', 'cokama-llms-txt' ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="cokama-ll-robots-form">';
		echo '<input type="hidden" name="action" value="cokama_ll_save" />';
		echo '<input type="hidden" name="cokama_ll_tab" value="robots" />';
		wp_nonce_field( 'cokama_ll_save' );
		echo '<button type="submit" class="screen-reader-text" name="cokama_ll_save_robots" value="1">' . esc_html__( 'Save crawler rules', 'cokama-llms-txt' ) . '</button>';
		echo '<p>';
		foreach ( Crawlers::presets() as $id => $label ) {
			if ( Crawlers::PRESET_CUSTOM === $id ) {
				continue;
			}
			echo '<button type="submit" class="button" name="preset" value="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</button> ';
		}
		echo '</p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Crawler', 'cokama-llms-txt' ) . '</th><th>' . esc_html__( 'Used for', 'cokama-llms-txt' ) . '</th><th>' . esc_html__( 'Allow', 'cokama-llms-txt' ) . '</th><th>' . esc_html__( 'Block', 'cokama-llms-txt' ) . '</th></tr></thead><tbody>';
		foreach ( Crawlers::catalog() as $id => $row ) {
			$choice = isset( $s['crawlers'][ $id ] ) ? $s['crawlers'][ $id ] : 'allow';
			echo '<tr><td><code>' . esc_html( $row['label'] ) . '</code></td><td>' . esc_html( $row['used_for'] ) . '</td>';
			echo '<td><input type="radio" name="crawlers[' . esc_attr( $id ) . ']" value="allow"';
			if ( 'allow' === $choice ) {
				echo ' checked="checked"';
			}
			echo ' /></td>';
			echo '<td><input type="radio" name="crawlers[' . esc_attr( $id ) . ']" value="block"';
			if ( 'block' === $choice ) {
				echo ' checked="checked"';
			}
			echo ' /></td></tr>';
		}
		echo '</tbody></table>';
		echo '<input type="hidden" name="preset_after" value="' . esc_attr( Crawlers::PRESET_CUSTOM ) . '" />';
		echo '<h2>' . esc_html__( 'Preview of robots.txt', 'cokama-llms-txt' ) . '</h2>';
		echo '<pre id="cokama-ll-robots-preview" class="cokama-ll-preview">' . esc_html( $full ) . '</pre>';
		echo '<p><a href="' . esc_url( $live ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View the live robots.txt', 'cokama-llms-txt' ) . '</a></p>';
		submit_button( __( 'Save crawler rules', 'cokama-llms-txt' ) );
		echo '</form>';
	}

	/**
	 * Save posted settings after a nonce and capability check.
	 *
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'cokama-llms-txt' ) );
		}
		check_admin_referer( 'cokama_ll_save' );
		$current = Settings::get();
		$tab     = isset( $_POST['cokama_ll_tab'] ) ? sanitize_key( wp_unslash( (string) $_POST['cokama_ll_tab'] ) ) : 'llms';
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
			if ( isset( $_POST['use_cokama_llms_present'] ) ) {
				$current['use_cokama_llms'] = ! empty( $_POST['use_cokama_llms'] );
			}
			$sections            = isset( $_POST['sections'] ) ? wp_unslash( $_POST['sections'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$current['sections'] = is_array( $sections ) ? $sections : $current['sections'];
		}
		Settings::save( $current );
		wp_safe_redirect( admin_url( 'admin.php?page=cokama-llms-txt&tab=' . $tab . '&saved=1' ) );
		exit;
	}
}
