import { Avatar } from '@/types/api/Participant';

/**
 * Data of moderators (e.g. a moderator testing a quiz or game) are test data. They only count in
 * results and statistics if the task includes them (task.includeModerator). The backend filters its
 * aggregated results (vote results, task state statistics, participant count); lists of single rows
 * contain avatar.isModerator and are filtered with these functions.
 */

interface ModeratorDataTask {
  includeModerator?: boolean;
}

interface RowWithAvatar {
  avatar?: Avatar | null;
}

/**
 * Does the avatar belong to a moderator participant?
 */
export const isModeratorAvatar = (
  avatar: Avatar | null | undefined
): boolean => {
  return !!avatar?.isModerator;
};

/**
 * Does the row count in results and statistics of the task?
 */
export const isCounted = (
  row: RowWithAvatar | null | undefined,
  task: ModeratorDataTask | null | undefined
): boolean => {
  return !isModeratorAvatar(row?.avatar) || !!task?.includeModerator;
};

/**
 * Rows which count in results and statistics of the task.
 */
export const filterCounted = <T extends RowWithAvatar>(
  rows: T[],
  task: ModeratorDataTask | null | undefined
): T[] => {
  if (task?.includeModerator) return rows;
  return rows.filter((row) => !isModeratorAvatar(row.avatar));
};
