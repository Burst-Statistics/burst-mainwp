<?php
/**
 * Burst Statistics – MainWP Reporting Integration
 *
 * Integrates Burst Statistics metrics and tables into MainWP Pro Reports
 * and Client Reports via custom template tokens.
 *
 * @package Burst_Statistics_MainWP
 */

namespace BurstMainWP;

defined( 'ABSPATH' ) || exit;

class Reports_Integration {

	/**
	 * Singleton instance.
	 */
	private static ?self $instance = null;

	/**
	 * In-memory cache for child report payloads to prevent duplicate HTTP calls
	 * within a single report generation batch.
	 *
	 * Keyed by "site_{site_id}_{start_date}_{end_date}".
	 *
	 * @var array<string, array<string, mixed>|null> Mixed: cached report payload contains nested metric values and tables.
	 */
	private array $cache = [];

	/**
	 * Custom report date range captured from MainWP Pro Reports while filtering
	 * a single site's report content (needed when scheduled or preview ranges
	 * override `$report->date_from` / `$report->date_to`).
	 *
	 * @var array{report_id: int, site_id: int, date_from: int, date_to: int}|null
	 */
	private ?array $current_pro_report_period = null;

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
		// Modern MainWP Pro Reports filter (passes 4th $templ_content/$templ_email argument).
		add_filter( 'mainwp_pro_reports_custom_tokens', [ $this, 'filter_pro_reports_tokens' ], 10, 4 );
		add_filter( 'mainwp_pro_reports_filter_report_content', [ $this, 'capture_pro_reports_period' ], 10, 6 );

		// Legacy MainWP Client Reports filter.
		add_filter( 'mainwp_client_reports_custom_tokens', [ $this, 'filter_client_reports_tokens' ], 10, 3 );

		// Register token groups and navigation in MainWP reports token modal.
		add_filter( 'mainwp_client_reports_tokens_groups', [ $this, 'register_token_group' ], 10, 1 );
		add_filter( 'mainwp_client_reports_tokens_nav_top', [ $this, 'register_token_nav' ], 10, 1 );
		add_filter( 'mainwp_pro_reports_tokens_groups', [ $this, 'register_token_group' ], 10, 1 );
		add_filter( 'mainwp_pro_reports_tokens_nav_top', [ $this, 'register_token_nav' ], 10, 1 );

		// Inject Burst Statistics tokens into the TinyMCE "Insert Tokens" toolbar dropdown and Pro Reports token modal.
		add_action( 'admin_print_footer_scripts', [ $this, 'print_tinymce_token_scripts' ], 20 );

		// Seed starter report and format templates if not already created.
		add_action( 'admin_init', [ $this, 'maybe_seed_starter_templates' ] );
	}

	/**
	 * Clear the in-process report cache (useful during testing).
	 */
	public function clear_cache(): void {
		$this->cache                     = [];
		$this->current_pro_report_period = null;
	}

	/**
	 * Capture the resolved custom date range while Pro Reports filters a report.
	 *
	 * @param mixed $templ_content  Rendered template HTML. Mixed: Pro Reports filters can supply a string or non-string (false/null) from upstream template filters.
	 * @param mixed $report         Report object or array. Mixed: MainWP passes stdClass, array, or false.
	 * @param mixed $website        Child website object or array. Mixed: MainWP passes stdClass or array.
	 * @param mixed $cust_from_date Resolved start date override. Mixed: MainWP passes int timestamps, formatted date strings (Y-m-d H:i:s), false (failed strtotime), or 0.
	 * @param mixed $cust_to_date   Resolved end date override. Mixed: MainWP passes int timestamps, formatted date strings (Y-m-d H:i:s), false (failed strtotime), or 0.
	 * @param mixed $data_type      Report output mode (e.g. '' or 'raw'). Mixed: filter callers may pass strings or empty/null values.
	 * @return mixed Unmodified template content. Mixed: returns the first filter argument verbatim regardless of type.
	 */
	public function capture_pro_reports_period( mixed $templ_content, mixed $report = null, mixed $website = null, mixed $cust_from_date = 0, mixed $cust_to_date = 0, mixed $data_type = '' ): mixed {
		unset( $data_type );

		$site_id   = $this->extract_site_id( $website );
		$report_id = $this->extract_report_id( $report );
		$from      = $this->parse_timestamp( $cust_from_date );
		$to        = $this->parse_timestamp( $cust_to_date );

		if ( $site_id > 0 && ( $from > 0 || $to > 0 ) ) {
			$this->current_pro_report_period = [
				'report_id' => $report_id,
				'site_id'   => $site_id,
				'date_from' => $from,
				'date_to'   => $to,
			];
		} else {
			$this->current_pro_report_period = null;
		}

		return $templ_content;
	}

	/**
	 * Populate Burst Statistics tokens for MainWP Pro Reports.
	 *
	 * @param array<string, string> $tokens_values Associative array of token replacements.
	 * @param mixed                 $report        Report details. Mixed: MainWP passes either a stdClass object or array with date_from/date_to.
	 * @param mixed                 $website       Child website row or site ID. Mixed: MainWP passes a stdClass object, array with site id, or int site ID (for PDF filenames).
	 * @param mixed                 $templ_content Rendered report/email template HTML passed by Pro Reports (4th arg). Mixed: may be string or null/false from upstream template filters.
	 * @return array<string, string> Updated token values array.
	 */
	public function filter_pro_reports_tokens( array $tokens_values, mixed $report, mixed $website, mixed $templ_content = '' ): array {
		$template_html = is_string( $templ_content ) ? $templ_content : '';
		return $this->filter_tokens_for_report( $tokens_values, $report, $website, $template_html, true );
	}

	/**
	 * Populate Burst Statistics tokens for MainWP Client Reports.
	 *
	 * Uses a dedicated callback without reading Pro Reports' captured period
	 * so matching report/site IDs in the same request cannot inherit a Pro
	 * Reports date range.
	 *
	 * @param array<string, string> $tokens_values Associative array of token replacements.
	 * @param mixed                 $report        Report details. Mixed: MainWP passes either a stdClass object or array with date_from/date_to.
	 * @param mixed                 $website       Child website row or site ID. Mixed: MainWP passes a stdClass object or array with site id.
	 * @return array<string, string> Updated token values array.
	 */
	public function filter_client_reports_tokens( array $tokens_values, mixed $report, mixed $website ): array {
		return $this->filter_tokens_for_report( $tokens_values, $report, $website, '', false );
	}

	/**
	 * Populate Burst Statistics tokens for either reporting extension.
	 *
	 * @param array<string, string> $tokens_values  Associative array of token replacements.
	 * @param mixed                 $report         Report details. Mixed: stdClass object or array.
	 * @param mixed                 $website        Child website row or site ID. Mixed: stdClass object, array, or int.
	 * @param string                $template_html  Optional rendered template HTML for token detection.
	 * @param bool                  $use_pro_period Whether Pro Reports' captured date override may apply.
	 * @return array<string, string> Updated token values array.
	 */
	private function filter_tokens_for_report( array $tokens_values, mixed $report, mixed $website, string $template_html, bool $use_pro_period ): array {
		$site_id = $this->extract_site_id( $website );

		if ( 0 === $site_id ) {
			return $tokens_values;
		}

		if ( ! $this->report_contains_burst_tokens( $report, $template_html ) ) {
			return $tokens_values;
		}

		[ $date_from, $date_to ] = $this->resolve_report_date_range( $report, $site_id, $use_pro_period );

		$fetch_date_to = (int) strtotime( gmdate( 'Y-m-d', $date_to ) . ' 23:59:59 UTC' );
		$data          = $this->get_report_data( $site_id, $date_from, $fetch_date_to );

		return $this->populate_tokens( $tokens_values, $data, $date_from, $date_to );
	}

	/**
	 * Populate token values array from child site payload or safe fallbacks.
	 *
	 * When the fetch fails ($data is null or empty), summary metrics and table
	 * tokens are left empty rather than displaying false zeros.
	 *
	 * @param array<string, string>     $tokens_values Existing token replacements.
	 * @param array<string, mixed>|null $data          Child site report data, or null on failure. Mixed: child response contains metrics, tables, and pro data arrays.
	 * @param int                       $date_from     Start timestamp.
	 * @param int                       $date_to       End timestamp.
	 * @return array<string, string>
	 */
	public function populate_tokens( array $tokens_values, ?array $data, int $date_from, int $date_to ): array {
		$metrics = is_array( $data['metrics'] ?? null ) ? $data['metrics'] : [];
		$tables  = is_array( $data['tables'] ?? null ) ? $data['tables'] : [];
		$pro     = is_array( $data['pro'] ?? null ) ? $data['pro'] : [];

		$date_format = (string) get_option( 'date_format', 'Y-m-d' );
		$start_date  = $data['start_date_formatted'] ?? wp_date( $date_format, $date_from );
		$end_date    = $data['end_date_formatted'] ?? wp_date( $date_format, $date_to );

		// Summary metrics tokens (mapped via [formatted key, raw key, default]).
		// If $data is null or empty, metrics are empty rather than showing 0.
		$is_valid_payload = ! empty( $data ) && ( ! empty( $metrics ) || ! empty( $tables ) );
		$metric_tokens    = [
			'[burst.pageviews]'           => [ 'pageviews_formatted', 'pageviews', '' ],
			'[burst.visitors]'            => [ 'visitors_formatted', 'visitors', '' ],
			'[burst.sessions]'            => [ 'sessions_formatted', 'sessions', '' ],
			'[burst.bounces]'             => [ 'bounces_formatted', 'bounces', '' ],
			'[burst.bounce.rate]'         => [ 'bounce_rate_formatted', 'bounce_rate', '' ],
			'[burst.avg.time]'            => [ 'avg_time_formatted', 'avg_time_seconds', '' ],
			'[burst.first_time_visitors]' => [ 'first_time_formatted', 'first_time_visitors', '' ],
		];

		foreach ( $metric_tokens as $token => [ $formatted_key, $raw_key, $default ] ) {
			if ( ! $is_valid_payload ) {
				$tokens_values[ $token ] = '';
				continue;
			}

			$val = isset( $metrics[ $formatted_key ] )
				? (string) $metrics[ $formatted_key ]
				: ( isset( $metrics[ $raw_key ] ) ? (string) $metrics[ $raw_key ] : $default );

			$tokens_values[ $token ] = esc_html( $val );
		}

		// Tabular data tokens (sanitized with wp_kses_post).
		$tokens_values['[burst.top.pages]']     = isset( $tables['top_pages'] ) ? wp_kses_post( (string) $tables['top_pages'] ) : '';
		$tokens_values['[burst.top.referrers]'] = isset( $tables['top_referrers'] ) ? wp_kses_post( (string) $tables['top_referrers'] ) : '';
		$tokens_values['[burst.devices]']       = isset( $tables['devices'] ) ? wp_kses_post( (string) $tables['devices'] ) : '';
		$tokens_values['[burst.browsers]']      = isset( $tables['browsers'] ) ? wp_kses_post( (string) $tables['browsers'] ) : '';
		$tokens_values['[burst.sales]']         = isset( $tables['sales'] ) ? wp_kses_post( (string) $tables['sales'] ) : '';

		// Pro features tokens: AI summary (HTML allowed via wp_kses_post).
		$tokens_values['[burst.ai.summary]'] = isset( $pro['ai_summary'] ) ? wp_kses_post( (string) $pro['ai_summary'] ) : '';

		// Pro ecommerce tokens: read directly from pro.sales or pro.ecommerce.
		$sales   = is_array( $pro['sales'] ?? null ) ? $pro['sales'] : ( is_array( $pro['ecommerce'] ?? null ) ? $pro['ecommerce'] : null );
		$revenue = is_array( $sales ) ? (string) ( $sales['revenue'] ?? '' ) : '';
		$orders  = is_array( $sales ) ? (string) ( $sales['orders'] ?? '' ) : '';

		$tokens_values['[burst.ecommerce.revenue]'] = esc_html( $revenue );
		$tokens_values['[burst.ecommerce.orders]']  = esc_html( $orders );

		// Date tokens.
		$tokens_values['[burst.startdate]'] = esc_html( (string) $start_date );
		$tokens_values['[burst.enddate]']   = esc_html( (string) $end_date );

		return $tokens_values;
	}

	/**
	 * Register Burst Statistics token group in MainWP reports tokens manager.
	 *
	 * @param array<string, mixed> $groups Existing token groups. Mixed: MainWP groups array contains nested tabs and token label arrays.
	 * @return array<string, mixed> Updated token groups. Mixed: returns the token groups array with Burst tokens included.
	 */
	public function register_token_group( array $groups ): array {
		$groups['burst'] = [
			'nav_group_tokens' => [
				'summary' => __( 'Summary', 'burst-mainwp' ),
				'tables'  => __( 'Tables', 'burst-mainwp' ),
				'pro'     => __( 'Pro Features', 'burst-mainwp' ),
			],
			'summary'          => [
				[
					'name' => 'burst.pageviews',
					'desc' => __( 'Total Pageviews in the selected date range', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.visitors',
					'desc' => __( 'Unique Visitors in the selected date range', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.sessions',
					'desc' => __( 'Total Sessions', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.bounce.rate',
					'desc' => __( 'Bounce Rate percentage (e.g. 24.5%)', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.bounces',
					'desc' => __( 'Total Bounced Sessions count', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.avg.time',
					'desc' => __( 'Average Time on Page (e.g. 2m 14s)', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.first_time_visitors',
					'desc' => __( 'First Time Visitors count', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.startdate',
					'desc' => __( 'Report Start Date', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.enddate',
					'desc' => __( 'Report End Date', 'burst-mainwp' ),
				],
			],
			'tables'           => [
				[
					'name' => 'burst.top.pages',
					'desc' => __( 'Top Visited Pages (HTML table)', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.top.referrers',
					'desc' => __( 'Top Referrers / Traffic Sources (HTML table)', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.devices',
					'desc' => __( 'Devices Breakdown: Desktop, Mobile, Tablet (HTML table)', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.browsers',
					'desc' => __( 'Browsers Breakdown: Chrome, Safari, etc. (HTML table)', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.sales',
					'desc' => __( 'Sales Breakdown: Revenue, Orders, Conversion rate, etc. (HTML table)', 'burst-mainwp' ),
				],
			],
			'pro'              => [
				[
					'name' => 'burst.ai.summary',
					'desc' => __( 'AI-Generated Performance Summary (Burst Pro)', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.ecommerce.revenue',
					'desc' => __( 'Total Ecommerce Revenue (Burst Pro)', 'burst-mainwp' ),
				],
				[
					'name' => 'burst.ecommerce.orders',
					'desc' => __( 'Total Ecommerce Orders count (Burst Pro)', 'burst-mainwp' ),
				],
			],
		];

		return $groups;
	}

	/**
	 * Register Burst Statistics in the top navigation of MainWP reports tokens manager.
	 *
	 * @param array<string, string> $nav Existing navigation items.
	 * @return array<string, string>
	 */
	public function register_token_nav( array $nav ): array {
		$nav['burst'] = __( 'Burst Statistics', 'burst-mainwp' );
		return $nav;
	}

	/**
	 * Inject Burst Statistics tokens into the TinyMCE "Insert Tokens" toolbar dropdown
	 * (Client Reports) and the Pro Reports "Insert tokens" modal.
	 *
	 * MainWP Client Reports hardcodes its TinyMCE toolbar menubutton in includes/functions.php
	 * without a filter hook. MainWP Pro Reports renders a Semantic UI modal populated only
	 * from custom DB tokens. By appending our grouped tokens into whichever UI is present,
	 * users can pick any `[burst.*]` token directly from the editor.
	 */
	public function print_tinymce_token_scripts(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw_page = $_GET['page'] ?? '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw_tab = $_GET['tab'] ?? '';

		$page = is_string( $raw_page ) ? sanitize_text_field( wp_unslash( $raw_page ) ) : '';
		$tab  = is_string( $raw_tab ) ? sanitize_text_field( wp_unslash( $raw_tab ) ) : '';

		$is_client_reports_page = 'Extensions-Mainwp-Client-Reports-Extension' === $page && in_array( $tab, [ '', 'reports', 'report' ], true );
		$is_client_reports      = 'Extensions-Mainwp-Client-Reports-Extension' === $page && 'report' === $tab;
		$is_pro_reports         = 'Extensions-Mainwp-Pro-Reports-Extension' === $page && in_array( $tab, [ 'report', 'edit_report' ], true );

		if ( $is_client_reports_page ) {
			?>
		<style id="burst-client-reports-preview-styles">
			#mainwp-client-report-modal #mwp-creport-preview-content {
				background-color: #ffffff !important;
				color: #222222 !important;
				padding: 24px !important;
			}
			/* Inherit, not !important: inline colours still win, and the ID selectors outrank the dark theme heading colours. */
			#mainwp-client-report-modal #mwp-creport-preview-content h1,
			#mainwp-client-report-modal #mwp-creport-preview-content h2,
			#mainwp-client-report-modal #mwp-creport-preview-content h3,
			#mainwp-client-report-modal #mwp-creport-preview-content h4,
			#mainwp-client-report-modal #mwp-creport-preview-content p,
			#mainwp-client-report-modal #mwp-creport-preview-content li,
			#mainwp-client-report-modal #mwp-creport-preview-content div,
			#mainwp-client-report-modal #mwp-creport-preview-content th,
			#mainwp-client-report-modal #mwp-creport-preview-content td,
			#mainwp-client-report-modal #mwp-creport-preview-content span {
				color: inherit;
			}
			#mainwp-client-report-modal #mwp-creport-preview-content a {
				color: #2185d0 !important;
			}
			#mainwp-client-report-modal #mwp-creport-preview-content table {
				background-color: transparent !important;
			}
			#mainwp-client-report-modal #mwp-creport-preview-content table.burst-report-table {
				width: 100%;
				border-collapse: collapse;
			}
			#mainwp-client-report-modal #mwp-creport-preview-content table.burst-report-table tr:first-child td,
			#mainwp-client-report-modal #mwp-creport-preview-content table.burst-report-table th {
				font-weight: 600;
				color: #555555 !important;
				border-bottom: 2px solid #e5e7eb !important;
			}
			#mainwp-client-report-modal #mwp-creport-preview-content table.burst-report-table td {
				border-bottom: 1px solid #eeeeee !important;
				padding: 8px 4px !important;
				background-color: transparent !important;
			}
		</style>
			<?php
		}

		if ( ! $is_client_reports && ! $is_pro_reports ) {
			return;
		}

		$groups = $this->register_token_group( [] );
		if ( empty( $groups['burst'] ) || ! is_array( $groups['burst'] ) ) {
			return;
		}

		$burst_group = $groups['burst'];
		$menu_items  = [];

		$labels = [
			'summary' => __( 'Summary', 'burst-mainwp' ),
			'tables'  => __( 'Tables', 'burst-mainwp' ),
			'pro'     => __( 'Pro Features', 'burst-mainwp' ),
		];

		foreach ( $labels as $key => $title ) {
			if ( empty( $burst_group[ $key ] ) || ! is_array( $burst_group[ $key ] ) ) {
				continue;
			}
			$sub_menu = [];
			foreach ( $burst_group[ $key ] as $token ) {
				$name       = '[' . $token['name'] . ']';
				$sub_menu[] = [
					'text'  => $name . ' - ' . $token['desc'],
					'desc'  => (string) $token['desc'],
					'token' => $name,
				];
			}
			$menu_items[] = [
				'text' => $title,
				'menu' => $sub_menu,
			];
		}

		$burst_menu_json = wp_json_encode( $menu_items, JSON_HEX_TAG | JSON_HEX_AMP );
		?>
		<script type="text/javascript">
		(function () {
			var burstMenuRaw = <?php echo $burst_menu_json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
			var burstGroupLabel = '<?php echo esc_js( __( 'Burst Statistics', 'burst-mainwp' ) ); ?>';
			if (!Array.isArray(burstMenuRaw)) {
				return;
			}

			jQuery(document).on('tinymce-editor-setup', function (event, editor) {
				var burstMenu = burstMenuRaw.map(function (section) {
					return {
						text: section.text,
						menu: section.menu.map(function (item) {
							return {
								text: item.text,
								onclick: function () {
									editor.insertContent(item.token);
								}
							};
						})
					};
				});

				if (editor.buttons) {
					var targetBtn = editor.buttons.insertreporttoken || editor.buttons.insertproreporttoken;
					if (targetBtn && targetBtn.menu) {
						targetBtn.menu.push({
							text: burstGroupLabel,
							menu: burstMenu
						});
					}
				}
			});

			<?php if ( $is_pro_reports ) : ?>
			jQuery(function () {
				var list = document.querySelector('#mainwp-pro-reports-insert-tokens-modal .scrolling.content .ui.relaxed.divided.list');
				if (!list || document.getElementById('burst-pro-reports-token-items')) {
					return;
				}
				var container = document.createElement('div');
				container.id = 'burst-pro-reports-token-items';
				burstMenuRaw.forEach(function (section) {
					var header = document.createElement('div');
					header.className = 'item';
					header.style.fontWeight = '600';
					header.style.background = 'rgba(128, 128, 128, 0.12)';
					header.style.padding = '8px 6px';
					header.textContent = burstGroupLabel + ' — ' + section.text;
					container.appendChild(header);

					section.menu.forEach(function (item) {
						var link = document.createElement('a');
						link.href = '#';
						link.className = 'item pro-reports-edit-insert-token';
						link.setAttribute('token-value', item.token);

						var titleDiv = document.createElement('div');
						titleDiv.textContent = item.token;
						link.appendChild(titleDiv);

						var descSpan = document.createElement('span');
						descSpan.className = 'ui small grey text';
						descSpan.textContent = item.desc;
						link.appendChild(descSpan);

						container.appendChild(link);
					});
				});
				list.appendChild(container);
			});
			<?php endif; ?>
		})();
		</script>
		<?php
	}

	/**
	 * Seed default Burst Statistics starter reports into Client Reports and Pro Reports.
	 *
	 * Runs on admin_init. Each extension is seeded once via its own option and
	 * 24-hour missing-table transient.
	 */
	public function maybe_seed_starter_templates(): void {
		// Seeding writes report templates: only for admins on a regular page load, never on admin-ajax.
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$this->maybe_seed_client_reports_starter();
		$this->maybe_seed_pro_reports_starter();
	}

	/**
	 * Seed the starter report and format templates into MainWP Client Reports.
	 */
	private function maybe_seed_client_reports_starter(): void {
		if ( (bool) get_option( 'burst_mainwp_starter_report_created' ) ) {
			return;
		}

		// Client Reports was missing at the last check: look again once a day, not on every admin page.
		if ( false !== get_transient( 'burst_mainwp_client_reports_missing' ) ) {
			return;
		}

		global $wpdb;

		$client_report_table = $wpdb->prefix . 'mainwp_client_report';
		// Check if MainWP Client Reports table exists.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $client_report_table ) );
		if ( empty( $table_exists ) ) {
			set_transient( 'burst_mainwp_client_reports_missing', 1, DAY_IN_SECONDS );
			return;
		}

		$title = __( 'Burst Statistics Performance Report', 'burst-mainwp' );

		// Seed Formats (Templates) into client_report_format table if available.
		$format_table = $wpdb->prefix . 'mainwp_client_report_format';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$format_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $format_table ) );

		if ( ! empty( $format_table_exists ) ) {
			$formats = [
				[
					'title'   => $title . ' Header',
					'type'    => 'H',
					'content' => $this->get_starter_template_header(),
				],
				[
					'title'   => $title,
					'type'    => 'B',
					'content' => $this->get_starter_template_body(),
				],
				[
					'title'   => $title . ' Footer',
					'type'    => 'F',
					'content' => $this->get_starter_template_footer(),
				],
			];

			foreach ( $formats as $format ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				$exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$format_table} WHERE title = %s AND type = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$format['title'],
						$format['type']
					)
				);
				if ( ! $exists ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
					$wpdb->insert( $format_table, $format );
				}
			}
		}

		if ( ! $this->report_title_exists( $client_report_table, $title ) ) {
			$now       = time();
			$date_from = $now - ( 30 * DAY_IN_SECONDS );
			$date_to   = $now;

			$new_report = [
				'title'               => $title,
				'date_from'           => $date_from,
				'date_to'             => $date_to,
				'date_from_nextsend'  => 0,
				'date_to_nextsend'    => 0,
				'client_id'           => 0,
				'header'              => $this->get_starter_template_header(),
				'body'                => $this->get_starter_template_body(),
				'footer'              => $this->get_starter_template_footer(),
				'subject'             => sprintf(
					/* translators: %s: site name token */
					__( 'Monthly Performance Report for %s', 'burst-mainwp' ),
					'[site.name]'
				),
				'recurring_schedule'  => '',
				'schedule_send_email' => '',
				'schedule_bcc_me'     => 0,
				'scheduled'           => 0,
				'schedule_nextsend'   => 0,
				'schedule_lastsend'   => 0,
				'completed'           => 0,
				'completed_sites'     => '',
				'retry_counter'       => 0,
				'sending_errors'      => '',
				'is_archived'         => 0,
				'sites'               => '',
				'groups'              => '',
				'attach_files'        => '',
			];

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert( $client_report_table, $new_report );
		}

		update_option( 'burst_mainwp_starter_report_created', 1, false );
	}

	/**
	 * Seed a ready-to-use Burst Statistics starter report into MainWP Pro Reports.
	 *
	 * Side effects: inserts a row into `mainwp_pro_reports`, sets the
	 * `burst_mainwp_pro_starter_report_created` option on success, and sets the
	 * daily `burst_mainwp_pro_reports_missing` transient when the table is
	 * missing or the insert fails.
	 *
	 * @return void
	 */
	private function maybe_seed_pro_reports_starter(): void {
		if ( ! defined( 'MAINWP_PRO_REPORTS_PLUGIN_FILE' ) && ! class_exists( 'MainWP_Pro_Reports_DB' ) ) {
			return;
		}

		if ( (bool) get_option( 'burst_mainwp_pro_starter_report_created' ) ) {
			return;
		}

		if ( false !== get_transient( 'burst_mainwp_pro_reports_missing' ) ) {
			return;
		}

		global $wpdb;

		$pro_report_table = $wpdb->prefix . 'mainwp_pro_reports';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $pro_report_table ) );
		if ( empty( $table_exists ) ) {
			set_transient( 'burst_mainwp_pro_reports_missing', 1, DAY_IN_SECONDS );
			return;
		}

		$title = __( 'Burst Statistics Performance Report', 'burst-mainwp' );

		if ( ! $this->report_title_exists( $pro_report_table, $title ) ) {
			$now       = time();
			$date_from = $now - ( 30 * DAY_IN_SECONDS );
			$date_to   = $now;

			$settings = [
				'background_color'            => '#ffffff',
				'text_color'                  => '#666666',
				'accent_color'                => '#21ba45',
				'first_page_background_color' => '#1c1d1b',
				'link_color'                  => '#21ba45',
				'table_background_color'      => '#fafafa',
				'table_header_color'          => '#dddddd',
				'table_header_text_color'     => '#333333',
				'table_border_color'          => '#eeeeee',
			];

			$new_report = [
				'title'                => $title,
				'date_from'            => $date_from,
				'date_to'              => $date_to,
				'date_from_nextsend'   => 0,
				'date_to_nextsend'     => 0,
				'fname'                => '',
				'femail'               => '',
				'bcc_email'            => '',
				'send_to_email'        => '[client.email]',
				'send_to_name'         => '[client.name]',
				'reply_to'             => '',
				'reply_to_name'        => '',
				'attach_files'         => '',
				'logo_id'              => 0,
				'header_image_id'      => 0,
				'lastsend'             => 0,
				'subject'              => sprintf(
					/* translators: %s: site name token */
					__( 'Monthly Performance Report for %s', 'burst-mainwp' ),
					'[client.site.name]'
				),
				'message'              => __( 'Hi, here is the website performance report for [burst.startdate] – [burst.enddate]. Find it attached.', 'burst-mainwp' ),
				'heading'              => $title,
				'intro'                => $this->get_pro_starter_intro_html(),
				'outro'                => __( 'Generated automatically via MainWP & Burst Statistics.', 'burst-mainwp' ),
				'background_color'     => '#ffffff',
				'text_color'           => '#666666',
				'accent_color'         => '#21ba45',
				'showhide_sections'    => '{}',
				'recurring_schedule'   => '',
				'recurring_day'        => '',
				'schedule_send_email'  => '',
				'schedule_bcc_me'      => 0,
				'scheduled'            => 0,
				'noticed'              => 0,
				'schedule_nextsend'    => 0,
				'schedule_lastsend'    => 0,
				'completed'            => 0,
				'completed_sites'      => '',
				'template'             => 'pro-report-default.php',
				'template_email'       => 'pro-report-email-default.php',
				'sites'                => '',
				'groups'               => '',
				'clients'              => '',
				'settings'             => (string) wp_json_encode( $settings ),
				'custom_pdf_file_name' => '',
				'retry_counter'        => 0,
			];

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$inserted = $wpdb->insert( $pro_report_table, $new_report );
			if ( false === $inserted ) {
				// A schema mismatch fails on every attempt: retry once a day, not on every admin page.
				set_transient( 'burst_mainwp_pro_reports_missing', 1, DAY_IN_SECONDS );
				return;
			}
		}

		update_option( 'burst_mainwp_pro_starter_report_created', 1, false );
	}

	/**
	 * Check whether a report row with the given title already exists in a MainWP table.
	 *
	 * @param string $table Fully prefixed table name.
	 * @param string $title Report title to look up.
	 */
	private function report_title_exists( string $table, string $title ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$report_exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE title = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$title
			)
		);

		return ! empty( $report_exists );
	}

	/**
	 * Build single-line, wpautop-safe Burst starter content for Pro Reports' intro field.
	 */
	private function get_pro_starter_intro_html(): string {
		// No newlines inside markup: Pro Reports runs wpautop() via esc_content() on $intro.
		return str_replace( "\n", '', $this->get_starter_template_body() );
	}

	/**
	 * Default starter template header HTML.
	 *
	 * @return string HTML content.
	 */
	public function get_starter_template_header(): string {
		return '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 24px; background-color: #ffffff; color: #222222;">'
			. '<h1 style="color: #21ba45; margin: 0 0 8px 0; font-size: 28px; font-weight: 700;">' . esc_html__( 'Burst Statistics Performance Report', 'burst-mainwp' ) . '</h1>'
			. '<p style="font-size: 14px; color: #555555; margin: 0 0 16px 0; line-height: 1.5;">'
			. '<strong>' . esc_html__( 'Website:', 'burst-mainwp' ) . '</strong> [site.name] ([site.url])<br/>'
			. '<strong>' . esc_html__( 'Reporting Period:', 'burst-mainwp' ) . '</strong> [burst.startdate] – [burst.enddate]'
			. '</p>'
			. '<hr style="border: none; border-top: 1px solid #e0e0e0; margin: 20px 0;" />'
			. '</div>';
	}

	/**
	 * Default starter template body HTML with Burst Statistics tokens.
	 *
	 * @return string HTML content.
	 */
	public function get_starter_template_body(): string {
		return '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 0 24px; color: #222222;">'
			. '<div style="background: #f8f9fa; border-left: 4px solid #21ba45; padding: 16px 20px; margin-bottom: 28px; border-radius: 4px; color: #333333;">'
			. '<h3 style="margin: 0 0 8px 0; color: #222222; font-size: 16px; font-weight: 600;">' . esc_html__( 'Executive Summary', 'burst-mainwp' ) . '</h3>'
			. '<div style="color: #333333; font-size: 14px; line-height: 1.6;">[burst.ai.summary]</div>'
			. '</div>'
			. '<h2 style="color: #222222; font-size: 18px; font-weight: 600; border-bottom: 2px solid #eee; padding-bottom: 8px; margin: 0 0 16px 0;">' . esc_html__( 'Traffic Overview', 'burst-mainwp' ) . '</h2>'
			. '<table style="width: 100%; border-collapse: collapse; margin-bottom: 28px;">'
			. '<tbody>'
			. '<tr>'
			. '<td style="width: 25%; padding: 14px 8px; background: #fafafa; border: 1px solid #eee; text-align: center;"><span style="font-size: 24px; font-weight: 700; color: #21ba45; display: block; line-height: 1.2;">[burst.visitors]</span><span style="font-size: 12px; color: #555555; text-transform: uppercase;">' . esc_html__( 'Visitors', 'burst-mainwp' ) . '</span></td>'
			. '<td style="width: 25%; padding: 14px 8px; background: #fafafa; border: 1px solid #eee; text-align: center;"><span style="font-size: 24px; font-weight: 700; color: #2185d0; display: block; line-height: 1.2;">[burst.pageviews]</span><span style="font-size: 12px; color: #555555; text-transform: uppercase;">' . esc_html__( 'Pageviews', 'burst-mainwp' ) . '</span></td>'
			. '<td style="width: 25%; padding: 14px 8px; background: #fafafa; border: 1px solid #eee; text-align: center;"><span style="font-size: 24px; font-weight: 700; color: #6435c9; display: block; line-height: 1.2;">[burst.sessions]</span><span style="font-size: 12px; color: #555555; text-transform: uppercase;">' . esc_html__( 'Sessions', 'burst-mainwp' ) . '</span></td>'
			. '<td style="width: 25%; padding: 14px 8px; background: #fafafa; border: 1px solid #eee; text-align: center;"><span style="font-size: 24px; font-weight: 700; color: #f2711c; display: block; line-height: 1.2;">[burst.bounce.rate]</span><span style="font-size: 12px; color: #555555; text-transform: uppercase;">' . esc_html__( 'Bounce Rate', 'burst-mainwp' ) . '</span></td>'
			. '</tr>'
			. '<tr>'
			. '<td style="padding: 12px 8px; background: #fafafa; border: 1px solid #eee; text-align: center;"><span style="font-size: 18px; font-weight: 600; color: #222222; display: block;">[burst.first_time_visitors]</span><span style="font-size: 11px; color: #555555; text-transform: uppercase;">' . esc_html__( 'New Visitors', 'burst-mainwp' ) . '</span></td>'
			. '<td style="padding: 12px 8px; background: #fafafa; border: 1px solid #eee; text-align: center;"><span style="font-size: 18px; font-weight: 600; color: #222222; display: block;">[burst.avg.time]</span><span style="font-size: 11px; color: #555555; text-transform: uppercase;">' . esc_html__( 'Avg. Time', 'burst-mainwp' ) . '</span></td>'
			. '<td style="padding: 12px 8px; background: #fafafa; border: 1px solid #eee; text-align: center;"><span style="font-size: 18px; font-weight: 600; color: #222222; display: block;">[burst.ecommerce.revenue]</span><span style="font-size: 11px; color: #555555; text-transform: uppercase;">' . esc_html__( 'Revenue', 'burst-mainwp' ) . '</span></td>'
			. '<td style="padding: 12px 8px; background: #fafafa; border: 1px solid #eee; text-align: center;"><span style="font-size: 18px; font-weight: 600; color: #222222; display: block;">[burst.ecommerce.orders]</span><span style="font-size: 11px; color: #555555; text-transform: uppercase;">' . esc_html__( 'Orders', 'burst-mainwp' ) . '</span></td>'
			. '</tr>'
			. '</tbody>'
			. '</table>'
			. '<h2 style="color: #222222; font-size: 18px; font-weight: 600; border-bottom: 2px solid #eee; padding-bottom: 8px; margin: 0 0 16px 0;">' . esc_html__( 'Top Pages', 'burst-mainwp' ) . '</h2>'
			. '<div style="margin-bottom: 28px; color: #222222;">[burst.top.pages]</div>'
			. '<h2 style="color: #222222; font-size: 18px; font-weight: 600; border-bottom: 2px solid #eee; padding-bottom: 8px; margin: 0 0 16px 0;">' . esc_html__( 'Top Referrers', 'burst-mainwp' ) . '</h2>'
			. '<div style="margin-bottom: 28px; color: #222222;">[burst.top.referrers]</div>'
			. '<h2 style="color: #222222; font-size: 18px; font-weight: 600; border-bottom: 2px solid #eee; padding-bottom: 8px; margin: 0 0 16px 0;">' . esc_html__( 'Technology & Devices', 'burst-mainwp' ) . '</h2>'
			. '<table style="width: 100%; border-collapse: collapse; margin-bottom: 28px;">'
			. '<tbody>'
			. '<tr>'
			. '<td style="width: 50%; vertical-align: top; padding-right: 12px; color: #222222;"><h3 style="margin: 0 0 10px 0; font-size: 14px; font-weight: 600; color: #444444;">' . esc_html__( 'Devices', 'burst-mainwp' ) . '</h3><div style="color: #222222;">[burst.devices]</div></td>'
			. '<td style="width: 50%; vertical-align: top; padding-left: 12px; color: #222222;"><h3 style="margin: 0 0 10px 0; font-size: 14px; font-weight: 600; color: #444444;">' . esc_html__( 'Browsers', 'burst-mainwp' ) . '</h3><div style="color: #222222;">[burst.browsers]</div></td>'
			. '</tr>'
			. '</tbody>'
			. '</table>'
			. '<h2 style="color: #222222; font-size: 18px; font-weight: 600; border-bottom: 2px solid #eee; padding-bottom: 8px; margin: 0 0 16px 0;">' . esc_html__( 'Ecommerce Sales Performance', 'burst-mainwp' ) . '</h2>'
			. '<div style="margin-bottom: 28px; color: #222222;">[burst.sales]</div>'
			. '</div>';
	}

	/**
	 * Default starter template footer HTML.
	 *
	 * @return string HTML content.
	 */
	public function get_starter_template_footer(): string {
		return '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width: 800px; margin: 24px auto 0; padding: 20px; border-top: 1px solid #e0e0e0; background-color: #ffffff; font-size: 12px; color: #555555; text-align: center;">'
			. esc_html__( 'Generated automatically via MainWP & Burst Statistics.', 'burst-mainwp' )
			. '</div>';
	}

	/**
	 * Check whether a report or rendered template contains any Burst Statistics tokens.
	 *
	 * When inspectable content contains no Burst tokens, skipping the remote fetch
	 * prevents unnecessary HTTP latency, query load, and accidental paid AI summary
	 * generation on unrelated reports.
	 *
	 * @param mixed  $report        MainWP report object or array. Mixed: MainWP passes either a stdClass object, associative array, or null depending on the report extension version.
	 * @param string $templ_content Rendered report/email template HTML passed by Pro Reports (4th arg).
	 * @return bool True if Burst tokens may be needed; false otherwise.
	 */
	private function report_contains_burst_tokens( mixed $report, string $templ_content = '' ): bool {
		if ( '' !== trim( $templ_content ) ) {
			if ( str_contains( $templ_content, '[burst.' ) ) {
				return true;
			}

			// Pro Reports already includes rendered heading/intro/outro/message inside $templ_content
			// or $templ_email; check remaining metadata fields (subject, PDF filename, email headers).
			$meta_fields = [
				'header',
				'body',
				'footer',
				'content',
				'subject',
				'custom_pdf_file_name',
				'fname',
				'femail',
				'send_to_email',
				'send_to_name',
				'reply_to',
				'reply_to_name',
				'bcc_email',
			];

			return str_contains( $this->collect_report_fields( $report, $meta_fields ), '[burst.' );
		}

		if ( ! is_object( $report ) && ! is_array( $report ) ) {
			return true;
		}

		$report_fields = [
			'header',
			'body',
			'footer',
			'content',
			'subject',
			'heading',
			'intro',
			'outro',
			'message',
			'custom_pdf_file_name',
		];

		$content_to_check = $this->collect_report_fields( $report, $report_fields );
		if ( '' === trim( $content_to_check ) ) {
			return true;
		}

		return str_contains( $content_to_check, '[burst.' );
	}

	/**
	 * Concatenate string fields from a report object or array.
	 *
	 * @param mixed              $report Report object or array. Mixed: MainWP passes stdClass, array, or null.
	 * @param array<int, string> $fields Property/key names to extract.
	 */
	private function collect_report_fields( mixed $report, array $fields ): string {
		$report_array = is_object( $report )
			? get_object_vars( $report )
			: ( is_array( $report ) ? $report : [] );

		$content = '';
		foreach ( $fields as $field ) {
			$value    = $report_array[ $field ] ?? '';
			$content .= ( is_scalar( $value ) ? (string) $value : '' ) . ' ';
		}

		return $content;
	}

	/**
	 * Extract numeric site ID from a website object, array, or integer ID.
	 *
	 * @param mixed $website Child website row or site ID. Mixed: stdClass, array, int, or numeric string.
	 */
	private function extract_site_id( mixed $website ): int {
		if ( is_object( $website ) && isset( $website->id ) && is_numeric( $website->id ) && (int) $website->id > 0 ) {
			return (int) $website->id;
		}
		if ( is_array( $website ) && isset( $website['id'] ) && is_numeric( $website['id'] ) && (int) $website['id'] > 0 ) {
			return (int) $website['id'];
		}
		if ( is_int( $website ) && $website > 0 ) {
			return $website;
		}
		if ( is_string( $website ) && ctype_digit( $website ) && (int) $website > 0 ) {
			return (int) $website;
		}
		return 0;
	}

	/**
	 * Extract numeric report ID from a report object or array.
	 *
	 * @param mixed $report Report object or array. Mixed: stdClass, array, or null.
	 */
	private function extract_report_id( mixed $report ): int {
		if ( is_object( $report ) && isset( $report->id ) && is_numeric( $report->id ) && (int) $report->id > 0 ) {
			return (int) $report->id;
		}
		if ( is_array( $report ) && isset( $report['id'] ) && is_numeric( $report['id'] ) && (int) $report['id'] > 0 ) {
			return (int) $report['id'];
		}
		return 0;
	}

	/**
	 * Parse a Unix timestamp or date string into a non-negative integer timestamp.
	 *
	 * @param mixed $value Unix timestamp, numeric string, date string, false, or null. Mixed: MainWP Pro Reports passes int, strtotime() results (int|false), or Y-m-d H:i:s strings.
	 */
	private function parse_timestamp( mixed $value ): int {
		if ( is_int( $value ) ) {
			return $value > 0 ? $value : 0;
		}
		if ( is_string( $value ) ) {
			$trimmed = trim( $value );
			if ( '' === $trimmed ) {
				return 0;
			}
			if ( ctype_digit( $trimmed ) ) {
				return (int) $trimmed;
			}
			$parsed = strtotime( $trimmed );
			return false !== $parsed && $parsed > 0 ? $parsed : 0;
		}
		return 0;
	}

	/**
	 * Resolve start and end timestamps for the report being generated.
	 *
	 * @param mixed $report         Report object or array. Mixed: stdClass, array, or null.
	 * @param int   $site_id        MainWP child site ID.
	 * @param bool  $use_pro_period Whether Pro Reports' captured date override may apply.
	 * @return array{0: int, 1: int} Normalized [date_from, date_to] Unix timestamps.
	 */
	private function resolve_report_date_range( mixed $report, int $site_id, bool $use_pro_period = true ): array {
		$date_from = 0;
		$date_to   = 0;
		$report_id = $this->extract_report_id( $report );

		if (
			$use_pro_period
			&& null !== $this->current_pro_report_period
			&& $this->current_pro_report_period['site_id'] === $site_id
			&& $this->current_pro_report_period['report_id'] === $report_id
		) {
			$date_from = $this->current_pro_report_period['date_from'];
			$date_to   = $this->current_pro_report_period['date_to'];
			// One-shot clear for synthetic/unsaved ($report_id === 0) contexts so stale ranges cannot leak to later calls.
			if ( 0 === $report_id ) {
				$this->current_pro_report_period = null;
			}
		}

		if ( ( 0 === $date_from || 0 === $date_to ) && is_object( $report ) ) {
			$date_from = 0 === $date_from && isset( $report->date_from ) ? $this->parse_timestamp( $report->date_from ) : $date_from;
			$date_to   = 0 === $date_to && isset( $report->date_to ) ? $this->parse_timestamp( $report->date_to ) : $date_to;
		} elseif ( ( 0 === $date_from || 0 === $date_to ) && is_array( $report ) ) {
			$date_from = 0 === $date_from && isset( $report['date_from'] ) ? $this->parse_timestamp( $report['date_from'] ) : $date_from;
			$date_to   = 0 === $date_to && isset( $report['date_to'] ) ? $this->parse_timestamp( $report['date_to'] ) : $date_to;
		}

		$day_in_seconds = defined( 'DAY_IN_SECONDS' ) ? DAY_IN_SECONDS : 86400;
		if ( 0 === $date_to ) {
			$date_to = time();
		}
		if ( 0 === $date_from || $date_from > $date_to ) {
			$date_from = $date_to - ( 30 * $day_in_seconds );
		}

		return [ $date_from, $date_to ];
	}

	/**
	 * Fetch report data from child site with per-request memoization.
	 *
	 * @param int $site_id    MainWP site ID.
	 * @param int $start_date Start timestamp.
	 * @param int $end_date   End timestamp.
	 * @return array<string, mixed>|null Report data or null on failure. Mixed: report payload contains integers, strings, and nested arrays.
	 */
	private function get_report_data( int $site_id, int $start_date, int $end_date ): ?array {
		$cache_key = "{$site_id}_{$start_date}_{$end_date}";
		if ( array_key_exists( $cache_key, $this->cache ) ) {
			return $this->cache[ $cache_key ];
		}

		$data                      = API::instance()->get_child_report_data( $site_id, $start_date, $end_date );
		$this->cache[ $cache_key ] = $data;

		return $data;
	}
}
