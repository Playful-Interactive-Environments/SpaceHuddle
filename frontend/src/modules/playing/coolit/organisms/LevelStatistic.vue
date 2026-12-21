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
import '@/utils/chartSetup';
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import { Bar } from 'vue-chartjs';
import * as taskParticipantService from '@/services/task-participant-service';
import { TaskParticipantIterationStep } from '@/types/api/TaskParticipantIterationStep';
import type { ChartData, ChartDataset } from 'chart.js';
import * as levelService from '@/services/level-service';
import * as taskService from '@/services/task-service';
import { Level } from '@/types/api/Level';
import { Task } from '@/types/api/Task';
import { filterCounted } from '@/utils/moderatorData';
import { AvatarUnicode } from '@/types/enum/AvatarUnicode';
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
class LevelStatistic extends Vue {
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
    const accuracyTime = 10;
    const accuracyMolecule = 5;
    this.barChartDataList = [];
    if (!this.levelId) {
      this.calculateLevelChartPerState();
      this.calculateLevelChartIteration();
    }
    this.calculateStarsChart();
    this.calculateAvatarChart();
    this.calculateStateParameterChartPerLevel(
      'normalisedTime',
      (value) => {
        const count = value / 1000;
        if (count > 120) return 120;
        return Math.round(count / accuracyTime) * accuracyTime;
      },
      'time'
    );
    this.calculateStateParameterChartPerLevel(
      'normalisedTime',
      (value) => {
        const count = (value / 60000) * 100;
        if (count > 200) return 200;
        return Math.round(count / accuracyTime) * accuracyTime;
      },
      'winPoints'
    );
    this.calculateStateParameterChartPerLevel(
      'temperatureRise',
      (value) => `${value} °C`,
      null,
      false
    );
    this.calculateStateParameterChartPerTemperatureRise(
      'moleculeHitCount',
      (value) => {
        if (value > 40) return 40;
        return Math.round(value / accuracyMolecule) * accuracyMolecule;
      }
    );
    this.calculateStateParameterChartPerTemperatureRise(
      'moleculeState',
      (value) => {
        const count = Object.values(value).reduce(
          (sum, item: any) => sum + item.movedCount,
          0
        ) as number;
        if (count > 30) return 30;
        return Math.round(count / accuracyMolecule) * accuracyMolecule;
      },
      'moleculeMovedCount'
    );
    this.calculateStateParameterChartPerTemperatureRise(
      'moleculeState',
      (value) => {
        const count = Object.values(value).reduce(
          (sum, item: any) => sum + item.decreaseCount,
          0
        ) as number;
        if (count > 20) return 20;
        return Math.round(count / accuracyMolecule) * accuracyMolecule;
      },
      'moleculeDecreaseCount'
    );
    this.calculateStateParameterChartPerLevel('obstacleHitCount', (value) => {
      if (value > 50) return 50;
      return Math.round(value / accuracyMolecule) * accuracyMolecule;
    });
    this.calculateStateParameterChartPerLevel('regionHitCount', (value) => {
      if (value > 20) return 20;
      return Math.round(value / accuracyMolecule) * accuracyMolecule;
    });
    this.calculateStateParameterChartPerLevel('rayCount', (value) => {
      if (value > 60) return 60;
      return Math.round(value / accuracyMolecule) * accuracyMolecule;
    });
    this.calculateStateParameterChartPerLevel('temperature', (value) => {
      if (value > 50) return 50;
      return Math.round(value / accuracyMolecule) * accuracyMolecule;
    });
  }

  calculateLevelChartPerState(): void {
    if (!this.levelId && this.levels && this.steps) {
      const labels: string[] = this.levels.map((level) => level.name);
      const datasets = calculateChartPerParameter(
        this.steps,
        Object.values(LevelWorkflowType),
        this.levels,
        this.replayColors,
        (item, parameter) =>
          (item.parameter.state ?? LevelWorkflowType.approved) === parameter,
        (item, level) => item.ideaId === level.id
      );
      this.barChartDataList.push({
        title: this.$t('module.playing.coolit.statistic.level'),
        data: {
          labels: labels,
          datasets: datasets,
        },
        labelColors: themeColors.getContrastColor(),
      });
    }
  }

  calculateStateParameterChartPerLevel(
    parameter: string,
    convert: ((value: any) => any) | null = null,
    title: string | null = null,
    rangeLabel = true
  ): void {
    if (this.levels && this.steps) {
      const filter = (item) =>
        (!this.levelId || item.ideaId === this.levelId) && item.parameter.state;
      const labels: number[] = this.steps
        .filter(
          (item) =>
            filter(item) && item.parameter.state[parameter] !== undefined
        )
        .map((idea) =>
          convert
            ? convert(idea.parameter.state[parameter])
            : idea.parameter.state[parameter]
        )
        .filter((value, index, array) => array.indexOf(value) === index)
        .sort((a, b) => a - b);
      let datasets: ChartDataset[] = [];
      if (this.levelId) {
        datasets = calculateChartPerIteration(
          this.steps,
          labels,
          this.replayColors,
          (item) => item.parameter.replayCount,
          (item, value) =>
            (convert
              ? convert(item.parameter.state[parameter])
              : item.parameter.state[parameter]) === value,
          filter
        );
      } else {
        datasets = calculateChartPerParameter(
          this.steps,
          this.levels,
          labels,
          this.replayColors,
          (item, value) => item.ideaId === value.id,
          (item, value) =>
            (convert
              ? convert(item.parameter.state[parameter])
              : item.parameter.state[parameter]) === value,
          filter,
          (list) => list.length,
          (value) => value.name
        );
      }
      let displayLabels: (number | string)[] = labels;
      if (rangeLabel) {
        displayLabels = labels.map((item, index) =>
          index < labels.length - 1
            ? `${item} - ${labels[index + 1] - 1}`
            : `>= ${item}`
        );
      }
      this.barChartDataList.push({
        title: this.$t(`module.playing.coolit.statistic.${title ?? parameter}`),
        data: {
          labels: displayLabels,
          datasets: datasets,
        },
        labelColors: themeColors.getContrastColor(),
      });
    }
  }

  calculateStateParameterChartPerTemperatureRise(
    parameter: string,
    convert: ((value: any) => any) | null = null,
    title: string | null = null
  ): void {
    if (this.levels && this.steps) {
      const filter = (item) =>
        (!this.levelId || item.ideaId === this.levelId) && item.parameter.state;
      const labels: number[] = this.steps
        .filter(
          (item) =>
            filter(item) && item.parameter.state[parameter] !== undefined
        )
        .map((idea) =>
          convert
            ? convert(idea.parameter.state[parameter])
            : idea.parameter.state[parameter]
        )
        .filter((value, index, array) => array.indexOf(value) === index)
        .sort((a, b) => a - b);
      const legend = this.steps
        .filter(
          (item) =>
            filter(item) && item.parameter.state[parameter] !== undefined
        )
        .map((idea) => idea.parameter.state.temperatureRise)
        .filter((value, index, array) => array.indexOf(value) === index)
        .sort((a, b) => a - b);
      const datasets = calculateChartPerParameter(
        this.steps,
        legend,
        labels,
        this.replayColors,
        (item, value) => item.parameter.state.temperatureRise === value,
        (item, value) =>
          (convert
            ? convert(item.parameter.state[parameter])
            : item.parameter.state[parameter]) === value,
        filter,
        (list) => list.length,
        (parameter) => `${parameter} °C`
      );
      this.barChartDataList.push({
        title: this.$t(`module.playing.coolit.statistic.${title ?? parameter}`),
        data: {
          labels: labels.map((item, index) =>
            index < labels.length - 1
              ? `${item} - ${labels[index + 1] - 1}`
              : `>= ${item}`
          ),
          datasets: datasets,
        },
        labelColors: themeColors.getContrastColor(),
      });
    }
  }

  calculateLevelChartIteration(): void {
    if (!this.levelId && this.levels && this.steps) {
      const labels: string[] = this.levels.map((level) => level.name);
      const datasets = calculateChartPerIteration(
        this.steps,
        this.levels,
        this.replayColors,
        (item) => item.parameter.replayCount,
        (item, level) => item.ideaId === level.id
      );
      this.barChartDataList.push({
        title: this.$t('module.playing.coolit.statistic.level'),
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
      const filter = (item) => !this.levelId || item.ideaId === this.levelId;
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
        title: this.$t('module.playing.coolit.statistic.rating'),
        data: {
          labels: labels,
          datasets: datasets,
        },
        labelColors: themeColors.getContrastColor(),
      });
    }
  }

  calculateAvatarChart(): void {
    if (this.steps) {
      const filter = (item) => !this.levelId || item.ideaId === this.levelId;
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
        title: this.$t(`module.playing.coolit.statistic.avatar`),
        data: {
          labels: labels,
          datasets: datasets,
        },
        labelColors: labelColors,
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

export default LevelStatistic;
</script>
