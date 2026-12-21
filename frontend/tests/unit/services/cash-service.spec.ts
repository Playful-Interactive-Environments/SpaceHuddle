import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';

/* eslint-disable @typescript-eslint/no-explicit-any*/

// --- mocks: no network, controllable change feed -------------------------------------------
const mocks = vi.hoisted(() => ({
  get: vi.fn(),
  listeners: [] as ((changes: any, auth: any) => void)[],
  feedActive: true,
}));

vi.mock('@/services/api', () => ({
  apiExecuteGetHandled: mocks.get,
}));

vi.mock('@/services/sync-service', () => ({
  useFeed: vi.fn(),
  isFeedActive: () => mocks.feedActive,
  // revisions of the tests are client times (ms)
  changeTime: (revision: number) => revision,
  onChanges: (listener: any) => mocks.listeners.push(listener),
}));

import * as cashService from '@/services/cash-service';
import * as taskService from '@/services/task-service';

const MODERATOR = EndpointAuthorisationType.MODERATOR;
const TASK_A = 'aaaaaaaa-0000-4000-8000-000000000001';
const TASK_B = 'bbbbbbbb-0000-4000-8000-000000000002';
const TOPIC = 'cccccccc-0000-4000-8000-000000000003';

/** server data by URL (without query); every GET is counted in mocks.get */
let server: { [url: string]: any } = {};

// getData() waits for running requests with until(), which checks every 400 ms
const flush = async (ms = 500): Promise<void> => {
  await new Promise((resolve) => setTimeout(resolve, ms));
};

/** simulate a change reported by the feed */
const reportChange = (scope: string, time = Date.now()): void => {
  for (const listener of mocks.listeners)
    listener({ [scope]: time }, MODERATOR);
};

const requestsTo = (url: string): number =>
  mocks.get.mock.calls.filter((call) => call[0].split('?')[0] === url).length;

beforeEach(() => {
  cashService.resetCash();
  mocks.get.mockReset();
  mocks.feedActive = true;
  server = {};
  mocks.get.mockImplementation(async (url: string, empty: any) => {
    const key = url.split('?')[0];
    const data = key in server ? server[key] : empty;
    return structuredClone(data);
  });
});

afterEach(() => {
  cashService.resetCash();
});

describe('registerGet', () => {
  it('loads the data once and passes it to the callback', async () => {
    server[`/task/${TASK_A}/`] = { id: TASK_A, name: 'A' };
    const callback = vi.fn();
    cashService.registerGet(`/task/${TASK_A}/`, callback, {}, MODERATOR);
    await flush();
    expect(callback).toHaveBeenCalledWith({ id: TASK_A, name: 'A' });
    expect(requestsTo(`/task/${TASK_A}/`)).toBe(1);
  });

  it('shares one request between components using the same URL', async () => {
    server[`/task/${TASK_A}/`] = { id: TASK_A, name: 'A' };
    const first = vi.fn();
    const second = vi.fn();
    cashService.registerGet(`/task/${TASK_A}/`, first);
    // without trailing slash: same cache entry
    cashService.registerGet(`/task/${TASK_A}`, second);
    await flush();
    expect(first).toHaveBeenCalledTimes(1);
    expect(second).toHaveBeenCalledTimes(1);
    expect(requestsTo(`/task/${TASK_A}/`)).toBe(1);
  });

  it('applies the data preparation', async () => {
    server[`/topic/${TOPIC}/tasks/`] = [{ id: TASK_A }, { id: TASK_B }];
    const callback = vi.fn();
    cashService.registerGet(
      `/topic/${TOPIC}/tasks/`,
      callback,
      [],
      MODERATOR,
      60,
      async (list: any[]) => list.map((item) => item.id)
    );
    await flush();
    expect(callback).toHaveBeenCalledWith([TASK_A, TASK_B]);
  });
});

describe('change feed', () => {
  it('reloads an entry when its scope changed after the request', async () => {
    server[`/task/${TASK_A}/`] = { id: TASK_A, name: 'old' };
    const callback = vi.fn();
    cashService.registerGet(`/task/${TASK_A}/`, callback);
    await flush();

    server[`/task/${TASK_A}/`] = { id: TASK_A, name: 'new' };
    reportChange(`task:${TASK_A}`);
    await flush(300);

    expect(requestsTo(`/task/${TASK_A}/`)).toBe(2);
    expect(callback).toHaveBeenLastCalledWith({ id: TASK_A, name: 'new' });
  });

  it('ignores changes that are older than the loaded data', async () => {
    server[`/task/${TASK_A}/`] = { id: TASK_A };
    cashService.registerGet(`/task/${TASK_A}/`, vi.fn());
    await flush();
    reportChange(`task:${TASK_A}`, Date.now() - 60_000);
    await flush(300);
    expect(requestsTo(`/task/${TASK_A}/`)).toBe(1);
  });

  it('does not inform the callbacks if the reloaded data is unchanged', async () => {
    server[`/task/${TASK_A}/`] = { id: TASK_A, name: 'same' };
    const callback = vi.fn();
    cashService.registerGet(`/task/${TASK_A}/`, callback);
    await flush();
    reportChange(`task:${TASK_A}`);
    await flush(300);
    expect(requestsTo(`/task/${TASK_A}/`)).toBe(2);
    expect(callback).toHaveBeenCalledTimes(1);
  });

  it('reacts only to the data group of a task sub resource', async () => {
    server[`/task/${TASK_A}/ideas/`] = [];
    cashService.registerGet(`/task/${TASK_A}/ideas/`, vi.fn(), []);
    await flush();

    reportChange(`task:${TASK_A}:vote`);
    await flush(300);
    expect(requestsTo(`/task/${TASK_A}/ideas/`)).toBe(1);

    reportChange(`task:${TASK_A}:idea`);
    await flush(300);
    expect(requestsTo(`/task/${TASK_A}/ideas/`)).toBe(2);
  });

  it('derives the scope from the data if the URL has none', async () => {
    const IDEA = 'dddddddd-0000-4000-8000-000000000004';
    server[`/idea/${IDEA}/`] = { id: IDEA, taskId: TASK_A };
    cashService.registerGet(`/idea/${IDEA}/`, vi.fn());
    await flush();

    reportChange(`task:${TASK_A}:idea`);
    await flush(300);
    expect(requestsTo(`/idea/${IDEA}/`)).toBe(2);
  });

  it('stops informing removed callbacks', async () => {
    server[`/task/${TASK_A}/`] = { id: TASK_A, name: 'old' };
    const callback = vi.fn();
    cashService.registerGet(`/task/${TASK_A}/`, callback);
    await flush();
    cashService.deregisterGet(`/task/${TASK_A}/`, callback);

    server[`/task/${TASK_A}/`] = { id: TASK_A, name: 'new' };
    reportChange(`task:${TASK_A}`);
    await flush(300);
    expect(callback).toHaveBeenCalledTimes(1);
  });
});

describe('prefetchGet', () => {
  it('lets a later registerGet use the prefetched data', async () => {
    server[`/task/${TASK_A}/`] = { id: TASK_A };
    cashService.prefetchGet(`/task/${TASK_A}/`);
    await flush();
    const callback = vi.fn();
    cashService.registerGet(`/task/${TASK_A}/`, callback);
    await flush();
    expect(callback).toHaveBeenCalledWith({ id: TASK_A });
    expect(requestsTo(`/task/${TASK_A}/`)).toBe(1);
  });
});

describe('task list seeds the single tasks', () => {
  beforeEach(() => {
    server[`/topic/${TOPIC}/tasks/`] = [
      { id: TASK_A, name: 'A', isActive: true, participantCount: 5 },
      { id: TASK_B, name: 'B', isActive: false, participantCount: 2 },
    ];
    server[`/task/${TASK_A}/`] = { id: TASK_A, name: 'A', isActive: true };
    server[`/task/${TASK_B}/`] = { id: TASK_B, name: 'B', isActive: false };
  });

  it('needs no request per task after the list was loaded', async () => {
    taskService.registerGetTaskList(TOPIC, vi.fn());
    await flush();

    const callback = vi.fn();
    taskService.registerGetTaskById(TASK_A, callback);
    taskService.registerGetTaskById(TASK_B, callback);
    await flush();

    expect(requestsTo(`/task/${TASK_A}/`)).toBe(0);
    expect(requestsTo(`/task/${TASK_B}/`)).toBe(0);
    expect(callback).toHaveBeenCalledTimes(2);
  });

  it('gives the single task the same content as its own request', async () => {
    taskService.registerGetTaskList(TOPIC, vi.fn());
    await flush();
    const callback = vi.fn();
    taskService.registerGetTaskById(TASK_A, callback);
    await flush();

    const seeded = callback.mock.calls[0][0];
    expect(seeded).toMatchObject({ id: TASK_A, name: 'A', state: 'ACTIVE' });
    // only the list contains the participant count
    expect(seeded.participantCount).toBeNull();
  });

  it('keeps list and single task independent copies', async () => {
    const listCallback = vi.fn();
    taskService.registerGetTaskList(TOPIC, listCallback);
    await flush();
    const callback = vi.fn();
    taskService.registerGetTaskById(TASK_A, callback);
    await flush();

    callback.mock.calls[0][0].name = 'changed in a component';
    expect(listCallback.mock.calls[0][0][0].name).toBe('A');
  });

  it('reloads a seeded task when the task changes', async () => {
    taskService.registerGetTaskList(TOPIC, vi.fn());
    await flush();
    const callback = vi.fn();
    taskService.registerGetTaskById(TASK_A, callback);
    await flush();

    server[`/task/${TASK_A}/`] = {
      id: TASK_A,
      name: 'renamed',
      isActive: true,
    };
    reportChange(`task:${TASK_A}`);
    await flush(300);

    expect(requestsTo(`/task/${TASK_A}/`)).toBe(1);
    expect(callback).toHaveBeenLastCalledWith(
      expect.objectContaining({ name: 'renamed' })
    );
  });

  it('does not overwrite a task that is already loaded', async () => {
    server[`/task/${TASK_A}/`] = { id: TASK_A, name: 'single', isActive: true };
    const callback = vi.fn();
    taskService.registerGetTaskById(TASK_A, callback);
    await flush();

    taskService.registerGetTaskList(TOPIC, vi.fn());
    await flush();

    expect(cashService.getCash(`/task/${TASK_A}/`).name).toBe('single');
    expect(callback).toHaveBeenCalledTimes(1);
  });
});
