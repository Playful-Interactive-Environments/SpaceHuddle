import * as Matter from 'matter-js/build/matter';
import * as matterUtil from '@/utils/matter';
import { getPolygonCenter } from '@/utils/polygon';
import {
  BackgroundMovement,
  CollisionRegion,
  CollisionRegionData,
  Vec2,
} from './types';
import { bodyHeight, bodyWidth } from './physics';

// Collision regions: polygons on the background (in percent of the background
// size) that are sensor bodies of the physics world.

const regionData = (
  region: CollisionRegion,
  relativePosition: Vec2
): CollisionRegionData => ({
  region,
  position: [0, 0],
  relativePosition,
  size: [100, 100],
  body: null,
  graphic: null,
  anchor: 0.5,
});

/**
 * Data of the regions. With endless panning each region exists once per
 * background tile (relativePosition in percent of the background size).
 */
export function createRegionDataList(
  regions: CollisionRegion[],
  endlessPanning: boolean,
  movement: BackgroundMovement
): CollisionRegionData[] {
  const result = regions.map((item) => regionData(item, [0, 0]));
  if (!endlessPanning) return result;
  if (movement !== BackgroundMovement.None)
    result.push(...regions.map((item) => regionData(item, [-100, 0])));
  if (movement === BackgroundMovement.Pan)
    result.push(
      ...regions.map((item) => regionData(item, [0, -100])),
      ...regions.map((item) => regionData(item, [-100, -100]))
    );
  return result;
}

/**
 * Create (first call) or update the sensor body of a region for the
 * background size. Returns a new body if one was created (to be added to the
 * world). position is relative to the background offset offsetMax.
 */
export function layoutRegion(
  region: CollisionRegionData,
  textureSize: Vec2,
  offsetMax: Vec2
): Matter.Body | null {
  const [width, height] = textureSize;
  const options = region.region.options;
  const center = getPolygonCenter(region.region.path);
  const x =
    width * (center[0] / 100) + (region.relativePosition[0] / 100) * width;
  const y =
    height * (center[1] / 100) + (region.relativePosition[1] / 100) * height;
  options.isStatic = true;
  if (!region.body) options.isSensor = true;
  const body = matterUtil.createPolygonBody(
    options,
    x,
    y,
    width,
    height,
    region.region.path,
    false
  );
  if (!region.body) {
    region.body = body;
    region.position = [x - offsetMax[0], y - offsetMax[1]];
    region.size = [bodyWidth(body), bodyHeight(body)];
    return body;
  }
  Matter.Body.setVertices(region.body, body.vertices);
  Matter.Body.setPosition(region.body, body.position);
  region.position = [
    body.position.x - offsetMax[0],
    body.position.y - offsetMax[1],
  ];
  region.size = [bodyWidth(region.body), bodyHeight(region.body)];
  return null;
}

/** Move the region bodies together with the background. */
export function moveRegions(
  regions: CollisionRegionData[],
  offset: Vec2
): void {
  for (const region of regions) {
    Matter.Body.setPosition(region.body, {
      x: region.position[0] + offset[0],
      y: region.position[1] + offset[1],
    });
  }
}
