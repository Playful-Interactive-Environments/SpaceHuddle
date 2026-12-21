import {
  apiExecuteDelete,
  apiExecutePost,
  apiExecutePut,
} from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { Category } from '@/types/api/Category';
import * as cashService from '@/services/cash-service';

/* eslint-disable @typescript-eslint/no-explicit-any*/

export const registerGetCategoryById = (
  id: string,
  callback: (result: Category) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Category> => {
  return cashService.registerSimplifiedGet<Category>(
    `/${EndpointType.CATEGORY}/${id}/`,
    callback,
    {},
    authHeaderType,
    maxDelaySeconds
  );
};

export const deleteCategory = async (id: string): Promise<boolean> => {
  return await apiExecuteDelete<any>(`/${EndpointType.CATEGORY}/${id}/`);
};

export const postCategory = async (
  taskId: string,
  data: Partial<Category>
): Promise<Category> => {
  return await apiExecutePost<Category>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.CATEGORY}`,
    data,
    EndpointAuthorisationType.MODERATOR
  );
};

export const putCategory = async (
  data: Partial<Category>
): Promise<Category> => {
  return await apiExecutePut<Category>(
    `/${EndpointType.CATEGORY}`,
    data,
    EndpointAuthorisationType.MODERATOR
  );
};

export const registerGetCategoriesForTask = (
  taskId: string,
  callback: (result: Category[]) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Category[]> => {
  return cashService.registerSimplifiedGet<Category[]>(
    `/${EndpointType.TASK}/${taskId}/${EndpointType.CATEGORIES}`,
    callback,
    [],
    authHeaderType,
    maxDelaySeconds
  );
};

export const addIdeasToCategory = async (
  categoryId: string,
  data: Partial<string[]>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<void> => {
  await apiExecutePost<any>(
    `/${EndpointType.CATEGORY}/${categoryId}/${EndpointType.IDEAS}`,
    data,
    authHeaderType
  );
};

export const removeIdeasFromCategory = async (
  categoryId: string,
  data: Partial<string[]>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<boolean> => {
  return await apiExecuteDelete<any>(
    `/${EndpointType.CATEGORY}/${categoryId}/${EndpointType.IDEAS}`,
    data,
    authHeaderType,
    false
  );
};
