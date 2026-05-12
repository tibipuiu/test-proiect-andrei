import { useMemo, useState } from 'react';
import type { RankedCause } from '../types';
import { formatNumber } from '../utils/data';

interface HiddenBurdenTableProps {
  data: RankedCause[];
}

type SortKey = 'hiddenBurdenScore' | 'deathRank' | 'yldRank' | 'dalyRank' | 'deaths' | 'ylds' | 'dalys';

export default function HiddenBurdenTable({ data }: HiddenBurdenTableProps) {
  const [sortKey, setSortKey] = useState<SortKey>('hiddenBurdenScore');
  const rows = useMemo(
    () =>
      [...data]
        .filter((item) => item.deathRank !== undefined && item.yldRank !== undefined)
        .sort((a, b) => (b[sortKey] ?? -Infinity) - (a[sortKey] ?? -Infinity))
        .slice(0, 80),
    [data, sortKey],
  );

  if (!rows.length) return <p className="empty-state">The table needs both Deaths and YLDs for the selected filters.</p>;

  const sortableHeader = (label: string, key: SortKey) => (
    <button type="button" onClick={() => setSortKey(key)} className={sortKey === key ? 'sorted' : ''}>
      {label}
    </button>
  );

  return (
    <>
      <p className="note">
        This is not an official IHME metric. It is a simple editorial score used to surface conditions that disable
        many people but kill relatively few.
      </p>
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Cause</th>
              <th>{sortableHeader('Deaths rank', 'deathRank')}</th>
              <th>{sortableHeader('YLD rank', 'yldRank')}</th>
              <th>{sortableHeader('DALY rank', 'dalyRank')}</th>
              <th>{sortableHeader('Deaths value', 'deaths')}</th>
              <th>{sortableHeader('YLD value', 'ylds')}</th>
              <th>{sortableHeader('DALY value', 'dalys')}</th>
              <th>{sortableHeader('Hidden burden score', 'hiddenBurdenScore')}</th>
            </tr>
          </thead>
          <tbody>
            {rows.map((item) => (
              <tr key={item.cause} className={item.highlighted ? 'highlight-row' : ''}>
                <td>{item.cause}</td>
                <td>{item.deathRank ?? 'n/a'}</td>
                <td>{item.yldRank ?? 'n/a'}</td>
                <td>{item.dalyRank ?? 'n/a'}</td>
                <td>{formatNumber(item.deaths)}</td>
                <td>{formatNumber(item.ylds)}</td>
                <td>{formatNumber(item.dalys)}</td>
                <td>{item.hiddenBurdenScore ?? 'n/a'}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  );
}
