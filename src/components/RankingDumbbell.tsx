import type { RankedCause } from '../types';
import EChart, { type ChartOption } from './EChart';
import type { ChartCallbackParam } from '../utils/chart';

interface RankingDumbbellProps {
  data: RankedCause[];
  topN: number;
}

export default function RankingDumbbell({ data, topN }: RankingDumbbellProps) {
  const rows = data
    .filter((item) => item.yldRank !== undefined && item.deathRank !== undefined)
    .sort((a, b) => (a.yldRank ?? 999) - (b.yldRank ?? 999))
    .slice(0, topN);

  if (!rows.length) {
    return <p className="empty-state">This CSV does not contain both Deaths and YLDs for the selected filters.</p>;
  }

  const option: ChartOption = {
    grid: { top: 28, right: 28, bottom: 34, left: 168, containLabel: true },
    tooltip: {
      trigger: 'item',
      formatter: (params: unknown) => {
        const param = (Array.isArray(params) ? params[0] : params) as ChartCallbackParam;
        const item = rows[param.dataIndex];
        return `<strong>${item.cause}</strong><br/>Deaths rank: #${item.deathRank}<br/>YLD rank: #${item.yldRank}<br/>Hidden burden score: ${item.hiddenBurdenScore ?? 'n/a'}`;
      },
    },
    xAxis: {
      type: 'value',
      inverse: true,
      min: 1,
      max: Math.max(topN, ...rows.map((row) => row.deathRank ?? 1), ...rows.map((row) => row.yldRank ?? 1)),
      name: 'Rank, lower is higher burden',
      nameLocation: 'middle',
      nameGap: 24,
      axisLabel: { formatter: '#{value}' },
      splitLine: { lineStyle: { color: '#e7e2dc' } },
    },
    yAxis: {
      type: 'category',
      inverse: true,
      data: rows.map((row) => row.cause),
      axisLabel: { color: '#292521', fontSize: 12, width: 145, overflow: 'truncate' },
      axisTick: { show: false },
    },
    series: [
      {
        type: 'custom',
        name: 'Rank gap',
        data: rows.map((row, index) => [row.deathRank, row.yldRank, index]),
        renderItem: (_params, api) => {
          const rowIndex = Number(api.value(2));
          const deathCoord = api.coord([Number(api.value(0)), rowIndex]);
          const yldCoord = api.coord([Number(api.value(1)), rowIndex]);
          const highlighted = rows[rowIndex]?.highlighted;
          return {
            type: 'group',
            children: [
              {
                type: 'line',
                shape: { x1: deathCoord[0], y1: deathCoord[1], x2: yldCoord[0], y2: yldCoord[1] },
                style: { stroke: highlighted ? '#ba4a35' : '#b9afa6', lineWidth: highlighted ? 3 : 2 },
              },
              {
                type: 'circle',
                shape: { cx: deathCoord[0], cy: deathCoord[1], r: highlighted ? 6 : 5 },
                style: { fill: '#2d5b7c' },
              },
              {
                type: 'circle',
                shape: { cx: yldCoord[0], cy: yldCoord[1], r: highlighted ? 7 : 5 },
                style: { fill: highlighted ? '#ba4a35' : '#d57f48' },
              },
            ],
          };
        },
      },
    ],
  };

  return (
    <>
      <div className="chart-legend">
        <span><i className="dot deaths" />Deaths rank</span>
        <span><i className="dot ylds" />YLD rank</span>
      </div>
      <EChart option={option} height={Math.max(430, rows.length * 34 + 90)} />
    </>
  );
}
