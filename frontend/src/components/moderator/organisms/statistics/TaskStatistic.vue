<template>
  <Bar
    id="chartRef"
    ref="chartRef"
    :data="resultData"
    :height="100"
    :options="{
      maintainAspectRatio: true,
      animation: {
        duration: 0,
      },
      scales: {
        x: {
          display: displayLabels,
          ticks: {
            color: labelColors,
          },
          grid: {
            display: false,
          },
        },
        y: {
          ticks: {
            color: contrastColor,
            precision: 0,
          },
        },
      },
      plugins: {
        legend: {
          display: false,
        },
        title: {
          display: true,
          text: $t('moderator.organism.statistics.participantActivity'),
        },
      },
    }"
  />
</template>

<script lang="ts">
import { toRaw } from 'vue';
import '@/utils/chartSetup';
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as taskParticipantService from '@/services/task-participant-service';
import { TaskParticipantState } from '@/types/api/TaskParticipantState';
import { Bar } from 'vue-chartjs';
import * as cashService from '@/services/cash-service';
import { AvatarUnicode } from '@/types/enum/AvatarUnicode';
import * as taskService from '@/services/task-service';
import { Task } from '@/types/api/Task';
import { filterCounted } from '@/utils/moderatorData';
import * as themeColors from '@/utils/themeColors';

@Options({
  components: {
    Bar,
  },
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
class TaskStatistic extends Vue {
  @Prop() taskId!: string;
  allStates: TaskParticipantState[] = [];
  stateList: TaskParticipantState[] = [];
  task: Task | null = null;
  displayLabels = false;
  labelColors: string[] = [];

  get contrastColor(): string {
    return themeColors.getContrastColor();
  }

  mounted(): void {
    document.fonts.onloadingdone = () => {
      this.displayLabels = true;
    };
    setTimeout(() => (this.displayLabels = true), 5000);
  }

  get resultData(): any {
    const datasets = [
      {
        data: this.stateList.map((state) => state.count),
        borderRadius: 5,
        borderSkipped: false,
        backgroundColor: this.stateList.map((state) => state.avatar.color),
        color: themeColors.getContrastColor(),
      },
    ];
    return {
      labels: this.stateList.map((state) => {
        return AvatarUnicode[state.avatar.symbol];
      }),
      datasets: datasets,
    };
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    this.deregisterAll();
    taskService.registerGetTaskById(
      this.taskId,
      this.updateTask,
      EndpointAuthorisationType.MODERATOR,
      2 * 60
    );
    taskParticipantService.registerGetList(
      this.taskId,
      this.updateState,
      EndpointAuthorisationType.MODERATOR,
      2 * 60
    );
  }

  updateTask(task: Task): void {
    this.task = task;
    this.updateState(this.allStates);
  }

  updateState(stateList: TaskParticipantState[]): void {
    this.allStates = stateList;
    // moderator test data only counts if the task includes it
    this.stateList = filterCounted(stateList, this.task);
    this.labelColors = this.stateList.map((state) => state.avatar.color);
    this.updateChart();
  }

  async updateChart(): Promise<void> {
    if (this.$refs.chartRef) {
      const chartRef = this.$refs.chartRef as any;
      if (chartRef.chart) {
        chartRef.chart.data = toRaw(this.resultData);
        chartRef.chart.update();
      }
    }
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateState);
    cashService.deregisterAllGet(this.updateTask);
  }

  unmounted(): void {
    this.deregisterAll();
  }
}

export default TaskStatistic;
</script>

<style scoped lang="scss"></style>
