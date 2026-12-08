import type { Meta, StoryObj } from '@storybook/react-vite';
import { DashboardGrid } from '../DashboardGrid';
import SubscriptionsBlock from '@/components/Subscriptions/SubscriptionsBlock';
import DataTableBlock from '@/components/Statistics/DataTableBlock';
import { RevenueChartBlock } from '@/components/Subscriptions/RevenueChart';
import { DistributionBlock } from '@/components/Subscriptions/DistributionChart';
import { SubscriptionForecastChartBlock } from '@/components/Subscriptions/ForecastChart';

const meta = {
	title: 'Dashboards/Subscriptions',
	parameters: {
		route: '/subscriptions',
		docs: { description: { component: 'The Subscriptions page (`routes/subscriptions.jsx`), with a Pro license. The retention heatmap is left out: the tour mock data for it has the wrong shape and crashes the chart.' } }
	},
	globals: { license: 'pro' },
	decorators: [ ( Story ) => <DashboardGrid><Story /></DashboardGrid> ]
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const Page: Story = {
	render: () => (
		<>
			<RevenueChartBlock />
			<SubscriptionsBlock />
			<DistributionBlock />
			<SubscriptionForecastChartBlock />
			<DataTableBlock allowedConfigs={[ 'subscription_products' ]} id="subscription_products" isEcommerce />
		</>
	)
};

export const Revenue: Story = { render: () => <RevenueChartBlock /> };

export const Distribution: Story = { render: () => <DistributionBlock /> };

export const Forecast: Story = { render: () => <SubscriptionForecastChartBlock /> };
