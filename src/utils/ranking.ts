import type { GbdRow, RankedCause } from '../types';

export const HIGHLIGHT_CAUSES = [
  'Migraine',
  'Tension-type headache',
  'Low back pain',
  'Neck pain',
  'Depressive disorders',
  'Anxiety disorders',
  'Osteoarthritis',
  'Diabetes mellitus',
  'Age-related hearing loss',
  'Vision loss',
  'Ischemic heart disease',
  'Stroke',
];

const normalize = (value: string) => value.toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();

const isHighlighted = (cause: string) => {
  const normalizedCause = normalize(cause);
  return HIGHLIGHT_CAUSES.some((highlight) => {
    const normalizedHighlight = normalize(highlight);
    return normalizedCause.includes(normalizedHighlight) || normalizedHighlight.includes(normalizedCause);
  });
};

type RankMeasureKey = 'deaths' | 'ylds' | 'dalys';

const measureKey = (measure: string): RankMeasureKey | undefined => {
  const normalizedMeasure = measure.toLowerCase();
  if (normalizedMeasure === 'deaths') return 'deaths';
  if (normalizedMeasure === 'ylds') return 'ylds';
  if (normalizedMeasure === 'dalys') return 'dalys';
  return undefined;
};

export const buildRankedCauses = (rows: GbdRow[], search = ''): RankedCause[] => {
  const byCause = new Map<string, RankedCause>();

  rows.forEach((row) => {
    const key = measureKey(row.measure);
    if (!key) return;
    const existing = byCause.get(row.cause) ?? { cause: row.cause, highlighted: isHighlighted(row.cause) };
    existing[key] = (existing[key] ?? 0) + row.val;
    if (key === 'deaths') {
      existing.deathsUpper = row.upper;
      existing.deathsLower = row.lower;
    }
    if (key === 'ylds') {
      existing.yldsUpper = row.upper;
      existing.yldsLower = row.lower;
    }
    if (key === 'dalys') {
      existing.dalysUpper = row.upper;
      existing.dalysLower = row.lower;
    }
    byCause.set(row.cause, existing);
  });

  const ranked = Array.from(byCause.values());

  const assignRank = (field: 'deaths' | 'ylds' | 'dalys', rankField: 'deathRank' | 'yldRank' | 'dalyRank') => {
    ranked
      .filter((item) => item[field] !== undefined)
      .sort((a, b) => (b[field] ?? 0) - (a[field] ?? 0))
      .forEach((item, index) => {
        item[rankField] = index + 1;
      });
  };

  assignRank('deaths', 'deathRank');
  assignRank('ylds', 'yldRank');
  assignRank('dalys', 'dalyRank');

  ranked.forEach((item) => {
    if (item.deathRank !== undefined && item.yldRank !== undefined) {
      item.hiddenBurdenScore = item.deathRank - item.yldRank;
    }
  });

  const query = search.trim().toLowerCase();
  return query ? ranked.filter((item) => item.cause.toLowerCase().includes(query)) : ranked;
};

export const topBy = (items: RankedCause[], field: 'deaths' | 'ylds' | 'dalys', count: number) =>
  items
    .filter((item) => item[field] !== undefined)
    .sort((a, b) => (b[field] ?? 0) - (a[field] ?? 0))
    .slice(0, count);
