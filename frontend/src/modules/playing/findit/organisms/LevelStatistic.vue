<template>
  <Bar
    v-for="(chartData, index) in barChartDataList"
    :key="index"
    :data="chartData.data"
    :height="80"
    :options="{
      maintainAspectRatio: true,
      animation: {
        duration: 0,
      },
      scales: {
        x: {
          display: displayLabels,
          ticks: {
            color: chartData.labelColors,
          },
          grid: {
            display: false,
          },
          stacked: true,
        },
        y: {
          ticks: {
            color: contrastColor,
            precision: 0,
          },
          stacked: true,
        },
      },
      plugins: {
        legend: {
          display: chartData.data.datasets.length > 1,
        },
        title: {
          display: true,
          text: chartData.title,
        },
      },
    }"
  />
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import { Bar } from 'vue-chartjs';
import * as taskParticipantService from '@/services/task-participant-service';
import { TaskParticipantIterationStep } from '@/types/api/TaskParticipantIterationStep';
import type { ChartData } from 'chart.js';
import * as levelService from '@/services/level-service';
import * as taskService from '@/services/task-service';
import { Level } from '@/types/api/Level';
import { Task } from '@/types/api/Task';
import { filterCounted } from '@/utils/moderatorData';
import { AvatarUnicode } from '@/types/enum/AvatarUnicode';
import { GameStep } from '@/modules/playing/findit/output/Participant.vue';
import * as placeable from '@/types/game/Placeable';
import * as themeColors from '@/utils/themeColors';
import { getRandomColorList } from '@/utils/colors';
import {
  calculateChartPerIteration,
  calculateChartPerParameter,
} from '@/utils/statistic';
import { LevelWorkflowType } from '@/types/game/LevelWorkflowType';

@Options({
  components: { Bar },
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
export default class LevelStatistic extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: null }) readonly levelId!: string | null;
  allSteps: TaskParticipantIterationStep[] = [];
  steps: TaskParticipantIterationStep[] = [];
  task: Task | null = null;
  levels: Level[] = [];

  barChartDataList: {
    title: string;
    data: ChartData;
    labelColors: string[] | string;
  }[] = [];
  displayLabels = false;
  replayColors: string[] = [];
  colorList: string[] = getRandomColorList(20);

  get contrastColor(): string {
    return themeColors.getContrastColor();
  }

  mounted(): void {
    document.fonts.onloadingdone = () => {
      this.displayLabels = true;
    };
    setTimeout(() => (this.displayLabels = true), 2000);
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    if (this.taskId) {
      if (!this.levelId) {
        levelService.registerGetLevels(
          this.taskId,
          this.updateLevels,
          EndpointAuthorisationType.MODERATOR,
          2 * 60
        );
      }
      taskParticipantService.registerGetIterationStepList(
        this.taskId,
        this.updateIterationSteps,
        EndpointAuthorisationType.MODERATOR,
        2 * 60
      );
      taskService.registerGetTaskById(
        this.taskId,
        this.updateTask,
        EndpointAuthorisationType.MODERATOR,
        60 * 60
      );
    }
  }

  updateLevels(levels: Level[]): void {
    this.levels = levels;
    this.calculateCharts();
  }

  updateTask(task: Task): void {
    this.task = task;
    this.updateCountedSteps();
  }

  updateIterationSteps(steps: TaskParticipantIterationStep[]): void {
    this.allSteps = steps;
    this.updateCountedSteps();
  }

  updateCountedSteps(): void {
    this.steps = filterCounted(this.allSteps, this.task);
    const maxReplays = taskParticipantService.addReplayCountToSteps(
      this.steps,
      (param) => param.step
    );
    /*this.replayColors.push(
      ...randomColor({ luminosity: 'dark', count: maxReplays })
    );*/

    this.replayColors.push(...getRandomColorList(maxReplays + 1));
    this.calculateCharts();
  }

  calculateCharts(): void {
    this.barChartDataList = [];
    if (!this.levelId) {
      this.calculateLevelChartIteration();
      this.calculateLevelChart();
    }
    this.calculateStarsChart();
    this.calculateAvatarChart(GameStep.Play);
    if (!this.levelId) this.calculateAvatarChart(GameStep.Build);
    if (this.levelId) this.calculateTimeChart();
    this.calculateItemChart(GameStep.Play);
    this.calculateItemChart(GameStep.Build);
    this.calculateItemCountChart(GameStep.Play);
    if (!this.levelId) this.calculateItemCountChart(GameStep.Build);
  }

  calculateLevelChart(): void {
    if (!this.levelId && this.levels && this.steps) {
      const filter = (item) => item.parameter.step === GameStep.Play;
      const labels: string[] = this.levels.map((level) => level.name);
      const datasets = calculateChartPerParameter(
        this.steps,
        Object.values(LevelWorkflowType),
        this.levels,
        this.replayColors,
        (item, parameter) =>
          (item.parameter.state ?? LevelWorkflowType.approved) === parameter,
        (item, level) => item.ideaId === level.id,
        filter
      );
      this.barChartDataList.push({
        title: this.$t('module.playing.findit.statistic.level'),
        data: {
          labels: labels,
          datasets: datasets,
        },
        labelColors: themeColors.getContrastColor(),
      });
    }
  }

  calculateLevelChartIteration(): void {
    if (!this.levelId && this.levels && this.steps) {
      const filter = (item) => item.parameter.step === GameStep.Play;
      const labels: string[] = this.levels.map((level) => level.name);
      const datasets = calculateChartPerIteration(
        this.steps,
        this.levels,
        this.replayColors,
        (item) => item.parameter.replayCount,
        (item, level) => item.ideaId === level.id,
        filter
      );
      this.barChartDataList.push({
        title: this.$t('module.playing.findit.statistic.level'),
        data: {
          labels: labels,
          datasets: datasets,
        },
        labelColors: themeColors.getContrastColor(),
      });
    }
  }

  calculateStarsChart(): void {
    if (this.steps) {
      const filter = (item) =>
        item.parameter.step === GameStep.Play &&
        (!this.levelId || item.ideaId === this.levelId);
      const labels: string[] = [
        '-',
        '\uf005',
        '\uf005\uf005',
        '\uf005\uf005\uf005',
      ];
      const datasets = calculateChartPerIteration(
        this.steps,
        [...Array(4).keys()],
        this.replayColors,
        (item) => item.parameter.replayCount,
        (item, stars) => item.parameter.stars === stars,
        filter
      );
      this.barChartDataList.push({
        title: this.$t('module.playing.findit.statistic.rating'),
        data: {
          labels: labels,
          datasets: datasets,
        },
        labelColors: themeColors.getContrastColor(),
      });
    }
  }

  calculateAvatarChart(gameStep: GameStep): void {
    if (this.steps) {
      const filter = (item) =>
        item.parameter.step === gameStep &&
        (!this.levelId || item.ideaId === this.levelId);
      const participants = this.steps
        .filter((item) => filter(item))
        .map((item) => item.avatar)
        .filter(
          (value, index, array) =>
            array.findIndex(
              (item) =>
                item.color === value.color && item.symbol === value.symbol
            ) === index
        );
      const labels: string[] = participants.map(
        (participant) => AvatarUnicode[participant.symbol]
      );
      const labelColors: string[] = participants.map(
        (participant) => participant.color
      );
      const datasets = calculateChartPerIteration(
        this.steps,
        participants,
        this.replayColors,
        (item) => item.parameter.replayCount,
        (item, participant) =>
          item.avatar.color === participant.color &&
          item.avatar.symbol === participant.symbol,
        filter
      );
      this.barChartDataList.push({
        title: this.$t(`module.playing.findit.statistic.${gameStep}`),
        data: {
          labels: labels,
          datasets: datasets,
        },
        labelColors: labelColors,
      });
    }
  }

  calculateTimeChart(): void {
    if (this.steps) {
      const filter = (item) =>
        item.parameter.step === GameStep.Play &&
        (!this.levelId || item.ideaId === this.levelId);
      const labels = this.steps
        .filter((item) => filter(item))
        .map((item) => Math.round(item.parameter.time / 1000))
        .filter((value, index, array) => array.indexOf(value) === index)
        .sort((a, b) => a - b);
      const datasets = calculateChartPerIteration(
        this.steps,
        labels,
        this.replayColors,
        (item) => item.parameter.replayCount,
        (item, time) => Math.round(item.parameter.time / 1000) === time,
        filter
      );
      this.barChartDataList.push({
        title: this.$t('module.playing.findit.statistic.time'),
        data: {
          labels: labels,
          datasets: datasets,
        },
        labelColors: themeColors.getContrastColor(),
      });
    }
  }

  calculateItemChart(gameStep: GameStep): void {
    if (this.steps) {
      const itemList: { item: placeable.PlaceableBase; index: number }[] = [];
      for (const step of this.steps.filter(
        (item) =>
          (!this.levelId || item.ideaId === this.levelId) &&
          item.parameter.step === gameStep &&
          item.parameter.itemList
      )) {
        itemList.push(
          ...step.parameter.itemList.map((item, index) => {
            return {
              item: item,
              index: index,
            };
          })
        );
      }
      const labels = itemList
        .map((item) => item.item.name)
        .filter((value, index, array) => array.indexOf(value) === index)
        .sort();
      const colorCount = Math.max(...itemList.map((item) => item.index + 1));
      const colors =
        this.colorList.length > colorCount
          ? this.colorList
          : getRandomColorList(colorCount);
      const datasets = calculateChartPerIteration(
        itemList,
        labels,
        colors,
        (item) => item.index,
        (item, label) => item.item.name === label
      );
      this.barChartDataList.push({
        title: this.$t(`module.playing.findit.statistic.item.${gameStep}`),
        data: {
          labels: labels,
          datasets: datasets,
        },
        labelColors: themeColors.getContrastColor(),
      });
    }
  }

  calculateItemCountChart(gameStep: GameStep): void {
    if (this.steps) {
      const filter = (item) =>
        item.parameter.step === gameStep &&
        item.parameter.itemList &&
        (!this.levelId || item.ideaId === this.levelId);
      const labels = this.steps
        .filter((item) => filter(item))
        .map((item) => item.parameter.itemList.length)
        .filter((value, index, array) => array.indexOf(value) === index)
        .sort((a, b) => a - b);
      const datasets = calculateChartPerIteration(
        this.steps,
        labels,
        this.replayColors,
        (item) => item.parameter.replayCount,
        (item, count) => item.parameter.itemList.length === count,
        filter
      );
      this.barChartDataList.push({
        title: this.$t(`module.playing.findit.statistic.itemCount.${gameStep}`),
        data: {
          labels: labels,
          datasets: datasets,
        },
        labelColors: themeColors.getContrastColor(),
      });
    }
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateLevels);
    cashService.deregisterAllGet(this.updateIterationSteps);
    cashService.deregisterAllGet(this.updateTask);
  }

  unmounted(): void {
    this.deregisterAll();
  }
}
</script>
