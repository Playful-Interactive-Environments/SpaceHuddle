import { Task } from '@/types/api/Task';

export interface Topic {
  id: string;
  sessionId: string;
  title: string;
  description: string;
  order: number;
  isActive: boolean;
  activeTaskId: string;
  tasks?: Task[];
}
