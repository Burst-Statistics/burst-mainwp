/**
 * Settings pages for Storybook, copied from `config/menu.php`,
 * `config/fields.php` and `config/reporting-fields.php`.
 *
 * PHP resolves some values at runtime (translations, option lookups, the
 * website URL prefix on links, `get_user_roles()`). Those are written out here
 * as the values a typical site sees. When you add or change a field in PHP,
 * update it here too so Storybook keeps matching the plugin.
 */

/* eslint-disable @typescript-eslint/no-explicit-any */
export type SettingsField = Record<string, any>;

export interface SettingsGroup {
	id: string;
	title: string;
	description?: string;
	pro?: { url?: string; title?: string; text?: string };
}

export interface SettingsPage {
	id: string;
	title: string;
	groups: SettingsGroup[];
}

const site = ( path: string ) => `https://burst-statistics.com/${path}`;

const PLACEHOLDER_LOGO = `data:image/svg+xml,${encodeURIComponent( '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="70"><rect width="200" height="70" rx="8" fill="#e9ecef"/><text x="100" y="42" font-family="sans-serif" font-size="16" text-anchor="middle" fill="#6c757d">Logo</text></svg>' )}`;

const PRO = { url: site( 'pricing/' ), tier: 'all', disabled: false };
const AGENCY = { url: site( 'pricing/' ), tier: 'agency' };

export const ALERT_ROWS = {
	tracking_health: {
		label: 'Tracking stopped working',
		context: 'Yesterday recorded far fewer hits than usual. Sent at most once a week.',
		pro: false
	},
	traffic_spike: {
		label: 'Traffic spike',
		context: 'At least twice as many visitors as usual for that weekday.',
		pro: true
	},
	traffic_drop: {
		label: 'Traffic drop',
		context: 'Fewer than 40% of your usual visitors for that weekday.',
		pro: true
	}
};

export const ALERT_DEFAULTS = {
	tracking_health: { email: true, slack: false },
	traffic_spike: { email: false, slack: false },
	traffic_drop: { email: false, slack: false }
};

export const SETTINGS_PAGES: Record<string, SettingsPage> = {
	general: {
		id: 'general',
		title: 'General',
		groups: [
			{ id: 'general', title: 'General' },
			{ id: 'privacy', title: 'Privacy' }
		]
	},
	features: {
		id: 'features',
		title: 'Features',
		groups: [
			{ id: 'features', title: 'Features' },
			{ id: 'smart_update_timing', title: 'Smart update timing' }
		]
	},
	advanced: {
		id: 'advanced',
		title: 'Advanced',
		groups: [
			{ id: 'tracking', title: 'Tracking exclusions' },
			{ id: 'data_collection', title: 'Tracking behavior' },
			{ id: 'scripts', title: 'Scripts' },
			{ id: 'beta', title: 'Beta' }
		]
	},
	data: {
		id: 'data',
		title: 'Data',
		groups: [
			{ id: 'data_archiving', title: 'Archiving' },
			{ id: 'import_export_settings', title: 'Manage settings' }
		]
	},
	notifications: {
		id: 'notifications',
		title: 'Notifications',
		groups: [
			{ id: 'alerts', title: 'Alerts' },
			{ id: 'email', title: 'Email' },
			{
				id: 'slack',
				title: 'Slack',
				pro: { url: site( 'pricing/' ), title: 'Get alerts and reports in Slack' }
			},
			{ id: 'dashboard_notices', title: 'Dashboard notices' }
		]
	},
	customization: {
		id: 'customization',
		title: 'Customization',
		groups: [
			{ id: 'customization', title: 'Customization' },
			{ id: 'email', title: 'Email' }
		]
	}
};

export const SETTINGS_FIELDS: SettingsField[] = [

	// General.
	{
		id: 'enable_turbo_mode',
		menu_id: 'general',
		group_id: 'general',
		type: 'checkbox',
		label: 'Enable Turbo mode',
		context: {
			text: 'Load the tracking script later for better pagespeed, could cause visitors who leave quickly to be missed.',
			url: site( 'definition/turbo-mode/' )
		},
		default: false,
		recommended_conditions: { privacy_level: [ 'private_mode', 'fingerprint' ] }
	},
	{
		id: 'essentials_mode',
		menu_id: 'general',
		group_id: 'general',
		type: 'checkbox',
		label: 'Essentials mode',
		context: 'Load a minimal tracking script without scroll depth, goals and CO₂ measurement, and hide the Goals page. Smallest possible footprint.',
		default: false
	},
	{
		id: 'privacy_level',
		menu_id: 'general',
		group_id: 'privacy',
		type: 'radio',
		label: 'How Burst recognizes visitors',
		context: 'Stronger privacy means less accurate returning-visitor data',
		default: 'cookie',
		options: {
			private_mode: {
				label: 'Cookieless',
				icon: 'shield',
				returning: 'Not recognized across days or sessions',
				description: 'Anonymous daily hash. No cookie, no fingerprint.',
				meter: 3,
				level: 'Strongest'
			},
			fingerprint: {
				label: 'Cookieless fingerprint',
				icon: 'fingerprint',
				returning: 'Recognized across days, no cookie stored',
				description: 'Recognizes devices from browser and device info.',
				meter: 2,
				level: 'Strong'
			},
			cookie: {
				label: 'Cookie',
				icon: 'cookie',
				returning: 'Recognized across days',
				description: 'First-party cookie stores an anonymous ID.',
				meter: 2,
				level: 'Strong'
			}
		}
	},
	{
		id: 'enable_do_not_track',
		menu_id: 'general',
		group_id: 'privacy',
		type: 'checkbox',
		label: 'Honor Global Privacy Control',
		context: 'Stop tracking visitors whose browser sends a Global Privacy Control or Do Not Track signal.',
		default: false
	},

	// Features.
	{
		id: 'track_external_links',
		menu_id: 'features',
		group_id: 'features',
		type: 'checkbox',
		label: 'Track external link clicks',
		context: 'Record outgoing link clicks so you can analyze which external destinations are most used.',
		default: false,
		pro: PRO
	},
	{
		id: 'enable_custom_events',
		menu_id: 'features',
		group_id: 'features',
		type: 'checkbox',
		label: 'Track custom events',
		context: 'Record events your site sends with burst.event() or the burst_event action.',
		default: false
	},
	{
		id: 'track_gtag_events',
		menu_id: 'features',
		group_id: 'features',
		type: 'checkbox',
		label: 'Track Google Analytics / Google Tag Manager events',
		context: 'Automatically capture events already sent to dataLayer/gtag (e.g. by other plugins) as Burst custom events.',
		default: false,
		pro: PRO,
		react_conditions: { enable_custom_events: true }
	},
	{
		id: 'track_gtag_custom_parameters',
		menu_id: 'features',
		group_id: 'features',
		type: 'checkbox',
		label: 'Store your own Google Analytics / Tag Manager parameters',
		context: 'By default only standard Google Analytics parameters are stored as event properties. Enable this to also store custom parameters your site or plugins send.',
		default: false,
		pro: PRO,
		react_conditions: { enable_custom_events: true, track_gtag_events: true }
	},
	{
		id: 'track_downloads',
		menu_id: 'features',
		group_id: 'features',
		type: 'checkbox',
		label: 'Track file downloads',
		context: 'Automatically capture clicks on files as file_download custom events.',
		default: false,
		pro: PRO,
		react_conditions: { enable_custom_events: true }
	},
	{
		id: 'enable_shortcodes',
		menu_id: 'features',
		group_id: 'features',
		type: 'checkbox',
		label: 'Enable shortcodes',
		context: {
			text: 'Enable statistics shortcodes for use on your website.',
			url: site( 'burst-statistics-shortcodes/' )
		},
		default: false
	},
	{
		id: 'plugin_update_suggestions',
		menu_id: 'features',
		group_id: 'smart_update_timing',
		type: 'checkbox',
		label: 'Show recommended update time in plugin overview',
		context: {
			text: 'Shows the quietest moment to update plugins on the Plugins page, based on your traffic.',
			url: site( 'update-plugins-when-traffic-is-low/' )
		},
		default: true
	},
	{
		id: 'plugin_update_scheduling',
		menu_id: 'features',
		group_id: 'smart_update_timing',
		type: 'checkbox',
		label: 'Schedule auto-updates during quiet traffic periods',
		context: {
			text: 'Only reschedules plugin updates that already have WordPress auto-updates enabled, to run during your quietest traffic period.',
			url: site( 'update-plugins-when-traffic-is-low/' )
		},
		default: false
	},

	// Advanced.
	{
		id: 'user_role_blocklist',
		menu_id: 'advanced',
		group_id: 'tracking',
		type: 'checkbox_group',
		label: 'Exclude user roles from being tracked',
		default: false,
		options: {
			administrator: 'Administrator',
			editor: 'Editor',
			author: 'Author',
			contributor: 'Contributor',
			subscriber: 'Subscriber',
			shop_manager: 'Shop manager',
			customer: 'Customer'
		}
	},
	{
		id: 'ip_blocklist',
		menu_id: 'advanced',
		group_id: 'tracking',
		type: 'ip_blocklist',
		label: 'Exclude IP addresses from being tracked',
		context: 'Enter one IP address per line',
		recommended: true,
		default: ''
	},
	{
		id: 'spam_blocking_presets',
		menu_id: 'advanced',
		group_id: 'tracking',
		type: 'checkbox_group',
		label: 'Browser and bot blocking presets',
		context: 'Presets stay off by default so legitimate visitors are never excluded automatically. Only affects new hits.',
		default: [],
		options: {
			ancient_browsers: 'Ancient browsers (pre-2022 and Internet Explorer)',
			outdated_browsers: 'Outdated browsers (more than 2 years old)',
			unidentified_browsers: 'Unidentified browser user agents'
		},
		option_descriptions: {
			ancient_browsers: 'Blocks Internet Explorer plus Chrome, Edge and Firefox below version 100, Safari below 13 and Opera below 85. Keeps Windows 7 and 8.1 final browser versions working.',
			outdated_browsers: 'Blocks Chrome, Edge and Firefox below version 126, Safari below 18, Opera below 110 and Internet Explorer. May exclude visitors on older devices that cannot update.',
			unidentified_browsers: 'Blocks hits carrying a user agent that does not identify a known browser family (for example bare Mozilla/5.0 or custom scraper tokens).'
		}
	},
	{
		id: 'custom_block_rules',
		menu_id: 'advanced',
		group_id: 'tracking',
		type: 'textarea',
		label: 'Exclude requests with specific text in the URL, referrer or user agent',
		context: 'Enter one rule or regex pattern per line.',
		default: ''
	},
	{
		id: 'track_url_change',
		menu_id: 'advanced',
		group_id: 'data_collection',
		type: 'checkbox',
		label: 'Track URL changes as separate pageviews',
		context: 'URL changes such as parameters or fragments will be tracked as separate pageviews. Useful for single-page applications or dynamic websites.',
		default: false
	},
	{
		id: 'high_traffic_mode',
		menu_id: 'advanced',
		group_id: 'scripts',
		type: 'checkbox',
		label: 'High-traffic buffer mode',
		context: 'Buffer hits in memory and write them to the database in batches. Use on sites with a lot of traffic.',
		default: false
	},
	{
		id: 'combine_vars_and_script',
		menu_id: 'advanced',
		group_id: 'scripts',
		type: 'checkbox',
		label: 'Merge tracking settings and script',
		context: 'Boost site speed by merging the Burst settings into the Burst script.',
		default: false
	},
	{
		id: 'ghost_mode',
		menu_id: 'advanced',
		group_id: 'scripts',
		type: 'checkbox',
		label: 'Enable ghost mode',
		context: {
			text: 'Available when "Merge tracking settings and script" is activated. If you enable this, the javascript filename does not include "burst", making it less obvious.'
		},
		react_conditions: { combine_vars_and_script: true, action: 'disable' },
		default: false
	},
	{
		id: 'beta',
		menu_id: 'advanced',
		group_id: 'beta',
		type: 'checkbox',
		label: 'Get early access to the latest features by enabling beta features',
		context: {
			text: 'Beta features are tested in the automated testing queue, but contain major new features that may not yet be stable. Not recommended on production.'
		},
		default: false
	},

	// Data.
	{
		id: 'archive_data',
		menu_id: 'data',
		group_id: 'data_archiving',
		type: 'select',
		label: 'Choose how to manage old statistics',
		context: 'Burst currently uses 48 MB of your database.',
		options: {
			none: 'Don\'t manage',
			archive: 'Automatically Archive',
			delete: 'Automatically Delete'
		},
		pro: PRO,
		disabled: [ 'archive' ],
		default: 'none'
	},
	{
		id: 'archive_after_months',
		menu_id: 'data',
		group_id: 'data_archiving',
		type: 'number',
		label: 'Retain data for how many months?',
		min: 12,
		default: 24,
		react_conditions: { archive_data: [ 'archive', 'delete' ] }
	},
	{
		id: 'confirm_delete_data',
		menu_id: 'data',
		group_id: 'data_archiving',
		type: 'checkbox',
		label: 'Please confirm the deletion, without the possibility to restore.',
		default: false,
		react_conditions: { archive_data: [ 'delete' ] }
	},
	{
		id: 'reset',
		menu_id: 'data',
		group_id: 'data_archiving',
		type: 'button',
		warnTitle: 'Are you sure?',
		warnContent: 'This will permanently delete all statistics, goals and goal statistics. This action can not be undone.',
		warnType: 'danger',
		action: 'reset',
		button_text: 'Reset statistics',
		label: 'Reset statistics',
		context: 'This will permanently delete all statistics, goals and goal statistics.',
		default: false
	},
	{
		id: 'export_settings',
		menu_id: 'data',
		group_id: 'import_export_settings',
		type: 'export_settings',
		button_text: 'Download settings file',
		label: 'Export settings',
		context: 'Download a file containing your current settings. Use this for migrating or copying settings to another website.',
		default: false
	},
	{
		id: 'import_settings',
		menu_id: 'data',
		group_id: 'import_export_settings',
		type: 'upload',
		label: 'Import settings',
		context: 'Upload a previously exported settings file to overwrite your current settings.',
		disabled: true,
		default: false,
		pro: PRO
	},

	// Notifications.
	{
		id: 'alerts',
		menu_id: 'notifications',
		group_id: 'alerts',
		type: 'alert_channels',
		label: 'Alerts',
		default: ALERT_DEFAULTS,
		options: ALERT_ROWS,
		validation_deps: [ 'alert_email_recipients' ]
	},
	{
		id: 'alert_email_recipients',
		menu_id: 'notifications',
		group_id: 'email',
		type: 'email_list',
		label: 'Send alert emails to',
		context: 'Press Enter after each address. Reports have their own recipients.',
		default: [ 'admin@example.com' ],
		required_when: {
			field: 'alerts',
			channel: 'email',
			rows: ALERT_ROWS,
			defaults: ALERT_DEFAULTS,
			message: 'Add at least one address, or turn off email alerts.'
		}
	},
	{
		id: 'slack_webhook_url',
		menu_id: 'notifications',
		group_id: 'slack',
		type: 'slack_webhook',
		label: 'Slack webhook URL',
		context: {
			text: 'Posts the alerts you switched on above, and reports you deliver to Slack.',
			url: site( 'guides/how-to-set-up-slack-notifications/' )
		},
		context_empty: {
			text: 'Create an incoming webhook in Slack and paste its URL here.',
			url: site( 'guides/how-to-set-up-slack-notifications/' ),
			link_text: 'How to set up Slack'
		},
		help: 'Anyone with access to the Slack channel will be able to open story links shared in notifications.',
		pro: PRO,
		default: ''
	},
	{
		id: 'default_report_channels',
		menu_id: 'notifications',
		group_id: 'slack',
		type: 'radio',
		label: 'Default delivery channel for new reports',
		context: 'You can still change the delivery for each report.',
		default: 'email',
		options: {
			email: {
				label: 'Email',
				icon: 'mail',
				description: 'Send reports to configured email addresses.'
			},
			both: {
				label: 'Email and Slack',
				icon: 'webhook',
				description: 'Send reports to configured email addresses and your Slack channel.',
				pro: { ...PRO, feature: 'slack' }
			}
		}
	},
	{
		id: 'dismiss_non_error_notices',
		menu_id: 'notifications',
		group_id: 'dashboard_notices',
		type: 'checkbox',
		label: 'Only show critical notices',
		context: 'Hides tips, announcements, offers and warnings in your dashboard. Errors always show.',
		default: false
	},

	// Reporting › Customization.
	{
		id: 'logo_attachment_id',
		menu_id: 'customization',
		group_id: 'customization',
		type: 'image_picker',
		label: 'Change logo in the email reports',
		context: 'Recommended size is 200 pixels by 70 pixels and try to keep the filesize under 200 kb.',
		media_title: 'Select logo',
		media_button: 'Set logo',

		// PHP points at assets/img/burst-email-logo.png; a neutral placeholder here.
		default_image: PLACEHOLDER_LOGO,
		pro: { url: site( 'pricing/' ) },
		default: false
	},
	{
		id: 'hero_color_overlay_enabled',
		menu_id: 'customization',
		group_id: 'customization',
		type: 'checkbox',
		label: 'Show colour overlay on hero background',
		context: 'Apply the brand colour as an overlay on the hero background image.',
		pro: AGENCY,
		default: true
	},
	{
		id: 'brand_color',
		menu_id: 'customization',
		group_id: 'customization',
		type: 'color_picker',
		label: 'Brand color',
		context: 'Select your brand color for the email reports.',
		pro: AGENCY,
		default: '#2B8133'
	},
	{
		id: 'custom_css',
		menu_id: 'customization',
		group_id: 'customization',
		type: 'css',
		label: 'Custom CSS',
		context: 'Add custom CSS to style the story report. Applied to the story preview and the shared story view. @import, url() and scripts are removed on save.',
		pro: AGENCY,
		default: ''
	},
	{
		id: 'email_introduction_enabled',
		menu_id: 'customization',
		group_id: 'email',
		type: 'checkbox',
		label: 'Custom email introduction',
		context: 'Enable to add a custom introduction to the email reports. When disabled, no introduction is shown.',
		pro: AGENCY,
		default: true
	},
	{
		id: 'email_introduction',
		menu_id: 'customization',
		group_id: 'email',
		type: 'wysiwyg',
		label: 'Email introduction',
		context: 'This text will be added as an introduction to the email reports.',
		pro: AGENCY,
		default: false,
		react_conditions: { email_introduction_enabled: true }
	}
];
