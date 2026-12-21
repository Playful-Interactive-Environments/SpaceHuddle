import { describe, expect, it } from 'vitest';
import * as Matter from 'matter-js/build/matter';
import * as viewport from '@/components/shared/atoms/game/container/viewport';
import * as physics from '@/components/shared/atoms/game/container/physics';
import * as regions from '@/components/shared/atoms/game/container/regions';
import * as input from '@/components/shared/atoms/game/container/input';
import {
  BackgroundMovement,
  BackgroundPosition,
  CollisionBorderType,
  CollisionRegion,
} from '@/components/shared/atoms/game/container/types';

/* eslint-disable @typescript-eslint/no-explicit-any*/

const SCREEN: [number, number] = [800, 600];

describe('viewport: background size', () => {
  // texture 1600x600: twice as wide as the screen (same height)
  const wide: [number, number] = [1600, 600];
  it('fits the texture according to the background position', () => {
    const size = (position: BackgroundPosition, texture = wide) =>
      viewport.calculateBackgroundTextureSize(position, texture, SCREEN);
    expect(size(BackgroundPosition.None)).toEqual([1600, 600]);
    expect(size(BackgroundPosition.Stretch)).toEqual([800, 600]);
    expect(size(BackgroundPosition.Contain)).toEqual([800, 300]);
    expect(size(BackgroundPosition.Cover)).toEqual([1600, 600]);
    expect(size(BackgroundPosition.Cover, [400, 600])).toEqual([800, 1200]);
  });

  it('fills the screen without texture', () => {
    expect(
      viewport.calculateBackgroundTextureSize(
        BackgroundPosition.Cover,
        null,
        SCREEN
      )
    ).toEqual(SCREEN);
  });

  it('allows moving the background as far as it is larger than the screen', () => {
    expect(viewport.calculateOffsetRange([1600, 600], SCREEN)).toEqual({
      offset: [400, 300],
      min: [0, 300],
      max: [800, 300],
    });
  });
});

describe('viewport: offsets', () => {
  it('converts the background offset to game object offsets', () => {
    // background centered on the screen: objects relative to the background
    // are shifted by the part of the background left of the screen
    expect(viewport.offsetRelativeTo([1600, 600], [400, 300])).toEqual([
      400, 0,
    ]);
    expect(viewport.offsetRelativeTo(SCREEN, [400, 300])).toEqual([0, 0]);
    expect(viewport.circleOffset([400, 300], [1600, 600])).toEqual([
      -1200, -300,
    ]);
  });

  it('shows several tiles for endless panning', () => {
    const args: [[number, number], [number, number]] = [
      [400, 300],
      [1600, 600],
    ];
    expect(
      viewport.backgroundTexturePosition(
        ...args,
        false,
        BackgroundMovement.Pan,
        [1, 0]
      )
    ).toEqual([400, 300]);
    expect(
      viewport.backgroundTexturePosition(
        ...args,
        true,
        BackgroundMovement.Pan,
        [1, 0]
      )
    ).toEqual([-400, 0]);
    expect(
      viewport.backgroundTexturePosition(
        ...args,
        true,
        BackgroundMovement.Auto,
        [1, 0]
      )
    ).toEqual([-400, 300]);
    expect(
      viewport.backgroundTexturePositionSize(
        [1600, 600],
        true,
        BackgroundMovement.Auto,
        [1, 0]
      )
    ).toEqual([3200, 600]);
  });

  it('calculates the size enclosed by the borders', () => {
    const size = (
      type: CollisionBorderType,
      endless = false,
      scale: [number, number] = [1, 1]
    ) =>
      viewport.boundsSize(
        type,
        SCREEN,
        [1600, 600],
        endless,
        BackgroundMovement.Auto,
        scale
      );
    expect(size(CollisionBorderType.Screen)).toEqual(SCREEN);
    expect(size(CollisionBorderType.Background)).toEqual([1600, 600]);
    expect(size(CollisionBorderType.Background, true, [3, 1])).toEqual([
      4800, 600,
    ]);
    expect(
      viewport.boundsSize(
        CollisionBorderType.Screen,
        [0, 0],
        [1, 1],
        false,
        BackgroundMovement.None,
        [1, 1]
      )
    ).toEqual([100, 100]);
  });

  it('knows which axes can move', () => {
    expect(viewport.usesDefaultBounds(BackgroundMovement.Pan, 0)).toBe(false);
    expect(viewport.usesDefaultBounds(BackgroundMovement.Auto, 1)).toBe(false);
    expect(viewport.usesDefaultBounds(BackgroundMovement.Auto, 0)).toBe(true);
    expect(viewport.usesDefaultBounds(BackgroundMovement.None, 1)).toBe(true);
  });
});

describe('viewport: panning', () => {
  it('pans faster by panning more often, at least 1px per moving axis', () => {
    expect(viewport.panDefaultInterval(700)).toBe(2);
    expect(viewport.panDefaultInterval(2000)).toBe(1);
    // default interval 2, speed 10 -> every tick, steps of 10 / 2
    expect(viewport.calculatePan([-2, 0], 2)).toEqual({
      panVector: [-5, 0],
      panSpeed: 10,
    });
    expect(viewport.calculatePan([0.04, -0.04], 2)).toEqual({
      panVector: [1, -1],
      panSpeed: 0,
    });
    expect(viewport.calculatePan([0, 0], 2).panVector).toEqual([0, 0]);
  });

  const min: [number, number] = [0, 300];
  const max: [number, number] = [800, 300];
  it('moves within the range', () => {
    expect(
      viewport.panStep([400, 300], [10, 0], min, max, SCREEN, false)
    ).toEqual({ offset: [410, 300], outOfRange: false });
  });

  it('stops at the border, changing only the axis that left the range', () => {
    expect(
      viewport.panStep([795, 300], [10, 5], min, max, SCREEN, false)
    ).toEqual({ offset: [800, 300], outOfRange: true });
  });

  it('wraps around for endless panning', () => {
    // upper limit: max + screen width = 1600
    expect(
      viewport.panStep([1595, 300], [10, 0], min, max, SCREEN, true)
    ).toEqual({ offset: [5, 300], outOfRange: false });
    expect(
      viewport.panStep([5, 300], [-10, 0], min, max, SCREEN, true)
    ).toEqual({ offset: [1595, 300], outOfRange: false });
  });

  it('converts the offset to percent for updateOffset', () => {
    const relative = (type: 'min' | 'max' | 'current', x: number) =>
      viewport.convertToRelativePosition(
        [x, 300],
        type,
        [1600, 600],
        SCREEN,
        min
      );
    expect(relative('current', 800)).toEqual([0, 0]);
    expect(relative('current', 0)).toEqual([100, 0]);
    // offset 400: the screen shows 25 % .. 75 % of the background
    expect(relative('min', 400)[0]).toBe(25);
    expect(relative('max', 400)[0]).toBe(75);
  });

  it('moves filter centers with the background', () => {
    const filters = [{ center: [10, 20] }, { other: true }];
    viewport.shiftFilterCenters(filters, [5, -5]);
    expect(filters[0].center).toEqual([15, 15]);
    viewport.shiftFilterCenters(null, [1, 1]);
  });
});

describe('viewport: region text', () => {
  const at = (x: number, width = 200) =>
    viewport.regionTextPosition(
      { size: [width, 100], body: { position: { x } } },
      800
    );
  it('keeps the text of a partly visible region on the screen', () => {
    expect(at(400, 2000)).toEqual({ x: 0, anchor: 0.5 });
    expect(at(850)).toEqual({ x: -50, anchor: 1 });
    expect(at(-50)).toEqual({ x: 50, anchor: 0 });
    expect(at(400)).toEqual({ x: 0, anchor: 0.5 });
    expect(at(2000)).toEqual({ x: 0, anchor: null });
  });
});

describe('physics', () => {
  it('scales gravity by its z part', () => {
    expect(physics.calculateGravity([0, 1, 0.5], true)).toEqual({
      x: 0,
      y: 1,
      scale: physics.DEFAULT_GRAVITY_SCALE / 2,
    });
    expect(physics.calculateGravity([0, 1, 0], false).scale).toBe(0);
  });

  it('places the borders around the area, moved inwards by borderDelta', () => {
    const layout = physics.calculateBorderLayout([800, 600], 10);
    expect(layout.bottom).toEqual({ x: 0, y: 340, width: 800, height: 100 });
    expect(layout.top.y).toBe(-340);
    expect(layout.left).toEqual({ x: -440, y: 0, width: 100, height: 600 });
    expect(layout.right.x).toBe(440);
  });

  it('creates, resizes and moves border bodies', () => {
    const borders = physics.createBorders([800, 600], [400, 300], 0, 2);
    expect(borders.bottom.position).toMatchObject({ x: 400, y: 650 });
    expect(borders.left.collisionFilter.category).toBe(2);
    expect(physics.bodyWidth(borders.bottom)).toBeCloseTo(800);

    physics.updateBorders(borders, [1600, 600], [400, 300], 0);
    expect(physics.bodyWidth(borders.bottom)).toBeCloseTo(1600);
    expect(borders.right.position.x).toBeCloseTo(1250);
    expect(borders.width).toBe(1600);

    physics.moveBorders(borders, [100, 0]);
    expect(borders.right.position.x).toBeCloseTo(950);

    physics.setBorderCategory(borders, 4);
    expect(
      physics.borderBodies(borders).map((b) => b.collisionFilter.category)
    ).toEqual([4, 4, 4, 4]);
  });

  it('refuses border sizes that could not be scaled later', () => {
    expect(physics.isValidBoundsSize([800, 600])).toBe(true);
    expect(physics.isValidBoundsSize([0, 600])).toBe(false);
    expect(physics.isValidBoundsSize([800, 0])).toBe(false);
    expect(physics.isValidBoundsSize([NaN, 600])).toBe(false);
    expect(physics.isValidBoundsSize([Infinity, 600])).toBe(false);
  });

  it('shows why: borders of size 0 become NaN when resized', () => {
    const broken = physics.createBorders([0, 0], [0, 0], 0, 1);
    physics.updateBorders(broken, [1600, 600], [400, 300], 0);
    expect(Number.isNaN(broken.bottom.position.x)).toBe(true);

    const borders = physics.createBorders([800, 600], [400, 300], 0, 1);
    physics.updateBorders(borders, [6000, 700], [380, 356], 0);
    for (const body of physics.borderBodies(borders))
      for (const vertex of body.vertices) {
        expect(Number.isFinite(vertex.x)).toBe(true);
        expect(Number.isFinite(vertex.y)).toBe(true);
      }
  });

  it('finds bodies in the world and in the chain', () => {
    const engine = Matter.Engine.create();
    const inWorld = Matter.Bodies.rectangle(0, 0, 10, 10);
    const inChain = Matter.Bodies.rectangle(0, 0, 10, 10);
    const chain = Matter.Composite.create();
    Matter.Composite.add(engine.world, inWorld);
    Matter.Composite.add(chain, inChain);
    expect(physics.findBody(engine, chain, inWorld.id)).toBe(inWorld);
    expect(physics.findBody(engine, chain, inChain.id)).toBe(inChain);
    expect(physics.findBody(engine, null, inChain.id)).toBeNull();
  });

  it('links two chain bodies between their facing sides', () => {
    const chain = Matter.Composite.create();
    const a = Matter.Bodies.rectangle(0, 0, 10, 10);
    const b = Matter.Bodies.rectangle(20, 0, 10, 10);
    Matter.Composite.add(chain, [a, b]);
    physics.linkChainBodies(chain, a, b);
    expect(chain.constraints).toHaveLength(1);
    expect(chain.constraints[0].bodyA).toBe(a);
    expect(chain.constraints[0].bodyB).toBe(b);
    expect(chain.constraints[0].pointA).toMatchObject({ x: -5 });
    expect(chain.constraints[0].pointB).toMatchObject({ x: 5 });
  });

  it('adds dynamic bodies of the same group that touch any body of the chain', () => {
    const body = (id: number, group = 1, isStatic = false) =>
      ({ id, isStatic, collisionFilter: { group } }) as any;
    const active = body(1);
    const linked = body(9); // already part of the chain, not dragged
    const inChain = (id: number) => [1, 8, 9].includes(id);
    const collisions = [
      { bodyA: active, bodyB: body(2) },
      { bodyA: body(3), bodyB: active },
      { bodyA: active, bodyB: body(4, 2) }, // other group
      { bodyA: active, bodyB: body(5, 1, true) }, // static
      { bodyA: body(6), bodyB: body(7) }, // not touching the chain
      { bodyA: active, bodyB: body(8) }, // both in the chain
      { bodyA: linked, bodyB: body(10) }, // touches the tail of the chain
      { bodyA: linked, bodyB: body(2) }, // returned only once
    ];
    const result = physics.findNewChainBodies(collisions as any, 1, inChain);
    expect(result.map((item) => [item.body.id, item.partner.id])).toEqual([
      [2, 1],
      [3, 1],
      [10, 9],
    ]);
  });

  it('sorts by zIndex', () => {
    const items = [{ zIndex: 3 }, { zIndex: 1 }, { zIndex: 2 }];
    physics.sortByZIndex(items);
    expect(items.map((item) => item.zIndex)).toEqual([1, 2, 3]);
  });
});

describe('regions', () => {
  const region = (x: number): CollisionRegion => ({
    path: [
      [x, 0],
      [x + 10, 0],
      [x + 10, 10],
      [x, 10],
    ],
    source: null,
    options: {},
    filter: [],
    color: '#fff',
    alpha: 1,
    text: '',
  });

  it('creates one region per background tile', () => {
    const list = [region(0), region(50)];
    const count = (endless: boolean, movement: BackgroundMovement) =>
      regions.createRegionDataList(list, endless, movement).length;
    expect(count(false, BackgroundMovement.Pan)).toBe(2);
    expect(count(true, BackgroundMovement.None)).toBe(2);
    expect(count(true, BackgroundMovement.Auto)).toBe(4);
    expect(count(true, BackgroundMovement.Pan)).toBe(8);
  });

  it('creates the sensor body once and then only updates it', () => {
    const [data] = regions.createRegionDataList(
      [region(0)],
      false,
      BackgroundMovement.None
    );
    const body = regions.layoutRegion(data, [1000, 500], [500, 250]);
    expect(body).not.toBeNull();
    expect(data.body).toBe(body);
    expect(body!.isSensor).toBe(true);
    expect(data.size[0]).toBeCloseTo(100);
    expect(data.position[0]).toBeCloseTo(-450);

    expect(regions.layoutRegion(data, [2000, 1000], [1000, 500])).toBeNull();
    expect(data.body).toBe(body);
    expect(data.size[0]).toBeCloseTo(200);

    regions.moveRegions([data], [1000, 500]);
    expect(body!.position.x).toBeCloseTo(100);
  });
});

describe('input', () => {
  it('converts a click to screen and background percent', () => {
    expect(
      input.containerClick(
        { x: 400, y: 300 },
        [0, 0],
        SCREEN,
        [400, 0],
        [1600, 600]
      )
    ).toEqual({
      mousePosition: { x: 400, y: 300 },
      relativeMousePositionToScreen: { x: 50, y: 50 },
      relativeMousePositionToBackground: { x: 50, y: 50 },
    });
  });

  it('ends a pan only when the pointer really left the canvas', () => {
    const canvas = document.createElement('canvas');
    canvas.getBoundingClientRect = () =>
      ({ left: 0, right: 100, top: 0, bottom: 100 }) as DOMRect;
    const mouseout = (x: number, target: Element = canvas) => {
      const event = new MouseEvent('mouseout', { clientX: x, clientY: 50 });
      Object.defineProperty(event, 'target', { value: target });
      return event;
    };
    expect(input.endsPan(null, canvas)).toBe(true);
    expect(input.endsPan(new MouseEvent('mouseup'), canvas)).toBe(true);
    expect(input.endsPan(mouseout(50), canvas)).toBe(false);
    expect(input.endsPan(mouseout(150), canvas)).toBe(true);
    expect(
      input.endsPan(mouseout(150, document.createElement('div')), canvas)
    ).toBe(false);
  });
});
