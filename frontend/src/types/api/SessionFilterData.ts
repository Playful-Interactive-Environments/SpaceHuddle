import SessionSortOrder, {
  DefaultSessionSortOrder,
} from '@/types/enum/SessionSortOrder';
import {
  SessionGroupBy,
  SessionView,
} from '@/types/enum/SessionOverviewDisplay';
import SessionState from '@/types/enum/SessionState';
import UserType from '@/types/enum/UserType';

/** Filter, sort order and display of the session overview, stored per user in the API. */
export interface SessionFilterData {
  orderType: SessionSortOrder;
  orderAsc: boolean;
  textFilter: string;
  /** sessions with at least one of the tags; empty = all */
  tags: string[];
  /** sessions with at least one of the modules (see Session.modules); empty = all */
  modules: string[];
  /** own role in the session; empty = all */
  role: UserType | '';
  /** sessions with one of the states; empty = all */
  states: SessionState[];
  groupBy: SessionGroupBy;
  view: SessionView;
}

export const getDefaultSessionFilter = (): SessionFilterData => ({
  orderType: DefaultSessionSortOrder,
  orderAsc: false,
  textFilter: '',
  tags: [],
  modules: [],
  role: '',
  states: [],
  groupBy: SessionGroupBy.STATE,
  view: SessionView.CARDS,
});
