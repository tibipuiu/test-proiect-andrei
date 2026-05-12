export type GbdMeasure = 'Deaths' | 'YLLs' | 'YLDs' | 'DALYs' | string;

export interface GbdRow {
  location: string;
  year: number;
  age: string;
  sex: string;
  cause: string;
  measure: GbdMeasure;
  metric: string;
  val: number;
  upper?: number;
  lower?: number;
}

export interface FilterState {
  location: string;
  year: number;
  age: string;
  sex: string;
  metric: string;
  search: string;
  topN: number;
}

export interface RankedCause {
  cause: string;
  deaths?: number;
  deathsUpper?: number;
  deathsLower?: number;
  ylds?: number;
  yldsUpper?: number;
  yldsLower?: number;
  dalys?: number;
  dalysUpper?: number;
  dalysLower?: number;
  deathRank?: number;
  yldRank?: number;
  dalyRank?: number;
  hiddenBurdenScore?: number;
  highlighted: boolean;
}

export interface OptionSets {
  locations: string[];
  years: number[];
  ages: string[];
  sexes: string[];
  metrics: string[];
  causes: string[];
}
