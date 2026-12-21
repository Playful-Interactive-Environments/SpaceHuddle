import {
  apiExecuteDelete,
  apiExecuteDeleteResult,
  apiExecutePost,
  apiExecutePostHandled,
  apiExecutePut,
} from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import {
  convertTaskFromApi,
  convertTaskToApi,
  Task,
  TaskForSaveAction,
} from '@/types/api/Task';
import * as cashService from '@/services/cash-service';
import { toRaw } from 'vue';
import { Topic } from '@/types/api/Topic';

/* eslint-disable @typescript-eslint/no-explicit-any*/

export const registerGetTaskById = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Task> => {
  return cashService.registerSimplifiedGet<Task>(
    `/${EndpointType.TASK}/${taskId}/`,
    callback,
    {},
    authHeaderType,
    maxDelaySeconds,
    async (result: any) => convertTaskFromApi(result)
  );
};

export const deleteTask = async (id: string): Promise<boolean> => {
  return await apiExecuteDelete<any>(`/${EndpointType.TASK}/${id}/`);
};

export interface ModeratorDataDeleteResult {
  state: string;
  message: string;
  count: number;
}

/**
 * Delete the test data of the moderators of a task (votes, choices, level traces / results, task states).
 * The caller confirms the deletion.
 */
export const deleteModeratorData = async (
  taskId: string
): Promise<ModeratorDataDeleteResult> => {
  return await apiExecuteDeleteResult<ModeratorDataDeleteResult>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.MODERATOR_DATA}/`
  );
};

export const registerGetTaskList = (
  topicId: string,
  callback: (result: Task[], topicId: string) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Task[]> => {
  const entry = cashService.registerSimplifiedGet<Task[]>(
    `/${EndpointType.TOPIC}/${topicId}/${EndpointType.TASKS}/`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (result: Task[]) => {
      if (result && Array.isArray(result))
        return result.map((task) => convertTaskFromApi(task));
      return [];
    },
    [topicId]
  );
  // the list contains the complete tasks: task cards etc. that register the single tasks
  // (registerGetTaskById) get them without one request per task
  entry.seedRelated = (tasks) => seedTasks(tasks);
  return entry;
};

const seedTasks = (tasks: Task[]): cashService.SeedItem[] =>
  (Array.isArray(tasks) ? tasks : [])
    .filter((task) => task?.id)
    .map((task) => ({
      url: `/${EndpointType.TASK}/${task.id}/`,
      // copy: the list and the single entries are changed independently;
      // the participant count is only part of the list (null for a single task)
      data: { ...structuredClone(toRaw(task)), participantCount: null },
      dataPreparation: async (result: any) => convertTaskFromApi(result),
    }));

export const deregisterGetTaskList = (
  topicId: string,
  callback: (result: Task[], topicId: string) => void
): void => {
  cashService.deregisterGet(
    `/${EndpointType.TOPIC}/${topicId}/${EndpointType.TASKS}/`,
    callback
  );
};

export const refreshGetTaskList = (topicId: string): void => {
  cashService.refreshCash(
    `/${EndpointType.TOPIC}/${topicId}/${EndpointType.TASKS}/`
  );
};

export const registerGetDependentTaskList = (
  taskId: string,
  callback: (result: any, taskId: string) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Task[]> => {
  return cashService.registerSimplifiedGet<Task[]>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.DEPENDENT}/`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (result: any) =>
      Array.isArray(result)
        ? result.map((task) => convertTaskFromApi(task))
        : [],
    [taskId]
  );
};

export const postTask = async (
  topicId: string,
  data: Partial<TaskForSaveAction>
): Promise<Task> => {
  return convertTaskFromApi(
    await apiExecutePost<Task>(
      `/${EndpointType.TOPIC}/${topicId}/${EndpointType.TASK}/`,
      convertTaskToApi(data)
    )
  );
};

export const putTask = async (
  data: Partial<TaskForSaveAction>
): Promise<Task> => {
  return convertTaskFromApi(
    await apiExecutePut<Task>(
      `/${EndpointType.TASK}/`,
      convertTaskToApi(data),
      EndpointAuthorisationType.MODERATOR
    )
  );
};

export const moveTask = async (
  taskId: string,
  topicId: string
): Promise<Task> => {
  return await apiExecutePut<Task>(
    `/${EndpointType.TASK}/`,
    {
      id: taskId,
      topicId: topicId,
    },
    EndpointAuthorisationType.MODERATOR
  );
};

export const clone = async (
  taskId: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Topic> => {
  return apiExecutePostHandled<Topic>(
    `/${EndpointType.TASK}/${taskId}/clone`,
    null,
    null,
    authHeaderType
  );
};
