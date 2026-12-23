import { describe, expect, it, vi } from 'vitest';
import { filterSessions } from '@/services/session-filter-service';
import { getDefaultSessionFilter } from '@/types/api/SessionFilterData';
import { Session } from '@/types/api/Session';
import UserType from '@/types/enum/UserType';

vi.mock('@/services/api', () => ({}));

const session = (data: Partial<Session>): Session =>
  ({
    title: '',
    description: '',
    tags: [],
    modules: [],
    role: UserType.OWNER,
    ...data,
  }) as Session;

const sessions = [
  session({ id: '1', title: 'Alpha', tags: ['a', 'b'] }),
  session({ id: '2', modules: ['playing.coolit', 'information.quiz'] }),
  session({
    id: '3',
    description: 'alphabet',
    tags: ['b'],
    modules: ['information.quiz'],
    role: UserType.MODERATOR,
  }),
];

const filter = (data: Partial<ReturnType<typeof getDefaultSessionFilter>>) =>
  filterSessions(sessions, { ...getDefaultSessionFilter(), ...data }).map(
    (item) => item.id
  );

describe('filterSessions', () => {
  it('shows all sessions without a filter', () => {
    expect(filter({})).toEqual(['1', '2', '3']);
  });

  it('shows each session with at least one of the tags once', () => {
    expect(filter({ tags: ['a', 'b'] })).toEqual(['1', '3']);
    expect(filter({ tags: ['a'] })).toEqual(['1']);
  });

  it('shows sessions with at least one of the modules', () => {
    expect(filter({ modules: ['playing.coolit'] })).toEqual(['2']);
    expect(filter({ modules: ['playing.coolit', 'information.quiz'] })).toEqual(
      ['2', '3']
    );
  });

  it('combines the filters', () => {
    expect(filter({ tags: ['b'], modules: ['information.quiz'] })).toEqual([
      '3',
    ]);
    expect(filter({ textFilter: 'ALPHA', role: UserType.MODERATOR })).toEqual([
      '3',
    ]);
  });
});
