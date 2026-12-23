import { Session, SessionTask } from '@/types/api/Session';
import SessionState from '@/types/enum/SessionState';
import { SessionVisibilityType } from '@/types/enum/SessionVisibilityType';
import TaskCategory, { getCategoryOfType } from '@/types/enum/TaskCategory';
import TaskType from '@/types/enum/TaskType';

/* State and progress of a session, derived from its tasks and its expiration date */

const MILLISECONDS_PER_DAY = 24 * 60 * 60 * 1000;

/** from this number of days on, the overview points out that a session expires */
const EXPIRES_SOON_DAYS = 7;

/** tasks only the moderator works on; participants never open them */
const MODERATOR_TASK_TYPES = [TaskType.SELECTION, TaskType.CATEGORISATION];

const isModeratorTask = (task: SessionTask): boolean =>
  MODERATOR_TASK_TYPES.includes(task.taskType);

/** Done: the task was used and participants can no longer work on it. */
export const isTaskDone = (task: SessionTask): boolean =>
  task.hasResults && (isModeratorTask(task) || !task.isActive);

export const getDoneCount = (session: Session): number =>
  (session.tasks ?? []).filter(isTaskDone).length;

/** Days until participants can no longer join; 0 or less: expired. */
export const getRemainingDays = (
  session: Session,
  now = new Date()
): number | null => {
  if (!session.expirationDate) return null;
  const [year, month, day] = session.expirationDate.split('-').map(Number);
  const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  // rounded, because days with a clock change do not have 24 hours
  return Math.round(
    (new Date(year, month - 1, day).getTime() - today.getTime()) /
      MILLISECONDS_PER_DAY
  );
};

export const getSessionState = (
  session: Session,
  now = new Date()
): SessionState => {
  if (session.visibility === SessionVisibilityType.TEMPLATE)
    return SessionState.TEMPLATE;
  // the API locks out participants from the start of the expiration date
  const remainingDays = getRemainingDays(session, now);
  if (remainingDays !== null && remainingDays <= 0) return SessionState.EXPIRED;
  const tasks = session.tasks ?? [];
  if (!tasks.some((task) => task.hasResults && !isModeratorTask(task)))
    return SessionState.PLANNED;
  return tasks.every(isTaskDone) ? SessionState.FINISHED : SessionState.RUNNING;
};

/** The remaining days if a planned or running session expires soon. */
export const getExpiresSoonDays = (
  session: Session,
  now = new Date()
): number | null => {
  const state = getSessionState(session, now);
  if (state !== SessionState.PLANNED && state !== SessionState.RUNNING)
    return null;
  const remainingDays = getRemainingDays(session, now);
  return remainingDays !== null && remainingDays <= EXPIRES_SOON_DAYS
    ? remainingDays
    : null;
};

export interface CategoryProgress {
  category: string;
  taskCount: number;
  doneCount: number;
}

/** Progress per task category, in the order in which the categories first occur. */
export const getCategoryProgress = (session: Session): CategoryProgress[] => {
  const progress = new Map<string, CategoryProgress>();
  for (const task of session.tasks ?? []) {
    const category = getCategoryOfType(task.taskType);
    if (!category) continue;
    const item = progress.get(category) ?? {
      category,
      taskCount: 0,
      doneCount: 0,
    };
    item.taskCount++;
    if (isTaskDone(task)) item.doneCount++;
    progress.set(category, item);
  }
  return [...progress.values()];
};

const EMPTY_SESSION_ICON = 'layer-group';

export interface SessionLook {
  icon: string;
  /** colours of the most frequent task category; null: session without tasks */
  category: string | null;
}

export const getSessionLook = (session: Session): SessionLook => {
  const progress = getCategoryProgress(session);
  if (progress.length === 0)
    return { icon: EMPTY_SESSION_ICON, category: null };
  const main = progress.reduce((best, item) =>
    item.taskCount > best.taskCount ? item : best
  );
  return { icon: TaskCategory[main.category].icon, category: main.category };
};
