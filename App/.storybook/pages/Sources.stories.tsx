import type { Meta, StoryObj } from '@storybook/react-vite';
import { DashboardGrid } from '../DashboardGrid';
import SourcesChartBlock from '@/components/Sources/SourcesChartBlock';
import SourcesBlock from '@/components/Statistics/SourcesBlock';
import WorldMapBlock from '@/components/Sources/WorldMapBlock';
import DataTableBlock from '@/components/Statistics/DataTableBlock';
import SearchConsoleBlock from '@/components/Statistics/SearchConsoleBlock';
import AICrawlersBlock from '@/components/Sources/AICrawlersBlock';

const meta = {
	title: 'Dashboards/Sources',
	parameters: {
		route: '/sources',
		docs: { description: { component: 'The Sources page (`routes/sources.jsx`). The chart, sources, campaigns and AI crawler blocks are Pro, so these stories run with a Pro license.' } }
	},
	globals: { license: 'pro' },
	decorators: [ ( Story ) => <DashboardGrid><Story /></DashboardGrid> ]
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const Page: Story = {
	render: () => (
		<>
			<SourcesChartBlock />
			<SourcesBlock />
			<WorldMapBlock />
			<DataTableBlock allowedConfigs={[ 'countries' ]} id="sources_countries" />
			<div className="col-span-12 row-span-2 @xl:col-span-6 flex flex-col">
				<DataTableBlock allowedConfigs={[ 'campaigns' ]} id="sources_campaigns" />
			</div>
			<SearchConsoleBlock />
			<AICrawlersBlock />
		</>
	)
};

export const SourcesOverTime: Story = { name: 'Sources over time', render: () => <SourcesChartBlock /> };

export const TrafficSources: Story = { render: () => <SourcesBlock /> };

export const WorldMap: Story = { render: () => <WorldMapBlock /> };

export const AICrawlers: Story = { name: 'AI crawlers', render: () => <AICrawlersBlock /> };

export const SearchConsole: Story = { render: () => <SearchConsoleBlock /> };
