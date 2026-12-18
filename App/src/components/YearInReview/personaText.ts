import { __ } from '@wordpress/i18n';
import type { YirPersona } from './types';

/**
 * The title and line of each site personality, in the user's language.
 *
 * @param type The personality key the server chose.
 */
export const personaText = ( type: YirPersona['type']): { title: string; line: string } => {
	switch ( type ) {
		case 'answer':
			return { title: __( 'The answer', 'burst-mainwp' ), line: __( 'People search, and they find you. Most visits started with a question.', 'burst-mainwp' ) };
		case 'regular':
			return { title: __( 'The regular haunt', 'burst-mainwp' ), line: __( 'People know the way. They typed your address or kept you as a bookmark.', 'burst-mainwp' ) };
		case 'talk':
			return { title: __( 'The talk of the feed', 'burst-mainwp' ), line: __( 'People share you. Social media sent a large part of your visits.', 'burst-mainwp' ) };
		case 'inbox':
			return { title: __( 'The inbox favourite', 'burst-mainwp' ), line: __( 'People open your emails and click through. Your list brings them here.', 'burst-mainwp' ) };
		default:
			return { title: __( 'The all-rounder', 'burst-mainwp' ), line: __( 'No single road leads here. Visitors arrive from everywhere.', 'burst-mainwp' ) };
	}
};

/**
 * The label of a personality trait, or an empty string for an unknown key.
 *
 * @param trait The trait key the server chose.
 */
export const traitText = ( trait: string ): string => {
	const labels: Record<string, string> = {
		evening: __( 'Night owl', 'burst-mainwp' ),
		early: __( 'Early bird', 'burst-mainwp' ),
		daytime: __( 'Nine to five', 'burst-mainwp' ),
		mobile: __( 'Lives on phones', 'burst-mainwp' ),
		desktop: __( 'Desk-bound', 'burst-mainwp' ),
		worldwide: __( 'Globetrotter', 'burst-mainwp' ),
		second_page: __( 'Always one more page', 'burst-mainwp' ),
		business: __( 'Means business', 'burst-mainwp' )
	};
	return labels[trait] ?? '';
};
