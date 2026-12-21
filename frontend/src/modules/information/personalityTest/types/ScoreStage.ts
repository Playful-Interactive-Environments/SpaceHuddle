import Color from 'colorjs.io';
import * as themeColors from '@/utils/themeColors';

/**
 * Possible score range of one result type (category) per test.
 * Derived from the questions in data/survey.json and the calculation in the *Type.ts files:
 * - big5: 10 rating questions (1-5) per type → 10..50
 * - brainhex: 3 rating questions (answer - 3 → -2..2) plus one order question (1..7) per type → -5..13
 * - communication: 12 single choice questions, one option per type → 0..12
 * - logisticsJob: 12 yes/no questions per type → 0..12
 * - thinkingHats: 6 single choice questions, one option per type → 0..6
 * - shopping: no value per type, but one total score of 10 rating questions (1-5) → 10..50.
 *   The type is derived from that score (see ShoppingType.ts), so the stages are the types.
 */
export interface FixedScoreStage {
  /** upper bound (inclusive) of the stage */
  max: number;
  /** full i18n key of the stage name */
  labelKey: string;
  /** result type the stage stands for (points tests) */
  resultType?: string;
}

export interface ScoreRange {
  min: number;
  max: number;
  /** number of evenly split stages for values >= 0 */
  stageCount?: number;
  /** explicit stages instead of an even split (ascending, last max = range max) */
  fixedStages?: FixedScoreStage[];
  /**
   * resultTypeValues: one value per result type → one chart per category
   * points: one total score per participant → a single chart
   */
  source: 'resultTypeValues' | 'points';
}

const shoppingName = (type: string): string =>
  `module.information.personalityTest.shopping.result.${type}.name`;

const scoreRanges: { [test: string]: ScoreRange } = {
  big5: { min: 10, max: 50, stageCount: 5, source: 'resultTypeValues' },
  brainhex: { min: -5, max: 13, stageCount: 5, source: 'resultTypeValues' },
  communication: { min: 0, max: 12, stageCount: 5, source: 'resultTypeValues' },
  logisticsJob: { min: 0, max: 12, stageCount: 5, source: 'resultTypeValues' },
  thinkingHats: { min: 0, max: 6, stageCount: 5, source: 'resultTypeValues' },
  // thresholds must match ShoppingCalculation.calculateResultTypeValues
  shopping: {
    min: 10,
    max: 50,
    source: 'points',
    fixedStages: [
      { max: 15, labelKey: shoppingName('bargain'), resultType: 'bargain' },
      {
        max: 20,
        labelKey: shoppingName('deliberate'),
        resultType: 'deliberate',
      },
      { max: 30, labelKey: shoppingName('impulsive'), resultType: 'impulsive' },
      { max: 50, labelKey: shoppingName('brands'), resultType: 'brands' },
    ],
  },
};

/** Max. affinity of a shopping participant to a type (= the own type). */
export const SHOPPING_AFFINITY_MAX = 10;

/**
 * Shopping only stores the total points. To compare the types like in the other tests,
 * each type gets an affinity of 10 minus the distance (in points) of the participant's
 * points to the point range of the type, min. 0. The own type gets 10, the nearest
 * neighbouring type becomes the secondary type.
 * Example 23 points: impulsive 10, deliberate 7 (3 points to 20), bargain 2, brands 2.
 */
export function getShoppingTypeValues(points: number): {
  [key: string]: number;
} {
  const values: { [key: string]: number } = {};
  let lower = scoreRanges.shopping.min;
  for (const stage of scoreRanges.shopping.fixedStages ?? []) {
    const distance =
      points < lower
        ? lower - points
        : points > stage.max
          ? points - stage.max
          : 0;
    if (stage.resultType)
      values[stage.resultType] = Math.max(0, SHOPPING_AFFINITY_MAX - distance);
    lower = stage.max + 1;
  }
  return values;
}

/** Values per result type of one participant state (shopping: derived from the points). */
export function getStateResultTypeValues(
  test: string,
  parameter: any // eslint-disable-line @typescript-eslint/no-explicit-any
): { [key: string]: number } | null {
  if (!parameter) return null;
  if (test === 'shopping') {
    const points = parseFloat(parameter.points);
    return isNaN(points) ? null : getShoppingTypeValues(points);
  }
  return parameter.resultTypeValues ?? null;
}

/** names (module.information.personalityTest.statistic.stage.*) of evenly split positive stages */
const stageNames: { [count: number]: string[] } = {
  3: ['low', 'medium', 'high'],
  4: ['low', 'medium', 'high', 'veryHigh'],
  5: ['veryLow', 'low', 'medium', 'high', 'veryHigh'],
};

export interface ScoreStage {
  /** full i18n key of the stage name (empty for single value columns) */
  labelKey: string;
  min: number;
  max: number;
  color: string;
  negative: boolean;
}

const stageKey = (name: string): string =>
  `module.information.personalityTest.statistic.stage.${name}`;

export function getScoreRange(test: string): ScoreRange | null {
  return scoreRanges[test] ?? null;
}

/**
 * Colors of the positive stages: orange → yellow → yellowish greens → green.
 * Red is reserved for negative values.
 */
function getPositiveColorAt(t: number): string {
  const yellow = new Color(themeColors.getYellowColor().trim()).to('lch');
  const green = new Color(themeColors.getGreenColor().trim()).to('lch');
  // the theme yellow is amber: shift it a bit towards orange for the lowest stage …
  const orange = yellow.clone().set({ h: (h: number) => h - 18 });
  // … and towards a bright, clear yellow for the middle of the scale
  const brightYellow = yellow
    .clone()
    .set({ h: (h: number) => h + 22, l: (l: number) => l + 10 });
  const stops: [number, Color][] = [
    [0, orange],
    [0.25, yellow],
    [0.5, brightYellow],
    [1, green],
  ];
  const clamped = Math.min(1, Math.max(0, t));
  let s = 1;
  while (s < stops.length - 1 && clamped > stops[s][0]) s++;
  const [t0, c0] = stops[s - 1];
  const [t1, c1] = stops[s];
  const color = c0.mix(c1, (clamped - t0) / (t1 - t0), {
    space: 'lch',
  }) as Color;
  return color
    .to('srgb')
    .toGamut()
    .toString({ format: 'hex', collapse: false });
}

function getPositiveStageColors(count: number): string[] {
  const colors: string[] = [];
  for (let i = 0; i < count; i++)
    colors.push(getPositiveColorAt(count > 1 ? i / (count - 1) : 1));
  return colors;
}

/** Color of a score value: red if negative, otherwise orange (low) → green (high). */
export function getScoreColor(test: string, value: number): string {
  const range = getScoreRange(test);
  if (!range) return themeColors.getYellowColor().trim();
  if (value < 0) return themeColors.getRedColor().trim();
  const start = Math.max(0, range.min);
  return getPositiveColorAt(
    range.max > start ? (value - start) / (range.max - start) : 1
  );
}

/**
 * Splits the score range of a test into stages. Values below 0 get their own red stage,
 * the range from 0 (or the minimum) up to the maximum is split evenly into stageCount stages.
 */
export function getScoreStages(test: string): ScoreStage[] {
  const range = getScoreRange(test);
  if (!range) return [];
  const stages: ScoreStage[] = [];
  if (range.min < 0) {
    stages.push({
      labelKey: stageKey('negative'),
      min: range.min,
      max: -1,
      color: themeColors.getRedColor().trim(),
      negative: true,
    });
  }
  const start = Math.max(0, range.min);
  if (range.fixedStages) {
    const colors = getPositiveStageColors(range.fixedStages.length);
    let lower = start;
    range.fixedStages.forEach((stage, i) => {
      stages.push({
        labelKey: stage.labelKey,
        min: lower,
        max: stage.max,
        color: colors[i],
        negative: false,
      });
      lower = stage.max + 1;
    });
    return stages;
  }
  const valueCount = range.max - start + 1;
  const stageCount = Math.min(range.stageCount ?? 5, valueCount);
  const names = stageNames[stageCount] ?? stageNames[5];
  const colors = getPositiveStageColors(stageCount);
  for (let i = 0; i < stageCount; i++) {
    const lower = start + Math.round((i * valueCount) / stageCount);
    const upper = start + Math.round(((i + 1) * valueCount) / stageCount) - 1;
    stages.push({
      labelKey: stageKey(names[i] ?? 'medium'),
      min: lower,
      max: upper,
      color: colors[i],
      negative: false,
    });
  }
  return stages;
}

/** Index of the stage the value belongs to; values outside the range are clamped to the outer stages. */
export function getScoreStageIndex(
  stages: ScoreStage[],
  value: number
): number {
  if (stages.length === 0) return -1;
  if (value < stages[0].min) return 0;
  for (let i = 0; i < stages.length; i++) {
    if (value <= stages[i].max) return i;
  }
  return stages.length - 1;
}

/** Up to this many possible values, the heatmap gets one column per value instead of stages. */
const MAX_VALUE_COLUMNS = 13;

/**
 * Columns of the score heatmap: one column per possible value for small ranges
 * (e.g. thinkingHats 0..6), otherwise the stages of getScoreStages.
 * The color follows the score: negative red, then orange → yellow → green.
 */
export function getScoreColumns(test: string): ScoreStage[] {
  const range = getScoreRange(test);
  if (!range) return [];
  if (range.fixedStages || range.max - range.min + 1 > MAX_VALUE_COLUMNS)
    return getScoreStages(test);
  const columns: ScoreStage[] = [];
  const start = Math.max(0, range.min);
  for (let value = range.min; value < start; value++) {
    columns.push({
      labelKey: '',
      min: value,
      max: value,
      color: themeColors.getRedColor().trim(),
      negative: true,
    });
  }
  const colors = getPositiveStageColors(range.max - start + 1);
  for (let value = start; value <= range.max; value++) {
    columns.push({
      labelKey: '',
      min: value,
      max: value,
      color: colors[value - start],
      negative: false,
    });
  }
  return columns;
}

/** Point range (inclusive) of one shopping type. */
export interface ShoppingTypeRange {
  resultType: string;
  labelKey: string;
  min: number;
  max: number;
}

/** The point ranges of the shopping types, as used by ShoppingCalculation. */
export function getShoppingTypeRanges(): ShoppingTypeRange[] {
  const range = scoreRanges.shopping;
  const ranges: ShoppingTypeRange[] = [];
  let lower = range.min;
  for (const stage of range.fixedStages ?? []) {
    ranges.push({
      resultType: stage.resultType ?? '',
      labelKey: stage.labelKey,
      min: lower,
      max: stage.max,
    });
    lower = stage.max + 1;
  }
  return ranges;
}

/**
 * Distance in points from the total points to the point range of a shopping type
 * (0 = inside the range, i.e. the participant is of that type).
 */
export function getShoppingTypeDistance(
  resultType: string,
  points: number
): number {
  const range = getShoppingTypeRanges().find(
    (item) => item.resultType === resultType
  );
  if (!range) return 0;
  if (points < range.min) return range.min - points;
  if (points > range.max) return points - range.max;
  return 0;
}

/**
 * Stages of the distance to a shopping type: inside the range green,
 * the further away the more orange.
 */
export function getShoppingDistanceStages(): ScoreStage[] {
  const bounds: [number, number][] = [
    [0, 0],
    [1, 3],
    [4, 6],
    [7, 10],
    [11, 20],
    [21, 40],
  ];
  return bounds.map(([min, max], index) => ({
    labelKey: index === 0 ? stageKey('inRange') : '',
    min,
    max,
    color: getPositiveColorAt(1 - index / (bounds.length - 1)),
    negative: false,
  }));
}
