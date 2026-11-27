import type { Meta, StoryObj } from '@storybook/react-vite';
import { DashboardGrid } from '../DashboardGrid';
import InsightsBlock from '@/components/Statistics/InsightsBlock';
import CompareBlock from '@/components/Statistics/CompareBlock';
import DevicesBlock from '@/components/Statistics/DevicesBlock';
import DataTableBlock from '@/components/Statistics/DataTableBlock';

const meta = {
	title: 'Dashboards/Statistics',
	parameters: {
		route: '/statistics',
		docs: {
			description: {
				component:
					'The Insights page blocks with the product tour\'s mock data. Filters, metric pickers and click-to-filter work against an in-memory URL.'
			}
		}
	},
	decorators: [ ( Story ) => <DashboardGrid><Story /></DashboardGrid> ]
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const Page: Story = {
	render: () => (
		<>
			<InsightsBlock />
			<CompareBlock />
			<DevicesBlock />
			<DataTableBlock allowedConfigs={[ 'pages' ]} id="statistics_pages" />
			<DataTableBlock allowedConfigs={[ 'referrers' ]} id="statistics_referrers" />
		</>
	)
};

export const Insights: Story = { render: () => <InsightsBlock /> };

export const Compare: Story = { render: () => <CompareBlock /> };

export const Devices: Story = { render: () => <DevicesBlock /> };

export const ReferrersTable: Story = {
	name: 'Referrers table',
	render: () => <DataTableBlock allowedConfigs={[ 'referrers' ]} id="statistics_referrers" />
};

export const PagesTable: Story = {
	name: 'Pages table',
	render: () => <DataTableBlock allowedConfigs={[ 'pages' ]} id="statistics_pages" />
};
