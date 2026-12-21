/**
 * Axis-aligned bounding box of a rotated object, e.g. to keep a rotated object completely
 * inside an area. The object (width x height) rotates around its pivot like a pixi object.
 */

export interface RotatedBounds {
  /** width of the axis-aligned bounding box */
  width: number;
  /** height of the axis-aligned bounding box */
  height: number;
  /** position of the pivot within the bounding box (0..1) */
  pivot: [number, number];
}

/**
 * @param width width of the unrotated object
 * @param height height of the unrotated object (same unit as width)
 * @param pivot pivot of the object (0..1), the rotation centre
 * @param rotation rotation in radians (pixi: clockwise, y down)
 */
export function rotatedBounds(
  width: number,
  height: number,
  pivot: [number, number],
  rotation: number
): RotatedBounds {
  const cos = Math.cos(rotation);
  const sin = Math.sin(rotation);
  const boundsWidth = Math.abs(width * cos) + Math.abs(height * sin);
  const boundsHeight = Math.abs(width * sin) + Math.abs(height * cos);
  // pivot relative to the centre of the object, rotated with the object
  const dx = width * (pivot[0] - 0.5);
  const dy = height * (pivot[1] - 0.5);
  const rotatedX = dx * cos - dy * sin;
  const rotatedY = dx * sin + dy * cos;
  return {
    width: boundsWidth,
    height: boundsHeight,
    pivot: [
      boundsWidth > 0 ? 0.5 + rotatedX / boundsWidth : 0.5,
      boundsHeight > 0 ? 0.5 + rotatedY / boundsHeight : 0.5,
    ],
  };
}
