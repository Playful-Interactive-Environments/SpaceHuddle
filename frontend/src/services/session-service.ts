import { Task } from '@/types/api/Task';
import {
  apiExecuteDelete,
  apiExecuteGetHandled,
  apiExecutePost,
  apiExecutePostHandled,
  apiExecutePut,
} from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import {
  convertSessionFromApi,
  convertSessionToApi,
  Session,
  SessionInfo,
} from '@/types/api/Session';
import { ParticipantInfo } from '@/types/api/Participant';
import * as cashService from '@/services/cash-service';
import { TopicExport } from '@/types/api/TopicExport';

/* eslint-disable @typescript-eslint/no-explicit-any*/

export const registerGetList = (
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Session[]> => {
  return cashService.registerSimplifiedGet<Session[]>(
    `/${EndpointType.SESSIONS}/`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (result: any) =>
      Array.isArray(result) ? result.map(convertSessionFromApi) : []
  );
};

export const refreshGetSessionList = (): void => {
  cashService.refreshCash(`/${EndpointType.SESSIONS}/`);
};

export const registerGetTags = (
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<string[]> => {
  return cashService.registerSimplifiedGet<string[]>(
    `/${EndpointType.SESSIONS}/tags/`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};

export const refreshGetTags = (): void => {
  cashService.refreshCash(`/${EndpointType.SESSIONS}/tags/`);
};

export const registerGetById = (
  id: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Session> => {
  return cashService.registerSimplifiedGet<Session>(
    `/${EndpointType.SESSION}/${id}/`,
    callback,
    {},
    authHeaderType,
    maxDelaySeconds,
    async (result: any) => convertSessionFromApi(result)
  );
};

export const registerGetParticipantSession = (
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.CashEntry<Session[], Session> => {
  return cashService.registerGet<Session[], Session>(
    `/${EndpointType.SESSIONS}/`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (result: Session[]) => {
      if (Array.isArray(result) && result.length > 0) {
        return convertSessionFromApi(result[0]);
      }
      return {} as Session;
    }
  );
};

export const post = async (data: Partial<Session>): Promise<Session> => {
  return convertSessionFromApi(
    await apiExecutePost<Session>(
      `/${EndpointType.SESSION}/`,
      convertSessionToApi(data)
    )
  );
};

export const put = async (data: Partial<Session>): Promise<Session> => {
  return convertSessionFromApi(
    await apiExecutePut<Session>(
      `/${EndpointType.SESSION}/`,
      convertSessionToApi(data),
      EndpointAuthorisationType.MODERATOR
    )
  );
};

export const remove = async (id: string): Promise<boolean> => {
  return await apiExecuteDelete<any>(`/${EndpointType.SESSION}/${id}/`);
};

export const registerGetPublicScreen = (
  sessionId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Task | null> => {
  return cashService.registerSimplifiedGet<Task | null>(
    `/${EndpointType.SESSION}/${sessionId}/${EndpointType.PUBLIC_SCREEN}/`,
    callback,
    null,
    authHeaderType,
    maxDelaySeconds
  );
};

export const deregisterGetPublicScreen = (
  sessionId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(
    `/${EndpointType.SESSION}/${sessionId}/${EndpointType.PUBLIC_SCREEN}/`,
    callback
  );
};

export const refreshGetPublicScreen = (sessionId: string): void => {
  cashService.refreshCash(
    `/${EndpointType.SESSION}/${sessionId}/${EndpointType.PUBLIC_SCREEN}/`
  );
};

export const displayOnPublicScreen = async (
  sessionId: string,
  taskId: string
): Promise<Session> => {
  return await apiExecutePut<Session>(
    `/${EndpointType.SESSION}/${sessionId}/${EndpointType.PUBLIC_SCREEN}/${taskId}/`,
    {}
  );
};

export const getSessionInfos = async (
  connection_keys: string[],
  authHeaderType = EndpointAuthorisationType.UNAUTHORISED
): Promise<SessionInfo[]> => {
  return await apiExecutePostHandled<SessionInfo[]>(
    `/${EndpointType.SESSION_INFOS}/`,
    connection_keys,
    null,
    authHeaderType
  );
};

export const registerGetParticipants = (
  sessionId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<ParticipantInfo[]> => {
  return cashService.registerSimplifiedGet<ParticipantInfo[]>(
    `/${EndpointType.SESSION}/${sessionId}/${EndpointType.PARTICIPANTS}/`,
    callback,
    null,
    authHeaderType,
    maxDelaySeconds
  );
};

export const exportSession = async (
  sessionId: string,
  exportType: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<TopicExport> => {
  return await apiExecuteGetHandled<TopicExport>(
    `/${EndpointType.SESSION}/${sessionId}/${EndpointType.EXPORT}/${exportType}/`,
    {},
    authHeaderType
  );
};

export const clone = async (
  sessionId: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Session> => {
  return apiExecutePostHandled<Session>(
    `/${EndpointType.SESSION}/${sessionId}/clone`,
    null,
    null,
    authHeaderType
  );
};

export const createFromTemplate = async (
  sessionId: string,
  data: Partial<Session>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Session> => {
  return apiExecutePostHandled<Session>(
    `/${EndpointType.SESSION}/${sessionId}/template`,
    data,
    null,
    authHeaderType
  );
};

export const registerGetTemplateList = (
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Session[]> => {
  return cashService.registerSimplifiedGet<Session[]>(
    `/${EndpointType.SESSIONS}/templates`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};
