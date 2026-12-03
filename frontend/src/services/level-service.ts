import {
  apiExecuteDelete,
  apiExecutePost,
  apiExecutePut,
} from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import {
  Level,
  LevelResult,
  LevelResultGroup,
  LevelType,
} from '@/types/api/Level';

/*
 * Levels (table level) and their results (table level_result) of games.
 * - coolit / findit: levels designed in the level builder (type design)
 * - shopit: multiplayer game instances (type game, game state in parameter)
 * - highscores: level_result of the participant per level
 */

const levelsUrl = (taskId: string): string =>
  `/${EndpointType.TASK}/${taskId}/${EndpointType.LEVELS}/`;
const levelUrl = (id: string): string => `/${EndpointType.LEVEL}/${id}/`;
const resultsUrl = (taskId: string): string =>
  `/${EndpointType.TASK}/${taskId}/level_results/`;

/** Level types which are played directly (generated tracking levels are excluded). */
const playableLevelTypes: string[] = [LevelType.DESIGN, LevelType.GAME];

const filterPlayableLevels = async (levels: Level[]): Promise<Level[]> =>
  (Array.isArray(levels) ? levels : []).filter((level) =>
    playableLevelTypes.includes(level.type)
  );

/**
 * Designed levels and game instances of a task, ordered by "order".
 */
export const registerGetLevels = (
  taskId: string,
  callback: (result: Level[]) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Level[]> => {
  return cashService.registerSimplifiedGet<Level[]>(
    levelsUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    filterPlayableLevels
  );
};

export const deregisterGetLevels = (
  taskId: string,
  callback: (result: Level[]) => void
): void => {
  cashService.deregisterGet(levelsUrl(taskId), callback);
};

export const refreshLevels = (taskId: string): void => {
  cashService.refreshCash(levelsUrl(taskId));
};

export const registerGetLevel = (
  id: string,
  callback: (result: Level) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Level> => {
  return cashService.registerSimplifiedGet<Level>(
    levelUrl(id),
    callback,
    {},
    authHeaderType,
    maxDelaySeconds
  );
};

export const deregisterGetLevel = (
  id: string,
  callback: (result: Level) => void
): void => {
  cashService.deregisterGet(levelUrl(id), callback);
};

/**
 * Create a level. Without explicit values it is an active designed level.
 */
export const postLevel = async (
  taskId: string,
  data: Partial<Level>,
  authHeaderType = EndpointAuthorisationType.PARTICIPANT
): Promise<Level> => {
  return await apiExecutePost<Level>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.LEVEL}/`,
    {
      type: data.type ?? LevelType.DESIGN,
      name: data.name,
      description: data.description,
      isActive: data.isActive ?? true,
      order: data.order,
      parameter: data.parameter ?? {},
      mediaId: data.mediaId,
    },
    authHeaderType
  );
};

/**
 * Update the editable values of a level (type, owner and creation date are fixed).
 */
export const putLevel = async (
  data: Partial<Level>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Level> => {
  return await apiExecutePut<Level>(
    `/${EndpointType.LEVEL}/`,
    {
      id: data.id,
      name: data.name,
      description: data.description,
      isActive: data.isActive,
      order: data.order,
      parameter: data.parameter,
      mediaId: data.mediaId,
    },
    authHeaderType
  );
};

export const deleteLevel = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  confirmCheck = true
): Promise<boolean> => {
  return await apiExecuteDelete(
    levelUrl(id),
    null,
    authHeaderType,
    confirmCheck
  );
};

/**
 * Results (highscores) of all levels of a task; participants only get their own results.
 * The rows contain avatar.isModerator: filter them with filterCounted (utils/moderatorData)
 * for highscores and statistics.
 */
export const registerGetLevelResults = (
  taskId: string,
  callback: (result: LevelResult[]) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<LevelResult[]> => {
  return cashService.registerSimplifiedGet<LevelResult[]>(
    resultsUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};

export const deregisterGetLevelResults = (
  taskId: string,
  callback: (result: LevelResult[]) => void
): void => {
  cashService.deregisterGet(resultsUrl(taskId), callback);
};

export const refreshLevelResults = (taskId: string): void => {
  cashService.refreshCash(resultsUrl(taskId));
};

/**
 * Save the result of the acting participant. Without levelId the backend uses the vehicle
 * (parameter.vehicle) or the generated run level of the task. Values which are not set stay unchanged.
 */
export const putLevelResult = async (
  taskId: string,
  data: Partial<LevelResult>
): Promise<LevelResult> => {
  const result = await apiExecutePut<LevelResult>(
    `/${EndpointType.TASK}/${taskId}/level_result/`,
    {
      levelId: data.levelId ?? null,
      stars: data.stars !== undefined ? Math.round(data.stars) : undefined,
      points: data.points !== undefined ? Math.round(data.points) : undefined,
      playtime:
        data.playtime !== undefined && data.playtime !== null
          ? Math.round(data.playtime)
          : undefined,
      hasWon: data.hasWon ?? undefined,
      parameter: data.parameter,
    },
    EndpointAuthorisationType.PARTICIPANT
  );
  refreshLevelResults(taskId);
  return result;
};

/**
 * Group results by level (in the order of the first result per level).
 */
export const groupResultsByLevel = (
  results: LevelResult[]
): LevelResultGroup[] => {
  const groups: { [levelId: string]: LevelResultGroup } = {};
  for (const result of results) {
    if (!groups[result.levelId])
      groups[result.levelId] = { levelId: result.levelId, results: [] };
    groups[result.levelId].results.push(result);
  }
  return Object.values(groups);
};
