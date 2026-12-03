import { Level } from '@/types/api/Level';
import { SortOrderOption } from '@/types/api/OrderGroup';
import IdeaSortOrder from '@/types/enum/IdeaSortOrder';

/**
 * Sorting of the level list in the moderator content of the level games (coolit, findit),
 * analogous to the sorting of ideas (IdeaFilterBase).
 */
export const levelSortOrderOptions: SortOrderOption[] = [
  IdeaSortOrder.ORDER,
  IdeaSortOrder.TIMESTAMP,
  IdeaSortOrder.ALPHABETICAL,
  IdeaSortOrder.PARTICIPANT,
].map((orderType) => ({ orderType, ref: null }));

const compareText = (a: string, b: string): number =>
  a.localeCompare(b, undefined, { sensitivity: 'base', numeric: true });

const avatarKey = (level: Level): string =>
  level.avatar ? `${level.avatar.symbol} ${level.avatar.color}` : '';

const compareLevels = (a: Level, b: Level, orderType: string): number => {
  switch (orderType) {
    case IdeaSortOrder.TIMESTAMP:
      return compareText(a.creationDate ?? '', b.creationDate ?? '');
    case IdeaSortOrder.ALPHABETICAL:
      return compareText(a.name ?? '', b.name ?? '');
    case IdeaSortOrder.PARTICIPANT:
      return compareText(avatarKey(a), avatarKey(b));
    default:
      return (a.order ?? 0) - (b.order ?? 0);
  }
};

/**
 * Does the level match the text filter (name or description)?
 */
export const matchesTextFilter = (
  level: Level,
  textFilter: string
): boolean => {
  const text = (textFilter ?? '').toLowerCase();
  return (
    !text ||
    level.name.toLowerCase().includes(text) ||
    !!level.description?.toLowerCase().includes(text)
  );
};

/**
 * Filtered and sorted copy of the level list (ties keep the manual order).
 */
export const sortLevels = (
  levels: Level[],
  orderType: string,
  orderAsc: boolean,
  textFilter: string
): Level[] => {
  const direction = orderAsc ? 1 : -1;
  return levels
    .filter((level) => matchesTextFilter(level, textFilter))
    .sort(
      (a, b) =>
        compareLevels(a, b, orderType) * direction ||
        compareLevels(a, b, IdeaSortOrder.ORDER)
    );
};
