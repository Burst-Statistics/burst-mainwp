import { useEffect, useMemo, type ComponentType } from 'react';
import { action } from 'storybook/actions';
import SettingsGroupBlockJs from '@/components/Settings/SettingsGroupBlock';
import SettingsFooter from '@/components/Settings/SettingsFooter';
import { useSettingsPageState } from '@/components/Settings/settingsHelpers';
import type { SettingsField, SettingsPage } from './fixtures/settingsPages';
import { SETTINGS_FIELDS } from './fixtures/settingsPages';

// SettingsGroupBlock is plain JS, so give it props TypeScript accepts.
const SettingsGroupBlock = SettingsGroupBlockJs as unknown as ComponentType<Record<string, unknown>>;

// Stable default: a new `{}` each render would reset the form every render.
const NO_VALUES: Record<string, unknown> = {};

interface SettingsPageStoryProps {

	/** Page with its groups, as in `config/menu.php`. */
	page: SettingsPage;

	/** Fields to render. Defaults to every fixture field on this page. */
	fields?: SettingsField[];

	/** Saved values, keyed by field id. */
	values?: Record<string, unknown>;

	/** Run validation on mount, as if the user pressed Save. */
	validateOnMount?: boolean;
}

/**
 * The settings page from `Settings.js`, without the data fetching: the same
 * form state, conditional fields, recommended badges, group blocks and save
 * footer. Save logs the changed values to the Actions panel.
 *
 * @param props Component props.
 * @return The rendered settings page.
 */
export const SettingsPageStory = ({
	page,
	fields = SETTINGS_FIELDS,
	values = NO_VALUES,
	validateOnMount = false
}: SettingsPageStoryProps ) => {
	const settings = useMemo(
		() => fields.map( ( field ) => (
			Object.prototype.hasOwnProperty.call( values, field.id ) ?
				{ ...field, value: values[ field.id ] } :
				field
		) ),
		[ fields, values ]
	);

	const { handleSubmit, control, dirtyFields, filteredGroups } = useSettingsPageState({
		settings,
		settingsId: page.id,
		groups: page.groups,
		includeRecommendedConditions: true
	});

	const save = handleSubmit( ( formData: Record<string, unknown> ) => {
		const changed = Object.fromEntries(
			Object.keys( dirtyFields ).map( ( key ) => [ key, formData[ key ] ])
		);
		action( 'saveSettings' )( changed );
	});

	// `Block` mounts its fields after a short delay (useDeferredMount), so wait
	// for them to register before validating.
	useEffect( () => {
		if ( ! validateOnMount ) {
			return;
		}
		const timer = setTimeout( save, 500 );
		return () => clearTimeout( timer );
	}, []); // eslint-disable-line react-hooks/exhaustive-deps

	return (
		<form className="max-w-3xl" onSubmit={( e ) => e.preventDefault()}>
			{filteredGroups.map( ( group: SettingsPage['groups'][number] & { fields: SettingsField[] }, index: number ) => (
				<SettingsGroupBlock
					key={group.id}
					group={group}
					fields={group.fields}
					control={control}
					isLastGroup={index === filteredGroups.length - 1}
				/>
			) )}
			<SettingsFooter onSubmit={save} control={control} />
		</form>
	);
};
