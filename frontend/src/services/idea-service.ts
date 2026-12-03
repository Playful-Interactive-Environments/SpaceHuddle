import {
  apiExecuteDelete,
  apiExecuteGetHandled,
  apiExecutePost,
  apiExecutePostHandled,
  apiExecutePut,
} from '@/services/api';
import { getCategoryColor } from '@/types/api/Category';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { Idea, IdeaImage } from '@/types/api/Idea';
import {
  OrderGroup,
  OrderGroupList,
  SortOrderOption,
} from '@/types/api/OrderGroup';
import IdeaSortOrder, {
  IdeaSortOrderHierarchy,
  DefaultDisplayCount,
  IdeaSortOrderView,
} from '@/types/enum/IdeaSortOrder';
import TaskType from '@/types/enum/TaskType';
import { Hierarchy } from '@/types/api/Hierarchy';
import * as cashService from '@/services/cash-service';
import { Task } from '@/types/api/Task';
const imageDB: IdeaImage[] = [];

/* eslint-disable @typescript-eslint/no-explicit-any*/

function fireEvent(
  name: string,
  target: EventTarget,
  param1: any,
  param2: any
): void {
  //Ready: create a generic event
  const evt = document.createEvent('Events');
  //Aim: initialize it to be the event we want
  evt.initEvent(name, true, true); //true for can bubble, true for cancelable
  (evt as any).param1 = param1;
  (evt as any).param2 = param2;
  //FIRE!
  target.dispatchEvent(evt);
}

export const deleteIdea = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  confirmCheck = true
): Promise<boolean> => {
  return await apiExecuteDelete<any>(
    `/${EndpointType.IDEA}/${id}/`,
    null,
    authHeaderType,
    confirmCheck
  );
};

/*
 * Images and links of ideas (API v2): stored as media (idea_media).
 * An idea of the API has mediaCount / mediaTimestamp; image (data) and link (url) are read from its media
 * and cached per idea until the media timestamp changes.
 */
interface IdeaMediaCache {
  timestamp: string | null;
  imageMediaId: string | null;
  linkMediaId: string | null;
  image: string | null;
  link: string | null;
}
const mediaDB: { [ideaId: string]: IdeaMediaCache } = {};

const loadIdeaMedia = async (
  ideaId: string,
  timestamp: string | null,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<IdeaMediaCache> => {
  const cached = mediaDB[ideaId];
  if (cached && cached.timestamp === timestamp) return cached;
  const mediaList = await apiExecuteGetHandled<any[]>(
    `/${EndpointType.IDEA}/${ideaId}/media/`,
    [],
    authHeaderType
  );
  const imageMedia = (mediaList ?? []).find((media) => media.data);
  const linkMedia = (mediaList ?? []).find((media) => media.url && !media.data);
  const entry: IdeaMediaCache = {
    timestamp: timestamp,
    imageMediaId: imageMedia?.id ?? null,
    linkMediaId: linkMedia?.id ?? null,
    image: imageMedia?.data ?? null,
    link: linkMedia?.url ?? null,
  };
  mediaDB[ideaId] = entry;
  if (entry.image) addIdeaImage(ideaId, entry.image, timestamp);
  return entry;
};

const mediaType = (url: string): string =>
  /youtube\.com|youtu\.be|vimeo\.com|\.(mp4|webm|ogv)([?#]|$)/i.test(url)
    ? 'video'
    : 'image';

/** create, change or delete the image (data) or link (url) media of an idea */
const saveIdeaMedia = async (
  ideaId: string,
  kind: 'image' | 'link',
  value: string | null,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<void> => {
  const cached =
    mediaDB[ideaId] ?? (await loadIdeaMedia(ideaId, null, authHeaderType));
  const mediaId = kind === 'image' ? cached.imageMediaId : cached.linkMediaId;
  const content =
    kind === 'image'
      ? { type: 'image', data: value }
      : { type: value ? mediaType(value) : 'image', url: value };
  if (!value) {
    if (mediaId)
      await apiExecuteDelete<any>(
        `/media/${mediaId}/`,
        null,
        authHeaderType,
        false
      );
  } else if (mediaId) {
    await apiExecutePut<any>(
      `/media/`,
      { id: mediaId, ...content },
      authHeaderType
    );
  } else {
    await apiExecutePost<any>(
      `/${EndpointType.IDEA}/${ideaId}/media/`,
      content,
      authHeaderType
    );
  }
  delete mediaDB[ideaId];
};

export const deleteIdeaImage = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<void> => {
  await saveIdeaMedia(id, 'image', null, authHeaderType);
};

export const postIdea = async (
  taskId: string,
  data: Partial<Idea>,
  authHeaderType = EndpointAuthorisationType.PARTICIPANT
): Promise<Idea> => {
  const image = data.image;
  const link = data.link;
  data = { ...data };
  delete data.image;
  delete data.link;
  const idea = await apiExecutePost<Idea>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.IDEA}`,
    data,
    authHeaderType
  );
  if (image) {
    idea.image = image;
    await putIdeaImage({ id: idea.id, image: image }, authHeaderType);
  }
  if (link) {
    idea.link = link;
    await saveIdeaMedia(idea.id, 'link', link, authHeaderType);
  }
  return idea;
};

export const putIdea = async (
  data: Partial<Idea>,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  effectImages = true
): Promise<Idea> => {
  const image = data.image;
  const link = data.link;
  data = { ...data };
  delete data.image;
  delete data.link;
  if (effectImages && data.id) {
    const dbItem = imageDB.find((db) => db.id === data.id);
    if ((dbItem && dbItem.image !== image) || (!dbItem && image)) {
      if (image)
        await putIdeaImage({ id: data.id, image: image }, authHeaderType);
      else await deleteIdeaImage(data.id, authHeaderType);
    }
    if (link !== undefined) {
      const cached = mediaDB[data.id];
      if (!cached || cached.link !== link)
        await saveIdeaMedia(data.id, 'link', link, authHeaderType);
    }
  }
  const idea = await apiExecutePut<Idea>(
    `/${EndpointType.IDEA}`,
    data,
    authHeaderType
  );
  if (image) idea.image = image;
  if (link !== undefined) idea.link = link;
  return idea;
};

export const putIdeaImage = async (
  data: Partial<IdeaImage>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<void> => {
  if (!data.id) return;
  await saveIdeaMedia(data.id, 'image', data.image ?? null, authHeaderType);
  if (data.image) addIdeaImage(data.id, data.image, null);
};

export const getIdeaImages = async (
  ideas: Idea[],
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Idea[]> => {
  return (await getItemImages(ideas, authHeaderType)) as Idea[];
};

/** add image and link (from media) to ideas */
export const getItemImages = async (
  ideas: Idea[] | Hierarchy[],
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Idea[] | Hierarchy[]> => {
  const calls: Promise<void>[] = [];
  for (const idea of ideas as any[]) {
    if (!idea || !idea.id) continue;
    if (idea.mediaCount > 0) {
      idea.imageTimestamp = idea.mediaTimestamp ?? null;
      calls.push(
        loadIdeaMedia(
          idea.id,
          idea.mediaTimestamp ?? null,
          authHeaderType
        ).then((media) => {
          idea.image = media.image;
          idea.link = media.link;
        })
      );
    } else if (idea.mediaCount === 0) {
      idea.image = null;
      idea.link = null;
    }
  }
  await Promise.all(calls);
  return ideas;
};

export const itemImageChanged = (id: string, image: string | null): boolean => {
  const dbItem = imageDB.find((db) => db.id === id);
  return !!((dbItem && dbItem.image !== image) || (!dbItem && image));
};

export const addIdeaImage = (
  id: string,
  image: string | null,
  imageTimestamp: string | null = null
): void => {
  const index = imageDB.findIndex((db) => db.id === id);
  if (index > -1) imageDB.splice(index, 1);
  imageDB.push({ id: id, image: image, imageTimestamp: imageTimestamp });
  fireEvent('imageLoaded', window, id, image);
};

export const getQueryParameter = (
  orderType: string | null = null,
  refId: string | null = null
): string => {
  let queryParameter = getIdeaListParameter(orderType, refId);
  if (queryParameter.length > 0) queryParameter = `?${queryParameter}`;
  return queryParameter;
};

export const getIdeaListParameter = (
  orderType: string | null = null,
  refId: string | null = null
): string => {
  let queryParameter = '';
  if (orderType) queryParameter = `order=${orderType}`;
  if (refId && orderType) queryParameter = `${queryParameter}&refId=${refId}`;
  return queryParameter;
};

export const registerGetIdea = (
  id: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Idea> => {
  return cashService.registerSimplifiedGet<Idea>(
    `/${EndpointType.IDEA}/${id}/`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (idea: Idea) => {
      return (await getIdeaImages([idea], authHeaderType))[0];
    }
  );
};

export const registerGetIdeasForTask = (
  taskId: string,
  orderType: string | null = null,
  refId: string | null = null,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Idea[]> => {
  const queryParameter = getQueryParameter(orderType, refId);
  return cashService.registerSimplifiedGet<Idea[]>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.IDEAS}/${queryParameter}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (ideas: Idea[]) => {
      return await getIdeaImages(ideas, authHeaderType);
    }
  );
};

export const deregisterGetIdeasForTask = (
  taskId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.IDEAS}/`,
    callback
  );
};

export const registerGetIdeasForTopic = (
  topicId: string,
  orderType: string | null = null,
  refId: string | null = null,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Idea[]> => {
  const queryParameter = getQueryParameter(orderType, refId);
  return cashService.registerSimplifiedGet<Idea[]>(
    `/${EndpointType.TOPIC}/${topicId}/${EndpointType.IDEAS}/${queryParameter}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (ideas: Idea[]) => {
      return await getIdeaImages(ideas, authHeaderType);
    }
  );
};

export const deregisterGetIdeasForTopic = (
  topicId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(
    `/${EndpointType.TOPIC}/${topicId}/${EndpointType.IDEAS}/`,
    callback
  );
};

export const getSortOrderOptions = (tasks: Task[]): SortOrderOption[] => {
  const ideaSortOrderOptions: SortOrderOption[] = Object.keys(
    IdeaSortOrder
  ).map((orderType) => {
    return { orderType: orderType.toLowerCase(), ref: null };
  });

  const categoryTasks = tasks.filter(
    (task) => task.taskType.toLowerCase() == TaskType.CATEGORISATION
  );
  if (categoryTasks) {
    categoryTasks.forEach((task) => {
      ideaSortOrderOptions.push({
        orderType: IdeaSortOrderHierarchy,
        ref: task,
      });
    });
  }
  const votingTasks = tasks.filter(
    (task) => task.taskType.toLowerCase() == TaskType.VOTING
  );
  if (votingTasks) {
    votingTasks.forEach((task) => {
      ideaSortOrderOptions.push({ orderType: IdeaSortOrderView, ref: task });
    });
  }
  return ideaSortOrderOptions;
};

export const convertToOrderGroups = (
  ideas: Idea[],
  actualOrderGroupList: OrderGroupList = {},
  filter: (idea) => boolean = () => {
    return true;
  },
  useOrderGroup = true
): OrderGroupList => {
  const orderGroupList = {};
  ideas
    .filter((idea) => filter(idea))
    .forEach((ideaItem) => {
      const orderKeyText = useOrderGroup
        ? ideaItem.orderGroup
        : ideaItem.orderText;
      if (orderKeyText) {
        const groupKey = !/^-?\d+$/.test(orderKeyText) //isNaN(parseInt(orderKeyText))
          ? orderKeyText
          : `${orderKeyText} `;
        const orderGroup = orderGroupList[groupKey];
        if (!orderGroup) {
          let displayCount = DefaultDisplayCount;
          if (groupKey in actualOrderGroupList)
            displayCount = actualOrderGroupList[groupKey].displayCount;
          let color: string | null = null;
          if (ideaItem.category)
            color = getCategoryColor(ideaItem.category) ?? null;
          orderGroupList[groupKey] = new OrderGroup(
            [ideaItem],
            ideaItem.avatar,
            color,
            displayCount
          );
        } else {
          orderGroup.ideas.push(ideaItem);
        }
      }
    });
  return orderGroupList;
};

export const getOrderGroups = (
  ideas: Idea[],
  orderAsc = true,
  actualOrderGroupList: OrderGroupList = {},
  filter: (idea) => boolean = () => {
    return true;
  },
  useOrderGroup = true
): { ideas: Idea[]; oderGroups: OrderGroupList } => {
  const ideaList: Idea[] = orderAsc ? ideas : ideas.reverse();
  const orderGroupList = convertToOrderGroups(
    ideas,
    actualOrderGroupList,
    filter,
    useOrderGroup
  );
  return { ideas: ideaList, oderGroups: orderGroupList };
};

export const filterIdeas = (
  ideaList: Idea[],
  stateFilter: string[],
  textFilter: string
): Idea[] => {
  if (textFilter && textFilter.length > 0) {
    ideaList = ideaList.filter(
      (item) =>
        item.keywords.toLowerCase().includes(textFilter.toLowerCase()) ||
        (item.description &&
          item.description.toLowerCase().includes(textFilter.toLowerCase()))
    );
  }
  if (stateFilter && stateFilter.length > 0) {
    ideaList = ideaList.filter((item) => stateFilter.includes(item.state));
  }
  return ideaList;
};

export const clone = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Idea> => {
  return apiExecutePostHandled<Idea>(
    `/${EndpointType.IDEA}/${id}/clone`,
    null,
    null,
    authHeaderType
  );
};
