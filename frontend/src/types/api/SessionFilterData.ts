import SessionSortOrder, {
  DefaultSessionSortOrder,
} from '@/types/enum/SessionSortOrder';
import UserType from '@/types/enum/UserType';

/** Filter and sort order of the session overview, stored per user in the API. */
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
}

export const getDefaultSessionFilter = (): SessionFilterData => ({
  orderType: DefaultSessionSortOrder,
  orderAsc: false,
  textFilter: '',
  tags: [],
  modules: [],
  role: '',
});
