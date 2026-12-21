import { describe, expect, it } from 'vitest';
import * as Matter from 'matter-js/build/matter';
import { rotatedBounds } from '@/utils/game/rotatedBounds';
import { copyBody, scaleBodyLocal } from '@/utils/matter';

const size = (body: Matter.Body): [number, number] => [
  Math.round(body.bounds.max.x - body.bounds.min.x),
  Math.round(body.bounds.max.y - body.bounds.min.y),
];

describe('rotatedBounds', () => {
  it('swaps width and height at 90 degrees', () => {
    const bounds = rotatedBounds(10, 40, [0.5, 0.5], Math.PI / 2);
    expect(bounds.width).toBeCloseTo(40);
    expect(bounds.height).toBeCloseTo(10);
    expect(bounds.pivot[0]).toBeCloseTo(0.5);
    expect(bounds.pivot[1]).toBeCloseTo(0.5);
  });

  it('is unchanged without rotation', () => {
    expect(rotatedBounds(10, 40, [0.2, 0.9], 0)).toEqual({
      width: 10,
      height: 40,
      pivot: [0.2, 0.9],
    });
  });

  it('rotates the pivot with the object', () => {
    // pivot at the bottom centre, rotated 90 degrees clockwise (y down): the pivot
    // ends up at the left side of the lying object
    const bounds = rotatedBounds(10, 40, [0.5, 1], Math.PI / 2);
    expect(bounds.pivot[0]).toBeCloseTo(0);
    expect(bounds.pivot[1]).toBeCloseTo(0.5);
  });

  it('grows at 45 degrees', () => {
    const bounds = rotatedBounds(10, 10, [0.5, 0.5], Math.PI / 4);
    expect(bounds.width).toBeCloseTo(Math.SQRT2 * 10);
  });
});

describe('matter body helpers with rotation', () => {
  it('scales a rotated body along its own axes', () => {
    // default size 100 x 100, rotated, then scaled to the real size 10 x 40
    const body = Matter.Bodies.rectangle(0, 0, 100, 100);
    Matter.Body.setAngle(body, Math.PI / 2);
    scaleBodyLocal(body, 0.1, 0.4);
    // lying: 40 wide, 10 high (Matter.Body.scale would give 10 x 40)
    expect(size(body)).toEqual([40, 10]);
    expect(body.angle).toBeCloseTo(Math.PI / 2);
  });

  it('copies a rotated body without rotating it again', () => {
    const body = Matter.Bodies.rectangle(0, 0, 10, 40);
    Matter.Body.setAngle(body, Math.PI / 2);
    const copy = copyBody(body);
    expect(size(copy)).toEqual(size(body));
    expect(copy.angle).toBeCloseTo(body.angle);
  });
});
