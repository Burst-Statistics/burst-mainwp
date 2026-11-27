import apiFetch from '@wordpress/api-fetch';

/**
 * Answer every REST call with an empty success, so components that fetch
 * (Slack status, exports, license notices) render their empty state instead of
 * failing. A middleware that does not call `next` never reaches the network.
 */
export const mockApi = () => {
	apiFetch.use( () => Promise.resolve({ request_success: true }) );
};
