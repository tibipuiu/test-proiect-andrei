import type { FilterState, OptionSets } from '../types';

interface FiltersProps {
  filters: FilterState;
  options: OptionSets;
  onChange: (filters: FilterState) => void;
}

const topChoices = [10, 20, 30];

export default function Filters({ filters, options, onChange }: FiltersProps) {
  const update = <K extends keyof FilterState>(key: K, value: FilterState[K]) =>
    onChange({ ...filters, [key]: value });

  return (
    <section className="filter-bar" aria-label="Dashboard filters">
      <label>
        <span>Location</span>
        <select value={filters.location} onChange={(event) => update('location', event.target.value)}>
          {options.locations.map((value) => (
            <option key={value}>{value}</option>
          ))}
        </select>
      </label>
      <label>
        <span>Year</span>
        <select value={filters.year} onChange={(event) => update('year', Number(event.target.value))}>
          {options.years.map((value) => (
            <option key={value}>{value}</option>
          ))}
        </select>
      </label>
      <label>
        <span>Sex</span>
        <select value={filters.sex} onChange={(event) => update('sex', event.target.value)}>
          {options.sexes.map((value) => (
            <option key={value}>{value}</option>
          ))}
        </select>
      </label>
      <label>
        <span>Age</span>
        <select value={filters.age} onChange={(event) => update('age', event.target.value)}>
          {options.ages.map((value) => (
            <option key={value}>{value}</option>
          ))}
        </select>
      </label>
      <label>
        <span>Metric</span>
        <select value={filters.metric} onChange={(event) => update('metric', event.target.value)}>
          {options.metrics.map((value) => (
            <option key={value}>{value}</option>
          ))}
        </select>
      </label>
      <label>
        <span>Search cause</span>
        <input
          value={filters.search}
          onChange={(event) => update('search', event.target.value)}
          placeholder="migraine, back pain..."
          type="search"
        />
      </label>
      <fieldset>
        <legend>Show</legend>
        <div className="segmented">
          {topChoices.map((value) => (
            <button
              type="button"
              key={value}
              className={filters.topN === value ? 'active' : ''}
              onClick={() => update('topN', value)}
            >
              Top {value}
            </button>
          ))}
        </div>
      </fieldset>
    </section>
  );
}
