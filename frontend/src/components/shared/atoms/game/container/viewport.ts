import {
  BackgroundMovement,
  BackgroundPosition,
  CollisionBorderType,
  CollisionRegionData,
  Vec2,
} from './types';

/* eslint-disable @typescript-eslint/no-explicit-any*/

// Camera / viewport math of the GameContainer: size and position of the
// background, pan steps and the offsets of the game objects. Pure functions:
// the state stays in the component (reactive), these only calculate.
//
// backgroundPositionOffset is the screen position of the background center.

/**
 * Display size of a background texture of the size textureSize in a game area
 * of the size gameSize. Without texture the background fills the game area.
 */
export function calculateBackgroundTextureSize(
  backgroundPosition: BackgroundPosition,
  textureSize: Vec2 | null,
  gameSize: Vec2
): Vec2 {
  const [gameWidth, gameHeight] = gameSize;
  if (!textureSize) return [gameWidth, gameHeight];
  const [textureWidth, textureHeight] = textureSize;
  const scaleFactorWidth = textureWidth / gameWidth;
  const scaleFactorHeight = textureHeight / gameHeight;
  switch (backgroundPosition) {
    case BackgroundPosition.None:
      return [textureWidth, textureHeight];
    case BackgroundPosition.Stretch:
      return [gameWidth, gameHeight];
    case BackgroundPosition.Contain:
      if (scaleFactorWidth > scaleFactorHeight)
        return [gameWidth, textureHeight / scaleFactorWidth];
      return [textureWidth / scaleFactorHeight, gameHeight];
    case BackgroundPosition.Cover:
    default:
      if (scaleFactorWidth > scaleFactorHeight)
        return [textureWidth / scaleFactorHeight, gameHeight];
      return [gameWidth, textureHeight / scaleFactorWidth];
  }
}

/**
 * Start offset (background centered) and the range in which the background
 * can be moved without showing an empty area.
 */
export function calculateOffsetRange(
  textureSize: Vec2,
  gameSize: Vec2
): { offset: Vec2; min: Vec2; max: Vec2 } {
  const offset: Vec2 = [gameSize[0] / 2, gameSize[1] / 2];
  const min: Vec2 = [...offset];
  const max: Vec2 = [...offset];
  for (const axis of [0, 1]) {
    const delta = textureSize[axis] - gameSize[axis];
    if (delta > 0) {
      min[axis] -= delta / 2;
      max[axis] += delta / 2;
    }
  }
  return { offset, min, max };
}

/** Offset of game objects whose coordinates refer to an area of the given size. */
export function offsetRelativeTo(size: Vec2, offset: Vec2): Vec2 {
  return [size[0] / 2 - offset[0], size[1] / 2 - offset[1]];
}

/** Offset of the previous background tile (endless panning). */
export function circleOffset(offset: Vec2, textureSize: Vec2): Vec2 {
  return [offset[0] - textureSize[0], offset[1] - textureSize[1]];
}

/** Position of the background sprite; endless panning shows several tiles. */
export function backgroundTexturePosition(
  offset: Vec2,
  textureSize: Vec2,
  endlessPanning: boolean,
  movement: BackgroundMovement,
  autoPanDirection: Vec2
): Vec2 {
  if (!endlessPanning) return offset;
  if (movement === BackgroundMovement.Pan)
    return [offset[0] - textureSize[0] / 2, offset[1] - textureSize[1] / 2];
  return [
    offset[0] - (textureSize[0] / 2) * Math.abs(autoPanDirection[0]),
    offset[1] - (textureSize[1] / 2) * Math.abs(autoPanDirection[1]),
  ];
}

/** Size of the background sprite; endless panning shows several tiles. */
export function backgroundTexturePositionSize(
  textureSize: Vec2,
  endlessPanning: boolean,
  movement: BackgroundMovement,
  autoPanDirection: Vec2
): Vec2 {
  if (!endlessPanning) return textureSize;
  if (movement === BackgroundMovement.Pan)
    return [textureSize[0] * 2, textureSize[1] * 2];
  return [
    textureSize[0] * (Math.abs(autoPanDirection[0]) + 1),
    textureSize[1] * (Math.abs(autoPanDirection[1]) + 1),
  ];
}

/** Can the background move along the axis (then the borders are wider)? */
export function usesDefaultBounds(
  movement: BackgroundMovement,
  autoPanAxis: number
): boolean {
  if (movement === BackgroundMovement.Pan) return false;
  if (movement === BackgroundMovement.Auto && Math.abs(autoPanAxis) > 0)
    return false;
  return true;
}

/** Size of the area enclosed by the collision borders. */
export function boundsSize(
  collisionBorders: CollisionBorderType,
  gameSize: Vec2,
  textureSize: Vec2,
  endlessPanning: boolean,
  movement: BackgroundMovement,
  boundsScaleFactor: Vec2
): Vec2 {
  if (collisionBorders !== CollisionBorderType.Background)
    return [gameSize[0] ? gameSize[0] : 100, gameSize[1] ? gameSize[1] : 100];
  if (endlessPanning && movement !== BackgroundMovement.None)
    return [
      textureSize[0] * boundsScaleFactor[0],
      textureSize[1] * boundsScaleFactor[1],
    ];
  return textureSize;
}

//#region pan
/** Number of ticks between two pan steps at the default speed. */
export function panDefaultInterval(gameWidth: number): number {
  return Math.max(Math.round(1400 / gameWidth), 1);
}

export function panInterval(defaultInterval: number, panSpeed: number): number {
  let interval = defaultInterval;
  if (panSpeed > 0) interval = Math.round(interval / panSpeed);
  return Math.max(interval, 1);
}

/**
 * Pan step and speed for a pan direction. Fast pans move more often, not in
 * bigger steps (up to the default interval); every moving axis moves at least 1px.
 */
export function calculatePan(
  vector: Vec2,
  defaultInterval: number
): { panVector: Vec2; panSpeed: number } {
  const distanceX = Math.round(vector[0] * 5);
  const distanceY = Math.round(vector[1] * 5);
  const panSpeed = Math.max(Math.abs(distanceX), Math.abs(distanceY));
  const panVector: Vec2 = [0, 0];
  if (panSpeed > 0) {
    const panIntervalFactor =
      defaultInterval / panInterval(defaultInterval, panSpeed);
    panVector[0] = Math.round(distanceX / panIntervalFactor);
    panVector[1] = Math.round(distanceY / panIntervalFactor);
  }
  for (const axis of [0, 1]) {
    if (vector[axis] > 0 && panVector[axis] === 0) panVector[axis] = 1;
    if (vector[axis] < 0 && panVector[axis] === 0) panVector[axis] = -1;
  }
  return { panVector, panSpeed };
}

/**
 * Next background offset of a pan step. Leaving the range wraps around for
 * endless panning, otherwise it stops at the border (outOfRange: true). Only
 * the axes outside the range are changed in this case.
 */
export function panStep(
  offset: Vec2,
  panVector: Vec2,
  min: Vec2,
  max: Vec2,
  gameSize: Vec2,
  endlessPanning: boolean
): { offset: Vec2; outOfRange: boolean } {
  const next: Vec2 = [offset[0] + panVector[0], offset[1] + panVector[1]];
  const upper: Vec2 = endlessPanning
    ? [max[0] + gameSize[0], max[1] + gameSize[1]]
    : max;
  const outOfRange = [0, 1].some(
    (axis) => next[axis] < min[axis] || next[axis] > upper[axis]
  );
  if (!outOfRange) return { offset: next, outOfRange: false };
  const result: Vec2 = [...offset];
  for (const axis of [0, 1]) {
    if (next[axis] < min[axis])
      result[axis] = endlessPanning
        ? upper[axis] - (min[axis] - next[axis])
        : min[axis];
    if (next[axis] > upper[axis])
      result[axis] = endlessPanning
        ? min[axis] + (next[axis] - upper[axis])
        : upper[axis];
  }
  return { offset: result, outOfRange: !endlessPanning };
}

/**
 * Offset as percent of the movable range ('current') or the visible part of
 * the background in percent ('min' / 'max'), as emitted by updateOffset.
 */
export function convertToRelativePosition(
  position: Vec2,
  type: 'min' | 'max' | 'current',
  textureSize: Vec2,
  gameSize: Vec2,
  offsetMin: Vec2
): Vec2 {
  const [gameWidth, gameHeight] = gameSize;
  const deltaX = textureSize[0] - gameWidth;
  const deltaY = textureSize[1] - gameHeight;
  const max = [gameWidth + deltaX / 2, gameHeight + deltaY];
  switch (type) {
    case 'current':
      return [
        deltaX > 0 ? 100 - ((position[0] - offsetMin[0]) / deltaX) * 100 : 0,
        deltaY > 0 ? 100 - ((position[1] - offsetMin[1]) / deltaY) * 100 : 0,
      ];
    case 'min':
      return [
        ((position[0] + gameWidth / 2 - max[0]) / textureSize[0]) * 100 * -1,
        ((position[1] + gameHeight / 2 - max[1]) / textureSize[1]) * 100 * -1,
      ];
    case 'max':
      return [
        ((position[0] - gameWidth / 2 - max[0]) / textureSize[0]) * 100 * -1,
        ((position[1] - gameHeight / 2 - max[1]) / textureSize[1]) * 100 * -1,
      ];
  }
}

/** Move the center of filters (e.g. shockwave) together with the background. */
export function shiftFilterCenters(
  filters: any[] | null | undefined,
  delta: Vec2
): void {
  if (!filters) return;
  for (const filter of filters) {
    if (filter.center) {
      filter.center[0] += delta[0];
      filter.center[1] += delta[1];
    }
  }
}
//#endregion pan

/**
 * Horizontal position and anchor of the text of a region, so that the text
 * stays visible while the region is partly outside the screen. anchor is null
 * if the region is not visible (keep the previous anchor).
 */
export function regionTextPosition(
  region: Pick<CollisionRegionData, 'size'> & {
    body: { position: { x: number } };
  },
  gameWidth: number
): { x: number; anchor: number | null } {
  const x = region.body.position.x;
  const halfWidth = region.size[0] / 2;
  if (x - halfWidth <= 0 && x + halfWidth >= gameWidth)
    return { x: -x + gameWidth / 2, anchor: 0.5 };
  if (x - halfWidth < gameWidth && x + halfWidth > 0) {
    if (x > gameWidth && x - halfWidth < gameWidth)
      return { x: -x + gameWidth, anchor: 1 };
    if (x < 0 && x + halfWidth > 0) return { x: -x, anchor: 0 };
    return { x: 0, anchor: x / gameWidth };
  }
  return { x: 0, anchor: null };
}
