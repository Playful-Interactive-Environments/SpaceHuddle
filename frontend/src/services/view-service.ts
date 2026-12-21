import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { Idea } from '@/types/api/Idea';
import { View, getViewName, getViewKey } from '@/types/api/View';
import * as ideaService from '@/services/idea-service';
import * as cashService from '@/services/cash-service';

/* eslint-disable @typescript-eslint/no-explicit-any*/

export const registerGetInputIdeas = (
  taskId: string,
  orderType: string | null = null,
  refId: string | null = null,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5,
  customKeyPrefix = ''
): cashService.SimplifiedCashEntry<Idea[]> => {
  const queryParameter = ideaService.getQueryParameter(orderType, refId);
  return cashService.registerSimplifiedGet<Idea[]>(
    `/${EndpointType.TASK}/${taskId}/input/${queryParameter}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (ideas: Idea[]) => {
      return await ideaService.getIdeaImages(ideas, authHeaderType);
    },
    null,
    customKeyPrefix
  );
};

export const customizeView = (
  ideas: Idea[],
  views: View[] | null = null,
  $t: null | ((key: string) => string) = null,
  stateFilter: string[] = [],
  textFilter = '',
  inputLength = 1,
  useOrderGroup = true
): Idea[] => {
  if (views) {
    for (const resultItem of ideas) {
      const orderKeyText = useOrderGroup
        ? resultItem.orderGroup
        : resultItem.orderText;
      const inputItemView = views.find(
        (view) => getViewKey(view).toLowerCase() === orderKeyText.toLowerCase()
      );
      if (inputItemView) {
        resultItem.orderGroup = getViewName(inputItemView, $t);
      }
    }
  }
  ideas = ideaService.filterIdeas(ideas, stateFilter, textFilter);
  const orderText = (idea: Idea): string => {
    return `${idea.orderGroup} ${idea.orderText} ${idea.id}`;
  };
  ideas = ideas.sort((a, b) => orderText(a).localeCompare(orderText(b)));
  if (inputLength > 1) {
    return ideas.filter(
      (item, index) => ideas.findIndex((item2) => item2.id == item.id) == index
    );
  }

  return ideas;
};

export const registerGetList = (
  topicId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<View[]> => {
  return cashService.registerSimplifiedGet<View[]>(
    `/${EndpointType.TOPIC}/${topicId}/${EndpointType.VIEWS}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};

export const registerGetSessionList = (
  sessionId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<View[]> => {
  return cashService.registerSimplifiedGet<View[]>(
    `/${EndpointType.SESSION}/${sessionId}/${EndpointType.VIEWS}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};
