// Must stay first: plugin code reads `window.burst_settings` on import.
import './mockBurstSettings';
import type { Decorator, Preview } from '@storybook/react-vite';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { mockApi } from './mockApi';
import { ThemeContext } from '@/hooks/useTheme';
import { SETTINGS_FIELDS } from './fixtures/settingsPages';
import { withAppRouter } from './withAppRouter';
import { useTourStore } from '@/store/useTourStore';
import '../build/storybook.generated.css';

mockApi();

// The product tour's mock data, without the tour itself: `src/utils/api.js`
// answers data requests from `components/Tour/tourMockData.js`, so dashboard
// blocks render a realistic site without a backend.
useTourStore.setState({ mockDataActive: true });

type License = 'free' | 'pro' | 'agency';

/**
 * A fresh query client per license, seeded with the license state and the
 * settings fields, so hooks read them from the cache instead of the REST API.
 *
 * @param license License to simulate.
 * @return The seeded query client.
 */
const createQueryClient = ( license: License ): QueryClient => {
	const client = new QueryClient({
		defaultOptions: { queries: { retry: false, staleTime: Infinity } }
	});
	client.setQueryData([ 'licenseNotices' ], {
		licenseStatus: 'free' === license ? '' : 'valid',
		tier: 'agency' === license ? 'agency' : 'professional',
		notices: [],
		hasSubscriptionInfo: false,
		subscriptionExpiration: 0,
		subscriptionStatus: '',
		licenseExpiration: 0,
		trialEndTime: 0,
		isTrial: false,
		upgrades: []
	});
	client.setQueryData([ 'settings_fields' ], SETTINGS_FIELDS );
	return client;
};

const queryClients: Partial<Record<License, QueryClient>> = {};

const noop = () => {};

/**
 * Theme context driven by the toolbar. The app's own ThemeProvider writes
 * classes to the DOM and would fight the toolbar, so it is not used here.
 *
 * @param isDark Whether the dark theme is active.
 * @return Context value for ThemeContext.
 */
const getThemeContext = ( isDark: boolean ) => ({
	theme: isDark ? 'dark' as const : 'light' as const,
	themePreference: isDark ? 'dark' as const : 'light' as const,
	isDarkTheme: isDark,
	isHostManagedContext: false,
	setTheme: noop,
	setThemePreference: noop,
	toggleTheme: noop
});

/**
 * All Tailwind output is scoped to `#burst-statistics` / `.burst`, and dark mode
 * keys off `.dark` on that same element, so every story renders inside it.
 * Changing the license remounts the story so license hooks read the new state.
 */
const withBurstScope: Decorator = ( Story, context ) => {
	const isDark = 'dark' === context.globals.theme;
	const license = ( context.globals.license || 'free' ) as License;

	( window as unknown as { burst_settings: Record<string, unknown> }).burst_settings.is_pro =
		'free' === license ? '0' : '1';
	queryClients[ license ] ??= createQueryClient( license );

	// Match the canvas to the WordPress admin background behind the app.
	document.body.style.background = isDark ? '#121313' : '#f0f0f1';

	return (
		<QueryClientProvider client={queryClients[ license ] as QueryClient} key={license}>
			<ThemeContext.Provider value={getThemeContext( isDark )}>
			<div
				id="burst-mainwp"
				className={`burst ${isDark ? 'dark' : ''} min-h-screen text-text-black`}
			>
				<div className="p-6">
					<Story />
				</div>
				<div id="modal-root" />
			</div>
			</ThemeContext.Provider>
		</QueryClientProvider>
	);
};

const preview: Preview = {
	decorators: [ withAppRouter, withBurstScope ],
	globalTypes: {
		theme: {
			description: 'Admin theme',
			toolbar: {
				title: 'Theme',
				icon: 'mirror',
				items: [
					{ value: 'light', title: 'Light' },
					{ value: 'dark', title: 'Dark' }
				],
				dynamicTitle: true
			}
		},
		license: {
			description: 'License the plugin runs with',
			toolbar: {
				title: 'License',
				icon: 'lock',
				items: [
					{ value: 'free', title: 'Free' },
					{ value: 'pro', title: 'Pro' },
					{ value: 'agency', title: 'Agency' }
				],
				dynamicTitle: true
			}
		}
	},
	initialGlobals: { theme: 'light', license: 'free' },
	parameters: {
		layout: 'fullscreen',
		controls: { expanded: true, sort: 'requiredFirst' },
		backgrounds: { disable: true },
		a11y: { test: 'todo' },
		options: {
			storySort: {
				order: [ 'Introduction', 'Foundations', 'Blocks', 'Inputs', 'Fields', [ 'Settings pages', 'Field types', 'Field wrapper' ], 'Feedback', 'Overlays', 'Navigation', 'Dashboards', 'Charts' ]
			}
		}
	}
};

export default preview;
