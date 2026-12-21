import { describe, expect, it } from 'vitest';
import {
  firstPanelMax,
  limitFirstPanel,
  setSplitterPanelMax,
  sizeForPanel,
} from '@/utils/splitterLimits';

const panel = (width: number): HTMLElement =>
  ({ offsetWidth: width }) as unknown as HTMLElement;

describe('limitFirstPanel', () => {
  it('uses the desired ratio of the total width', () => {
    expect(limitFirstPanel(panel(500), panel(500), 0.3, 200, 600)).toEqual({
      first: 300,
      second: 700,
    });
  });

  it('limits the desired size to min and max', () => {
    expect(limitFirstPanel(panel(500), panel(500), 900, 200, 600)).toEqual({
      first: 600,
      second: 400,
    });
    expect(limitFirstPanel(panel(500), panel(500), 50, 200, 600)).toEqual({
      first: 200,
      second: 800,
    });
  });

  it('lets max win over min', () => {
    expect(limitFirstPanel(panel(500), panel(500), 450, 700, 300)).toEqual({
      first: 300,
      second: 700,
    });
  });

  it('returns null if the panel already has the size', () => {
    expect(limitFirstPanel(panel(300), panel(700), 300, 200, 600)).toBeNull();
  });
});

describe('sizeForPanel', () => {
  it('changes the value minimally if it is the same', () => {
    expect(sizeForPanel(300, 300)).toBe(300.001);
    expect(sizeForPanel('25%', 300)).toBe(300);
  });
});

describe('firstPanelMax', () => {
  it('allows more than the first panel needs if the second has room', () => {
    expect(firstPanelMax(1000, 300, 600, 200)).toBe(400);
  });

  it('keeps what the first panel needs, at most half of the width', () => {
    expect(firstPanelMax(1000, 350, 900, 200)).toBe(350);
    expect(firstPanelMax(1000, 700, 100, 200)).toBe(500);
  });

  it('lets the second panel win if the first need is not counted', () => {
    expect(firstPanelMax(1000, 0, 900, 200)).toBe(200);
    expect(firstPanelMax(1000, 0, 0, 200)).toBe(500);
  });
});

describe('setSplitterPanelMax', () => {
  it('sets the max of the panel in the splitter context', () => {
    const panels = [{ max: '50%' }, { max: undefined }];
    const provides = Object.create({
      [Symbol('other')]: 1,
    }) as Record<symbol, unknown>;
    provides[Symbol('splitterRootContextKey')] = { panels };
    expect(setSplitterPanelMax({ $: { provides } }, 0, 321.4)).toBe(true);
    expect(panels[0].max).toBe('321px');
  });

  it('returns false without splitter context', () => {
    expect(setSplitterPanelMax({ $: { provides: {} } }, 0, 300)).toBe(false);
    expect(setSplitterPanelMax(undefined, 0, 300)).toBe(false);
  });
});
