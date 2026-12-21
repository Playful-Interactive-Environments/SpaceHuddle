<template>
  <el-dialog
    v-model="showDialog"
    :before-close="handleClose"
    width="90%"
    class="dependency-dialog"
  >
    <template #header>
      <span class="el-dialog__title">
        {{ $t('moderator.organism.settings.topicDependencySettings.header') }}
      </span>
    </template>
    <div class="table-scroll">
      <table>
        <draggable
          v-for="(row, index) in tableTasks"
          :key="index"
          v-model="tableTasks[index]"
          group="task"
          item-key="id"
          @change="dragDone($event, index)"
          tag="tr"
          class="dependency-row"
        >
          <template #item="{ element }">
            <td
              :id="element.id"
              :rowspan="element.dependence.duration"
              :style="{ '--rowspan': element.dependence.duration }"
            >
              <el-card
                class="task-card"
                :style="{
                  '--task-color': getColorOfType(
                    element.taskType.toLowerCase()
                  ),
                }"
              >
                <el-slider
                  vertical
                  :max="-1"
                  :min="-(element.dependence.duration + 1)"
                  show-stops
                  v-model="element.dependence.durationInvert"
                  :format-tooltip="(value) => -value"
                  :format-value-text="(value) => -value"
                  @change="durationChanged(element)"
                />
                <div class="task-card-content">
                  <font-awesome-icon
                    :icon="getIconOfType(element.taskType.toLowerCase())"
                  />
                  {{ element.name }}
                </div>
              </el-card>
            </td>
          </template>
        </draggable>
      </table>
    </div>
  </el-dialog>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import * as taskService from '@/services/task-service';
import * as cashService from '@/services/cash-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import draggable from 'vuedraggable';
import { convertToSaveVersion, Task } from '@/types/api/Task';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { getIconOfType, getColorOfType } from '@/types/enum/TaskCategory';

@Options({
  components: {
    FontAwesomeIcon,
    draggable,
  },
  emits: [],
})
/* eslint-disable @typescript-eslint/no-explicit-any*/
class TopicDependencySettings extends Vue {
  @Prop({ default: false }) showModal!: boolean;
  @Prop({}) sessionId!: string;
  @Prop({}) topicId!: string;

  tasks: Task[] = [];
  tableTasks: Task[][] = [];
  getIconOfType = getIconOfType;
  getColorOfType = getColorOfType;

  showDialog = false;
  @Watch('showModal', { immediate: false, flush: 'post' })
  async onShowModalChanged(showModal: boolean): Promise<void> {
    this.showDialog = showModal;
  }

  handleClose(): void {
    this.$emit('update:showModal', false);
  }

  @Watch('topicId', { immediate: true })
  onTopicIdChanged(): void {
    taskService.registerGetTaskList(
      this.topicId,
      this.updateTasks,
      EndpointAuthorisationType.MODERATOR,
      60
    );
  }

  updateTasks(tasks: Task[]): void {
    this.tasks = tasks;
    this.updateTableTasks();
  }

  updateTableTasks(): void {
    let maxRows = 0;
    const tableTasks: Task[][] = [];
    for (const task of this.tasks) {
      (task.dependence as any).durationInvert = -task.dependence.duration;
      const taskEnd = task.dependence.start + task.dependence.duration;
      if (maxRows < taskEnd) maxRows = taskEnd;
    }
    for (let row = 0; row < maxRows; row++) {
      tableTasks[row] = this.tasks
        .filter((item) => item.dependence.start === row)
        .sort((a, b) => {
          if (a.dependence.start === b.dependence.start)
            return b.dependence.duration - a.dependence.duration;
          return b.dependence.start - a.dependence.start;
        });
    }
    tableTasks[maxRows] = [];
    this.tableTasks = tableTasks;
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateTasks);
  }

  unmounted(): void {
    this.deregisterAll();
  }

  dragDone(event: any, rowIndex: number): void {
    if (event.added) {
      event.added.element.dependence.start = rowIndex;
      taskService.putTask(convertToSaveVersion(event.added.element));
      this.updateTableTasks();
    }
  }

  durationChanged(task: Task): void {
    task.dependence.duration = -(task.dependence as any).durationInvert;
    taskService.putTask(convertToSaveVersion(task));
    this.updateTableTasks();
  }
}

export default TopicDependencySettings;
</script>

<style lang="scss" scoped>
// many tasks in one row: the table scrolls horizontally instead of squeezing the cards
.table-scroll {
  overflow-x: auto;
}

table {
  border-collapse: collapse;
  width: 100%;
}

.dependency-row {
  height: 5rem;
  border-bottom: dashed var(--color-dark-contrast) 1px;

  td {
    height: calc(5rem * var(--rowspan));
  }
}

.task-card {
  background-color: var(--task-color);
  height: 100%;
}

.el-card {
  position: relative;
}

.el-slider.is-vertical {
  top: 0;
  left: -0.5rem;
  position: absolute;
}

// the card is as wide as the longest word; long names wrap between words only
.task-card-content {
  word-break: normal;
  overflow-wrap: normal;
}
</style>

<style lang="scss">
// the dialog should use the given percentage of the screen width
.el-dialog.dependency-dialog {
  max-width: none;
}
</style>
