import {
  apiExecuteDelete,
  apiExecutePost,
  apiExecutePostHandled,
  apiExecutePut,
} from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { Hierarchy } from '@/types/api/Hierarchy';
import * as ideaService from '@/services/idea-service';
import * as cashService from '@/services/cash-service';
import { deleteIdeaImage, itemImageChanged } from '@/services/idea-service';

/* eslint-disable @typescript-eslint/no-explicit-any*/

export const registerGetById = (
  id: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Hierarchy> => {
  return cashService.registerSimplifiedGet<Hierarchy>(
    `/${EndpointType.HIERARCHY}/${id}/`,
    callback,
    {},
    authHeaderType,
    maxDelaySeconds
  );
};

export const deregisterGetById = (
  id: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(`/${EndpointType.HIERARCHY}/${id}/`, callback);
};

export const deleteHierarchy = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  confirmCheck = true
): Promise<boolean> => {
  return await apiExecuteDelete<any>(
    `/${EndpointType.HIERARCHY}/${id}/`,
    null,
    authHeaderType,
    confirmCheck
  );
};

export const postHierarchy = async (
  taskId: string,
  data: Partial<Hierarchy>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Hierarchy> => {
  const image = data.image;
  data = { ...data };
  delete data.image;
  const hierarchy = await apiExecutePost<Hierarchy>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.HIERARCHY}`,
    data,
    authHeaderType
  );
  if (image && hierarchy.id) {
    hierarchy.image = image;
    await ideaService.putIdeaImage(
      { id: hierarchy.id, image: image },
      authHeaderType
    );
    ideaService.addIdeaImage(hierarchy.id, image, hierarchy.imageTimestamp);
  }
  return hierarchy;
};

export const putHierarchy = async (
  data: Partial<Hierarchy>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Hierarchy> => {
  const image = data.image !== undefined ? data.image : null;
  data = { ...data };
  delete data.image;
  const imageChanged = data.id ? itemImageChanged(data.id, image) : false;
  const hierarchy = await apiExecutePut<Hierarchy>(
    `/${EndpointType.HIERARCHY}`,
    data,
    authHeaderType
  );
  if (imageChanged && hierarchy.id) {
    if (image) {
      hierarchy.image = image;
      await ideaService.putIdeaImage(
        { id: hierarchy.id, image: image },
        authHeaderType
      );
      ideaService.addIdeaImage(hierarchy.id, image, hierarchy.imageTimestamp);
    } else {
      await deleteIdeaImage(hierarchy.id, authHeaderType);
    }
  } else if (image) {
    hierarchy.image = image;
  }
  return hierarchy;
};

export const registerGetList = (
  taskId: string,
  parentHierarchyId: string | null,
  callback: (result: any, parentID: string | null) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Hierarchy[]> => {
  return cashService.registerSimplifiedGet<Hierarchy[]>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.HIERARCHIES}/${parentHierarchyId}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (items: Hierarchy[]) => {
      return await getHierarchyImages(items, authHeaderType);
    },
    [parentHierarchyId]
  );
};

export const refreshCash = (
  taskId: string,
  parentHierarchyId: string | null
): void => {
  cashService.refreshCash(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.HIERARCHIES}/${parentHierarchyId}`
  );
};

export const deregisterGetList = (
  taskId: string,
  parentHierarchyId: string | null,
  callback: (result: any, parentID: string | null) => void
): void => {
  return cashService.deregisterGet(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.HIERARCHIES}/${parentHierarchyId}`,
    callback
  );
};

export const getHierarchyImages = async (
  items: Hierarchy[],
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Hierarchy[]> => {
  return (await ideaService.getItemImages(
    items,
    authHeaderType
  )) as Hierarchy[];
};

export const clone = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Hierarchy> => {
  return apiExecutePostHandled<Hierarchy>(
    `/${EndpointType.HIERARCHY}/${id}/clone`,
    null,
    null,
    authHeaderType
  );
};
