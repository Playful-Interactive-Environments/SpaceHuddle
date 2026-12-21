import { describe, expect, it, vi } from 'vitest';
import { AxiosError } from 'axios';
import { Busy } from '@/services/feedback-service';

describe('Busy', () => {
  it('is busy while the action runs and reports success', async () => {
    const busy = new Busy();
    let resolve = (): void => undefined;
    const running = busy.attempt(
      'save',
      () => new Promise<void>((done) => (resolve = done))
    );
    expect(busy.is('save')).toBe(true);
    expect(busy.any).toBe(true);
    resolve();
    expect(await running).toBe(true);
    expect(busy.is('save')).toBe(false);
  });

  it('ignores a second start of a running action', async () => {
    const busy = new Busy();
    const action = vi.fn(() => new Promise<void>((done) => setTimeout(done)));
    const first = busy.attempt('save', action);
    expect(await busy.attempt('save', action)).toBe(false);
    expect(await first).toBe(true);
    expect(action).toHaveBeenCalledTimes(1);
  });

  it('returns false for an API error without logging it again', async () => {
    const busy = new Busy();
    const log = vi.spyOn(console, 'error').mockImplementation(() => undefined);
    const failed = await busy.attempt('save', () =>
      Promise.reject(new AxiosError('failed'))
    );
    expect(failed).toBe(false);
    expect(log).not.toHaveBeenCalled();
    expect(busy.is('save')).toBe(false);
    log.mockRestore();
  });

  it('lets errors through in run()', async () => {
    const busy = new Busy();
    await expect(
      busy.run('save', () => Promise.reject(new Error('invalid')))
    ).rejects.toThrow('invalid');
    expect(busy.is('save')).toBe(false);
  });
});
