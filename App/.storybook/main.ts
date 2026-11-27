import type { StorybookConfig } from '@storybook/react-vite';
import { transformWithOxc } from 'vite';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const appRoot = path.resolve( path.dirname( fileURLToPath( import.meta.url ) ), '..' );
const srcDir = path.resolve( appRoot, 'src' );

/**
 * Storybook for the Burst admin app design system.
 *
 * Uses Vite instead of the wp-scripts webpack build: it only needs the `@/`
 * alias, JSX in legacy `.js` files and the existing PostCSS/Tailwind config,
 * which Vite picks up from `postcss.config.mjs` on its own.
 */
const config: StorybookConfig = {
	stories: [
		'./*.mdx',
		'./pages/*.stories.tsx',
		'../src/**/*.mdx',
		'../src/**/*.stories.@(ts|tsx)'
	],

	// `react-docgen` would pick up `src/.babelrc.js`, which has no TypeScript
	// support. `react-docgen-typescript` reads the types directly.
	typescript: {
		reactDocgen: 'react-docgen-typescript',
		reactDocgenTypescriptOptions: {
			shouldExtractLiteralValuesFromEnum: true,
			propFilter: ( prop ) => ! prop.parent?.fileName.includes( 'node_modules' )
		}
	},

	// The world map and country flags load from `burst_settings.plugin_url`
	// + 'assets/', so serve those plugin folders at the same paths.
	staticDirs: [
		{ from: '../../../../assets/maps', to: '/assets/maps' },
		{ from: '../../../../assets/flags', to: '/assets/flags' }
	],
	addons: [ '@storybook/addon-docs', '@storybook/addon-a11y' ],
	framework: {
		name: '@storybook/react-vite',
		options: {}
	},
	viteFinal: async( viteConfig ) => {
		viteConfig.resolve = {
			...viteConfig.resolve,
			alias: {
				...( viteConfig.resolve?.alias || {}),
				'@': srcDir
			}
		};

		// The JS docgen plugin parses with Babel, which picks up `src/.babelrc.js`
		// and fails on the TypeScript files that JS components import. Legacy JS
		// components lose their prop tables; TypeScript ones keep them.
		viteConfig.plugins = ( viteConfig.plugins || []).flat().filter(
			( plugin ) => ! ( plugin && 'object' === typeof plugin && 'name' in plugin && 'storybook:react-docgen-plugin' === plugin.name )
		);

		// Legacy components keep JSX in `.js` files, which Vite does not parse as JSX.
		viteConfig.plugins = [
			{
				name: 'burst-jsx-in-js',
				enforce: 'pre',
				transform( code, id ) {
					if ( ! id.startsWith( srcDir ) || ! id.endsWith( '.js' ) ) {
						return null;
					}
					return transformWithOxc( code, id, { lang: 'jsx', jsx: { runtime: 'automatic' } });
				}
			},
			...( viteConfig.plugins || [])
		];

		// Storybook loads the CSS that `build:css` generates, so skip PostCSS here.
		viteConfig.css = { ...viteConfig.css, postcss: { plugins: [] } };

		viteConfig.define = {
			...viteConfig.define,
			'process.env.NODE_ENV': JSON.stringify( 'development' )
		};

		return viteConfig;
	}
};

export default config;
