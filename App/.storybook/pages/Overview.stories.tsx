import type { Meta, StoryObj } from '@storybook/react-vite';
import { DashboardGrid } from '../DashboardGrid';
import OverviewBlock from '@/components/Dashboard/OverviewBlock';
import TodayBlock from '@/components/Dashboard/TodayBlock';
import LiveVisitorsBlock from '@/components/Dashboard/LiveVisitorsBlock';
import GoalsBlock from '@/components/Dashboard/GoalsBlock';
import TipsTricksBlock from '@/components/Dashboard/TipsTricksBlock';
import OtherPluginsBlock from '@/components/Dashboard/OtherPluginsBlock';

const meta = {
	title: 'Dashboards/Overview',
	parameters: {
		route: '/',
		docs: { description: { component: 'The dashboard home (`routes/index.jsx`) with the product tour\'s mock data.' } }
	},
	decorators: [ ( Story ) => <DashboardGrid><Story /></DashboardGrid> ]
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const Page: Story = {
	render: () => (
		<>
			<OverviewBlock />
			<TodayBlock />
			<GoalsBlock />
			<TipsTricksBlock />
			<OtherPluginsBlock />
		</>
	)
};

export const PageInEssentialsMode: Story = {
	name: 'Page in essentials mode',
	render: () => (
		<>
			<OverviewBlock hideLiveVisitorsTab={ true } />
			<TodayBlock />
			<LiveVisitorsBlock />
			<TipsTricksBlock />
			<OtherPluginsBlock />
		</>
	)
};

export const Overview: Story = { render: () => <OverviewBlock /> };

export const Today: Story = { render: () => <TodayBlock /> };

export const LiveVisitors: Story = { render: () => <LiveVisitorsBlock /> };

export const Goals: Story = { render: () => <GoalsBlock /> };
