/**
 * Position mapping of the BulgePinchFilter (pixi-filters), e.g. the magnifier of Find It.
 * The filter only distorts the image; this function calculates, for a displayed position,
 * the position whose content is displayed there (same formula as the fragment shader of
 * @pixi/filter-bulge-pinch 5). Clicks mapped with it hit what is visible at the click position.
 */

export interface Position {
  x: number;
  y: number;
}

const smoothstep = (edge0: number, edge1: number, x: number): number => {
  const t = Math.min(Math.max((x - edge0) / (edge1 - edge0), 0), 1);
  return t * t * (3 - 2 * t);
};

const mix = (a: number, b: number, t: number): number => a * (1 - t) + b * t;

/**
 * @param position displayed position (same coordinate system as center and radius)
 * @param center center of the filter
 * @param radius radius of the filter
 * @param strength strength of the filter (> 0 bulge, < 0 pinch)
 * @return position of the content that is displayed at position
 */
export function bulgePinchSourcePosition(
  position: Position,
  center: Position,
  radius: number,
  strength: number
): Position {
  const dx = position.x - center.x;
  const dy = position.y - center.y;
  const distance = Math.sqrt(dx * dx + dy * dy);
  if (distance >= radius || distance === 0 || radius <= 0) return position;
  const percent = distance / radius;
  const factor =
    strength > 0
      ? mix(1, smoothstep(0, radius / distance, percent), strength * 0.75)
      : mix(
          1,
          (Math.pow(percent, 1 + strength * 0.75) * radius) / distance,
          1 - percent
        );
  return { x: center.x + dx * factor, y: center.y + dy * factor };
}
