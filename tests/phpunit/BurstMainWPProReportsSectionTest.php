<?php
/**
 * Tests for BurstMainWP\Pro_Reports_Section.
 */

use PHPUnit\Framework\TestCase;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
}

global $wp_filter_test_storage;
$wp_filter_test_storage = $wp_filter_test_storage ?? [];

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
		global $wp_filter_test_storage;
		$wp_filter_test_storage[ $hook_name ][ $priority ][] = [
			'function'      => $callback,
			'accepted_args' => $accepted_args,
		];
		return true;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
		return add_filter( $hook_name, $callback, $priority, $accepted_args );
	}
}

/**
 * Run the callbacks of a hook in priority order, like WP_Hook::apply_filters().
 *
 * @param string $hook_name Hook name.
 * @param array  $args      Arguments, the first one filtered.
 * @return mixed The filtered first argument.
 */
function burst_test_run_hook( string $hook_name, array $args ) {
	global $wp_filter_test_storage;
	$callbacks = $wp_filter_test_storage[ $hook_name ] ?? [];
	ksort( $callbacks );
	foreach ( $callbacks as $priority_callbacks ) {
		foreach ( $priority_callbacks as $callback ) {
			$args[0] = call_user_func_array( $callback['function'], array_slice( $args, 0, (int) $callback['accepted_args'] ) );
		}
	}
	return $args[0];
}

if ( ! function_exists( 'do_action' ) ) {
	function do_action( $hook_name, ...$args ) {
		burst_test_run_hook( $hook_name, $args );
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook_name, $value, ...$args ) {
		return burst_test_run_hook( $hook_name, array_merge( [ $value ], $args ) );
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = 'default' ) {
		return $text;
	}
}

if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $text, $domain = 'default' ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

require_once dirname( __DIR__, 2 ) . '/class/class-pro-reports-section.php';

class BurstMainWPProReportsSectionTest extends TestCase {

	private \BurstMainWP\Pro_Reports_Section $section;

	protected function setUp(): void {
		parent::setUp();
		$this->section = \BurstMainWP\Pro_Reports_Section::instance();
	}

	/**
	 * Build a report object the way Pro Reports stores it.
	 *
	 * @param array<string, mixed>|null $showhide Decoded showhide_sections, or null for none saved.
	 */
	private function report( ?array $showhide ): \stdClass {
		$report                    = new \stdClass();
		$report->id                = 7;
		$report->showhide_sections = null === $showhide ? '' : json_encode( $showhide );
		return $report;
	}

	protected function tearDown(): void {
		global $wp_filter_test_storage;
		unset( $wp_filter_test_storage['mainwp_pro_reports_additional_content'][5] );
		parent::tearDown();
	}

	/**
	 * Fire the hook the way most Pro Reports templates do.
	 *
	 * @return string What the hook printed.
	 */
	private function run_as_action( \stdClass $report ): string {
		ob_start();
		do_action( 'mainwp_pro_reports_additional_content', [ 'accent_color' => '#000' ], $report, 'pro-report-default.php', [ 'id' => 1 ] );
		return (string) ob_get_clean();
	}

	/**
	 * Run the hook the way the modern template does.
	 *
	 * @param mixed $content First argument of the filter.
	 * @return mixed The filtered value.
	 */
	private function run_as_filter( mixed $content, \stdClass $report ): mixed {
		return apply_filters( 'mainwp_pro_reports_additional_content', $content, $report, 'pro-report-modern.php', [ 'id' => 1 ] );
	}

	/**
	 * Add a callback of another extension at priority 5.
	 */
	private function add_earlier_callback( callable $callback ): void {
		global $wp_filter_test_storage;
		$wp_filter_test_storage['mainwp_pro_reports_additional_content'][5] = [ [ 'function' => $callback, 'accepted_args' => 4 ] ];
	}

	public function test_hooks_are_registered(): void {
		global $wp_filter_test_storage;
		$this->assertArrayHasKey( 'mainwp_pro_reports_showhide_settings', $wp_filter_test_storage );
		// Last, so earlier callbacks of other extensions get the settings array.
		$this->assertArrayHasKey( PHP_INT_MAX, $wp_filter_test_storage['mainwp_pro_reports_additional_content'] );
	}

	public function test_reports_without_a_saved_choice_hide_the_section(): void {
		$this->assertSame( \BurstMainWP\Pro_Reports_Section::HIDE, $this->section->get_visibility( $this->report( null ) ) );
		$this->assertSame( \BurstMainWP\Pro_Reports_Section::HIDE, $this->section->get_visibility( $this->report( [ 'ga' => 1 ] ) ) );
		$this->assertSame( '', $this->section->build_section( \BurstMainWP\Pro_Reports_Section::HIDE ) );
	}

	public function test_saved_choices_are_read_from_object_and_array_reports(): void {
		$this->assertSame( 1, $this->section->get_visibility( $this->report( [ 'burst' => '1' ] ) ) );
		$this->assertSame( 0, $this->section->get_visibility( $this->report( [ 'burst' => '0' ] ) ) );
		$this->assertSame( 0, $this->section->get_visibility( [ 'showhide_sections' => '{"burst":0}' ] ) );
	}

	public function test_unknown_values_fall_back_to_hidden(): void {
		foreach ( [ '3', '-1', '1.5', 'show', [ 1 ], true ] as $value ) {
			$this->assertSame(
				\BurstMainWP\Pro_Reports_Section::HIDE,
				$this->section->get_visibility( $this->report( [ 'burst' => $value ] ) ),
				'Value ' . var_export( $value, true ) . ' must be refused.'
			);
		}
		$this->assertSame( \BurstMainWP\Pro_Reports_Section::HIDE, $this->section->get_visibility( (object) [ 'showhide_sections' => '{broken' ] ) );
	}

	public function test_hide_if_empty_section_uses_pro_reports_config_syntax(): void {
		$html = $this->section->build_section( \BurstMainWP\Pro_Reports_Section::HIDE_IF_EMPTY );

		$this->assertStringStartsWith( '[config-section-data]', $html );
		$this->assertStringEndsWith( '[/config-section-data]', $html );
		$this->assertStringContainsString( '[hide-if-empty]', $html );
		$this->assertStringContainsString( '[burst.visitors]', $html );
		$this->assertStringContainsString( '[burst.top.pages]', $html );

		// All six metric tokens and both table tokens must be empty before the section hides.
		$this->assertStringContainsString( '[config-section-extra max-empty="8" /]', $html );
	}

	public function test_show_section_has_no_hide_config(): void {
		$html = $this->section->build_section( \BurstMainWP\Pro_Reports_Section::SHOW );

		$this->assertStringNotContainsString( '[hide-if-empty]', $html );
		$this->assertStringNotContainsString( '[hide-section-data]', $html );
		$this->assertStringContainsString( '[burst.pageviews]', $html );
	}

	public function test_filter_call_returns_section_for_the_modern_template(): void {
		$returned = $this->run_as_filter( [ 'accent_color' => '#000' ], $this->report( [ 'burst' => 1 ] ) );

		$this->assertIsString( $returned );
		$this->assertStringContainsString( '[burst.visitors]', $returned );
	}

	public function test_filter_call_appends_to_an_earlier_callbacks_string(): void {
		$this->add_earlier_callback( static fn() => '<p>other</p>' );

		$this->assertStringStartsWith( '<p>other</p>[config-section-data]', $this->run_as_filter( [], $this->report( [ 'burst' => 1 ] ) ) );
	}

	public function test_earlier_callbacks_still_get_the_settings_array(): void {
		$received = null;
		$this->add_earlier_callback(
			static function ( $content ) use ( &$received ) {
				$received = $content;
				return $content;
			}
		);

		$this->run_as_filter( [ 'accent_color' => '#000' ], $this->report( [ 'burst' => 1 ] ) );

		$this->assertSame( [ 'accent_color' => '#000' ], $received );
	}

	public function test_hidden_filter_call_returns_a_string_not_the_settings_array(): void {
		// The modern template echoes whatever the filter returns: an array would print "Array".
		$this->assertSame( '', $this->run_as_filter( [ 'accent_color' => '#000' ], $this->report( null ) ) );
	}

	public function test_action_call_prints_section_for_the_other_templates(): void {
		$printed = $this->run_as_action( $this->report( [ 'burst' => 0 ] ) );

		$this->assertStringContainsString( '[hide-if-empty]', $printed );
		$this->assertStringContainsString( '[burst.top.referrers]', $printed );
	}

	public function test_filter_call_after_an_action_call_is_still_a_filter(): void {
		$this->run_as_action( $this->report( [ 'burst' => 1 ] ) );

		ob_start();
		$returned = $this->run_as_filter( [], $this->report( [ 'burst' => 1 ] ) );
		$printed  = (string) ob_get_clean();

		$this->assertSame( '', $printed );
		$this->assertStringContainsString( '[burst.visitors]', $returned );
	}

	public function test_filter_call_inside_an_action_call_is_told_apart(): void {
		$report   = $this->report( [ 'burst' => 1 ] );
		$filtered = null;
		$this->add_earlier_callback(
			function ( $content ) use ( $report, &$filtered ) {
				// Only the outer action runs the nested filter; the filter passes this callback too.
				if ( null === $filtered ) {
					$filtered = '';
					$filtered = $this->run_as_filter( [], $report );
				}
				return $content;
			}
		);

		$printed = $this->run_as_action( $report );

		$this->assertIsString( $filtered );
		$this->assertStringContainsString( '[burst.visitors]', $filtered );
		$this->assertSame( 1, substr_count( $printed, '[config-section-data]' ), 'Only the action call prints the section.' );
	}

	public function test_hidden_action_call_prints_nothing(): void {
		$this->assertSame( '', $this->run_as_action( $this->report( [ 'burst' => 2 ] ) ) );
	}

	public function test_visibility_setting_marks_the_saved_choice(): void {
		ob_start();
		$this->section->render_visibility_setting( [ 'burst' => '0' ], 0, null );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'name="pro-report-showhide-sections[burst]"', $html );
		$this->assertStringContainsString( '<option value="0" selected="selected">Hide if empty</option>', $html );
		$this->assertStringNotContainsString( '<option value="2" selected="selected">', $html );
	}

	public function test_visibility_setting_reads_a_json_string(): void {
		ob_start();
		$this->section->render_visibility_setting( '{"burst":"1"}', 0, null );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( '<option value="1" selected="selected">Show</option>', $html );
	}

	public function test_visibility_setting_defaults_to_hide(): void {
		ob_start();
		$this->section->render_visibility_setting( [], 0, null );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( '<option value="2" selected="selected">Hide</option>', $html );
	}
}
