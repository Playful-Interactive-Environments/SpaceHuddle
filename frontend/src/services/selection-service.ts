import { apiExecuteDelete, apiExecutePost } from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { Idea } from '@/types/api/Idea';
import { getIdeaImages } from '@/services/idea-service';
import * as cashService from '@/services/cash-service';

/* eslint-disable @typescript-eslint/no-explicit-any*/

export const addIdeasToSelection = async (
  selectionId: string,
  data: Partial<string[]>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<void> => {
  await apiExecutePost<any>(
    `/${EndpointType.SELECTION}/${selectionId}/${EndpointType.IDEAS}`,
    data,
    authHeaderType
  );
};

export const removeIdeasFromSelection = async (
  selectionId: string,
  data: Partial<string[]>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<boolean> => {
  return await apiExecuteDelete<any>(
    `/${EndpointType.SELECTION}/${selectionId}/${EndpointType.IDEAS}`,
    data,
    authHeaderType,
    false
  );
};

export const registerGetIdeasForSelection = (
  selectionId: string,
  callback: (result: Idea[]) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Idea[]> => {
  return cashService.registerSimplifiedGet<Idea[]>(
    `/${EndpointType.SELECTION}/${selectionId}/${EndpointType.IDEAS}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (ideas: Idea[]) => {
      return await getIdeaImages(ideas, authHeaderType);
    }
  );
};
