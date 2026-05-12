import type { RankedCause } from '../types';
import { formatInterval, formatNumber } from '../utils/data';
import EChart, { type ChartOption } from './EChart';
import type { ChartCallbackParam } from '../utils/chart';

interface TopBarChartProps {
  data: RankedCause[];
  field: 'deaths' | 'ylds';
  title: string;
  color: string;
}

export default function TopBarChart({ data, field, title, color }: TopBarChartProps) {
  const rankField = field === 'deaths' ? 'deathRank' : 'yldRank';
  const lowerField = field === 'deaths' ? 'deathsLower' : 'yldsLower';
  const upperField = field === 'deaths' ? 'deathsUpper' : 'yldsUpper';
  const rows = data
    .filter((item) => item[field] !== undefined)
    .sort((a, b) => (a[rankField] ?? 999) - (b[rankField] ?? 999))
    .slice(0, 20)
    .reverse();

  if (!rows.length) return <p className="empty-state">{title} needs matching data for the selected filters.</p>;

  const option: ChartOption = {
    grid: { top: 12, right: 22, bottom: 24, left: 156, containLabel: true },
    tooltip: {
      trigger: 'item',
      formatter: (params: unknown) => {
        const param = (Array.isArray(params) ? params[0] : params) as ChartCallbackParam;
        const item = rows[param.dataIndex];
        return `<strong>#${item[rankField]} ${item.cause}</strong><br/>Value: ${formatNumber(item[field])}<br/>Uncertainty: ${formatInterval(item[lowerField], item[upperField])}`;
      },
    },
    xAxis: { type: 'value', splitLine: { lineStyle: { color: '#e7e2dc' } } },
    yAxis: {
      type: 'category',
      data: rows.map((item) => item.cause),
      axisLabel: { width: 140, overflow: 'truncate', color: '#292521' },
      axisTick: { show: false },
    },
    series: [
      {
        type: 'bar',
        data: rows.map((item) => item[field]),
        itemStyle: { color, borderRadius: [0, 4, 4, 0] },
        label: {
          show: true,
          position: 'right',
          formatter: (params: unknown) => formatNumber(Number((params as ChartCallbackParam).value)),
          color: '#4f4740',
          fontSize: 11,
        },
      },
    ],
  };

  return <EChart option={option} height={520} />;
}
