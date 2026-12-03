/* eslint-disable @typescript-eslint/no-explicit-any*/
import TaskType from '@/types/enum/TaskType';
import ViewType from '@/types/enum/ViewType';

export interface View {
  type: string;
  detailType: string | null;
  id: string;
  taskId: string | null;
  name: string;
  topicId: string;
  topicName: string;
  modules: string[];
}

export const getViewName = (
  view: View,
  $t: null | ((key: string) => string) = null
): string => {
  const type: string =
    $t !== null
      ? $t(`enum.viewType.${ViewType[view.type]}`)
      : ViewType[view.type];
  const detailType =
    view.detailType &&
    ViewType[view.type] !== ViewType.VOTE &&
    ViewType[view.type] !== ViewType.SELECTION
      ? ' - ' +
        ($t !== null
          ? $t(`enum.taskType.${TaskType[view.detailType]}`)
          : TaskType[view.detailType])
      : '';
  return `${type}${detailType} - ${view.name}`;
};

/**
 * Only tasks which contain ideas can be used as input (brainstorming, categorisation, selection, voting and
 * information tasks with the main module default). Modules which use the participants of the input task
 * (config inputParticipants, e.g. raffle) accept all tasks. See TaskRepository::providesIdeas in the backend.
 */
export const viewProvidesIdeas = (view: View): boolean => {
  if (!view.detailType) return false;
  switch (TaskType[view.detailType.toUpperCase()]) {
    case TaskType.BRAINSTORMING:
    case TaskType.CATEGORISATION:
    case TaskType.SELECTION:
    case TaskType.VOTING:
      return true;
    case TaskType.INFORMATION:
      return view.modules.includes('default');
    default:
      return false;
  }
};

export const getViewKey = (view: View): string => {
  return `${view.type}.${view.id}`;
};
