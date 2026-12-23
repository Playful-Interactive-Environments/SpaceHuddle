import TaskType from '@/types/enum/TaskType';
import UserType from '@/types/enum/UserType';
import { SessionVisibilityType } from '@/types/enum/SessionVisibilityType';

/* eslint-disable @typescript-eslint/no-explicit-any*/
/** Progress of a task in the session overview. */
export interface SessionTask {
  taskType: TaskType;
  /** participants can work on the task at the moment */
  isActive: boolean;
  /** opened by a participant or, for tasks of the moderator, ideas assigned */
  hasResults: boolean;
}

export interface Session {
  connectionKey: string;
  creationDate: string;
  expirationDate: string;
  id: string;
  maxParticipants: number | null;
  userCount: number;
  participantCount: number;
  description: string;
  publicScreenModuleId: string;
  role: UserType;
  title: string;
  tags: string[];
  /** different modules of the tasks, `{task type}.{module name}`, e.g. playing.coolit */
  modules: string[];
  /** tasks in their order; only in the session list */
  tasks?: SessionTask[] | null;
  theme: string | null;
  topicActivation: string | null;
  topicCount: number;
  taskCount: number;
  allowAnonymous: boolean;
  parameter: any;
  visibility: SessionVisibilityType;
}

/**
 * Convert a session of the API v2 to the session used in the frontend:
 * v2 has start_points / calculate_points instead of parameter.startingPoints
 * and the public screen task instead of the public screen module.
 */
export const convertSessionFromApi = (session: any): Session => {
  if (!session || typeof session !== 'object' || !session.id) return session;
  const parameter =
    session.parameter && !Array.isArray(session.parameter)
      ? session.parameter
      : {};
  if (session.startPoints !== undefined && session.calculatePoints)
    parameter.startingPoints = session.startPoints;
  session.parameter = parameter;
  session.tasks?.forEach((task) => {
    task.taskType = task.taskType.toLowerCase();
  });
  if (session.publicScreenModuleId === undefined)
    session.publicScreenModuleId = session.publicScreenTaskId;
  return session as Session;
};

/**
 * Convert session data of the frontend to the request of the API v2 (see convertSessionFromApi).
 */
export const convertSessionToApi = (data: any): any => {
  if (!data || typeof data !== 'object') return data;
  const result: any = { ...data };
  if (data.parameter && typeof data.parameter === 'object') {
    if ('startingPoints' in data.parameter) {
      const startingPoints = data.parameter.startingPoints;
      result.calculatePoints =
        startingPoints !== null && startingPoints !== undefined;
      result.startPoints = startingPoints ?? 0;
    }
    delete result.parameter;
  }
  delete result.publicScreenModuleId;
  return result;
};

export interface SessionInfo {
  connectionKey: string;
  title: string;
}
