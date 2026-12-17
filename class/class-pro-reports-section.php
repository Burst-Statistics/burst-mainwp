<?php
/**
 * Burst Statistics – MainWP Pro Reports "Report Data" section
 *
 * Adds a Burst Statistics entry to the Pro Reports "Report Data" tab and
 * renders a Burst section in the built-in Pro Reports templates, so users can
 * add Burst data to a report without editing tokens into the custom content.
 *
 * @package Burst_Statistics_MainWP
 */

namespace BurstMainWP;

defined( 'ABSPATH' ) || exit;

class Pro_Reports_Section {

	/**
	 * Key of the Burst entry in a report's `showhide_sections` JSON.
	 */
	public const SECTION_KEY = 'burst';

	/**
	 * Pro Reports visibility values, as its "Report Data" selects store them.
	 */
	public const HIDE_IF_EMPTY = 0;
	public const SHOW          = 1;
	public const HIDE          = 2;

	/**
	 * Visibility for reports that never saved a Burst choice.
	 *
	 * Hidden, so existing reports (and the seeded starter report, which already
	 * holds Burst tokens in its intro) don't gain a Burst section on update.
	 */
	public const DEFAULT_VISIBILITY = self::HIDE;

	/**
	 * Pro Reports hook that adds content at the end of a template.
	 */
	private const ADDITIONAL_CONTENT_HOOK = 'mainwp_pro_reports_additional_content';

	/**
	 * Tokens that always have a value, so they never count towards an empty section.
	 */
	private const NEVER_EMPTY_TOKENS = [ '[burst.startdate]', '[burst.enddate]' ];

	/**
	 * Singleton instance.
	 */
	private static ?self $instance = null;

	/**
	 * Hook functions that start a run of the content hook, mapped to whether that run is an action.
	 */
	private const HOOK_RUNNERS = [
		'do_action'               => true,
		'do_action_ref_array'     => true,
		'apply_filters'           => false,
		'apply_filters_ref_array' => false,
	];

	/**
	 * Get singleton instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor. Register hooks.
	 */
	private function __construct() {
		add_action( 'mainwp_pro_reports_showhide_settings', [ $this, 'render_visibility_setting' ], 10, 3 );
		// Last, so callbacks of other extensions still get the report settings array in the filter call.
		add_filter( self::ADDITIONAL_CONTENT_HOOK, [ $this, 'render_template_section' ], PHP_INT_MAX, 4 );
	}

	/**
	 * Print the Burst Statistics select in the Pro Reports "Report Data" tab.
	 *
	 * Pro Reports saves every `pro-report-showhide-sections[...]` field into the
	 * report's `showhide_sections` JSON, so the field needs no save handler.
	 *
	 * @param mixed $showhide_sections Saved visibility per section. Mixed: the decoded JSON array or the stored JSON string, either of which can be empty or invalid.
	 * @param mixed $default_val       Pro Reports' default for its own sections. Mixed: passed by the hook, unused because Burst has its own default.
	 * @param mixed $report            Report being edited. Mixed: stdClass, or null for a new report.
	 * @return void Prints HTML.
	 */
	public function render_visibility_setting( mixed $showhide_sections, mixed $default_val = 0, mixed $report = null ): void {
		unset( $default_val, $report );

		$sections   = is_string( $showhide_sections ) ? json_decode( $showhide_sections, true ) : $showhide_sections;
		$visibility = $this->sanitize_visibility( is_array( $sections ) ? ( $sections[ self::SECTION_KEY ] ?? null ) : null );
		$options    = [
			self::HIDE_IF_EMPTY => __( 'Hide if empty', 'burst-mainwp' ),
			self::SHOW          => __( 'Show', 'burst-mainwp' ),
			self::HIDE          => __( 'Hide', 'burst-mainwp' ),
		];
		$field_id   = 'pro-report-showhide-' . self::SECTION_KEY;
		?>
		<div class="ui grid field">
			<label class="six wide column middle aligned" for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html__( 'Burst Statistics', 'burst-mainwp' ); ?></label>
			<div class="three wide column" data-tooltip="<?php echo esc_attr__( 'Show Burst Statistics visitors, pageviews, top pages and referrers in the report. "Hide if empty" hides the section when the site sends no Burst data.', 'burst-mainwp' ); ?>" data-position="right center" data-inverted="">
				<select class="ui dropdown" id="<?php echo esc_attr( $field_id ); ?>" name="pro-report-showhide-sections[<?php echo esc_attr( self::SECTION_KEY ); ?>]">
					<?php foreach ( $options as $value => $label ) : ?>
						<option value="<?php echo esc_attr( (string) $value ); ?>"<?php echo $value === $visibility ? ' selected="selected"' : ''; ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<?php
	}

	/**
	 * Add the Burst section to a Pro Reports template.
	 *
	 * The built-in templates call this hook in two ways: most fire it with
	 * `do_action()` and print nothing back, the modern template runs it through
	 * `apply_filters()` and prints the returned string. The innermost `do_action()` or `apply_filters()` frame in the call stack
	 * says which of the two runs this callback, also when one runs inside the
	 * other.
	 *
	 * @param mixed $content       Content so far. Mixed: the report settings array when this is an action or no earlier filter callback returned a string, or a string returned by an earlier filter callback.
	 * @param mixed $report        Report being rendered. Mixed: stdClass, array, or null.
	 * @param mixed $template_file Template file path. Mixed: passed by the hook, unused.
	 * @param mixed $website       Child site being rendered. Mixed: passed by the hook, unused.
	 * @return mixed The filtered content for a filter call, the unchanged first argument for an action call. Mixed: mirrors what the hook passed in.
	 */
	public function render_template_section( mixed $content, mixed $report = null, mixed $template_file = '', mixed $website = null ): mixed {
		unset( $template_file, $website );

		$section = $this->build_section( $this->get_visibility( $report ) );

		if ( $this->is_running_as_action() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built in build_section(), labels escaped there.
			echo $section;
			return $content;
		}

		return ( is_string( $content ) ? $content : '' ) . $section;
	}

	/**
	 * Whether the current run of the content hook is a `do_action()` call.
	 *
	 * @return bool True for `do_action()`, false for `apply_filters()` or when no hook runner is on the stack.
	 */
	private function is_running_as_action(): bool {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- read-only, to tell the hook's two call styles apart.
		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) as $frame ) {
			if ( ! isset( $frame['class'] ) && isset( self::HOOK_RUNNERS[ $frame['function'] ] ) ) {
				return self::HOOK_RUNNERS[ $frame['function'] ];
			}
		}

		return false;
	}

	/**
	 * Read the saved Burst visibility of a report.
	 *
	 * @param mixed $report Report object or array. Mixed: MainWP passes stdClass, array, or null.
	 * @return int One of the HIDE_IF_EMPTY, SHOW or HIDE constants.
	 */
	public function get_visibility( mixed $report ): int {
		$raw = null;
		if ( is_object( $report ) && isset( $report->showhide_sections ) ) {
			$raw = $report->showhide_sections;
		} elseif ( is_array( $report ) && isset( $report['showhide_sections'] ) ) {
			$raw = $report['showhide_sections'];
		}

		$sections = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		if ( ! is_array( $sections ) ) {
			return self::DEFAULT_VISIBILITY;
		}

		return $this->sanitize_visibility( $sections[ self::SECTION_KEY ] ?? null );
	}

	/**
	 * Build the Burst section markup for a visibility choice.
	 *
	 * The section uses Pro Reports' own section syntax: `[hide-if-empty]` asks
	 * Pro Reports to drop the section when `max-empty` of its tokens have no
	 * value. Every Burst metric token is empty when the child site sends no
	 * data, while a working site always fills the metrics, so `max-empty` is the
	 * number of tokens in the section that can be empty.
	 *
	 * @param int $visibility One of the HIDE_IF_EMPTY, SHOW or HIDE constants.
	 * @return string Section markup with Burst tokens, or '' when hidden.
	 */
	public function build_section( int $visibility ): string {
		if ( self::HIDE === $visibility ) {
			return '';
		}

		$body      = $this->get_section_body();
		$max_empty = $this->count_emptiable_tokens( $body );
		$config    = self::HIDE_IF_EMPTY === $visibility ? '[hide-if-empty]' : '';

		return '[config-section-data]'
			. '[config-section-extra max-empty="' . $max_empty . '" /]'
			. $config
			. $body
			. '[/config-section-data]';
	}

	/**
	 * Section body in the markup of the built-in templates' own sections.
	 *
	 * Uses no colours of its own, so the template's styles (light or dark) apply.
	 *
	 * @return string HTML with Burst tokens.
	 */
	private function get_section_body(): string {
		$metrics = [
			'[burst.visitors]'            => __( 'Visitors', 'burst-mainwp' ),
			'[burst.first_time_visitors]' => __( 'New visitors', 'burst-mainwp' ),
			'[burst.pageviews]'           => __( 'Pageviews', 'burst-mainwp' ),
			'[burst.sessions]'            => __( 'Sessions', 'burst-mainwp' ),
			'[burst.bounce.rate]'         => __( 'Bounce rate', 'burst-mainwp' ),
			'[burst.avg.time]'            => __( 'Average time on page', 'burst-mainwp' ),
		];

		$rows = '';
		foreach ( $metrics as $token => $label ) {
			$rows .= '<tr><td>' . esc_html( $label ) . '</td><td>' . $token . '</td></tr>';
		}

		return '<div style="padding:0px 30px 30px;"><div style="padding:0px 30px 30px;">'
			. '<h2>' . esc_html__( 'Burst Statistics', 'burst-mainwp' ) . '</h2>'
			. '<table class="mainwp-report-table left-th" cellspacing="0"><tbody>' . $rows . '</tbody></table>'
			. '<h3>' . esc_html__( 'Top pages', 'burst-mainwp' ) . '</h3>'
			. '<div>[burst.top.pages]</div>'
			. '<h3>' . esc_html__( 'Top referrers', 'burst-mainwp' ) . '</h3>'
			. '<div>[burst.top.referrers]</div>'
			. '</div></div>';
	}

	/**
	 * Count the Burst tokens in markup that are empty when the site sends no data.
	 *
	 * @param string $markup HTML with Burst tokens.
	 * @return int Number of token occurrences, without the date tokens.
	 */
	private function count_emptiable_tokens( string $markup ): int {
		preg_match_all( '/\[burst\.[a-z0-9_.]+\]/', $markup, $matches );

		return count( array_diff( $matches[0], self::NEVER_EMPTY_TOKENS ) );
	}

	/**
	 * Refuse anything but a known visibility value.
	 *
	 * @param mixed $value Stored value. Mixed: decoded JSON can hold strings, numbers, arrays or null.
	 * @return int The value, or DEFAULT_VISIBILITY when it is not one of the three choices.
	 */
	private function sanitize_visibility( mixed $value ): int {
		if ( is_string( $value ) && ctype_digit( $value ) ) {
			$value = (int) $value;
		}
		if ( ! is_int( $value ) ) {
			return self::DEFAULT_VISIBILITY;
		}

		$visibility = $value;

		return in_array( $visibility, [ self::HIDE_IF_EMPTY, self::SHOW, self::HIDE ], true ) ? $visibility : self::DEFAULT_VISIBILITY;
	}
}
