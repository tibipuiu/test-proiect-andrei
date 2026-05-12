import { useMemo, useState } from 'react';
import type { GbdRow } from '../types';
import { fuzzyFindCause, formatInterval, formatNumber } from '../utils/data';
import EChart, { type ChartOption } from './EChart';
import type { ChartCallbackParam } from '../utils/chart';

interface CountryComparisonProps {
  rows: GbdRow[];
  year: number;
  sex: string;
  causes: string[];
}

export default function CountryComparison({ rows, year, sex, causes }: CountryComparisonProps) {
  const defaultCause = fuzzyFindCause(causes, 'Migraine') ?? fuzzyFindCause(causes, 'Low back pain') ?? causes[0] ?? '';
  const [cause, setCause] = useState(defaultCause);

  const ageStandardizedRows = useMemo(() => {
    const preferredAge = rows.some((row) => row.age === 'Age-standardized') ? 'Age-standardized' : 'All ages';
    return rows.filter(
      (row) =>
        row.year === year &&
        row.sex === sex &&
        row.cause === cause &&
        row.measure === 'YLDs' &&
        row.metric === 'Rate' &&
        row.age === preferredAge,
    );
  }, [rows, year, sex, cause]);

  const locations = new Set(ageStandardizedRows.map((row) => row.location));
  const hasMultipleLocations = locations.size > 1;

  const topRows = [...ageStandardizedRows].sort((a, b) => b.val - a.val).slice(0, 20).reverse();

  const option: ChartOption = {
    grid: { top: 18, right: 24, bottom: 26, left: 145, containLabel: true },
    tooltip: {
      trigger: 'item',
      formatter: (params: unknown) => {
        const param = (Array.isArray(params) ? params[0] : params) as ChartCallbackParam;
        const item = topRows[param.dataIndex];
        return `<strong>${item.location}</strong><br/>YLD rate: ${formatNumber(item.val)}<br/>Uncertainty: ${formatInterval(item.lower, item.upper)}`;
      },
    },
    xAxis: { type: 'value', splitLine: { lineStyle: { color: '#e7e2dc' } } },
    yAxis: {
      type: 'category',
      data: topRows.map((row) => row.location),
      axisLabel: { width: 130, overflow: 'truncate', color: '#292521' },
      axisTick: { show: false },
    },
    series: [{ type: 'bar', data: topRows.map((row) => row.val), itemStyle: { color: '#5d7f71', borderRadius: [0, 4, 4, 0] } }],
  };

  return (
    <>
      <div className="chart-controls">
        <label>
          <span>Cause</span>
          <select value={cause} onChange={(event) => setCause(event.target.value)}>
            {causes.map((item) => (
              <option key={item}>{item}</option>
            ))}
          </select>
        </label>
      </div>
      {hasMultipleLocations ? (
        <EChart option={option} height={500} />
      ) : (
        <p className="empty-state">Country comparison needs a CSV containing multiple locations.</p>
      )}
    </>
  );
}
