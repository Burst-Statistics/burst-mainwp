import type { Meta, StoryObj } from '@storybook/react-vite';
import ShadowContainer from './ShadowContainer';

const REPORT = '<!DOCTYPE html><html><head><style>.email-body{font-family:sans-serif;color:#111;padding:16px}</style></head>' +
	'<body class="email-body"><h2>Weekly report</h2><table style="width:100%"><tr><td>Pageviews</td><td>1,204</td></tr><tr><td>Visitors</td><td>318</td></tr></table></body></html>';

// Remote HTML that tries to cover the page with a fixed layer.
const OVERLAY = '<style>.cover{position:fixed;inset:0;background:#c00;color:#fff;font-size:24px;padding:24px}</style>' +
	'<div class="cover">This layer stays inside the preview box.</div><p>Report text.</p>';

const meta = {
	title: 'Common/Shadow container',
	component: ShadowContainer,
	parameters: {
		docs: {
			description: {
				component:
					'Shows HTML from the server or a MainWP child site, such as a report email, in a shadow root after sanitizing it. Fixed positioning in that HTML stays inside the box instead of covering the page.'
			}
		}
	}
} satisfies Meta<typeof ShadowContainer>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Report: Story = { args: { html: REPORT, className: 'w-full border rounded bg-white min-h-[200px]' } };

export const FixedOverlayStaysInside: Story = { args: { html: OVERLAY, className: 'w-full border rounded bg-white min-h-[200px]' } };
