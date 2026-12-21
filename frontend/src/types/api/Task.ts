import TaskType from '@/types/enum/TaskType';
import TaskStates from '@/types/enum/TaskStates';
import ViewType from '@/types/enum/ViewType';
import { Module } from '@/types/api/Module';

/* eslint-disable @typescript-eslint/no-explicit-any*/

export interface Dependency {
  start: number;
  duration: number;
}

/**
 * Input of a task (row of task_input).
 * type: TASK (ideas of a task), VOTE (voting result), SELECTION (ideas of a selection task)
 * or HIERARCHY (sub ideas of the category idea ideaId; taskId is the task of the category).
 */
export interface TaskInput {
  id?: string;
  taskId: string | null;
  ideaId: string | null;
  maxCount: number | null;
  filter: string[];
  order: string | null;
  type: keyof typeof ViewType;
}

/**
 * Input entry of a create / update request (the type is derived by the backend).
 */
export type TaskInputForSave = Omit<TaskInput, 'type'>;

export interface Task {
  id: string;
  topicId: string;
  topicOrder: number;
  sessionId: string;
  // see: https://www.typescriptlang.org/docs/handbook/enums.html
  taskType: keyof typeof TaskType;
  name: string;
  description: string;
  keywords: string;
  parameter: any;
  order: number;
  isActive: boolean;
  // derived from isActive (see convertTaskFromApi)
  state: TaskStates;
  remainingTime: number | null;
  syncPublicParticipant: boolean;
  modules: Module[];
  input: TaskInput[];
  participantCount: number;
  dependence: Dependency;
  // user whose idea filter is synchronised with the public screen
  activeUserId: string | null;
  activeModuleId: string | null;
  activeQuestionId: string | null;
  // do the data of moderators (tests) count in results and statistics?
  includeModerator: boolean;
}

export interface TaskForSaveAction {
  id: string;
  // see: https://www.typescriptlang.org/docs/handbook/enums.html
  taskType: keyof typeof TaskType;
  name: string;
  description: string;
  keywords: string;
  parameter: any;
  order: number;
  state: TaskStates;
  remainingTime: number | null;
  modules: string[];
  input: TaskInputForSave[];
  dependence: Dependency;
  activeUserId: string | null;
  activeQuestionId: string | null;
  includeModerator: boolean;
}

export interface TaskSettingsData {
  taskType: keyof typeof TaskType;
  name: string;
  description: string;
  keywords: string;
  parameter: any;
}

/**
 * Convert a task of the API v2 to the task used in the frontend.
 * The frontend uses the state (TaskStates) of a task, the API stores isActive
 * (former states READ_ONLY / DONE are kept in parameter.v1State).
 */
export const convertTaskFromApi = (task: any): Task => {
  if (!task || typeof task !== 'object' || !task.id) return task;
  if (task.isActive !== undefined && task.state === undefined) {
    task.state = task.isActive
      ? TaskStates.ACTIVE
      : task.parameter?.v1State
        ? (task.parameter.v1State as string).toUpperCase()
        : TaskStates.WAIT;
  }
  return task as Task;
};

/**
 * Convert task data of the frontend to the request of the API v2 (state -> isActive, see convertTaskFromApi).
 */
export const convertTaskToApi = (
  data: Partial<TaskForSaveAction>
): Partial<TaskForSaveAction> & { isActive?: boolean } => {
  if (!data || typeof data !== 'object') return data;
  const { state, ...result } = data;
  if ('state' in data)
    return { ...result, isActive: state === TaskStates.ACTIVE };
  return result;
};

export const convertToSaveVersion = (task: Task): TaskForSaveAction => {
  return {
    id: task.id,
    taskType: task.taskType,
    name: task.name,
    description: task.description,
    keywords: task.keywords,
    parameter: task.parameter,
    order: task.order,
    state: task.state,
    dependence: task.dependence,
    remainingTime: task.remainingTime,
    includeModerator: task.includeModerator,
  } as TaskForSaveAction;
};
