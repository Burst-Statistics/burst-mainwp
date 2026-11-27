import type { Meta, StoryObj } from '@storybook/react-vite';
import { PerPage } from '@/components/Pages/PerPage';

const meta = {
	title: 'Dashboards/Page detail',
	component: PerPage,
	parameters: {
		route: '/page/2?pageUrl=%2Fpricing',
		routePattern: '/page/$id',
		docs: { description: { component: 'The per-page view (`/page/$id`): summary, scroll depth, search queries, visitor flow, revisions and devices for one page.' } }
	},
	globals: { license: 'pro' }
} satisfies Meta<typeof PerPage>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Page: Story = {};
