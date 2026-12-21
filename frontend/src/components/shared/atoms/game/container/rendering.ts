import * as Matter from 'matter-js/build/matter';
import * as PIXI from 'pixi.js';
import { delay, until } from '@/utils/wait';
import { BackgroundMovement, CollisionRegionData, Vec2 } from './types';

// Drawing of the GameContainer: regions, debug colliders, the endless
// background and the pre-rendered background.

const relativePath = (body: Matter.Body): { x: number; y: number }[] =>
  body.vertices.map((item) => ({
    x: item.x - body.position.x,
    y: item.y - body.position.y,
  }));

/** Fill the polygon of a region (red outline if showBounds). */
export function drawRegion(
  region: CollisionRegionData,
  showBounds: boolean
): void {
  if (!region.graphic || !region.body) return;
  region.graphic.clear();
  if (showBounds) region.graphic.lineStyle(2, '#ff0000');
  region.graphic.beginFill(region.region.color, region.region.alpha);
  region.graphic.drawPolygon(relativePath(region.body));
  region.graphic.endFill();
}

/** Red outline of a body (debug view of the borders). */
export function drawBodyOutline(
  graphics: PIXI.Graphics,
  body: Matter.Body
): void {
  graphics.clear();
  graphics.lineStyle(2, '#ff0000');
  graphics.drawPolygon(relativePath(body));
}

/** Red outlines of all bodies, clipped to the screen (debug view). */
export function drawColliders(
  graphics: PIXI.Graphics,
  bodyLists: Matter.Body[][],
  screenSize: Vec2
): void {
  const clip = (value: number, max: number): number =>
    value < 0 ? 0 : value > max ? max : value;
  const drawBodies = (bodies: Matter.Body[]): void => {
    for (const body of bodies) {
      if (body.bodies) drawBodies(body.bodies);
      else {
        graphics.lineStyle(2, '#ff0000');
        graphics.drawPolygon(
          body.vertices.map((item) => ({
            x: clip(item.x, screenSize[0]),
            y: clip(item.y, screenSize[1]),
          }))
        );
      }
    }
  };
  graphics.clear();
  for (const bodies of bodyLists) drawBodies(bodies);
}

/**
 * Texture with the background tiles needed for endless panning: 2x2 tiles for
 * free panning, 2 tiles in the direction of auto panning.
 */
export function createEndlessTexture(
  renderer: PIXI.IRenderer,
  texture: PIXI.Texture,
  movement: BackgroundMovement,
  autoPanDirection: Vec2
): PIXI.Texture {
  const positions: Vec2[] = [[0, 0]];
  if (movement === BackgroundMovement.Pan) {
    positions.push(
      [texture.width, 0],
      [0, texture.height],
      [texture.width, texture.height]
    );
  } else if (movement === BackgroundMovement.Auto) {
    positions.push([
      texture.width * Math.abs(autoPanDirection[0]),
      texture.height * Math.abs(autoPanDirection[1]),
    ]);
  }
  const background = new PIXI.Graphics();
  for (const position of positions) {
    const matrix = new PIXI.Matrix();
    matrix.translate(position[0], position[1]);
    background.beginTextureFill({ texture, alpha: 1, matrix });
    background.drawRect(
      position[0],
      position[1],
      texture.width,
      texture.height
    );
    background.endFill();
  }
  return renderer.generateTexture(background);
}

/** Minimap: background with the visible area (Map movement). */
export function drawDisplayRegion(
  graphics: PIXI.Graphics,
  backgroundSprite: PIXI.Texture | null,
  gameWidth: number,
  mapScale: number,
  mapHeight: number,
  offsetX: number
): void {
  graphics.clear();
  if (backgroundSprite) {
    const textureScale = gameWidth / backgroundSprite.orig.width;
    const matrix = new PIXI.Matrix();
    matrix.scale(textureScale, textureScale);
    matrix.translate(-offsetX * mapScale, 0);
    graphics.beginTextureFill({ texture: backgroundSprite, alpha: 1, matrix });
  }
  graphics.lineStyle(10, '#ff0000');
  graphics.drawRect(0, 0, gameWidth * mapScale, mapHeight);
  graphics.endFill();
}

/**
 * Render the content of the preRender slot (background and static objects)
 * once into a texture. Waits until the content is complete; parts outside the
 * background (left / right) are wrapped around so that the texture can be
 * tiled. Returns null if the content did not appear in time.
 */
export async function preRenderContainer(
  renderer: PIXI.IRenderer,
  container: PIXI.Container,
  textureSize: Vec2,
  startTime = Date.now()
): Promise<PIXI.Texture | null> {
  const width = Math.round(textureSize[0]);
  const height = Math.round(textureSize[1]);
  const children = (item: PIXI.Container): PIXI.DisplayObject[] =>
    item.children.filter((child) => child.constructor.name !== 'Empty');
  const subContainers = (item: PIXI.Container): PIXI.Container[] =>
    item.children.filter(
      (child) => child.constructor.name === '_Container2'
    ) as PIXI.Container[];
  const renderRegion = (region: PIXI.Rectangle): PIXI.Texture =>
    renderer.generateTexture(container, { region });
  const fill = (
    graphics: PIXI.Graphics,
    texture: PIXI.Texture,
    x: number
  ): void => {
    const matrix = new PIXI.Matrix();
    matrix.translate(x, 0);
    graphics.beginTextureFill({ texture, alpha: 1, matrix });
    graphics.drawRect(x, 0, texture.width, texture.height);
    graphics.endFill();
  };

  await until(
    () => children(container).length > 1 && Date.now() - startTime < 60000
  );
  if (children(container).length === 0) return null;
  for (const subContainer of subContainers(container)) {
    await until(
      () => children(subContainer).length > 0 && Date.now() - startTime < 30000
    );
    if (children(subContainer).length === 0) return null;
  }
  await delay(1000);

  const localBounds = container.getLocalBounds();
  const graphics = new PIXI.Graphics();
  fill(graphics, renderRegion(new PIXI.Rectangle(0, 0, width, height)), 0);
  if (localBounds.x < 0) {
    // content left of the background: show it at the right end
    const previousTile = renderRegion(
      new PIXI.Rectangle(localBounds.x, 0, -localBounds.x, height)
    );
    fill(graphics, previousTile, width + localBounds.x);
  }
  if (localBounds.width + localBounds.x > width) {
    // content right of the background: show it at the left end
    const nextTile = renderRegion(
      new PIXI.Rectangle(
        width,
        0,
        localBounds.width - (width - localBounds.x),
        height
      )
    );
    fill(graphics, nextTile, 0);
  }
  return renderer.generateTexture(graphics);
}
