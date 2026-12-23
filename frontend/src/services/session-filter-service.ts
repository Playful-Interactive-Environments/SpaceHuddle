import { apiExecuteGetHandled, apiExecutePut } from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import { Session } from '@/types/api/Session';
import {
  SessionOrderGroup,
  SessionOrderGroupList,
  SessionSortOrderOption,
} from '@/types/api/SessionOrderGroup';
import {
  getDefaultSessionFilter,
  SessionFilterData,
} from '@/types/api/SessionFilterData';
import { getSessionState } from '@/services/session-state-service';
import SessionSortOrder from '@/types/enum/SessionSortOrder';

/* Filter and sort order of the session overview */

export const getSessionSortOrderOptions = (): SessionSortOrderOption[] => {
  return Object.keys(SessionSortOrder).map((orderType) => {
    return { orderType: orderType.toLowerCase() };
  });
};

const convertToOrderGroups = (
  sessions: Session[],
  orderAsc: boolean
): SessionOrderGroupList => {
  const orderGroupList = {};
  for (const orderType in SessionSortOrder) {
    let reorderedSessions: Session[] = [];
    sessions.forEach((session) => reorderedSessions.push(session));
    reorderedSessions.sort((session1, session2) => {
      switch (orderType) {
        case 'CHRONOLOGICAL':
          if (
            Date.parse(session1.creationDate) <
            Date.parse(session2.creationDate)
          ) {
            return -1;
          } else if (
            Date.parse(session1.creationDate) >
            Date.parse(session2.creationDate)
          ) {
            return 1;
          } else {
            return 0;
          }
        case 'ALPHABETICAL':
          return session1.title
            .toLowerCase()
            .localeCompare(session2.title.toLowerCase());
        case 'TOPICS':
          if (session1.topicCount < session2.topicCount) {
            return -1;
          } else if (session1.topicCount > session2.topicCount) {
            return 1;
          } else {
            return 0;
          }
        case 'TASKS':
          if (session1.taskCount < session2.taskCount) {
            return -1;
          } else if (session1.taskCount > session2.taskCount) {
            return 1;
          } else {
            return 0;
          }
        case 'MODERATORS':
          if (session1.userCount < session2.userCount) {
            return -1;
          } else if (session1.userCount > session2.userCount) {
            return 1;
          } else {
            return 0;
          }
        case 'PARTICIPANTS':
          if (session1.participantCount < session2.participantCount) {
            return -1;
          } else if (session1.participantCount > session2.participantCount) {
            return 1;
          } else {
            return 0;
          }
        default:
          console.warn('Sort-Order not recognized: ' + orderType);
          return 0;
      }
    });
    reorderedSessions = orderAsc
      ? reorderedSessions
      : reorderedSessions.reverse();
    orderGroupList[orderType] = new SessionOrderGroup(reorderedSessions);
  }
  return orderGroupList;
};

export const getOrderGroups = (
  sessions: Session[],
  orderAsc: boolean
): SessionOrderGroupList => {
  return convertToOrderGroups(sessions, orderAsc);
};

const containsAny = (list: string[], filter: string[]): boolean =>
  filter.length === 0 || filter.some((item) => list.includes(item));

export const filterSessions = (
  sessionList: Session[],
  filter: SessionFilterData
): Session[] => {
  const text = filter.textFilter.toLowerCase();
  return sessionList.filter(
    (session) =>
      containsAny(session.tags, filter.tags) &&
      containsAny(session.modules, filter.modules) &&
      (filter.states.length === 0 ||
        filter.states.includes(getSessionState(session))) &&
      (!filter.role || session.role === filter.role) &&
      (!text ||
        session.title.toLowerCase().includes(text) ||
        !!session.description?.toLowerCase().includes(text))
  );
};

const sessionFilterUrl = `/${EndpointType.USER}/session_filter/`;

/** The stored filter of the session overview of the logged-in user. */
export const getSessionFilter = async (): Promise<SessionFilterData> => {
  return {
    ...getDefaultSessionFilter(),
    ...(await apiExecuteGetHandled<Partial<SessionFilterData>>(
      sessionFilterUrl
    )),
  };
};

export const putSessionFilter = async (
  filter: SessionFilterData
): Promise<SessionFilterData> => {
  return await apiExecutePut<SessionFilterData>(sessionFilterUrl, filter);
};
