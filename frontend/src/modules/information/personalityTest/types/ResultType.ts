import surveyConfig from '@/modules/information/personalityTest/data/survey.json';

export function convertToI18nKey(text: string): string {
  return text.replaceAll('.', '').replaceAll("'", '').replaceAll('"', '');
}

export function getResultTypeList(test: string): string[] {
  if (surveyConfig[test]) {
    /*return Object.keys(surveyConfig[test].result).map((item) =>
      item.toLowerCase()
    );
    return Object.keys(surveyConfig[test].result);*/
    return surveyConfig[test].result;
  }
  return [];
}

/**
 * Groups the result types of one participant by their value, highest first.
 * Types with the same value share a rank (dense ranking), so ties are not decided
 * by the (arbitrary) order of the keys.
 */
export function getResultTypeRanks(values: {
  [key: string]: number;
}): { value: number; resultTypes: string[] }[] {
  const ranks: { value: number; resultTypes: string[] }[] = [];
  const sorted = Object.keys(values).sort((a, b) => values[b] - values[a]);
  for (const resultType of sorted) {
    const last = ranks[ranks.length - 1];
    if (last && last.value === values[resultType]) {
      last.resultTypes.push(resultType);
    } else {
      ranks.push({ value: values[resultType], resultTypes: [resultType] });
    }
  }
  return ranks;
}

/**
 * Primary class: all types with the highest value; secondary class: all types with the
 * second highest value. A type with a value <= 0 is never primary or secondary.
 */
export function getPrimarySecondaryClass(values: { [key: string]: number }): {
  primary: string[];
  secondary: string[];
} {
  const ranks = getResultTypeRanks(values).filter((rank) => rank.value > 0);
  return {
    primary: ranks[0]?.resultTypes ?? [],
    secondary: ranks[1]?.resultTypes ?? [],
  };
}

/**
 * Same rules as getPrimarySecondaryClass, for values given as an array
 * (e.g. radar chart data in label order): returns the indices of the classes.
 */
export function getPrimarySecondaryIndices(data: number[]): {
  primary: number[];
  secondary: number[];
} {
  const values: { [key: string]: number } = {};
  data.forEach((value, index) => (values[index] = value));
  const { primary, secondary } = getPrimarySecondaryClass(values);
  return {
    primary: primary.map((key) => Number(key)),
    secondary: secondary.map((key) => Number(key)),
  };
}

/**
 * Weighted class counts of one participant for the statistics: every participant counts
 * exactly 1 per class. If several types are tied, the 1 is split between them
 * (2 tied types → 0.5 each).
 * - primary / secondary: see getPrimarySecondaryClass (values > 0 only)
 * - exception: the type(s) with the lowest value, only if that value is < 0
 * - combined: primary × secondary pairs, weight 1 / (primary count × secondary count)
 * - positions: rank positions (0 = first) for a rank distribution; tied types share
 *   their positions, e.g. 2 types tied for first place get 0.5 on position 0 and 1
 */
export interface ClassWeights {
  primary: { [key: string]: number };
  secondary: { [key: string]: number };
  exception: { [key: string]: number };
  combined: { primary: string; secondary: string; weight: number }[];
  positions: { resultType: string; position: number; weight: number }[];
}

export function getClassWeights(values: {
  [key: string]: number;
}): ClassWeights {
  const split = (types: string[]): { [key: string]: number } => {
    const weights: { [key: string]: number } = {};
    for (const type of types) weights[type] = 1 / types.length;
    return weights;
  };
  const { primary, secondary } = getPrimarySecondaryClass(values);
  const ranks = getResultTypeRanks(values);
  const lowest = ranks[ranks.length - 1];
  const combined: ClassWeights['combined'] = [];
  for (const p of primary) {
    for (const s of secondary) {
      combined.push({
        primary: p,
        secondary: s,
        weight: 1 / (primary.length * secondary.length),
      });
    }
  }
  const positions: ClassWeights['positions'] = [];
  let position = 0;
  for (const rank of ranks) {
    const weight = 1 / rank.resultTypes.length;
    for (let i = 0; i < rank.resultTypes.length; i++) {
      for (const resultType of rank.resultTypes) {
        positions.push({ resultType, position: position + i, weight });
      }
    }
    position += rank.resultTypes.length;
  }
  return {
    primary: split(primary),
    secondary: split(secondary),
    exception: lowest && lowest.value < 0 ? split(lowest.resultTypes) : {},
    combined,
    positions,
  };
}

/** Formats a weighted count for labels and tooltips (max. 2 decimals). */
export function formatWeightedCount(value: number, locale?: string): string {
  return value.toLocaleString(locale, { maximumFractionDigits: 2 });
}

/**
 * Bubble radius (px) of a weighted count in the primary / secondary grid:
 * the area grows with the count, capped so a bubble stays inside its grid cell.
 */
export function getBubbleRadius(value: number): number {
  return Math.min(28, 8 * Math.sqrt(value));
}

// base type of the result values of the tests (Big5Value, BrainhexValue, ...)
// eslint-disable-next-line @typescript-eslint/no-empty-object-type
export interface ResultValue {}

export class ResultCalculation {
  // eslint-disable-next-line @typescript-eslint/no-unused-vars
  calculateResult(answerList: {
    [key: string]: number | { [key: string]: number };
  }): ResultValue {
    return {};
  }
}
