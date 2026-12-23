import { Session } from '@/types/api/Session';
import { getSessionState } from '@/services/session-state-service';
import { SessionGroupBy } from '@/types/enum/SessionOverviewDisplay';
import SessionState from '@/types/enum/SessionState';
import UserType from '@/types/enum/UserType';

/* Groups of the session overview */

const WEEK_DAYS = 7;
const MONTH_DAYS = 30;

const COLLAPSED_STATES = [
  SessionState.TEMPLATE,
  SessionState.FINISHED,
  SessionState.EXPIRED,
];

export interface SessionGroup {
  /** unique within all groupings, e.g. state.running */
  key: string;
  /** i18n key of the title; null: `title` is shown as it is */
  titleKey: string | null;
  title: string;
  sessions: Session[];
  collapsed: boolean;
}

const createGroup = (
  key: string,
  sessions: Session[],
  data: Partial<SessionGroup> = {}
): SessionGroup => ({
  key,
  titleKey: `enum.sessionGroup.${key}`,
  title: '',
  sessions,
  collapsed: false,
  ...data,
});

const groupByState = (sessions: Session[], now: Date): SessionGroup[] =>
  Object.values(SessionState).map((state) =>
    createGroup(
      `state.${state}`,
      sessions.filter((session) => getSessionState(session, now) === state),
      {
        titleKey: `enum.sessionState.${state}`,
        collapsed: COLLAPSED_STATES.includes(state),
      }
    )
  );

const groupByPeriod = (sessions: Session[], now: Date): SessionGroup[] => {
  const startOf = (days: number): Date =>
    new Date(now.getFullYear(), now.getMonth(), now.getDate() - days);
  const weekStart = startOf(WEEK_DAYS);
  const monthStart = startOf(MONTH_DAYS);
  const week: Session[] = [];
  const month: Session[] = [];
  const years = new Map<string, Session[]>();
  for (const session of sessions) {
    const [year, monthNumber, day] = session.creationDate.split('-');
    const date = new Date(+year, +monthNumber - 1, +day);
    if (date >= weekStart) week.push(session);
    else if (date >= monthStart) month.push(session);
    else years.set(year, [...(years.get(year) ?? []), session]);
  }
  return [
    createGroup('period.week', week),
    createGroup('period.month', month),
    ...[...years.keys()]
      .sort((a, b) => +b - +a)
      .map((year) =>
        createGroup(`period.${year}`, years.get(year) ?? [], {
          titleKey: null,
          title: year,
        })
      ),
  ];
};

/** A session with several tags is shown in the group of each of them. */
const groupByTag = (sessions: Session[]): SessionGroup[] => {
  const tags = [...new Set(sessions.flatMap((session) => session.tags))];
  return [
    ...tags
      .sort((a, b) => a.localeCompare(b))
      .map((tag) =>
        createGroup(
          `tag.${tag}`,
          sessions.filter((session) => session.tags.includes(tag)),
          { titleKey: null, title: tag }
        )
      ),
    createGroup(
      'withoutTag',
      sessions.filter((session) => session.tags.length === 0)
    ),
  ];
};

const groupByRole = (sessions: Session[]): SessionGroup[] =>
  [UserType.OWNER, UserType.MODERATOR, UserType.FACILITATOR].map((role) =>
    createGroup(
      `role.${role}`,
      sessions.filter((session) => session.role === role),
      { titleKey: `enum.userType.${role}` }
    )
  );

const getGroups = (
  sessions: Session[],
  groupBy: SessionGroupBy,
  now: Date
): SessionGroup[] => {
  switch (groupBy) {
    case SessionGroupBy.STATE:
      return groupByState(sessions, now);
    case SessionGroupBy.PERIOD:
      return groupByPeriod(sessions, now);
    case SessionGroupBy.TAG:
      return groupByTag(sessions);
    case SessionGroupBy.ROLE:
      return groupByRole(sessions);
    default:
      return [createGroup('all', sessions)];
  }
};

/** Groups with at least one session; the order of the sessions is kept. */
export const groupSessions = (
  sessions: Session[],
  groupBy: SessionGroupBy,
  now = new Date()
): SessionGroup[] =>
  getGroups(sessions, groupBy, now).filter((group) => group.sessions.length);
