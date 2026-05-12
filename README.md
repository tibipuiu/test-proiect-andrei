# GBD hidden burden dashboard

An interactive public data-journalism dashboard for the story:

**“The diseases that don’t kill you but quietly steal your life”**

The app compares fatal burden, especially Deaths, with nonfatal disability burden, especially YLDs, using Global Burden of Disease 2023 CSV exports from IHME / GHDx.

## Run locally

```bash
npm install
npm run dev
```

Then open the local URL printed by Vite.

## Build

```bash
npm run build
```

The static site is generated in `dist/`.

## Data files

The dashboard first tries to load:

```text
public/data/gbd_story_a.csv
```

If that file is not present, it falls back to:

```text
public/data/gbd_story_a_sample.csv
```

To use real IHME / GBD data, export one or more CSVs from GHDx, shape or combine them into the expected columns, and place the main file at `public/data/gbd_story_a.csv`.

Expected columns:

```text
location, year, age, sex, cause, measure, metric, val, upper, lower
```

The loader also accepts common GBD/IHME naming differences:

```text
Location or location_name -> location
Year -> year
Age or age_name -> age
Sex or sex_name -> sex
Cause or cause_name -> cause
Measure or measure_name -> measure
Metric or metric_name -> metric
Value or mean -> val
Upper -> upper
Lower -> lower
```

Recommended default rows for the main ranking charts:

- `location = Global`
- `sex = Both`
- `age = Age-standardized` if available, otherwise `All ages`
- `metric = Rate` if available, otherwise `Number`
- measures should include at least `Deaths` and `YLDs`; `DALYs` improves the table and scatterplot tooltips

## GitHub Pages deployment

This project is configured as a static Vite site with `base: './'`, so it can be published from `dist/` under a GitHub Pages project URL.

One simple workflow:

```bash
npm install
npm run build
npm run deploy
```

The `deploy` script uses the `gh-pages` package to publish `dist/` to the `gh-pages` branch.

Alternative GitHub Actions deployment:

1. In GitHub, go to **Settings → Pages**.
2. Choose **GitHub Actions** as the source.
3. Add a workflow that installs dependencies, runs `npm run build`, and uploads the `dist/` folder as a Pages artifact.

## Project structure

```text
src/utils/data.ts              CSV loading, column normalization, default filters
src/utils/ranking.ts           Deaths/YLDs/DALYs pivoting and rank calculations
src/components/RankingDumbbell.tsx
src/components/KillVsDisableScatter.tsx
src/components/TopBarChart.tsx
src/components/HiddenBurdenTable.tsx
src/components/CountryComparison.tsx
src/components/TimeTrend.tsx
```

## Notes

The hidden burden score is an editorial score, not an official IHME metric:

```text
hidden burden score = death_rank - yld_rank
```

A high positive score means a condition ranks much higher by disability than by deaths.
