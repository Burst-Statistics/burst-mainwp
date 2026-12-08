import type { Meta, StoryObj } from '@storybook/react-vite';
import { DashboardGrid } from '../DashboardGrid';
import TopPerformers from '@/components/Sales/TopPerformers';
import Sales from '@/components/Sales/Sales';
import GrowthBlock from '@/components/Sales/GrowthBlock';
import { SalesChartBlock } from '@/components/Sales/SalesChart';
import QuickWins from '@/components/Sales/QuickWins';
import FunnelChartSection from '@/components/Sales/FunnelChartSection';
import DataTableBlock from '@/components/Statistics/DataTableBlock';

const meta = {
	title: 'Dashboards/Sales',
	parameters: {
		route: '/sales',
		docs: { description: { component: 'The Sales page (`routes/sales.jsx`). Sales is a Pro feature, so these stories run with a Pro license.' } }
	},
	globals: { license: 'pro' },
	decorators: [ ( Story ) => <DashboardGrid><Story /></DashboardGrid> ]
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const Page: Story = {
	render: () => (
		<>
			<FunnelChartSection />
			<Sales />
			<TopPerformers />
			<SalesChartBlock />
			<GrowthBlock />
			<QuickWins />
			<DataTableBlock allowedConfigs={[ 'products' ]} id="sales_products" isEcommerce />
		</>
	)
};

export const Funnel: Story = { render: () => <FunnelChartSection /> };

export const SalesOverTime: Story = { name: 'Sales over time', render: () => <SalesChartBlock /> };

export const Growth: Story = { render: () => <GrowthBlock /> };

export const KeyMetrics: Story = { render: () => <Sales /> };

export const TopProducts: Story = { name: 'Top performers', render: () => <TopPerformers /> };
