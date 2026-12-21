import { isAxiosError } from 'axios';
import { ElLoading } from 'element-plus';

/**
 * A loading layer over the whole screen while an action runs that has no
 * control of its own to show it (e.g. a menu item).
 */
export const withScreenLoading = async <T>(
  action: () => Promise<T>
): Promise<T> => {
  const loading = ElLoading.service({ fullscreen: true });
  try {
    return await action();
  } finally {
    loading.close();
  }
};

/**
 * Which actions of a component are running, for immediate feedback while
 * waiting for the server: `busy = new Busy()` as a field of the component,
 * `:loading="busy.is('save')"` on the button and
 * `await this.busy.attempt('save', () => service.save())` in the handler.
 * A second start of a running action is ignored (no double clicks).
 * Server errors are already shown by the axios interceptor
 * (exception-service), so they are not shown here again.
 */
export class Busy {
  private readonly running = new Set<string>();

  is(key: string): boolean {
    return this.running.has(key);
  }

  get any(): boolean {
    return this.running.size > 0;
  }

  /**
   * Runs the action as busy. True if it ran and succeeded (false if it failed
   * or was already running).
   */
  async attempt(key: string, action: () => Promise<unknown>): Promise<boolean> {
    if (this.running.has(key)) return false;
    this.running.add(key);
    try {
      await action();
      return true;
    } catch (error) {
      // API errors were shown by the interceptor; anything else is a bug
      if (!isAxiosError(error)) console.error(error);
      return false;
    } finally {
      this.running.delete(key);
    }
  }

  /**
   * Runs the action as busy and lets its errors through, for forms that
   * handle them themselves (under the field, in the form).
   */
  async run<T>(key: string, action: () => Promise<T>): Promise<T | undefined> {
    if (this.running.has(key)) return undefined;
    this.running.add(key);
    try {
      return await action();
    } finally {
      this.running.delete(key);
    }
  }
}
