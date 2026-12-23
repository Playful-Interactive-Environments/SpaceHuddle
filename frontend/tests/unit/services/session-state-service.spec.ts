import { describe, expect, it } from 'vitest';
import {
  getCategoryProgress,
  getExpiresSoonDays,
  getSessionLook,
  getSessionState,
} from '@/services/session-state-service';
import { groupSessions } from '@/services/session-group-service';
import { Session, SessionTask } from '@/types/api/Session';
import { SessionGroupBy } from '@/types/enum/SessionOverviewDisplay';
import SessionState from '@/types/enum/SessionState';
import { SessionVisibilityType } from '@/types/enum/SessionVisibilityType';
import TaskType from '@/types/enum/TaskType';
import UserType from '@/types/enum/UserType';

const now = new Date(2026, 11, 23, 15);

const task = (
  taskType: TaskType,
  isActive: boolean,
  hasResults: boolean
): SessionTask => ({ taskType, isActive, hasResults });

const open = task(TaskType.BRAINSTORMING, false, false);
const running = task(TaskType.PLAYING, true, true);
const done = task(TaskType.PLAYING, false, true);

const session = (data: Partial<Session> = {}): Session =>
  ({
    id: '1',
    expirationDate: '2099-01-01',
    creationDate: '2026-12-23',
    visibility: SessionVisibilityType.PRIVATE,
    role: UserType.OWNER,
    tags: [],
    tasks: [],
    ...data,
  }) as Session;

const state = (data: Partial<Session>) => getSessionState(session(data), now);

describe('getSessionState', () => {
  it('is planned until a participant has opened a task', () => {
    expect(state({})).toBe(SessionState.PLANNED);
    expect(state({ tasks: null })).toBe(SessionState.PLANNED);
    expect(state({ tasks: [open] })).toBe(SessionState.PLANNED);
    // an active task nobody has opened, a selection prepared by the moderator
    expect(
      state({
        tasks: [
          task(TaskType.VOTING, true, false),
          task(TaskType.SELECTION, false, true),
        ],
      })
    ).toBe(SessionState.PLANNED);
  });

  it('is running until all tasks are done', () => {
    expect(state({ tasks: [done, open] })).toBe(SessionState.RUNNING);
    expect(state({ tasks: [done, running] })).toBe(SessionState.RUNNING);
    expect(state({ tasks: [done, done] })).toBe(SessionState.FINISHED);
  });

  it('ignores whether a task of the moderator is active', () => {
    expect(
      state({ tasks: [done, task(TaskType.CATEGORISATION, true, true)] })
    ).toBe(SessionState.FINISHED);
  });

  it('expires at the start of the expiration date, except templates', () => {
    expect(state({ expirationDate: '2026-12-24' })).toBe(SessionState.PLANNED);
    expect(state({ expirationDate: '2026-12-23', tasks: [done] })).toBe(
      SessionState.EXPIRED
    );
    expect(
      state({
        expirationDate: '2020-01-01',
        visibility: SessionVisibilityType.TEMPLATE,
      })
    ).toBe(SessionState.TEMPLATE);
  });
});

describe('getExpiresSoonDays', () => {
  const days = (data: Partial<Session>) =>
    getExpiresSoonDays(session(data), now);

  it('points out the last days of planned and running sessions', () => {
    expect(days({ expirationDate: '2026-12-26' })).toBe(3);
    expect(days({ expirationDate: '2026-12-30' })).toBe(7);
    expect(days({ expirationDate: '2026-12-31' })).toBeNull();
    expect(days({ expirationDate: '2026-12-23' })).toBeNull();
    expect(days({ expirationDate: '2026-12-26', tasks: [done] })).toBeNull();
  });
});

describe('category progress and look', () => {
  it('counts the done tasks per category', () => {
    expect(
      getCategoryProgress(session({ tasks: [open, done, running] }))
    ).toEqual([
      { category: 'brainstorming', taskCount: 1, doneCount: 0 },
      { category: 'playing', taskCount: 2, doneCount: 1 },
    ]);
  });

  it('uses the most frequent category', () => {
    expect(getSessionLook(session({ tasks: [open, done, done] }))).toEqual({
      icon: 'gamepad',
      category: 'playing',
    });
    expect(getSessionLook(session()).category).toBeNull();
  });
});

describe('groupSessions', () => {
  const groups = (sessions: Session[], groupBy: SessionGroupBy) =>
    groupSessions(sessions, groupBy, now).map((group) => [
      group.key,
      group.sessions.map((item) => item.id),
    ]);

  it('groups by state, running first and finished sessions collapsed', () => {
    const list = [
      session({ id: 'done', tasks: [done] }),
      session({ id: 'planned' }),
      session({ id: 'running', tasks: [running] }),
    ];
    expect(groups(list, SessionGroupBy.STATE)).toEqual([
      ['state.running', ['running']],
      ['state.planned', ['planned']],
      ['state.finished', ['done']],
    ]);
    expect(
      groupSessions(list, SessionGroupBy.STATE, now).map(
        (group) => group.collapsed
      )
    ).toEqual([false, false, true]);
  });

  it('groups by period with the newest first', () => {
    const list = ['2024-05-01', '2026-12-16', '2026-12-15', '2025-01-01'].map(
      (creationDate) => session({ id: creationDate, creationDate })
    );
    expect(groups(list, SessionGroupBy.PERIOD)).toEqual([
      ['period.week', ['2026-12-16']],
      ['period.month', ['2026-12-15']],
      ['period.2025', ['2025-01-01']],
      ['period.2024', ['2024-05-01']],
    ]);
  });

  it('shows a session in the group of each of its tags', () => {
    const list = [
      session({ id: '1', tags: ['b', 'a'] }),
      session({ id: '2' }),
      session({ id: '3', tags: ['b'] }),
    ];
    expect(groups(list, SessionGroupBy.TAG)).toEqual([
      ['tag.a', ['1']],
      ['tag.b', ['1', '3']],
      ['withoutTag', ['2']],
    ]);
  });

  it('groups by role and shows all sessions without grouping', () => {
    const list = [
      session({ id: '1', role: UserType.FACILITATOR }),
      session({ id: '2' }),
    ];
    expect(groups(list, SessionGroupBy.ROLE)).toEqual([
      ['role.OWNER', ['2']],
      ['role.FACILITATOR', ['1']],
    ]);
    expect(groups(list, SessionGroupBy.NONE)).toEqual([['all', ['1', '2']]]);
  });
});
