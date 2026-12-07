import { __, sprintf } from '@wordpress/i18n';

import type { Check } from './api';

/** Shared names, explanations and icons for the row and drawer checks. */
export const CHECK_DEFINITIONS: Record<string, { title: string; description: string; icon: string }> = {
	tracking: { title: __( 'Tracking', 'burst-mainwp' ), description: __( 'Checks whether this site is recording visits as expected.', 'burst-mainwp' ), icon: 'live' },
	endpoint: { title: __( 'Endpoint', 'burst-mainwp' ), description: __( 'Checks whether the tracking endpoint can receive visits.', 'burst-mainwp' ), icon: 'plug' },
	cron: { title: __( 'Cron', 'burst-mainwp' ), description: __( 'Checks whether scheduled WordPress tasks are running.', 'burst-mainwp' ), icon: 'time' },
	setup: { title: __( 'Setup', 'burst-mainwp' ), description: __( 'Checks whether database setup and upgrades have finished.', 'burst-mainwp' ), icon: 'database' },
	trend: { title: __( 'Trend', 'burst-mainwp' ), description: '', icon: 'trending-up' },
	goals: { title: __( 'Goals', 'burst-mainwp' ), description: '', icon: 'check' },
	unusual: { title: __( 'Unusual traffic', 'burst-mainwp' ), description: '', icon: 'warning-triangle' }
};

/**
 * What a check's state is called, and the sentence under it.
 *
 * Each sentence says what the check found and stops: no inferred cause, which
 * the brief keeps out of v1.
 *
 * @param check The check as the server returned it.
 * @return The check's state label and explanation.
 */
// fallow-ignore-next-line complexity -- A lookup of text per check state; no logic beyond the table.
export const describeCheck = ( check: Check ): { state: string; text: string } => {
	const percent = 'number' === typeof check.change ? Math.abs( Math.round( check.change * 100 ) ) : 0;
	const days = ( check.days ?? []).join( ', ' );

	const table: Record<string, Record<string, { state: string; text: string }>> = {
		trend: {
			no_history: { state: __( 'Not enough history', 'burst-mainwp' ), text: __( 'Growth and drops show after four weeks of data.', 'burst-mainwp' ) },
			measured: {
				state: 0 < ( check.change ?? 0 ) ?
					sprintf( /* translators: %d: percent. */ __( 'Up %d%%', 'burst-mainwp' ), percent ) :
					( 0 > ( check.change ?? 0 ) ? sprintf( /* translators: %d: percent. */ __( 'Down %d%%', 'burst-mainwp' ), percent ) : __( 'Steady', 'burst-mainwp' ) ),
				text: __( 'Visitors compared with the previous period of the same length.', 'burst-mainwp' )
			}
		},
		tracking: {
			ok: { state: __( 'Working', 'burst-mainwp' ), text: __( 'Hits arrive in line with the same weekday in earlier weeks.', 'burst-mainwp' ) },
			down: { state: __( 'Stopped', 'burst-mainwp' ), text: __( 'No hits yesterday, so the tracking script is most likely blocked.', 'burst-mainwp' ) },
			suspect: { state: __( 'Low', 'burst-mainwp' ), text: __( 'Fewer hits than usual for this weekday.', 'burst-mainwp' ) },
			nohistory: { state: __( 'Learning', 'burst-mainwp' ), text: __( 'Burst compares hits against the same weekday once it has four weeks of history.', 'burst-mainwp' ) }
		},
		endpoint: {
			beacon: { state: __( 'Responding', 'burst-mainwp' ), text: __( 'The tracking endpoint responds.', 'burst-mainwp' ) },
			rest: { state: __( 'Fallback', 'burst-mainwp' ), text: __( 'The tracking endpoint does not respond, so hits go through the slower REST API.', 'burst-mainwp' ) },
			error: { state: __( 'Not responding', 'burst-mainwp' ), text: __( 'Neither the tracking endpoint nor the REST API responds.', 'burst-mainwp' ) }
		},
		cron: {
			ok: { state: __( 'Running', 'burst-mainwp' ), text: __( 'WordPress cron runs on schedule.', 'burst-mainwp' ) },
			down: { state: __( 'Not running', 'burst-mainwp' ), text: __( 'Cron has not run recently. Daily summaries and email reports are on hold.', 'burst-mainwp' ) }
		},
		goals: {
			ok: { state: __( 'Counting', 'burst-mainwp' ), text: __( 'Goals record conversions.', 'burst-mainwp' ) },
			warning: { state: __( 'Stopped counting', 'burst-mainwp' ), text: __( 'A goal stopped recording conversions.', 'burst-mainwp' ) }
		},
		setup: {
			ok: { state: __( 'Complete', 'burst-mainwp' ), text: __( 'Database tables and upgrades are up to date.', 'burst-mainwp' ) },
			action: { state: __( 'Action needed', 'burst-mainwp' ), text: __( 'An upgrade did not finish or database tables are missing.', 'burst-mainwp' ) }
		},
		unusual: {
			none: { state: __( 'Nothing unusual', 'burst-mainwp' ), text: __( 'No spikes or dips in this period.', 'burst-mainwp' ) },
			spike: { state: __( 'Spike', 'burst-mainwp' ), text: sprintf( /* translators: %s: dates. */ __( 'Visits spiked on %s.', 'burst-mainwp' ), days ) },
			dip: { state: __( 'Dip', 'burst-mainwp' ), text: sprintf( /* translators: %s: dates. */ __( 'Visits dipped on %s.', 'burst-mainwp' ), days ) }
		}
	};

	return table[check.key]?.[check.state] ?? { state: check.state, text: '' };
};
