/**
 * Change feed of the backend (GET /sync/?since=...).
 *
 * Instead of every cached GET request polling the backend on its own, one small request per
 * authorisation type asks which scopes (session:{id}, topic:{id}, task:{id}) have changed since the
 * last request. The cash service only reloads the data of changed scopes.
 * While the browser tab is hidden, the feed pauses; when it becomes visible again, all changes
 * since the last request are delivered at once.
 */
import Axios from 'axios';
import {
  getAccessTokenModerator,
  getAccessTokenParticipant,
} from '@/services/auth-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as env from '@/utils/env';

export type ScopeChanges = { [scope: string]: number };
export type ChangeListener = (
  changes: ScopeChanges,
  authHeaderType: EndpointAuthorisationType
) => void;

interface SyncResponse {
  revision: number;
  changes: ScopeChanges;
}

/** Feed interval if something has changed during the last minute. */
const ACTIVE_INTERVAL = 1500;
/** Feed interval in quiet times. */
const IDLE_INTERVAL = 3000;
/** Maximum retry interval if the feed is not reachable. */
const MAX_ERROR_INTERVAL = 15000;
/** The feed counts as active if a request succeeded within this time. */
const ACTIVE_TIMEOUT = 10000;

const http = Axios.create({
  baseURL: env.getString('VUE_APP_API_PATH').replace(/\/?$/, '/'),
  timeout: 10000,
});

const listeners: ChangeListener[] = [];

const getToken = (authHeaderType: EndpointAuthorisationType): string | null => {
  switch (authHeaderType) {
    case EndpointAuthorisationType.MODERATOR:
      return getAccessTokenModerator();
    case EndpointAuthorisationType.PARTICIPANT:
      return getAccessTokenParticipant();
  }
  return null;
};

class Feed {
  readonly authHeaderType: EndpointAuthorisationType;
  revision = 0;
  lastSuccess = 0;
  lastChange = 0;
  errorCount = 0;
  // difference between server time and client time in milliseconds
  clockOffset = 0;
  token: string | null = null;
  known: ScopeChanges = {};
  private timer: number | null = null;
  private running = false;

  constructor(authHeaderType: EndpointAuthorisationType) {
    this.authHeaderType = authHeaderType;
  }

  get isActive(): boolean {
    return (
      this.revision > 0 &&
      !document.hidden &&
      Date.now() - this.lastSuccess < ACTIVE_TIMEOUT
    );
  }

  start(): void {
    if (this.timer === null && !this.running) this.schedule(0);
  }

  schedule(milliseconds: number): void {
    if (this.timer !== null) clearTimeout(this.timer);
    this.timer = setTimeout(() => {
      this.timer = null;
      this.tick();
    }, milliseconds);
  }

  get interval(): number {
    if (this.errorCount > 0)
      return Math.min(IDLE_INTERVAL * 2 ** this.errorCount, MAX_ERROR_INTERVAL);
    return Date.now() - this.lastChange < 60000
      ? ACTIVE_INTERVAL
      : IDLE_INTERVAL;
  }

  async tick(): Promise<void> {
    if (this.running) return;
    // paused while hidden, see visibilitychange
    if (document.hidden) return;
    const token = getToken(this.authHeaderType);
    if (!token) {
      this.revision = 0;
      this.schedule(IDLE_INTERVAL);
      return;
    }
    if (token !== this.token) {
      // new login: start again
      this.token = token;
      this.revision = 0;
      this.known = {};
    }
    this.running = true;
    try {
      const { data } = await http.get<SyncResponse>(
        `sync/?since=${this.revision}`,
        { headers: { Authorization: token } }
      );
      this.clockOffset = data.revision / 1000 - Date.now();
      const changes: ScopeChanges = {};
      let hasChanges = false;
      if (this.revision > 0) {
        for (const [scope, revision] of Object.entries(data.changes ?? {})) {
          if (this.known[scope] !== revision) {
            changes[scope] = revision;
            hasChanges = true;
          }
          this.known[scope] = revision;
        }
      }
      this.revision = data.revision;
      this.lastSuccess = Date.now();
      this.errorCount = 0;
      if (hasChanges) {
        this.lastChange = Date.now();
        for (const listener of listeners)
          listener(changes, this.authHeaderType);
      }
    } catch {
      this.errorCount++;
    } finally {
      this.running = false;
    }
    this.schedule(this.interval);
  }

  /**
   * Client time (ms) of a change revision (server microseconds).
   */
  toClientTime(revision: number): number {
    return revision / 1000 - this.clockOffset;
  }
}

const feeds: { [key: string]: Feed } = {};

/**
 * Start the change feed for the authorisation type (if not already running).
 */
export function useFeed(authHeaderType: EndpointAuthorisationType): void {
  if (authHeaderType === EndpointAuthorisationType.UNAUTHORISED) return;
  if (!feeds[authHeaderType]) feeds[authHeaderType] = new Feed(authHeaderType);
  feeds[authHeaderType].start();
}

/**
 * Is the change feed of the authorisation type running and reachable?
 */
export function isFeedActive(
  authHeaderType: EndpointAuthorisationType
): boolean {
  return !!feeds[authHeaderType]?.isActive;
}

/**
 * Client time (ms) of a change revision of the feed.
 */
export function changeTime(
  revision: number,
  authHeaderType: EndpointAuthorisationType
): number {
  const feed = feeds[authHeaderType];
  return feed ? feed.toClientTime(revision) : Date.now();
}

/**
 * Register a listener for changed scopes.
 */
export function onChanges(listener: ChangeListener): void {
  if (!listeners.includes(listener)) listeners.push(listener);
}

/**
 * Ask for changes now (e.g. after an own write access).
 */
export function checkNow(): void {
  for (const feed of Object.values(feeds)) feed.schedule(0);
}

document.addEventListener('visibilitychange', () => {
  if (!document.hidden) checkNow();
});
