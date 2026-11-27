import type { Decorator } from '@storybook/react-vite';
import { useMemo, type ComponentType } from 'react';
import {
	RouterProvider,
	createMemoryHistory,
	createRootRoute,
	createRoute,
	createRouter,
	Outlet
} from '@tanstack/react-router';

/**
 * Renders the story inside a TanStack memory router, so hooks that read or
 * write the URL (filters, links, click to filter) work. Set
 * `parameters.route` to the URL the blocks expect, e.g. '/sources', and
 * `parameters.routePattern` when they read route params, e.g. '/page/$id'.
 * Filters change the in-memory URL only.
 *
 * @param Story   The story.
 * @param context Story context.
 * @return The story inside a router.
 */
interface AppRouterProps {
	Story: ComponentType;
	storyId: string;
	route: string;
	routePattern: string;
}

const AppRouter = ({ Story, storyId, route, routePattern }: AppRouterProps ) => {
	const router = useMemo( () => {
		const rootRoute = createRootRoute({ component: Outlet });
		const pageRoute = createRoute({
			getParentRoute: () => rootRoute,
			path: routePattern,
			component: () => <Story />
		});
		return createRouter({
			routeTree: rootRoute.addChildren([ pageRoute ]),
			history: createMemoryHistory({ initialEntries: [ route ] })
		});
	}, [ storyId, route, routePattern ]); // eslint-disable-line react-hooks/exhaustive-deps

	return <RouterProvider router={router} />;
};

export const withAppRouter: Decorator = ( Story, context ) => (
	<AppRouter
		Story={Story}
		storyId={context.id}
		route={( context.parameters.route as string ) || '/statistics'}
		routePattern={( context.parameters.routePattern as string ) || '$'}
	/>
);
