import * as Matter from 'matter-js/build/matter';
import type GameObject from '@/types/game/gameObject/GameObject';
import * as matterUtil from '@/utils/matter';
import { CollisionBounds, Vec2 } from './types';

// Physics (matter.js) of the GameContainer: engine, bodies of the game
// objects, collision borders, chain of the active object, wind.
// Stateless: engine, runner and bodies are kept by the component.

export type PhysicObject =
  | Matter.Body
  | Matter.Composite
  | Matter.Constraint
  | Matter.MouseConstraint
  | (
      | Matter.Body
      | Matter.Composite
      | Matter.Constraint
      | Matter.MouseConstraint
    )[];

export interface PhysicsHandlers {
  collisionStart: ((event: Matter.Event) => void) | null;
  beforeUpdate: () => void;
  afterUpdate: () => void;
  afterAdd: () => void;
}

export const DEFAULT_GRAVITY_SCALE = 0.0005;

//#region engine
/** Create the engine and its runner and register the handlers (Matter.Runner.run starts it). */
export function startPhysics(
  enableSleeping: boolean,
  handlers: PhysicsHandlers
): { engine: typeof Matter.Engine; runner: typeof Matter.Runner } {
  const engine = Matter.Engine.create();
  engine.enableSleeping = enableSleeping;
  if (handlers.collisionStart)
    Matter.Events.on(engine, 'collisionStart', handlers.collisionStart);
  Matter.Events.on(engine, 'afterUpdate', handlers.afterUpdate);
  Matter.Events.on(engine, 'beforeUpdate', handlers.beforeUpdate);
  Matter.Events.on(engine.world, 'afterAdd', handlers.afterAdd);
  const runner = Matter.Runner.create({
    deltaMax: 1000 / 15,
    deltaMin: 1000 / 90,
  });
  return { engine, runner };
}

/** Stop the runner, remove the handlers and clear the world. */
export function stopPhysics(
  engine: typeof Matter.Engine,
  runner: typeof Matter.Runner,
  handlers: PhysicsHandlers
): void {
  if (handlers.collisionStart)
    Matter.Events.off(engine, 'collisionStart', handlers.collisionStart);
  Matter.Events.off(engine, 'afterUpdate', handlers.afterUpdate);
  Matter.Events.off(engine, 'beforeUpdate', handlers.beforeUpdate);
  Matter.Events.off(engine.world, 'afterAdd', handlers.afterAdd);
  Matter.Runner.stop(runner);
  Matter.Composite.clear(engine.world);
  Matter.Engine.clear(engine);
}

/** Gravity of the engine: [x, y, z]; z reduces the strength (0 = default, 1 = none). */
export function calculateGravity(
  gravity: [number, number, number],
  useGravity: boolean
): { x: number; y: number; scale: number } {
  return {
    x: gravity[0],
    y: gravity[1],
    scale: useGravity ? DEFAULT_GRAVITY_SCALE * (1 - gravity[2]) : 0,
  };
}

/** Body of the world (or of the chain composition) with the id. */
export function findBody(
  engine: typeof Matter.Engine,
  chainComposition: Matter.Composite | null,
  id: number
): Matter.Body | null {
  const body = engine.world.bodies.find((item) => item.id === id);
  if (body) return body;
  if (chainComposition) {
    const chainBody = chainComposition.bodies.find((item) => item.id === id);
    if (chainBody) return chainBody;
  }
  return null;
}

export function bodyWidth(body: Matter.Body): number {
  return body.bounds.max.x - body.bounds.min.x;
}

export function bodyHeight(body: Matter.Body): number {
  return body.bounds.max.y - body.bounds.min.y;
}

/** Draw order: bodies and game objects sorted by zIndex. */
export function sortByZIndex(items: { zIndex: number }[]): void {
  items.sort((a, b) => a.zIndex - b.zIndex);
}
//#endregion engine

//#region game object bodies
/** Collider of a game object according to its shape (rect, circle, polygon). */
export function createBodyForGameObject(
  gameObject: GameObject
): Matter.Body | null {
  gameObject.options.isStatic = gameObject.isStatic;
  const width = gameObject.transformation.displayWidth;
  const height = gameObject.transformation.displayHeight;
  switch (gameObject.shape) {
    case 'rect':
      return Matter.Bodies.rectangle(
        gameObject.x,
        gameObject.y,
        width + gameObject.colliderDelta * 2,
        height + gameObject.colliderDelta * 2,
        { ...gameObject.options }
      );
    case 'circle':
      return Matter.Bodies.circle(
        gameObject.x,
        gameObject.y,
        (width > height ? width / 2 : height / 2) + gameObject.colliderDelta,
        { ...gameObject.options }
      );
    case 'polygon':
      return matterUtil.createPolygonBody(
        { ...gameObject.options },
        gameObject.x,
        gameObject.y,
        width,
        height,
        [...gameObject.polygonShape]
      );
  }
  return null;
}

/** Velocity of a body after a random gust of wind. */
export function windVelocity(
  body: Matter.Body,
  windForce: number
): { x: number; y: number } {
  const calcForce = (): number => {
    const forceMagnitude =
      (0.05 + body.frictionAir) * (windForce > 0 ? windForce : 1);
    return (
      (forceMagnitude + Matter.Common.random() * forceMagnitude) *
      Matter.Common.choose([1, -1])
    );
  };
  return { x: body.velocity.x + calcForce(), y: body.velocity.y + calcForce() };
}
//#endregion game object bodies

//#region borders
const BOUNDS_THICKNESS = 100;
type BorderSide = 'top' | 'bottom' | 'left' | 'right';
const BORDER_SIDES: BorderSide[] = ['bottom', 'top', 'right', 'left'];
interface BorderRect {
  x: number;
  y: number;
  width: number;
  height: number;
}

/**
 * Rectangles of the four borders around an area of the size boundsSize,
 * relative to the screen center. borderDelta moves them inwards.
 */
export function calculateBorderLayout(
  boundsSize: Vec2,
  borderDelta: number
): { [side in BorderSide]: BorderRect } {
  const [width, height] = boundsSize;
  const thickness = BOUNDS_THICKNESS;
  const horizontal = width / 2 + thickness / 2 - borderDelta;
  const vertical = height / 2 + thickness / 2 - borderDelta;
  return {
    bottom: { x: 0, y: vertical, width, height: thickness },
    top: { x: 0, y: -vertical, width, height: thickness },
    left: { x: -horizontal, y: 0, width: thickness, height },
    right: { x: horizontal, y: 0, width: thickness, height },
  };
}

/**
 * Can borders of this size be created? Borders of size 0 could not be scaled
 * to the real size later (division by 0 -> NaN vertices).
 */
export function isValidBoundsSize(boundsSize: Vec2): boolean {
  return boundsSize.every((value) => Number.isFinite(value) && value > 0);
}

/** Create the border bodies (not yet added to the world). */
export function createBorders(
  boundsSize: Vec2,
  screenCenter: Vec2,
  borderDelta: number,
  borderCategory: number
): CollisionBounds {
  const layout = calculateBorderLayout(boundsSize, borderDelta);
  const result: Partial<CollisionBounds> = {
    width: boundsSize[0],
    height: boundsSize[1],
  };
  for (const side of BORDER_SIDES) {
    const rect = layout[side];
    result[side] = Matter.Bodies.rectangle(
      rect.x + screenCenter[0],
      rect.y + screenCenter[1],
      rect.width,
      rect.height,
      {
        isStatic: true,
        isHidden: true,
        collisionFilter: { group: 0b0001, category: borderCategory },
      }
    );
    result[`${side}Position`] = [rect.x, rect.y];
  }
  return result as CollisionBounds;
}

/** Resize and move existing borders to a new area size. */
export function updateBorders(
  borders: CollisionBounds,
  boundsSize: Vec2,
  screenCenter: Vec2,
  borderDelta: number
): void {
  const layout = calculateBorderLayout(boundsSize, borderDelta);
  for (const side of BORDER_SIDES) {
    const horizontal = side === 'top' || side === 'bottom';
    Matter.Body.scale(
      borders[side],
      horizontal ? boundsSize[0] / borders.width : 1,
      horizontal ? 1 : boundsSize[1] / borders.height
    );
    Matter.Body.setPosition(borders[side], {
      x: layout[side].x + screenCenter[0],
      y: layout[side].y + screenCenter[1],
    });
  }
  borders.width = boundsSize[0];
  borders.height = boundsSize[1];
  for (const side of BORDER_SIDES)
    borders[`${side}Position`] = [layout[side].x, layout[side].y];
}

/** Move borders that belong to the background together with it. */
export function moveBorders(borders: CollisionBounds, offset: Vec2): void {
  for (const side of ['bottom', 'top', 'left', 'right'] as BorderSide[]) {
    const position = borders[`${side}Position`];
    Matter.Body.setPosition(borders[side], {
      x: position[0] + offset[0],
      y: position[1] + offset[1],
    });
  }
}

export function borderBodies(borders: CollisionBounds): Matter.Body[] {
  return [borders.bottom, borders.top, borders.right, borders.left];
}

export function setBorderCategory(
  borders: CollisionBounds,
  category: number
): void {
  for (const body of borderBodies(borders))
    body.collisionFilter.category = category;
}

/** Replace the border bodies by copies (to add them to the world again). */
export function copyBorders(borders: CollisionBounds): Matter.Body[] {
  for (const side of BORDER_SIDES)
    borders[side] = matterUtil.copyBody(borders[side]);
  return borderBodies(borders);
}
//#endregion borders

//#region chain
/** Connect two bodies of the chain composition between their facing sides. */
export function linkChainBodies(
  composition: Matter.Composite,
  bodyA: Matter.Body,
  bodyB: Matter.Body
): void {
  const direction = [
    bodyA.position.x - bodyB.position.x,
    bodyA.position.y - bodyB.position.y,
  ];
  const length = Math.sqrt(direction[0] ** 2 + direction[1] ** 2) || 1;
  direction[0] = direction[0] / length;
  direction[1] = direction[1] / length;
  composition.constraints.push(
    Matter.Constraint.create({
      bodyA: bodyA,
      pointA: {
        x: (bodyWidth(bodyA) * direction[0]) / 2,
        y: (bodyHeight(bodyA) * direction[1]) / 2,
      },
      bodyB: bodyB,
      pointB: {
        x: bodyWidth(bodyB) * (-direction[0] / 2),
        y: bodyHeight(bodyB) * (-direction[1] / 2),
      },
      stiffness: 0.1,
      damping: 1,
      length: 2,
      render: { type: 'line' },
    })
  );
}

export interface ChainCandidate {
  /** body that is not yet part of the chain */
  body: Matter.Body;
  /** body of the chain it touches (it is linked to this one) */
  partner: Matter.Body;
}

/**
 * Bodies of the same collision group (both not static) that touch a body of the
 * chain (the active body or any body already linked to it) and are not yet part
 * of it. Each body is returned once, with the first chain body it touches.
 */
export function findNewChainBodies(
  collisions: Matter.Collision[],
  group: number,
  isInChain: (bodyId: number) => boolean
): ChainCandidate[] {
  const result: ChainCandidate[] = [];
  for (const collision of collisions) {
    const { bodyA, bodyB } = collision;
    if (bodyA.isStatic || bodyB.isStatic) continue;
    const aInChain = isInChain(bodyA.id);
    if (aInChain === isInChain(bodyB.id)) continue;
    const partner = aInChain ? bodyA : bodyB;
    const body = aInChain ? bodyB : bodyA;
    if (body.collisionFilter.group !== group) continue;
    if (result.some((item) => item.body.id === body.id)) continue;
    result.push({ body, partner });
  }
  return result;
}
//#endregion chain
