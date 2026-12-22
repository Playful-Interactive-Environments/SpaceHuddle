import { beforeEach, describe, expect, it, vi } from 'vitest';
import { convertToSaveVersion, Task } from '@/types/api/Task';
import { Topic } from '@/types/api/Topic';

// The API stores whether topics and tasks are switched on as isActive and whether a participant
// has finished a task as isFinished (there is no state any more).

const put = vi.hoisted(() => vi.fn());
vi.mock('@/services/api', () => ({
  apiExecuteDelete: vi.fn(),
  apiExecuteDeleteResult: vi.fn(),
  apiExecuteGetHandled: vi.fn(),
  apiExecutePost: vi.fn(),
  apiExecutePostHandled: vi.fn(),
  apiExecutePut: put,
}));
const refreshCash = vi.hoisted(() => vi.fn());
vi.mock('@/services/cash-service', () => ({ refreshCash }));

import * as timerService from '@/services/timer-service';
import * as topicService from '@/services/topic-service';
import * as taskParticipantService from '@/services/task-participant-service';

beforeEach(() => {
  put.mockReset();
  put.mockResolvedValue(null);
  refreshCash.mockReset();
});

describe('timer-service', () => {
  it('is active if switched on and the timer has not expired', () => {
    const isActive = (isActive: boolean, remainingTime: number | null) =>
      timerService.isActive({ isActive, remainingTime });
    expect(isActive(true, null)).toBe(true);
    expect(isActive(true, 10)).toBe(true);
    expect(isActive(true, 0)).toBe(false);
    expect(isActive(false, 10)).toBe(false);
    expect(timerService.isActive(null)).toBe(false);
  });

  it('sends isActive and no timer when a task is switched off', async () => {
    const task = { id: '1', isActive: true, remainingTime: 30 };
    timerService.setSwitchedOn(task, false);
    await timerService.update('task', task, true);
    expect(put.mock.calls[0][1]).toEqual({
      id: '1',
      isActive: false,
      remainingTime: null,
    });
  });
});

describe('convertToSaveVersion', () => {
  it('keeps isActive', () => {
    const save = (isActive: boolean) =>
      convertToSaveVersion({ id: '1', isActive } as Task).isActive;
    expect(save(true)).toBe(true);
    expect(save(false)).toBe(false);
  });
});

describe('topic-service', () => {
  const topic = { id: 't', sessionId: 's' } as Topic;

  it('saves isActive and refreshes topic and topic list', async () => {
    await topicService.setTopicActive(topic, false);
    expect(put.mock.calls[0][1]).toEqual({ id: 't', isActive: false });
    expect(refreshCash).toHaveBeenCalledWith('/topic/t/');
    expect(refreshCash).toHaveBeenCalledWith('/session/s/topics/');
  });

  it('passes on a rejected change', async () => {
    put.mockRejectedValue(new Error('rejected'));
    await expect(topicService.setTopicActive(topic, true)).rejects.toThrow();
    expect(refreshCash).not.toHaveBeenCalled();
  });
});

describe('task-participant-service', () => {
  it('reads and writes isFinished', async () => {
    const item = { taskId: '1', participantId: 'p', isFinished: true };
    expect(taskParticipantService.convertState(item).isFinished).toBe(true);
    await taskParticipantService.putParticipantState('1', { isFinished: true });
    expect(put.mock.calls[0][1]).toMatchObject({ isFinished: true });
  });

  it('does not change isFinished if it is not given', async () => {
    await taskParticipantService.putParticipantState('1', { count: 2 });
    expect(put.mock.calls[0][1]).not.toHaveProperty('isFinished');
  });
});
