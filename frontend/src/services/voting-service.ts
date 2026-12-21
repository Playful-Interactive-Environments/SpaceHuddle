import { Vote, VoteParameterResult, VoteResult } from '@/types/api/Vote';
import { apiExecutePost, apiExecutePut } from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';

/* eslint-disable @typescript-eslint/no-explicit-any*/

export const postVote = async (
  taskId: string,
  data: Partial<Vote>
): Promise<Vote> => {
  return await apiExecutePost<Vote>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.VOTE}`,
    data,
    EndpointAuthorisationType.PARTICIPANT
  );
};

export const putVote = async (data: Partial<Vote>): Promise<Vote> => {
  return await apiExecutePut<Vote>(
    `/${EndpointType.VOTE}/`,
    data,
    EndpointAuthorisationType.PARTICIPANT
  );
};

export const registerGetVotes = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Vote[]> => {
  return cashService.registerSimplifiedGet<Vote[]>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.VOTES}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};

export const registerGetResult = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<VoteResult[]> => {
  return cashService.registerSimplifiedGet<VoteResult[]>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.VOTE_RESULT}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};

export const registerGetParameterResult = (
  taskId: string,
  parameter: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<VoteParameterResult[]> => {
  return cashService.registerSimplifiedGet<VoteParameterResult[]>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.VOTE_RESULT_PARAMETER}/${parameter}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};
