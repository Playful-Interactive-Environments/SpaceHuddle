import { describe, expect, it } from 'vitest';
import { bulgePinchSourcePosition } from '@/utils/game/bulgePinch';

const center = { x: 400, y: 300 };
const radius = 133;
const strength = 0.5; // Find It magnifier

/** Where the filter displays the content of a real position (numeric inverse). */
const displayedPosition = (real: { x: number; y: number }) => {
  const dx = real.x - center.x;
  const dy = real.y - center.y;
  const realDistance = Math.sqrt(dx * dx + dy * dy);
  let low = 0;
  let high = radius;
  for (let i = 0; i < 60; i++) {
    const mid = (low + high) / 2;
    const source = bulgePinchSourcePosition(
      {
        x: center.x + (dx / realDistance) * mid,
        y: center.y + (dy / realDistance) * mid,
      },
      center,
      radius,
      strength
    );
    const sourceDistance = Math.hypot(source.x - center.x, source.y - center.y);
    if (sourceDistance < realDistance) low = mid;
    else high = mid;
  }
  return {
    x: center.x + (dx / realDistance) * low,
    y: center.y + (dy / realDistance) * low,
  };
};

describe('bulgePinchSourcePosition (Find It magnifier)', () => {
  it('does not change positions outside the magnifier and its center', () => {
    expect(
      bulgePinchSourcePosition({ x: 600, y: 300 }, center, radius, strength)
    ).toEqual({ x: 600, y: 300 });
    expect(bulgePinchSourcePosition(center, center, radius, strength)).toEqual(
      center
    );
  });

  it('shows the content nearer to the center than it is displayed (magnification)', () => {
    const source = bulgePinchSourcePosition(
      { x: 460, y: 300 },
      center,
      radius,
      strength
    );
    expect(source.y).toBe(300);
    expect(source.x).toBeGreaterThan(400);
    expect(source.x).toBeLessThan(460);
  });

  it('is continuous at the edge of the magnifier', () => {
    const inside = bulgePinchSourcePosition(
      { x: 400 + radius - 0.01, y: 300 },
      center,
      radius,
      strength
    );
    expect(inside.x).toBeCloseTo(400 + radius, 1);
  });

  it('a click on the displayed position of an object hits the object', () => {
    for (const real of [
      { x: 430, y: 310 },
      { x: 350, y: 260 },
      { x: 470, y: 380 },
      { x: 400, y: 200 },
    ]) {
      const displayed = displayedPosition(real);
      // the object is displayed farther from the center than it is
      expect(Math.hypot(displayed.x - 400, displayed.y - 300)).toBeGreaterThan(
        Math.hypot(real.x - 400, real.y - 300)
      );
      const clicked = bulgePinchSourcePosition(
        displayed,
        center,
        radius,
        strength
      );
      expect(clicked.x).toBeCloseTo(real.x, 3);
      expect(clicked.y).toBeCloseTo(real.y, 3);
    }
  });
});
