import { __, sprintf } from '@wordpress/i18n';
import CardLayout from './CardLayout';
import Eyebrow from '../Visuals/Eyebrow';
import BigNumber from '../Visuals/BigNumber';
import Line from '../Visuals/Line';
import MonthBars from '../Visuals/MonthBars';
import StatPairs from '../Visuals/StatPairs';
import { formatInt, formatMoney, formatMonth, formatShare } from '../yirFormat';
import { fill } from '../yirText';
import type { YirStory } from '../types';

/**
 * Sales from tracked visits, per month, and the store's own totals beside them.
 */
const RevenueCard = ({ story }: { story: YirStory }) => {
	const sales = story.sections.sales;
	if ( ! sales ) {
		return null;
	}
	const best = sales.monthly.indexOf( Math.max( ...sales.monthly ) );
	return (
		<CardLayout
			copy={
				<>
					<Eyebrow step={0} text={__( 'And they bought', 'burst-mainwp' )} />
					<BigNumber step={1} value={formatMoney( sales.revenue, sales.currency )} unit={__( 'in sales from tracked visits', 'burst-mainwp' )} />
					<StatPairs
						step={3}
						pairs={[
							{ value: formatInt( sales.orders ), label: __( 'orders', 'burst-mainwp' ) },
							{ value: formatMoney( sales.aov, sales.currency ), label: __( 'average order', 'burst-mainwp' ) },
							{ value: formatShare( sales.rate ), label: __( 'of visits ended in an order', 'burst-mainwp' ) }
						]}
					/>
					{sales.store && (
						<Line step={4} note>
							{fill(
								__( 'Your store took <revenue/> in <orders/> orders in total, refunds deducted. That includes orders Burst could not link to a visit.', 'burst-mainwp' ),
								{ revenue: formatMoney( sales.store.revenue, sales.currency ), orders: formatInt( sales.store.orders ) }
							)}
						</Line>
					)}
				</>
			}
			visual={
				<>
					<MonthBars step={5} values={sales.monthly} />
					<Line step={6} note>
						{fill(

							// translators: %s is a month, e.g. March. Keep <amount/> as it is.
							sprintf( __( 'Best month: %s, <amount/>.', 'burst-mainwp' ), formatMonth( best ) ),
							{ amount: formatMoney( sales.monthly[best] ?? 0, sales.currency ) }
						)}
					</Line>
				</>
			}
		/>
	);
};

export default RevenueCard;
