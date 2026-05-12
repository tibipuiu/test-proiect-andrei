import Papa from 'papaparse';
import type { FilterState, GbdRow, OptionSets } from '../types';

export const DEFAULT_DATA_URL = '/data/gbd_story_a.csv';
export const SAMPLE_DATA_URL = '/data/gbd_story_a_sample.csv';

const COLUMN_ALIASES: Record<keyof GbdRow, string[]> = {
  location: ['location', 'location_name', 'Location'],
  year: ['year', 'year_id', 'Year'],
  age: ['age', 'age_name', 'age_group_name', 'Age'],
  sex: ['sex', 'sex_name', 'Sex'],
  cause: ['cause', 'cause_name', 'Cause'],
  measure: ['measure', 'measure_name', 'Measure'],
  metric: ['metric', 'metric_name', 'Metric'],
  val: ['val', 'Value', 'value', 'mean', 'Mean'],
  upper: ['upper', 'Upper'],
  lower: ['lower', 'Lower'],
};

const MEASURE_ALIASES: Record<string, string> = {
  deaths: 'Deaths',
  death: 'Deaths',
  yll: 'YLLs',
  ylls: 'YLLs',
  'years of life lost': 'YLLs',
  yld: 'YLDs',
  ylds: 'YLDs',
  'years lived with disability': 'YLDs',
  daly: 'DALYs',
  dalys: 'DALYs',
  'disability-adjusted life years': 'DALYs',
};

const clean = (value: unknown) => String(value ?? '').trim();

const normalizedKey = (key: string) => key.trim().replace(/\s+/g, '_').toLowerCase();

const toNumber = (value: unknown): number | undefined => {
  if (value === null || value === undefined || value === '') return undefined;
  const parsed = Number(String(value).replace(/,/g, ''));
  return Number.isFinite(parsed) ? parsed : undefined;
};

const getAliasedValue = (row: Record<string, unknown>, field: keyof GbdRow) => {
  const lookup = new Map<string, unknown>();
  Object.entries(row).forEach(([key, value]) => lookup.set(normalizedKey(key), value));
  for (const alias of COLUMN_ALIASES[field]) {
    const found = lookup.get(normalizedKey(alias));
    if (found !== undefined && found !== null && String(found).trim() !== '') return found;
  }
  return undefined;
};

const normalizeMeasure = (measure: string) => MEASURE_ALIASES[measure.toLowerCase()] ?? measure;

export const normalizeRows = (records: Record<string, unknown>[]): GbdRow[] =>
  records.flatMap((record) => {
      const year = toNumber(getAliasedValue(record, 'year'));
      const val = toNumber(getAliasedValue(record, 'val'));
      const cause = clean(getAliasedValue(record, 'cause'));
      const measure = normalizeMeasure(clean(getAliasedValue(record, 'measure')));
      if (!year || val === undefined || !cause || !measure) return [];

      const row: GbdRow = {
        location: clean(getAliasedValue(record, 'location')) || 'Unknown',
        year,
        age: clean(getAliasedValue(record, 'age')) || 'All ages',
        sex: clean(getAliasedValue(record, 'sex')) || 'Both',
        cause,
        measure,
        metric: clean(getAliasedValue(record, 'metric')) || 'Number',
        val,
      };

      const upper = toNumber(getAliasedValue(record, 'upper'));
      const lower = toNumber(getAliasedValue(record, 'lower'));
      if (upper !== undefined) row.upper = upper;
      if (lower !== undefined) row.lower = lower;

      return [row];
    });

const getHeaders = (records: Record<string, unknown>[]) => Object.keys(records[0] ?? {});

const describeMissingFields = (records: Record<string, unknown>[]) => {
  const headers = getHeaders(records);
  const normalizedHeaders = new Set(headers.map(normalizedKey));
  const missing = (['location', 'year', 'age', 'sex', 'cause', 'measure', 'val'] as Array<keyof GbdRow>).filter(
    (field) => !COLUMN_ALIASES[field].some((alias) => normalizedHeaders.has(normalizedKey(alias))),
  );

  const messageParts = ['The CSV loaded, but no usable GBD rows were found.'];
  if (missing.length) {
    messageParts.push(`Missing required field(s): ${missing.join(', ')}.`);
  }
  if (headers.length) {
    messageParts.push(`Detected columns: ${headers.slice(0, 18).join(', ')}${headers.length > 18 ? ', ...' : ''}.`);
  }
  messageParts.push('For this dashboard, the CSV needs causes plus Deaths and YLDs rows, not only prevalence/incidence.');
  return messageParts.join(' ');
};

const fetchText = async (url: string) => {
  const response = await fetch(url, { cache: 'no-store' });
  if (!response.ok) throw new Error(`Could not load ${url}`);
  return response.text();
};

export const loadGbdRows = async (defaultUrl = DEFAULT_DATA_URL): Promise<{ rows: GbdRow[]; sourceUrl: string }> => {
  let csvText = '';
  let sourceUrl = defaultUrl;

  try {
    csvText = await fetchText(defaultUrl);
  } catch {
    sourceUrl = SAMPLE_DATA_URL;
    csvText = await fetchText(SAMPLE_DATA_URL);
  }

  const parsed = Papa.parse<Record<string, unknown>>(csvText, {
    header: true,
    dynamicTyping: false,
    skipEmptyLines: true,
  });

  if (parsed.errors.length > 0 && parsed.data.length === 0) {
    throw new Error(parsed.errors[0]?.message ?? 'The CSV could not be parsed.');
  }

  const rows = normalizeRows(parsed.data);
  if (!rows.length) throw new Error(describeMissingFields(parsed.data));
  return { rows, sourceUrl };
};

const uniqueSorted = (values: string[]) =>
  Array.from(new Set(values.filter(Boolean))).sort((a, b) => a.localeCompare(b));

export const getOptionSets = (rows: GbdRow[]): OptionSets => ({
  locations: uniqueSorted(rows.map((row) => row.location)),
  years: Array.from(new Set(rows.map((row) => row.year))).sort((a, b) => b - a),
  ages: uniqueSorted(rows.map((row) => row.age)),
  sexes: uniqueSorted(rows.map((row) => row.sex)),
  metrics: uniqueSorted(rows.map((row) => row.metric)),
  causes: uniqueSorted(rows.map((row) => row.cause)),
});

const preferredFrom = <T extends string | number>(available: T[], preferred: T[], fallback?: T) => {
  for (const item of preferred) {
    if (available.includes(item)) return item;
  }
  return fallback ?? available[0];
};

export const buildDefaultFilters = (options: OptionSets): FilterState => ({
  location: preferredFrom(options.locations, ['Global'], options.locations[0]),
  year: preferredFrom(options.years, [2023], options.years[0]),
  age: preferredFrom(options.ages, ['Age-standardized', 'All ages'], options.ages[0]),
  sex: preferredFrom(options.sexes, ['Both'], options.sexes[0]),
  metric: preferredFrom(options.metrics, ['Rate', 'Number'], options.metrics[0]),
  search: '',
  topN: 20,
});

export const filterRows = (rows: GbdRow[], filters: FilterState) =>
  rows.filter(
    (row) =>
      row.location === filters.location &&
      row.year === filters.year &&
      row.age === filters.age &&
      row.sex === filters.sex &&
      row.metric === filters.metric,
  );

export const formatNumber = (value?: number) => {
  if (value === undefined || Number.isNaN(value)) return 'No data';
  if (value >= 1_000_000) return `${(value / 1_000_000).toFixed(value >= 10_000_000 ? 0 : 1)}M`;
  if (value >= 1_000) return `${(value / 1_000).toFixed(value >= 10_000 ? 0 : 1)}k`;
  if (value >= 100) return value.toFixed(0);
  if (value >= 10) return value.toFixed(1);
  return value.toFixed(2);
};

export const formatInterval = (lower?: number, upper?: number) => {
  if (lower === undefined || upper === undefined) return 'Uncertainty interval not available';
  return `${formatNumber(lower)} to ${formatNumber(upper)}`;
};

export const fuzzyFindCause = (available: string[], desired: string) => {
  const wanted = desired.toLowerCase();
  return (
    available.find((cause) => cause.toLowerCase() === wanted) ??
    available.find((cause) => cause.toLowerCase().includes(wanted) || wanted.includes(cause.toLowerCase()))
  );
};
