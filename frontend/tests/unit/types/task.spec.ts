import { describe, expect, it } from 'vitest';
import { convertTaskFromApi, convertTaskToApi } from '@/types/api/Task';
import TaskStates from '@/types/enum/TaskStates';

describe('convertTaskFromApi', () => {
  it('maps isActive to the state', () => {
    expect(convertTaskFromApi({ id: '1', isActive: true }).state).toBe(
      TaskStates.ACTIVE
    );
    expect(convertTaskFromApi({ id: '1', isActive: false }).state).toBe(
      TaskStates.WAIT
    );
  });

  it('keeps the former v1 states of inactive tasks', () => {
    const task = convertTaskFromApi({
      id: '1',
      isActive: false,
      parameter: { v1State: 'read_only' },
    });
    expect(task.state).toBe(TaskStates.READ_ONLY);
    // an active task is active, whatever it was before
    expect(
      convertTaskFromApi({
        id: '1',
        isActive: true,
        parameter: { v1State: 'done' },
      }).state
    ).toBe(TaskStates.ACTIVE);
  });

  it('does not overwrite an existing state', () => {
    expect(
      convertTaskFromApi({ id: '1', isActive: true, state: TaskStates.DONE })
        .state
    ).toBe(TaskStates.DONE);
  });

  it('passes through values that are no task', () => {
    expect(convertTaskFromApi(null)).toBeNull();
    expect(convertTaskFromApi({})).toEqual({});
    expect(convertTaskFromApi([])).toEqual([]);
  });
});

describe('convertTaskToApi', () => {
  it('maps the state to isActive', () => {
    expect(convertTaskToApi({ name: 'x', state: TaskStates.ACTIVE })).toEqual({
      name: 'x',
      isActive: true,
    });
    expect(convertTaskToApi({ state: TaskStates.DONE })).toEqual({
      isActive: false,
    });
  });

  it('does not set isActive without a state', () => {
    expect(convertTaskToApi({ name: 'x' })).toEqual({ name: 'x' });
  });

  it('is reversible for the active state', () => {
    const api = convertTaskToApi({ state: TaskStates.ACTIVE });
    expect(convertTaskFromApi({ id: '1', ...api }).state).toBe(
      TaskStates.ACTIVE
    );
  });
});
