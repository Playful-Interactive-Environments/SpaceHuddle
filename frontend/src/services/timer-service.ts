import { apiExecutePut } from '@/services/api';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { TimerEntity } from '@/types/enum/TimerEntity';
import { convertToSaveVersion } from '@/types/api/Task';
import * as cashService from '@/services/cash-service';

/* eslint-disable @typescript-eslint/no-explicit-any*/
export const update = async (
  entity: string,

  data: any,
  updateOnlyState = false
): Promise<any> => {
  if (Object.values(TimerEntity).find((item) => item == entity)) {
    if (entity == TimerEntity.TASK) {
      data = convertToSaveVersion(data);
      if (updateOnlyState) {
        data = {
          id: data.id,
          isActive: data.isActive,
          remainingTime: data.remainingTime,
        };
      }
      // a task that is switched off has no timer
      if (data.isActive === false) data.remainingTime = null;
    }
    const result = await apiExecutePut<any>(
      `/${entity}`,
      data,
      EndpointAuthorisationType.MODERATOR
    );
    return result;
  }
  return null;
};

export const registerGet = (
  entity: string,
  id: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<any> => {
  return cashService.registerSimplifiedGet<any>(
    `/${entity}/${id}/`,
    callback,
    {},
    authHeaderType,
    maxDelaySeconds
  );
};

/** Is the entity switched on? Does not consider the timer (see isActive). */
export const isSwitchedOn = (data: any): boolean => !!data?.isActive;

export const setSwitchedOn = (data: any, value: boolean): any => {
  if (data) data.isActive = value;
  return data;
};

export const getRemainingTime = (data: any): number | null => {
  const parameter = 'parameter' in data ? data.parameter : {};
  if ('remainingTime' in data) return data.remainingTime;
  else if ('remainingTime' in parameter) return parameter.remainingTime;
  return null;
};

export const setRemainingTime = (data: any, value: number | null): any => {
  if ('remainingTime' in data) data.remainingTime = value;
  else if ('parameter' in data) data.parameter.remainingTime = value;
  return data;
};

export const getTotalTime = (data: any): number | null => {
  const parameter = 'parameter' in data ? data.parameter : {};
  if ('totalTime' in parameter) return parameter.totalTime;
  return null;
};

export const setTotalTime = (data: any, value: number | null): any => {
  const parameter = 'parameter' in data ? data.parameter : {};
  if ('totalTime' in parameter) parameter.totalTime = value;
  return data;
};

/** Is the entity switched on and its timer (if any) not expired? */
export const isActive = (data: any): boolean => {
  if (!isSwitchedOn(data)) return false;
  const remainingTime = getRemainingTime(data);
  return remainingTime === null || remainingTime > 0;
};

export const getDate = (seconds: number): Date => {
  const date = new Date(seconds * 1000);
  date.setHours(date.getHours() + date.getTimezoneOffset() / 60);
  return date;
};

export const getSeconds = (date: Date | null): number | null => {
  if (!date) return null;
  return date.getHours() * 3600 + date.getMinutes() * 60 + date.getSeconds();
};
