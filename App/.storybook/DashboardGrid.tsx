import type { ReactNode } from 'react';

/**
 * The 12-column dashboard grid from `routes/__root.jsx`. Blocks set their own
 * column and row spans, so they only lay out correctly inside it.
 *
 * @param props          Component props.
 * @param props.children Blocks to lay out.
 * @return The grid.
 */
export const DashboardGrid = ({ children }: { children: ReactNode }) => (
	<div className="grid-rows-auto grid w-full grid-cols-12 gap-3 @lg:gap-5">
		{children}
	</div>
);
