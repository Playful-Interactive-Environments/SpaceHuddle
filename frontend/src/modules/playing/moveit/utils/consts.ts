export const maxCleanupThreshold = 3;
export const playableReducingFactor = 1;
export const cleanupTime = 60;

// driving simulation: one tracking step every intervalCalculationTime ms, time runs timeScaleFactor
// times faster than in reality; kept here (not in DriveToLocation) to avoid circular imports
export const timeScaleFactor = 10;
export const intervalCalculationTime = 50;
export const drivingStepTime =
  (intervalCalculationTime / 1000) * timeScaleFactor;

export const calcChartHeight = (maxChartValue: number): number => {
  const height =
    maxChartValue > maxCleanupThreshold
      ? maxChartValue + 1
      : maxCleanupThreshold;
  if (height > 5) {
    return Math.ceil(height / 10) * 10;
  }
  return height;
};

export const convertFontSizeToScreenSize = (
  fontSize: number,
  gameWidth: number
): string => {
  if (gameWidth) {
    const divisionFactor = gameWidth / 750;
    return `${fontSize * divisionFactor}px`;
  }
  return `${fontSize}px`;
};

export const remToPx = (value: number): number => {
  const rootFontSize = parseFloat(
    getComputedStyle(document.documentElement).fontSize
  );
  return value * rootFontSize;
};
