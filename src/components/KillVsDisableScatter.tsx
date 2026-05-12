import { useMemo, useState } from 'react';
import type { RankedCause } from '../types';
import { formatNumber } from '../utils/data';
import EChart, { type ChartOption } from './EChart';
import type { ChartCallbackParam, SymbolSizeParam } from '../utils/chart';

interface KillVsDisableScatterProps {
  data: RankedCause[];
}

export default function KillVsDisableScatter({ data }: KillVsDisableScatterProps) {
  const [logScale, setLogScale] = useState(true);
  const rows = useMemo(
    () => data.filter((item) => item.deaths !== undefined && item.ylds !== undefined && item.deaths > 0 && item.ylds > 0),
    [data],
  );

  if (!rows.length) return <p className="empty-state">Scatterplot needs causes with both Deaths and YLDs.</p>;

  const option: ChartOption = {
    grid: { top: 28, right: 28, bottom: 58, left: 78, containLabel: true },
    tooltip: {
      trigger: 'item',
      formatter: (params: unknown) => {
        const param = (Array.isArray(params) ? params[0] : params) as ChartCallbackParam;
        const item = rows[param.dataIndex];
        return `<strong>${item.cause}</strong><br/>Deaths: ${formatNumber(item.deaths)} (#${item.deathRank ?? 'n/a'})<br/>YLDs: ${formatNumber(item.ylds)} (#${item.yldRank ?? 'n/a'})<br/>DALYs: ${formatNumber(item.dalys)}`;
      },
    },
    xAxis: {
      type: logScale ? 'log' : 'value',
      name: 'Deaths',
      nameLocation: 'middle',
      nameGap: 36,
      splitLine: { lineStyle: { color: '#e7e2dc' } },
    },
    yAxis: {
      type: logScale ? 'log' : 'value',
      name: 'YLDs',
      nameLocation: 'middle',
      nameGap: 48,
      splitLine: { lineStyle: { color: '#e7e2dc' } },
    },
    series: [
      {
        type: 'scatter',
        data: rows.map((item) => [item.deaths, item.ylds]),
        symbolSize: (_value: unknown, params: unknown) =>
          (rows[(params as SymbolSizeParam).dataIndex]?.highlighted ? 14 : 8),
        itemStyle: {
          color: (params: unknown) => (rows[(params as SymbolSizeParam).dataIndex]?.highlighted ? '#ba4a35' : '#597d94'),
          opacity: 0.88,
        },
      },
    ],
  };

  return (
    <>
      <div className="chart-controls">
        <label className="toggle">
          <input type="checkbox" checked={logScale} onChange={(event) => setLogScale(event.target.checked)} />
          <span>Log scale</span>
        </label>
      </div>
      <EChart option={option} height={420} />
    </>
  );
}
