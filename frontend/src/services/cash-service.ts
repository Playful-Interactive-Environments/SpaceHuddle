/* eslint-disable @typescript-eslint/no-explicit-any*/

import { apiExecuteGetHandled } from '@/services/api';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { delay, until } from '@/utils/wait';
import * as syncService from '@/services/sync-service';

/**
 * Data of scoped entries (see getScopesFromUrl) is reloaded when the change feed reports a change
 * of the scope. While the feed is active, these entries only poll as a safety net in this interval.
 */
const SCOPED_SAFETY_SECONDS = 5 * 60;
/** Prefetched data is used without a new request within this time. */
const PREFETCH_VALID_SECONDS = 2 * 60;
/** Bursts of refresh requests for the same entry are combined within this time. */
const REFRESH_DEBOUNCE_MILLISECONDS = 100;

const SCOPE_URL_PATTERN =
  /\/(session|topic|task)\/([0-9a-fA-F-]{36})(?:\/([a-z_]+))?(\/|$)/;

/**
 * Data groups of the change feed for the sub resources of a task (task:{id}:{group}),
 * see migration Version20261204000200_SyncState. Unknown sub resources use the whole task scope.
 */
const TASK_GROUPS: { [segment: string]: string[] } = {
  questions: ['config'],
  question: ['config'],
  modules: ['config'],
  module: ['config'],
  levels: ['config'],
  level: ['config'],
  dependent: ['config'],
  ideas: ['idea'],
  idea: ['idea'],
  categories: ['idea'],
  category: ['idea'],
  hierarchies: ['idea'],
  hierarchy: ['idea'],
  selection: ['idea'],
  selections: ['idea'],
  votes: ['vote'],
  vote: ['vote'],
  vote_result: ['vote', 'idea'],
  vote_result_parent: ['vote', 'idea'],
  vote_result_parameter: ['vote', 'idea'],
  choices: ['choice'],
  trace: ['trace'],
  level_results: ['trace'],
  state: ['state'],
  winners: ['state'],
  winner: ['state'],
};

/**
 * Scope of the change feed (session:{id}, topic:{id}, task:{id}[:{group}]) derived from the URL.
 */
function getScopesFromUrl(url: string): string[] {
  const match = url.match(SCOPE_URL_PATTERN);
  if (!match) return [];
  const [, type, id, segment] = match;
  const groups = type === 'task' && segment ? TASK_GROUPS[segment] : null;
  if (groups) return groups.map((group) => `task:${id}:${group}`);
  return [`${type}:${id}`];
}

/** Data group of single entities (e.g. /module/{id}/) of a task. */
const ENTITY_GROUPS: { [entity: string]: string } = {
  module: 'config',
  question: 'config',
  answer: 'config',
  level: 'config',
  idea: 'idea',
  category: 'idea',
  hierarchy: 'idea',
  vote: 'vote',
  choice: 'choice',
};

/**
 * Key of the cash: URL without query and with trailing slash.
 */
function cashKey(url: string, customKeyPrefix = ''): string {
  let key = url.split('?')[0];
  if (!key.endsWith('/')) key = `${key}/`;
  return `${customKeyPrefix}${key}`;
}

/**
 * Scopes derived from the loaded data if the URL does not contain a scope
 * (e.g. /idea/{id}/ -> task of the idea, /participant/topics/ -> session).
 */
function getScopesFromData(url: string, data: any): string[] {
  const items: any[] = Array.isArray(data) ? data : data ? [data] : [];
  const objects = items.filter((item) => item && typeof item === 'object');
  if (objects.length === 0) return [];
  const collect = (key: string, prefix: string): string[] => {
    const ids = new Set<string>();
    for (const item of objects) if (item[key]) ids.add(item[key]);
    return [...ids].map((id) => `${prefix}:${id}`);
  };
  if (/^\/sessions\/?$/.test(url)) return collect('id', 'session');
  // lists of tasks belong to the task list of the topic, other data to its task
  if (Array.isArray(data)) {
    const topics = collect('topicId', 'topic');
    if (topics.length > 0) return topics;
  }
  const tasks = collect('taskId', 'task');
  const entity = url.match(/^\/([a-z_]+)\/[0-9a-fA-F-]{36}\/?$/)?.[1];
  if (tasks.length > 0 && entity && ENTITY_GROUPS[entity])
    return tasks.map((task) => `${task}:${ENTITY_GROUPS[entity]}`);
  if (tasks.length > 0) return tasks;
  if (!Array.isArray(data)) {
    const topics = collect('topicId', 'topic');
    if (topics.length > 0) return topics;
  }
  return collect('sessionId', 'session');
}

//eslint-disable-next-line @typescript-eslint/no-unused-vars
interface ModificationData {
  lastModification: number;
  callTimestamp: number;
  rowCount: number;
}

interface DataQuery<TOut> {
  executeCall(): Promise<TOut>;
}

class GetCall<TIn = any, TOut = any> implements DataQuery<TOut> {
  url: string;
  urlParameter: string;
  empty: TIn | any;
  authHeaderType: EndpointAuthorisationType;
  dataPreparation: ((data: TIn) => Promise<TOut>) | null;
  callCount = 0;

  constructor(
    url: string,
    empty: TIn | any = {},
    authHeaderType = EndpointAuthorisationType.MODERATOR,
    dataPreparation: ((data: TIn) => Promise<TOut>) | null
  ) {
    const urlParts = url.split('?');
    this.url = urlParts[0];
    if (!this.url.endsWith('/')) this.url = `${this.url}/`;
    this.urlParameter = urlParts.length > 1 ? urlParts[1] : '';
    this.empty = empty;
    this.authHeaderType = authHeaderType;
    this.dataPreparation = dataPreparation;
  }

  async executeCall(): Promise<TOut> {
    const url =
      this.urlParameter.length === 0
        ? this.url
        : `${this.url}?${this.urlParameter}`;
    const result = await apiExecuteGetHandled<TIn>(
      url,
      this.empty,
      this.authHeaderType
    );
    this.callCount++;
    if (this.dataPreparation) return await this.dataPreparation(result);
    return result as TOut;
  }

  /*async requestModificationTimestamp(): Promise<ModificationData> {
    const { data: result } = await getApiEndpoint(
      this.authHeaderType
    ).get<ModificationData>(
      this.urlParameter.length === 0
        ? `${this.url}lastModification/`
        : `${this.url}lastModification/?${this.urlParameter}`
    );
    return result;
  }*/
}

//eslint-disable-next-line @typescript-eslint/no-unused-vars
class UnionCall<TIn = any, TOut = any> implements DataQuery<TOut[]> {
  dbCallList: GetCall<TIn, TOut[]>[];

  constructor(callList: GetCall<TIn, TOut[]>[]) {
    this.dbCallList = callList;
  }

  async executeCall(): Promise<TOut[]> {
    const result: TOut[] = [];
    const callList: Promise<TOut | any>[] = [];
    for (const dbCall of this.dbCallList) {
      callList.push(
        dbCall.executeCall().then((data) => {
          result.push(...data);
        })
      );
    }
    await Promise.all(callList);
    return result;
  }
}

class Callback<T = any> {
  callback: (result: T, ...args) => void;
  args: any[] | null = null;
  maxDelaySeconds: number;
  initRecallDone = false;

  constructor(
    callback: (result: T, ...args) => void,
    maxDelaySeconds: number,
    args: any[] | null = null
  ) {
    this.callback = callback;
    this.args = args;
    this.maxDelaySeconds = maxDelaySeconds;
  }

  execute(newData: T, initRecall = false): void {
    if (this.initRecallDone || initRecall) {
      this.initRecallDone = true;
      if (this.args) {
        this.callback(newData, ...this.args);
      } else {
        this.callback(newData);
      }
    }
  }
}

export class CashEntry<TIn = any, TOut = any> {
  lastModification: number;
  callTimestamp: number;
  rowCount: number;
  data: TOut | any | null;
  isRefreshing: boolean;
  valid: boolean;
  parameter: GetCall<TIn, TOut>;
  callbackList: Callback[];
  inactive = true;
  refreshCount = 0;
  // scopes of the change feed; empty = the entry polls in its own interval
  scopes: string[] = [];
  scopesFromData = false;
  // client time of the start of the last request
  fetchStartedAt = 0;
  // a refresh was skipped while the browser tab was hidden
  missedWhileHidden = false;
  // loaded in advance (see prefetchGet): valid for PREFETCH_VALID_SECONDS
  prefetched = false;

  get maxDelaySeconds(): number {
    if (this.callbackList.length > 0) {
      let seconds = this.callbackList[0].maxDelaySeconds;
      for (const callback of this.callbackList) {
        if (callback.maxDelaySeconds < seconds)
          seconds = callback.maxDelaySeconds;
      }
      return seconds;
    }
    return 1;
  }

  constructor(
    url: string,
    empty: TIn | any = {},
    authHeaderType = EndpointAuthorisationType.MODERATOR,
    dataPreparation: ((data: TIn) => Promise<TOut>) | null = null
  ) {
    this.callbackList = [];
    this.lastModification = -2;
    this.callTimestamp = -1;
    this.rowCount = 0;
    this.data = null;
    this.isRefreshing = true;
    this.valid = false;
    this.parameter = new GetCall<TIn, TOut>(
      url,
      empty,
      authHeaderType,
      dataPreparation
    );
    this.scopes = getScopesFromUrl(this.parameter.url);
    this.scopesFromData = this.scopes.length === 0;
    this.executeCall(false);
  }

  get authHeaderType(): EndpointAuthorisationType {
    return this.parameter.authHeaderType;
  }

  /**
   * Is the data kept up to date by the change feed?
   */
  get isSynchronised(): boolean {
    return (
      this.scopes.length > 0 && syncService.isFeedActive(this.authHeaderType)
    );
  }

  addCallback(
    callback: (result: TOut, ...args) => void,
    maxDelaySeconds = 5 * 60,
    args: any[] | null = null
  ): Callback<TOut> {
    const index = this.callbackList.findIndex(
      (call) => call.callback === callback
    );
    if (index === -1) {
      const callClass = new Callback(callback, maxDelaySeconds, args);
      this.callbackList.push(callClass);
      this.changeLoop();
      return callClass;
    }
    return this.callbackList[index];
  }

  removeCallback(callback: (result: TOut, ...args) => void): boolean {
    const index = this.callbackList.findIndex(
      (call) => call.callback === callback
    );
    if (index !== -1) {
      this.callbackList.splice(index, 1);
      return true;
    }
    return false;
  }

  updateCallback(
    callback: (result: TOut, ...args) => void,
    maxDelaySeconds = 5 * 60
  ): void {
    const index = this.callbackList.findIndex(
      (call) => call.callback === callback
    );
    if (index !== -1) {
      this.callbackList[index].maxDelaySeconds = maxDelaySeconds;
    }
    this.changeLoop();
  }

  /*async isCashValid(): Promise<boolean> {
    //await until(() => !this.isRefreshing);
    if (!this.valid) return false;
    const timestamp = Date.now();
    if (this.callTimestamp >= timestamp - this.maxDelaySeconds) {
      return true;
    }
    const modificationData: ModificationData =
      await this.parameter.requestModificationTimestamp();
    return (
      this.lastModification === modificationData.lastModification &&
      this.rowCount === modificationData.rowCount
    );
  }*/

  async getData(): Promise<TOut> {
    const timestamp = Date.now();
    await until(() => !this.isRefreshing);
    if (this.data !== undefined) {
      const delta =
        this.callTimestamp > -1
          ? (timestamp - this.callTimestamp) / 1000
          : this.maxDelaySeconds * 10;
      const maxDelay = this.prefetched
        ? Math.max(this.maxDelaySeconds, PREFETCH_VALID_SECONDS)
        : this.maxDelaySeconds;
      if (delta < maxDelay && this.valid) {
        return this.data;
      }
      /*this.isRefreshing = true;
      if (await this.isCashValid()) {
        return this.data;
      }*/
    }
    const valid = await this.executeCall();
    if (!valid) {
      await until(() => !this.isRefreshing);
    }
    return this.data;
  }

  private async executeCall(debounce = true): Promise<boolean> {
    this.isRefreshing = true;
    const refreshCount = this.refreshCount + 1;
    this.refreshCount = refreshCount;
    // the first request is executed immediately, refresh bursts are combined
    if (debounce) await delay(REFRESH_DEBOUNCE_MILLISECONDS);
    if (this.refreshCount !== refreshCount) {
      return false;
    }
    this.callTimestamp = Date.now();
    this.fetchStartedAt = this.callTimestamp;
    const data = await this.parameter.executeCall();
    if (this.refreshCount !== refreshCount) {
      // a newer request was started in the meantime
      return false;
    }
    this.data = data;
    if (Array.isArray(this.data)) this.rowCount = this.data.length;
    else this.rowCount = 1;
    if (this.scopesFromData) {
      this.scopes = getScopesFromData(this.parameter.url, this.data);
    }
    if (this.scopes.length > 0) syncService.useFeed(this.authHeaderType);
    this.isRefreshing = false;
    this.valid = true;
    return true;
  }

  /**
   * Called by the change feed: reload the data if one of the scopes changed after the last request.
   */
  onScopeChanges(
    changes: syncService.ScopeChanges,
    authHeaderType: EndpointAuthorisationType
  ): void {
    if (this.callbackList.length === 0 || this.scopes.length === 0) return;
    let changed = false;
    for (const scope of this.scopes) {
      const revision = changes[scope];
      // data loaded after the change already contains it (300 ms tolerance for latency)
      if (
        revision &&
        syncService.changeTime(revision, authHeaderType) >
          this.fetchStartedAt - 300
      ) {
        changed = true;
        break;
      }
    }
    if (!changed) return;
    if (document.hidden) {
      this.missedWhileHidden = true;
      return;
    }
    this.refreshData();
  }

  /**
   * Called when the browser tab becomes visible again.
   */
  onVisible(): void {
    if (this.missedWhileHidden && this.callbackList.length > 0) {
      this.missedWhileHidden = false;
      this.refreshData();
    }
  }

  async refreshData(informOnlyAboutChanges = true): Promise<TOut> {
    const oldData = JSON.stringify(this.data);
    const executed = await this.executeCall();
    if (
      !informOnlyAboutChanges ||
      (executed && JSON.stringify(this.data) != oldData)
    ) {
      for (const callback of this.callbackList) {
        callback.execute(this.data);
      }
    }
    return this.data;
  }

  async refreshCallback(): Promise<TOut> {
    for (const callback of this.callbackList) {
      callback.execute(this.data);
    }
    return this.data;
  }

  update(): void {
    if (this.callbackList.length > 0) {
      // no requests while the browser tab is hidden
      if (document.hidden) {
        this.missedWhileHidden = true;
        this.loop();
        return;
      }
      // the change feed keeps the data up to date, polling only as a safety net
      if (
        this.isSynchronised &&
        Date.now() - this.callTimestamp < SCOPED_SAFETY_SECONDS * 1000
      ) {
        this.loop();
        return;
      }
      const oldData = JSON.stringify(this.data);
      this.getData().then((newData) => {
        if (JSON.stringify(newData) !== oldData) {
          for (const callback of this.callbackList) {
            callback.execute(newData);
          }
        }
        this.loop();
      });
    } else {
      this.inactive = true;
    }
  }

  private activeLoop: number | null = null;
  private activeLoopStart = 0;
  private activeLoopDelay = 0;
  private loop(): void {
    this.breakLoop();
    this.inactive = false;
    this.activeLoopStart = Date.now();
    this.activeLoopDelay = this.maxDelaySeconds * 1000;
    this.activeLoop = setTimeout(() => {
      this.activeLoop = null;
      this.update();
    }, this.activeLoopDelay);
  }

  private breakLoop(): void {
    if (this.activeLoop !== null) {
      clearTimeout(this.activeLoop);
      this.activeLoop = null;
    }
  }

  private changeLoop(): void {
    const remindingTime = Math.ceil(
      (this.activeLoopStart + this.activeLoopDelay - Date.now()) / 1000
    );
    if (
      (this.activeLoop !== null && remindingTime > this.maxDelaySeconds) ||
      (this.activeLoop === null && this.inactive)
    ) {
      this.loop();
    }
  }
}

export class SimplifiedCashEntry<T = any> extends CashEntry<T, T> {}

let dataCash: { [key: string]: CashEntry<any, any> } = {};

export function resetCash(): void {
  dataCash = {};
}

syncService.onChanges((changes, authHeaderType) => {
  for (const entry of Object.values(dataCash)) {
    if (entry.authHeaderType === authHeaderType) {
      entry.onScopeChanges(changes, authHeaderType);
    }
  }
});

document.addEventListener('visibilitychange', () => {
  if (document.hidden) return;
  // scoped entries receive the changes of the hidden time from the change feed
  for (const entry of Object.values(dataCash)) {
    if (entry.scopes.length === 0) entry.onVisible();
  }
});

export function registerSimplifiedGet<T = any>(
  url: string,
  callback: (result: T, ...args) => void,
  empty: T | any = {},
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5,
  dataPreparation: ((data: T) => Promise<T> | Promise<any>) | null = null,
  args: any[] | null = null,
  customKeyPrefix = ''
): SimplifiedCashEntry<T> {
  return registerGet<T, T>(
    url,
    callback,
    empty,
    authHeaderType,
    maxDelaySeconds,
    dataPreparation,
    args,
    customKeyPrefix
  );
}

export function registerGet<TIn = any, TOut = any>(
  url: string,
  callback: (result: TOut, ...args) => void,
  empty: TIn | any = {},
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5,
  dataPreparation: ((data: TIn) => Promise<TOut>) | null = null,
  args: any[] | null = null,
  customKeyPrefix = ''
): CashEntry<TIn, TOut> {
  const key = cashKey(url, customKeyPrefix);
  if (!(key in dataCash)) {
    dataCash[key] = new CashEntry<TIn, TOut>(
      url,
      empty,
      authHeaderType,
      dataPreparation
    );
  }
  //const refreshCount = dataCash[key].refreshCount;
  const callClass = dataCash[key].addCallback(callback, maxDelaySeconds, args);
  dataCash[key].getData().then((result) => {
    /*if (dataCash[key]?.refreshCount === refreshCount) {
      callClass.execute(result);
    }*/
    callClass.execute(result, true);
  });
  return dataCash[key];
}

/*export function registerBatchGet<TIn = any, TOut = any>(
  key: string,
  cashes: CashEntry<TIn, TOut>[]
): CashEntry<TIn, TOut> {
}*/

export function deregisterGet(
  url: string,
  callback: null | ((result: any, ...args) => void)
): void {
  const key = cashKey(url);
  if (key in dataCash) {
    if (callback !== null) dataCash[key].removeCallback(callback);
    else dataCash[key].callbackList.splice(0);
    if (dataCash[key].callbackList.length === 0) {
      setTimeout(() => {
        if (dataCash[key] && dataCash[key].callbackList.length === 0)
          delete dataCash[key];
      }, 2000);
    }
  }
}

export function deregisterAllGet(
  callback: (result: any, ...args) => void
): void {
  for (const key of Object.keys(dataCash)) {
    let hasCallback = dataCash[key].removeCallback(callback);
    while (hasCallback) {
      hasCallback = dataCash[key].removeCallback(callback);
    }
    if (dataCash[key].callbackList.length === 0) {
      setTimeout(() => {
        if (dataCash[key] && dataCash[key].callbackList.length === 0)
          delete dataCash[key];
      }, 2000);
    }
  }
}

/**
 * Load data in advance (e.g. the next question), so that a later registerGet for the same URL
 * gets the data without waiting. Unused prefetched entries are removed after some time.
 */
export function prefetchGet<TIn = any, TOut = any>(
  url: string,
  empty: TIn | any = {},
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  dataPreparation: ((data: TIn) => Promise<TOut>) | null = null,
  customKeyPrefix = ''
): void {
  const key = cashKey(url, customKeyPrefix);
  if (key in dataCash) return;
  const entry = new CashEntry<TIn, TOut>(
    url,
    empty,
    authHeaderType,
    dataPreparation
  );
  entry.prefetched = true;
  dataCash[key] = entry;
  setTimeout(() => {
    if (dataCash[key] === entry && entry.callbackList.length === 0)
      delete dataCash[key];
  }, PREFETCH_VALID_SECONDS * 1000);
}

export async function refreshCash(url: string): Promise<void> {
  const key = cashKey(url);
  if (key in dataCash) {
    await dataCash[key].refreshData();
  }
}

export function refreshCallback(url: string): void {
  const key = cashKey(url);
  if (key in dataCash) {
    dataCash[key].refreshCallback();
  }
}

export function getCash(url: string): any {
  const key = cashKey(url);
  if (key in dataCash) {
    return dataCash[key].data;
  }
  return null;
}

export function getCallStatistic(): { [key: string]: number } {
  const result: { [key: string]: number } = {};
  for (const key of Object.keys(dataCash)) {
    const call = dataCash[key].parameter;
    result[call.url] = call.callCount;
  }
  return result;
}
