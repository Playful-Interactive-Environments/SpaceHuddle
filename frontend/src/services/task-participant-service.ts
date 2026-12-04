import { apiExecutePost, apiExecutePut } from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import {
  TaskParticipantState,
  TaskParticipantStateSum,
} from '@/types/api/TaskParticipantState';
import { TaskParticipantIteration } from '@/types/api/TaskParticipantIteration';
import { TaskParticipantIterationStep } from '@/types/api/TaskParticipantIterationStep';
import { Avatar, convertAvatarToString } from '@/types/api/Participant';
import TaskParticipantStatesType from '@/types/enum/TaskParticipantStatesType';

/* eslint-disable @typescript-eslint/no-explicit-any*/

/*
 * Participant tracking (API v2).
 *
 * - state of a participant per task: /task/{taskId}/state (table task_state)
 * - runs (iterations) and steps: /task/{taskId}/trace (stored per level in level_trace)
 *
 * The functions keep the data shapes of the former participant_state / participant_iteration
 * endpoints (TaskParticipantState, TaskParticipantIteration, TaskParticipantIterationStep),
 * so the modules and the TrackingManager do not have to change.
 */

const stateUrl = (type: EndpointType, id: string): string =>
  `/${type}/${id}/${EndpointType.STATE}`;
const traceUrl = (taskId: string, path = ''): string =>
  `/${EndpointType.TASK}/${taskId}/${EndpointType.TRACE}${path}`;
const runsUrl = (taskId: string): string =>
  traceUrl(taskId, `/${EndpointType.RUNS}`);
const stepsUrl = (taskId: string): string =>
  traceUrl(taskId, `/${EndpointType.STEPS}`);
const finalStepsUrl = (taskId: string): string =>
  traceUrl(taskId, `/${EndpointType.STEPS}/${EndpointType.FINAL}`);

/**
 * Convert a v2 task state (task_state) to the TaskParticipantState shape.
 * stars and points are columns in v2; in the frontend they are part of parameter.gameplayResult.
 */
export const convertState = (item: any): TaskParticipantState => {
  const parameter = item.parameter ?? {};
  if (parameter.gameplayResult || item.stars || item.points) {
    parameter.gameplayResult = {
      ...(parameter.gameplayResult ?? {}),
      stars: item.stars ?? 0,
      points: item.points ?? 0,
    };
  }
  return {
    id: `${item.taskId}-${item.participantId}`,
    taskId: item.taskId,
    count: item.callCount ?? 0,
    state: item.isFinished
      ? TaskParticipantStatesType.FINISHED
      : TaskParticipantStatesType.IN_PROGRESS,
    parameter: parameter,
    avatar: item.avatar,
    // runs (level_trace without step), as v1 iterations
    iteration_count: item.runCount ?? 0,
    iteration_done_count: item.runDoneCount ?? 0,
  };
};

const convertStateList = async (
  items: any[]
): Promise<TaskParticipantState[]> => (items ?? []).map(convertState);

export const registerGetList = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<TaskParticipantState[]> => {
  return cashService.registerSimplifiedGet<TaskParticipantState[]>(
    stateUrl(EndpointType.TASK, taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    convertStateList
  );
};

export const deregisterGetList = (
  taskId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(stateUrl(EndpointType.TASK, taskId), callback);
};

export const registerGetListFromTopic = (
  topicId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<TaskParticipantStateSum[]> => {
  return cashService.registerSimplifiedGet<TaskParticipantStateSum[]>(
    stateUrl(EndpointType.TOPIC, topicId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (items: any[]) =>
      (items ?? []).map((item) => {
        return {
          taskId: item.taskId,
          name: item.name,
          taskType: item.taskType,
          count: item.callCount ?? 0,
        };
      })
  );
};

export const registerGetListFromSession = (
  sessionId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<TaskParticipantState[]> => {
  return cashService.registerSimplifiedGet<TaskParticipantState[]>(
    stateUrl(EndpointType.SESSION, sessionId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    convertStateList
  );
};

export const registerGetPoints = (
  sessionId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5,
  startingPoints: number
): cashService.SimplifiedCashEntry<TaskParticipantState[]> => {
  return cashService.registerSimplifiedGet<TaskParticipantState[]>(
    stateUrl(EndpointType.SESSION, sessionId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (items: any[]) =>
      calculatePoints((items ?? []).map(convertState), startingPoints),
    null,
    'points::'
  );
};

export const refreshPoints = (sessionId: string): void => {
  cashService.refreshCash(
    `points::${stateUrl(EndpointType.SESSION, sessionId)}`
  );
};

export const calculatePoints = (
  items: TaskParticipantState[],
  startingPoints: number
): number => {
  let points = 0;
  for (const item of items) {
    if (item.parameter.gameplayResult) {
      const gameplayResult = item.parameter.gameplayResult;
      points += gameplayResult.points;
      if (gameplayResult.pointsSpent) points -= gameplayResult.pointsSpent;
    }
  }
  return points + startingPoints;
};

export const deregisterGetListFromTopic = (
  topicId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(stateUrl(EndpointType.TOPIC, topicId), callback);
};

export const putParticipantState = async (
  taskId: string,
  data: Partial<TaskParticipantState>
): Promise<TaskParticipantState> => {
  const gameplayResult = data.parameter?.gameplayResult;
  const body: any = { parameter: data.parameter };
  // number of task calls (incremented by the participant module content)
  if (data.count !== undefined) body.callCount = data.count;
  if (data.state !== undefined)
    body.isFinished = data.state === TaskParticipantStatesType.FINISHED;
  if (gameplayResult) {
    if (gameplayResult.stars !== undefined)
      body.stars = Math.round(gameplayResult.stars);
    if (gameplayResult.points !== undefined)
      body.points = Math.round(gameplayResult.points);
  }
  const result = await apiExecutePut<any>(
    stateUrl(EndpointType.TASK, taskId),
    body,
    EndpointAuthorisationType.PARTICIPANT
  );
  return result ? convertState(result) : (data as TaskParticipantState);
};

export const registerGetIterationList = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<TaskParticipantIteration[]> => {
  return cashService.registerSimplifiedGet<TaskParticipantIteration[]>(
    runsUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};

export const deregisterGetIterationList = (
  taskId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(runsUrl(taskId), callback);
};

export const registerGetLastIteration = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<TaskParticipantIteration> => {
  return cashService.registerSimplifiedGet<TaskParticipantIteration>(
    runsUrl(taskId),
    callback,
    null,
    authHeaderType,
    maxDelaySeconds,
    async (items: any) =>
      Array.isArray(items) && items.length > 0 ? items[items.length - 1] : null,
    null,
    'last::'
  );
};

export const deregisterGetLastIteration = (
  taskId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(`last::${runsUrl(taskId)}`, callback);
};

export const postParticipantIteration = async (
  taskId: string,
  data: Partial<TaskParticipantIteration>
): Promise<TaskParticipantIteration> => {
  const result = await apiExecutePost<TaskParticipantIteration>(
    traceUrl(taskId),
    { state: data.state, parameter: data.parameter },
    EndpointAuthorisationType.PARTICIPANT
  );
  // The run is posted to /trace, the lists are read from /trace/runs and /trace/steps (v1: same url).
  // A new TrackingManager (e.g. move it after each game) would otherwise get the cached lists of the previous run.
  await Promise.all([
    cashService.refreshCash(runsUrl(taskId)),
    cashService.refreshCash(stepsUrl(taskId)),
    cashService.refreshCash(finalStepsUrl(taskId)),
  ]);
  return result;
};

export const putParticipantIteration = async (
  taskId: string,
  data: Partial<TaskParticipantIteration>
): Promise<TaskParticipantIteration> => {
  return await apiExecutePut<TaskParticipantIteration>(
    traceUrl(taskId),
    { id: data.id, state: data.state, parameter: data.parameter },
    EndpointAuthorisationType.PARTICIPANT
  );
};

export const registerGetIterationStepList = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<TaskParticipantIterationStep[]> => {
  return cashService.registerSimplifiedGet<TaskParticipantIterationStep[]>(
    stepsUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};

export const addReplayCountToSteps = (
  data: TaskParticipantIterationStep[],
  parameterKey: (parameter: any) => boolean
): number => {
  const participantLevelCount: { [key: string]: number } = {};
  let maxReplays = 0;
  for (const item of data) {
    const avatarLevel = `${convertAvatarToString(item.avatar)}-${
      item.ideaId
    }-${parameterKey(item.parameter)}`;
    if (!(avatarLevel in participantLevelCount))
      participantLevelCount[avatarLevel] = 0;
    else participantLevelCount[avatarLevel]++;
    item.parameter.replayCount = participantLevelCount[avatarLevel];
    if (maxReplays < item.parameter.replayCount)
      maxReplays = item.parameter.replayCount;
  }
  return maxReplays;
};

export const deregisterGetIterationStepList = (
  taskId: string,
  callback: null | ((result: any) => void) = null
): void => {
  cashService.deregisterGet(stepsUrl(taskId), callback);
};

export const registerGetIterationStepFinalList = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<TaskParticipantIterationStep[]> => {
  return cashService.registerSimplifiedGet<TaskParticipantIterationStep[]>(
    finalStepsUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};

export const deregisterGetIterationStepFinalList = (
  taskId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(finalStepsUrl(taskId), callback);
};

export const registerGetLastIterationStep = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<TaskParticipantIterationStep> => {
  return cashService.registerSimplifiedGet<TaskParticipantIterationStep>(
    stepsUrl(taskId),
    callback,
    null,
    authHeaderType,
    maxDelaySeconds,
    async (items: any) =>
      Array.isArray(items) && items.length > 0 ? items[items.length - 1] : null,
    null,
    'last::'
  );
};

export const deregisterGetLastIterationStep = (
  taskId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(`last::${stepsUrl(taskId)}`, callback);
};

export const postParticipantIterationStep = async (
  taskId: string,
  data: Partial<TaskParticipantIterationStep>
): Promise<TaskParticipantIterationStep> => {
  // step: null -> the backend uses the next step number of the run
  return await apiExecutePost<TaskParticipantIterationStep>(
    traceUrl(taskId),
    {
      iteration: data.iteration,
      step: data.step ?? null,
      ideaId: data.ideaId,
      state: data.state,
      parameter: data.parameter,
    },
    EndpointAuthorisationType.PARTICIPANT
  );
};

export const putParticipantIterationStep = async (
  taskId: string,
  data: Partial<TaskParticipantIterationStep>
): Promise<TaskParticipantIterationStep> => {
  return await apiExecutePut<TaskParticipantIterationStep>(
    traceUrl(taskId),
    { id: data.id, state: data.state, parameter: data.parameter },
    EndpointAuthorisationType.PARTICIPANT
  );
};

/* ---------------------------------------------------------------------------
 * Winners of a task (raffle): task_state.has_won of the winning participants.
 * ------------------------------------------------------------------------- */

export interface TaskWinner {
  participantId: string;
  avatar: Avatar;
  raffle: number;
  count: number;
  parameter: any;
  timestamp: string;
}

const winnersUrl = (taskId: string): string =>
  `/${EndpointType.TASK}/${taskId}/${EndpointType.WINNERS}`;

export const convertWinner = (item: any): TaskWinner => {
  const parameter = item.parameter ?? {};
  return {
    participantId: item.participantId,
    avatar: {
      id: item.participantId,
      color: item.avatar?.color ?? parameter.color,
      symbol: item.avatar?.symbol ?? parameter.symbol,
    },
    raffle: Number(parameter.raffle ?? 0),
    count: Number(parameter.count ?? 0),
    parameter: parameter,
    timestamp: item.timestamp,
  };
};

/** Winners of a task in drawing order (visible to all members of the session). */
export const registerGetWinners = (
  taskId: string,
  callback: (result: TaskWinner[]) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<TaskWinner[]> => {
  return cashService.registerSimplifiedGet<TaskWinner[]>(
    winnersUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (result: any[]) =>
      (Array.isArray(result) ? result : []).map(convertWinner)
  );
};

export const deregisterGetWinners = (
  taskId: string,
  callback: (result: TaskWinner[]) => void
): void => {
  cashService.deregisterGet(winnersUrl(taskId), callback);
};

export const refreshWinners = (taskId: string): void => {
  cashService.refreshCash(winnersUrl(taskId));
};

/** Mark a participant as winner (moderator only). */
export const putWinner = async (
  taskId: string,
  participantId: string,
  parameter: any = null,
  hasWon = true,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<TaskWinner> => {
  const result = await apiExecutePut<any>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.WINNER}`,
    { participantId: participantId, parameter: parameter, hasWon: hasWon },
    authHeaderType
  );
  refreshWinners(taskId);
  return convertWinner(result);
};
