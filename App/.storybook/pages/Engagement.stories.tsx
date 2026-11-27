import type { Meta, StoryObj } from '@storybook/react-vite';
import { DashboardGrid } from '../DashboardGrid';
import { SearchTermsBlock } from '@/components/SearchTerms';
import NotFoundPagesBlock from '@/components/NotFoundPages/NotFoundPagesBlock';
import { OutgoingLinksBlock } from '@/components/OutgoingLinks';
import { FormsBlock } from '@/components/Forms';
import { ReadingEngagementBlock } from '@/components/ReadingEngagement';
import { EventsBlock } from '@/components/Events';
import { PageWeightBlock } from '@/components/PageWeight';

const SPAN = 'row-span-1 @lg:col-span-6 @xl:col-span-4';

const meta = {
	title: 'Dashboards/Engagement',
	parameters: {
		route: '/engagement',
		docs: { description: { component: 'The Engagement page (`routes/engagement.jsx`) with the product tour\'s mock data.' } }
	},
	decorators: [ ( Story ) => <DashboardGrid><Story /></DashboardGrid> ]
} satisfies Meta;

export default meta;
type Story = StoryObj<typeof meta>;

export const Page: Story = {
	render: () => (
		<>
			<OutgoingLinksBlock className={SPAN} />
			<EventsBlock className={SPAN} />
			<ReadingEngagementBlock className={SPAN} />
			<FormsBlock className={SPAN} />
			<PageWeightBlock className={SPAN} />
			<SearchTermsBlock className={SPAN} />
			<NotFoundPagesBlock className={SPAN} />
		</>
	)
};

export const OutgoingLinks: Story = { render: () => <OutgoingLinksBlock className={SPAN} /> };

export const Events: Story = { render: () => <EventsBlock className={SPAN} /> };

export const ReadingEngagement: Story = { render: () => <ReadingEngagementBlock className={SPAN} /> };

export const Forms: Story = { render: () => <FormsBlock className={SPAN} /> };

export const PageWeight: Story = { render: () => <PageWeightBlock className={SPAN} /> };

export const SearchTerms: Story = { render: () => <SearchTermsBlock className={SPAN} /> };

export const NotFoundPages: Story = { name: 'Not found pages', render: () => <NotFoundPagesBlock className={SPAN} /> };
