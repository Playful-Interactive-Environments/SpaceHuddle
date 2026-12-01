import TaskType from '@/types/enum/TaskType';
import TaskStates from '@/types/enum/TaskStates';
import { Module } from '@/types/api/Module';

/* eslint-disable @typescript-eslint/no-explicit-any*/

export interface Dependency {
  start: number;
  duration: number;
}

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
  state: TaskStates;
  remainingTime: number | null;
  syncPublicParticipant: boolean;
  modules: Module[];
  participantCount: number;
  dependency: Dependency;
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
  dependency: Dependency;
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
 * v2 stores references as columns / rows (input, active question, sync user) and uses isActive / dependence.
 * The frontend keeps the former representation in parameter (input, selectionId, activeQuestion, syncUserId).
 */
export const convertTaskFromApi = (task: any): Task => {
  if (!task || typeof task !== 'object' || !task.id) return task;
  const parameter =
    task.parameter && !Array.isArray(task.parameter) ? task.parameter : {};
  if (Array.isArray(task.input)) {
    parameter.input = task.input.map((input: any) => {
      return {
        id: input.id,
        view: {
          type: input.type ?? 'TASK',
          id: input.type === 'HIERARCHY' ? input.ideaId : input.taskId,
        },
        maxCount: input.maxCount,
        filter: input.filter ?? [],
        order: input.order,
      };
    });
  }
  // v2: a selection is a task of type SELECTION, its ideas are stored per task
  if (`${task.taskType}`.toLowerCase() === TaskType.SELECTION)
    parameter.selectionId = task.id;
  if (task.activeQuestionId !== undefined)
    parameter.activeQuestion = task.activeQuestionId;
  if (task.activeUserId) parameter.syncUserId = task.activeUserId;
  task.parameter = parameter;
  if (task.isActive !== undefined && task.state === undefined) {
    task.state = task.isActive
      ? TaskStates.ACTIVE
      : parameter.v1State
      ? (parameter.v1State as string).toUpperCase()
      : TaskStates.WAIT;
  }
  if (task.dependence && !task.dependency) task.dependency = task.dependence;
  return task as Task;
};

/**
 * Convert task data of the frontend to the request of the API v2 (see convertTaskFromApi).
 */
export const convertTaskToApi = (data: any): any => {
  if (!data || typeof data !== 'object') return data;
  const result: any = { ...data };
  if (data.parameter && typeof data.parameter === 'object') {
    const parameter = { ...data.parameter };
    if ('input' in parameter) {
      result.input = (parameter.input ?? []).map((input: any) => {
        const isHierarchy = input.view?.type === 'HIERARCHY';
        return {
          id: input.id,
          taskId: isHierarchy ? null : input.view?.id,
          ideaId: isHierarchy ? input.view?.id : null,
          maxCount: input.maxCount,
          filter: input.filter,
          order: input.order,
        };
      });
      delete parameter.input;
    }
    delete parameter.selectionId;
    if ('activeQuestion' in parameter) {
      result.activeQuestionId = parameter.activeQuestion ?? null;
      delete parameter.activeQuestion;
    }
    if ('syncUserId' in parameter) {
      result.activeUserId = parameter.syncUserId ?? null;
      delete parameter.syncUserId;
    }
    result.parameter = parameter;
  }
  if ('state' in data) {
    result.isActive = data.state === TaskStates.ACTIVE;
    delete result.state;
  }
  if ('dependency' in data) {
    result.dependence = data.dependency;
    delete result.dependency;
  }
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
    dependency: task.dependency,
    remainingTime: task.remainingTime,
  } as TaskForSaveAction;
};
