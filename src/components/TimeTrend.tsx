import { useMemo, useState } from 'react';
import type { GbdRow } from '../types';
import { fuzzyFindCause, formatNumber } from '../utils/data';
import EChart, { type ChartOption } from './EChart';

interface TimeTrendProps {
  rows: GbdRow[];
  location: string;
  age: string;
  sex: string;
  causes: string[];
}

const DEFAULT_CAUSES = ['Migraine', 'Low back pain', 'Depressive disorders', 'Anxiety disorders', 'Diabetes mellitus'];
const COLORS = ['#ba4a35', '#2d5b7c', '#5d7f71', '#d57f48', '#6f5d7c'];

export default function TimeTrend({ rows, location, age, sex, causes }: TimeTrendProps) {
  const defaults = DEFAULT_CAUSES.map((cause) => fuzzyFindCause(causes, cause)).filter((cause): cause is string => Boolean(cause));
  const [selected, setSelected] = useState<string[]>(defaults.slice(0, 5));

  const availableRows = useMemo(
    () =>
      rows.filter(
        (row) =>
          row.location === location &&
          row.age === age &&
          row.sex === sex &&
          row.metric === 'Rate' &&
          row.measure === 'YLDs' &&
          selected.includes(row.cause),
      ),
    [rows, location, age, sex, selected],
  );

  const years = Array.from(new Set(availableRows.map((row) => row.year))).sort((a, b) => a - b);

  const option: ChartOption = {
    color: COLORS,
    grid: { top: 52, right: 28, bottom: 38, left: 70, containLabel: true },
    legend: { top: 0, type: 'scroll' },
    tooltip: {
      trigger: 'axis',
      valueFormatter: (value: unknown) => formatNumber(Number(value)),
    },
    xAxis: { type: 'category', data: years, boundaryGap: false },
    yAxis: {
      type: 'value',
      name: 'YLD rate',
      nameLocation: 'middle',
      nameGap: 48,
      splitLine: { lineStyle: { color: '#e7e2dc' } },
    },
    series: selected.map((cause) => ({
      type: 'line',
      name: cause,
      smooth: true,
      symbolSize: 6,
      data: years.map((year) => availableRows.find((row) => row.cause === cause && row.year === year)?.val ?? null),
    })),
  };

  const toggleCause = (cause: string) => {
    if (selected.includes(cause)) {
      setSelected(selected.filter((item) => item !== cause));
      return;
    }
    if (selected.length < 5) setSelected([...selected, cause]);
  };

  return (
    <>
      <div className="cause-picker" aria-label="Select up to five causes">
        {causes.slice(0, 40).map((cause) => (
          <button
            type="button"
            key={cause}
            className={selected.includes(cause) ? 'active' : ''}
            disabled={!selected.includes(cause) && selected.length >= 5}
            onClick={() => toggleCause(cause)}
          >
            {cause}
          </button>
        ))}
      </div>
      {availableRows.length ? (
        <EChart option={option} height={430} />
      ) : (
        <p className="empty-state">Time trend needs YLD rate rows over multiple years for the selected filters.</p>
      )}
    </>
  );
}
