/**
 * Size limits for el-splitter panels that depend on their content.
 *
 * el-splitter-panel reads its min / max props only once when it is mounted, so limits that
 * change with the content (number of ideas, number of categories) are calculated here and
 * applied by the component (v-model:size).
 */

const px = (value: string): number => parseFloat(value) || 0;

/**
 * Width a panel needs so that all cards of its multi-column lists (.layout__columns) are
 * visible without vertical scrolling. Returns 0 if the panel shows no cards.
 * The card heights are measured at the current column width, so the value is an estimate that
 * gets more exact the closer the panel is to that width.
 */
export const neededColumnListWidth = (panel: HTMLElement): number => {
  const lists = Array.from(
    panel.querySelectorAll<HTMLElement>('.layout__columns')
  ).filter((list) => list.offsetParent !== null);
  if (lists.length === 0) return 0;

  let cardsHeight = 0;
  let listsHeight = 0;
  let highestCard = 0;
  for (const list of lists) {
    listsHeight += list.getBoundingClientRect().height;
    for (const card of Array.from(list.children) as HTMLElement[]) {
      const height = card.getBoundingClientRect().height;
      if (height === 0) continue;
      const style = getComputedStyle(card);
      const outerHeight = height + px(style.marginTop) + px(style.marginBottom);
      cardsHeight += outerHeight;
      highestCard = Math.max(highestCard, outerHeight);
    }
  }
  if (cardsHeight === 0) return 0;

  // everything except the lists: collapse titles, paddings
  const fixedHeight = Math.max(0, panel.scrollHeight - listsHeight);
  const availableHeight = Math.max(
    panel.clientHeight - fixedHeight,
    highestCard,
    1
  );
  // a card is not split between two columns: one column more than the pure height ratio
  // would need if the cards do not fill the columns evenly
  const columnCount = Math.ceil(
    (cardsHeight + highestCard / 2) / availableHeight
  );

  const listStyle = getComputedStyle(lists[0]);
  const columnWidth = px(listStyle.columnWidth) || 160;
  const columnGap = px(listStyle.columnGap);
  const panelStyle = getComputedStyle(panel);
  const scrollbarWidth = 12;
  return (
    columnCount * columnWidth +
    (columnCount - 1) * columnGap +
    px(panelStyle.paddingLeft) +
    px(panelStyle.paddingRight) +
    scrollbarWidth
  );
};

/**
 * Width a container needs so that all columns (.column, bulma) of a row are visible without
 * horizontal scrolling, every column with its min-width.
 */
export const neededColumnRowWidth = (
  container: HTMLElement,
  row: HTMLElement
): number => {
  const columns = Array.from(row.children).filter((child) =>
    child.classList.contains('column')
  ) as HTMLElement[];
  if (columns.length === 0) return 0;
  const columnWidth =
    px(getComputedStyle(columns[0]).minWidth) || columns[0].offsetWidth;
  const containerStyle = getComputedStyle(container);
  const rowStyle = getComputedStyle(row);
  return (
    columns.length * columnWidth +
    px(containerStyle.paddingLeft) +
    px(containerStyle.paddingRight) +
    px(rowStyle.marginLeft) +
    px(rowStyle.marginRight)
  );
};

export interface SplitSizes {
  first: number;
  second: number;
}

/**
 * Sizes of two panels (px): the first one gets its desired size (px, or a ratio of the total
 * width if smaller than 1) limited to [min, max]. If max is smaller than min, max wins.
 * Returns null if the first panel already has that size.
 */
export const limitFirstPanel = (
  first: HTMLElement,
  second: HTMLElement,
  desired: number,
  min: number,
  max: number
): SplitSizes | null => {
  const total = first.offsetWidth + second.offsetWidth;
  if (total === 0) return null;
  const current = first.offsetWidth;
  const desiredPx = desired < 1 ? desired * total : desired;
  const limited = Math.round(Math.min(Math.max(desiredPx, min), max));
  if (Math.abs(limited - current) < 2) return null;
  return { first: limited, second: total - limited };
};

/**
 * Value for v-model:size of a panel. el-splitter-panel applies a size only when the prop
 * changes; after the splitter scaled its panels itself (container resized) the prop can still
 * have the same value as the limited size: then a minimally different value is used.
 */
export const sizeForPanel = (
  current: number | string | undefined,
  size: number
): number => (current === size ? size + 0.001 : size);

/**
 * Largest size (px) of the first of two panels: at least min (one column), at most half of the
 * width. Within that it may be as wide as its own content needs, or wider as long as the
 * second panel keeps the width its content needs.
 */
export const firstPanelMax = (
  total: number,
  neededFirst: number,
  neededSecond: number,
  min: number
): number => {
  const free = neededSecond > 0 ? total - neededSecond : total;
  return Math.max(min, Math.min(total / 2, Math.max(neededFirst, free)));
};

/**
 * Sets the max size of a panel that el-splitter uses while the bar is dragged, so the bar
 * cannot be dragged further than the panel may stay. The panel copies its min / max props
 * once when it is mounted; the dragging reads them from that (reactive) copy, which is reached
 * through the context the splitter provides to its panels.
 * Returns false if the context could not be found (then only the props apply).
 */
export const setSplitterPanelMax = (
  splitter: unknown,
  index: number,
  max: number
): boolean => {
  const instance = (splitter as { $?: { provides?: object } } | undefined)?.$;
  const provides = instance?.provides as Record<symbol, unknown> | undefined;
  if (!provides) return false;
  // own and inherited symbols: provides objects are chained by prototype
  let key: symbol | undefined;
  for (
    let obj: object | null = provides;
    obj && !key;
    obj = Object.getPrototypeOf(obj)
  ) {
    key = Object.getOwnPropertySymbols(obj).find(
      (symbol) => symbol.description === 'splitterRootContextKey'
    );
  }
  if (!key) return false;
  const context = provides[key] as
    { panels?: { max?: string | number }[] } | undefined;
  const panel = context?.panels?.[index];
  if (!panel) return false;
  panel.max = `${Math.round(max)}px`;
  return true;
};

/**
 * Describes what the content limits depend on: total width and the visible cards / columns of
 * both panels. Moving the bar does not change it, so a size the user dragged to stays.
 */
export const splitLayoutKey = (panels: HTMLElement[]): string => {
  const visible = (panel: HTMLElement, selector: string): number =>
    Array.from(panel.querySelectorAll<HTMLElement>(selector)).filter(
      (element) => element.offsetParent !== null
    ).length;
  return [
    Math.round(panels.reduce((sum, panel) => sum + panel.offsetWidth, 0)),
    ...panels.map((panel) => visible(panel, '.layout__columns > *')),
    ...panels.map((panel) => visible(panel, '.column')),
  ].join('|');
};
