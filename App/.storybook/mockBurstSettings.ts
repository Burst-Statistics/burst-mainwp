/**
 * Minimal `window.burst_settings` so components that read plugin globals
 * (license state, upgrade links) render outside WordPress.
 *
 * Runs on import: `src/utils/api.js` reads `burst_settings` at module load, so
 * `preview.tsx` imports this file before anything from `src/`.
 */
import { COUNTRIES } from '@/components/Tour/tourMockDataset';

// PHP localizes the full country list; the tour data only needs these.
const countries = Object.fromEntries( COUNTRIES.map( ( row: { country_code: string; country: string }) => [ row.country_code, row.country ]) );

( window as unknown as { burst_settings: Record<string, unknown> }).burst_settings = {
	is_pro: '0',
	burst_version: '3.7.5',
	installed_by: '',
	plugin_url: '/',
	rest_url: '/',
	admin_ajax_url: '/',
	burst_nonce: '',
	menu: [],
	fields: [],
	date_ranges: [],
	json_translations: [],
	licenseStatus: '',
	countries,
	continents: {
		AF: 'Africa',
		AN: 'Antarctica',
		AS: 'Asia',
		EU: 'Europe',
		NA: 'North America',
		OC: 'Oceania',
		SA: 'South America'
	}
};

