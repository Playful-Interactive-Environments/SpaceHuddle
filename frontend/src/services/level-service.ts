import {
  apiExecuteDelete,
  apiExecuteGetHandled,
  apiExecutePost,
  apiExecutePut,
} from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import { Idea } from '@/types/api/Idea';
import { Vote, VoteParameterResult } from '@/types/api/Vote';

/* eslint-disable @typescript-eslint/no-explicit-any*/

/*
 * Levels and highscores of games (API v2).
 *
 * In v1 the levels of coolit / findit and the game instances of shopit were stored as ideas,
 * highscores as votes. In v2 they are stored in level and level_result.
 * This service offers the same functions and data shapes as idea-service / voting-service,
 * so the game modules only have to use this service instead.
 */

export const STATE_INACTIVE = 'THUMBS_DOWN';

/**
 * Convert a level of the API to the idea shape used by the game modules.
 */
export const convertLevelToIdea = (level: any): Idea => {
  const parameter = { ...(level.parameter ?? {}) };
  const state =
    parameter.v1State ?? (level.isActive === false ? STATE_INACTIVE : 'NEW');
  const keywords = parameter.v1Keywords ?? level.name;
  return {
    id: level.id,
    state: `${state}`.toUpperCase(),
    timestamp: level.timestamp ?? level.creationDate,
    description: level.description,
    keywords: keywords,
    image: null,
    imageTimestamp: null,
    link: null,
    order: level.order ?? 0,
    orderGroup: '',
    orderText: '',
    avatar: level.avatar ? [level.avatar] : [],
    category: null as any,
    parameter: parameter,
    participantId: level.participantId ?? null,
    isOwn: level.isOwn ?? false,
    count: 1,
    mediaId: level.mediaId ?? null,
    levelType: level.type,
  } as Idea;
};

/**
 * Convert idea data of a game module to a level request.
 */
export const convertIdeaToLevel = (
  data: Partial<Idea>,
  type = 'design'
): any => {
  const result: any = { type: type };
  if (data.id) result.id = data.id;
  if (data.keywords !== undefined) result.name = data.keywords;
  if (data.description !== undefined) result.description = data.description;
  if (data.order !== undefined) result.order = data.order;
  if (data.parameter !== undefined) {
    const parameter = { ...(data.parameter ?? {}) };
    delete parameter.v1Keywords;
    if (data.state !== undefined) parameter.v1State = data.state;
    result.parameter = parameter;
  }
  if (data.state !== undefined)
    result.isActive = `${data.state}`.toUpperCase() !== STATE_INACTIVE;
  return result;
};

/**
 * Load the image / link of levels with media.
 */
const addLevelMedia = async (
  ideas: Idea[],
  authHeaderType: EndpointAuthorisationType
): Promise<Idea[]> => {
  await Promise.all(
    ideas
      .filter((idea: any) => idea.mediaId)
      .map(async (idea: any) => {
        try {
          const media = await apiExecuteGetHandled<any>(
            `/${EndpointType.MEDIA}/${idea.mediaId}/`,
            null,
            authHeaderType
          );
          if (media) {
            idea.image = media.data ?? null;
            idea.link = media.url ?? null;
            idea.imageTimestamp = media.timestamp ?? null;
          }
        } catch {
          // a level without readable media is shown without image
        }
      })
  );
  return ideas;
};

const levelsUrl = (taskId: string): string =>
  `/${EndpointType.TASK}/${taskId}/${EndpointType.LEVELS}/`;

/**
 * Levels of a task as ideas (orderType / refId are ignored: levels are ordered by "order").
 */
export const registerGetIdeasForTask = (
  taskId: string,
  orderType: string | null = null,
  refId: string | null = null,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Idea[]> => {
  return cashService.registerSimplifiedGet<Idea[]>(
    levelsUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (levels: any[]) =>
      addLevelMedia(
        (Array.isArray(levels) ? levels : [])
          .filter((level) => level.type === 'design' || level.type === 'game')
          .map(convertLevelToIdea),
        authHeaderType
      )
  );
};

export const deregisterGetIdeasForTask = (
  taskId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(levelsUrl(taskId), callback);
};

export const refreshIdeasForTask = (taskId: string): void => {
  cashService.refreshCash(levelsUrl(taskId));
};

export const registerGetIdea = (
  id: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Idea> => {
  return cashService.registerSimplifiedGet<Idea>(
    `/${EndpointType.LEVEL}/${id}/`,
    callback,
    {},
    authHeaderType,
    maxDelaySeconds,
    async (level: any) =>
      level && level.id
        ? (await addLevelMedia([convertLevelToIdea(level)], authHeaderType))[0]
        : level
  );
};

export const deregisterGetIdea = (
  id: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(`/${EndpointType.LEVEL}/${id}/`, callback);
};

export const postIdea = async (
  taskId: string,
  data: Partial<Idea>,
  authHeaderType = EndpointAuthorisationType.PARTICIPANT,
  type = 'design'
): Promise<Idea> => {
  const level = await apiExecutePost<any>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.LEVEL}/`,
    convertIdeaToLevel(data, type),
    authHeaderType
  );
  return convertLevelToIdea(level);
};

export const putIdea = async (
  data: Partial<Idea>,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  // eslint-disable-next-line @typescript-eslint/no-unused-vars
  effectImages = true // compatibility with idea-service (level images are media)
): Promise<Idea> => {
  const request = convertIdeaToLevel(data);
  delete request.type;
  const level = await apiExecutePut<any>(
    `/${EndpointType.LEVEL}/`,
    request,
    authHeaderType
  );
  return convertLevelToIdea(level);
};

export const deleteIdea = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  confirmCheck = true
): Promise<boolean> => {
  return await apiExecuteDelete<any>(
    `/${EndpointType.LEVEL}/${id}/`,
    null,
    authHeaderType,
    confirmCheck
  );
};

/* ---------------------------------------------------------------------------
 * Highscores (level_result) in the vote shape: ideaId = level, rating / detailRating are kept
 * in parameter (they can be decimals), stars / playtime are the integer columns.
 * ------------------------------------------------------------------------- */

const resultsUrl = (taskId: string): string =>
  `/${EndpointType.TASK}/${taskId}/level_results/`;

export const convertResultToVote = (result: any): Vote => {
  const parameter = { ...(result.parameter ?? {}) };
  return {
    id: result.levelId,
    ideaId: result.levelId,
    rating: parameter.rating ?? result.stars ?? 0,
    detailRating: parameter.detailRating ?? result.playtime ?? 0,
    parameter: parameter,
    timestamp: result.timestamp,
    avatar: result.avatar,
    taskId: undefined,
  } as Vote;
};

/** Highscores of a task (participants: only their own). */
export const registerGetVotes = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Vote[]> => {
  return cashService.registerSimplifiedGet<Vote[]>(
    resultsUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (results: any[]) =>
      (Array.isArray(results) ? results : []).map(convertResultToVote)
  );
};

export const deregisterGetVotes = (
  taskId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(resultsUrl(taskId), callback);
};

export const refreshVotes = (taskId: string): void => {
  cashService.refreshCash(resultsUrl(taskId));
};

/**
 * Save a highscore. The level is data.ideaId; without level the backend uses
 * the vehicle (parameter.vehicle) or the run level of the task.
 */
export const putVote = async (
  taskId: string,
  data: Partial<Vote>
): Promise<Vote> => {
  const parameter = {
    ...(data.parameter ?? {}),
    rating: data.rating,
    detailRating: data.detailRating,
  };
  const result = await apiExecutePut<any>(
    `/${EndpointType.TASK}/${taskId}/level_result/`,
    {
      levelId: data.ideaId ?? null,
      stars: Math.round(Number(data.rating ?? 0)),
      playtime: Math.round(Number(data.detailRating ?? 0)),
      parameter: parameter,
    },
    EndpointAuthorisationType.PARTICIPANT
  );
  refreshVotes(taskId);
  return convertResultToVote(result);
};

export const postVote = putVote;

/** Sum / average of a parameter of the highscores per level (former vote_result_parameter). */
export const registerGetParameterResult = (
  taskId: string,
  parameter: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<VoteParameterResult[]> => {
  return cashService.registerSimplifiedGet<VoteParameterResult[]>(
    resultsUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (results: any[]) =>
      calculateParameterResult(
        (Array.isArray(results) ? results : []).map(convertResultToVote),
        parameter
      ),
    null,
    `parameter:${parameter}::`
  );
};

export const deregisterGetParameterResult = (
  taskId: string,
  parameter: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(
    `parameter:${parameter}::${resultsUrl(taskId)}`,
    callback
  );
};

export const calculateParameterResult = (
  votes: Vote[],
  parameter: string
): VoteParameterResult[] => {
  const result: { [ideaId: string]: VoteParameterResult } = {};
  for (const vote of votes) {
    if (!result[vote.ideaId])
      result[vote.ideaId] = {
        ideaId: vote.ideaId,
        sum: 0,
        avg: 0,
        count: 0,
        details: [],
      };
    const item = result[vote.ideaId];
    let value: any = vote.parameter;
    for (const part of parameter.split('.')) {
      if (value && typeof value === 'object' && part in value)
        value = value[part];
      else break;
    }
    if (typeof value === 'number' && value > 0) {
      item.sum += value;
      item.count++;
    }
    item.details?.push({ value: value, avatar: vote.avatar });
  }
  return Object.values(result).map((item) => {
    item.avg = item.count > 0 ? item.sum / item.count : 0;
    return item;
  });
};
