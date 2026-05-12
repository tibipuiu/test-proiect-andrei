import { useEffect, useMemo, useState } from 'react';
import Hero from './components/Hero';
import Filters from './components/Filters';
import RankingDumbbell from './components/RankingDumbbell';
import KillVsDisableScatter from './components/KillVsDisableScatter';
import TopBarChart from './components/TopBarChart';
import HiddenBurdenTable from './components/HiddenBurdenTable';
import CountryComparison from './components/CountryComparison';
import TimeTrend from './components/TimeTrend';
import Methodology from './components/Methodology';
import type { FilterState, GbdRow, OptionSets } from './types';
import { buildDefaultFilters, filterRows, getOptionSets, loadGbdRows } from './utils/data';
import { buildRankedCauses, topBy } from './utils/ranking';

export default function App() {
  const [rows, setRows] = useState<GbdRow[]>([]);
  const [sourceUrl, setSourceUrl] = useState('');
  const [options, setOptions] = useState<OptionSets | null>(null);
  const [filters, setFilters] = useState<FilterState | null>(null);
  const [status, setStatus] = useState<'loading' | 'ready' | 'error'>('loading');
  const [error, setError] = useState('');

  useEffect(() => {
    loadGbdRows()
      .then(({ rows: loadedRows, sourceUrl: loadedSource }) => {
        const optionSets = getOptionSets(loadedRows);
        setRows(loadedRows);
        setSourceUrl(loadedSource);
        setOptions(optionSets);
        setFilters(buildDefaultFilters(optionSets));
        setStatus('ready');
      })
      .catch((err: Error) => {
        setError(err.message);
        setStatus('error');
      });
  }, []);

  const filteredRows = useMemo(() => (filters ? filterRows(rows, filters) : []), [rows, filters]);
  const rankedCauses = useMemo(
    () => (filters ? buildRankedCauses(filteredRows, filters.search) : []),
    [filteredRows, filters],
  );
  const allCauses = useMemo(() => options?.causes ?? [], [options]);

  if (status === 'loading') {
    return (
      <main className="app-shell">
        <Hero />
        <section className="card loading-card">Loading GBD data...</section>
      </main>
    );
  }

  if (status === 'error' || !filters || !options) {
    return (
      <main className="app-shell">
        <Hero />
        <section className="card error-card">
          <h2>Data could not be loaded</h2>
          <p>{error}</p>
        </section>
      </main>
    );
  }

  return (
    <main className="app-shell">
      <Hero />
      <Filters filters={filters} options={options} onChange={setFilters} />

      <section className="source-note">
        Showing <strong>{filteredRows.length.toLocaleString()}</strong> rows from <code>{sourceUrl}</code>.
      </section>

      <section className="card feature-card">
        <div className="section-heading">
          <p className="eyebrow">Main comparison</p>
          <h2>High disability, low death ranking</h2>
          <p>
            Each line connects where a cause ranks by deaths to where it ranks by YLDs. Long lines toward the YLD side
            reveal conditions that rarely kill but occupy a large share of lived illness.
          </p>
        </div>
        <RankingDumbbell data={rankedCauses} topN={filters.topN} />
      </section>

      <section className="card">
        <div className="section-heading">
          <p className="eyebrow">Fatal vs nonfatal burden</p>
          <h2>What kills vs what disables</h2>
        </div>
        <KillVsDisableScatter data={rankedCauses} />
      </section>

      <section className="split-grid">
        <article className="card">
          <div className="section-heading compact">
            <p className="eyebrow">YLDs</p>
            <h2>Top disability causes</h2>
          </div>
          <TopBarChart data={topBy(rankedCauses, 'ylds', 20)} field="ylds" title="Top disability causes" color="#ba4a35" />
        </article>
        <article className="card">
          <div className="section-heading compact">
            <p className="eyebrow">Deaths</p>
            <h2>Top death causes</h2>
          </div>
          <TopBarChart data={topBy(rankedCauses, 'deaths', 20)} field="deaths" title="Top death causes" color="#2d5b7c" />
        </article>
      </section>

      <section className="card">
        <div className="section-heading">
          <p className="eyebrow">Editorial score</p>
          <h2>Hidden burden table</h2>
        </div>
        <HiddenBurdenTable data={rankedCauses} />
      </section>

      <section className="card">
        <div className="section-heading">
          <p className="eyebrow">Place comparison</p>
          <h2>Where disability rates are highest</h2>
        </div>
        <CountryComparison rows={rows} year={filters.year} sex={filters.sex} causes={allCauses} />
      </section>

      <section className="card">
        <div className="section-heading">
          <p className="eyebrow">Since 1990</p>
          <h2>YLD rate trend</h2>
        </div>
        <TimeTrend rows={rows} location={filters.location} age={filters.age} sex={filters.sex} causes={allCauses} />
      </section>

      <Methodology />

      <footer>
        <span>ZME Science</span>
        <span>Built for static publishing with GBD 2023 CSV data.</span>
      </footer>
    </main>
  );
}
