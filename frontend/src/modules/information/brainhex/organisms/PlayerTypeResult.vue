<template>
  <div class="chartContainer" :style="{ height: `${chartHeight}rem` }">
    <Bar
      v-if="!showDetails"
      id="chartRef"
      ref="chartRef"
      :data="chartData"
      :options="{
        maintainAspectRatio: false,
        responsive: true,
        indexAxis: 'y',
        animation: {
          duration: update ? 0 : 2000,
        },
        scales: {
          y: {
            ticks: {
              color: contrastColor,
              precision: 0,
            },
            grid: {
              display: false,
            },
            stacked: true,
          },
          x: {
            ticks: {
              precision: 0,
            },
            stacked: true,
          },
        },
        plugins: {
          legend: {
            display: true,
            position: 'top',
            align: 'end',
            labels: {
              boxWidth: 30,
              boxHeight: 30,
              color: contrastColor,
            },
          },
          tooltip: {
            callbacks: {
              label: (context) =>
                `${context.dataset.label}: ${formatCount(context.raw)}`,
            },
          },
        },
      }"
    />
    <Bubble
      v-else
      id="chartRef"
      ref="chartRef"
      :data="chartData"
      :options="{
        maintainAspectRatio: false,
        responsive: true,
        scales: {
          x: {
            min: -0.5,
            max: 6.5,
            title: {
              display: true,
              text: $t('module.information.brainhex.participant.secondary'),
            },
            afterBuildTicks: setTypeTicks,
            ticks: {
              color: contrastColor,
              precision: 0,
              stepSize: 1,
              autoSkip: false,
              callback: (value, index) => getPlayTypeName(value),
            },
          },
          y: {
            min: -0.5,
            max: 6.5,
            title: {
              display: true,
              text: $t('module.information.brainhex.participant.primary'),
            },
            afterBuildTicks: setTypeTicks,
            ticks: {
              color: contrastColor,
              precision: 0,
              stepSize: 1,
              autoSkip: false,
              callback: (value, index) => getPlayTypeName(value),
            },
          },
        },
        plugins: {
          legend: {
            display: false,
          },
          tooltip: {
            callbacks: {
              label: (context) => formatCount(context.raw.v),
              title: (context) => {
                if (context[0].raw) {
                  return `${getPlayTypeName(
                    context[0].raw.y
                  )} / ${getPlayTypeName(context[0].raw.x)}`;
                }
                return '';
              },
            },
          },
        },
      }"
    />
  </div>
</template>

<script lang="ts">
import { toRaw } from 'vue';
import '@/utils/chartSetup';
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { Bar, Bubble } from 'vue-chartjs';
import { v4 as uuidv4 } from 'uuid';
import { delay } from '@/utils/wait';
import * as themeColors from '@/utils/themeColors';
import * as cashService from '@/services/cash-service';
import * as quizService from '@/services/quiz-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { TaskParticipantState } from '@/types/api/TaskParticipantState';
import { PlayerType } from '@/modules/information/brainhex/types/PlayerType';
import {
  formatWeightedCount,
  getBubbleRadius,
  getClassWeights,
} from '@/modules/information/personalityTest/types/ResultType';
import Color from 'colorjs.io';

@Options({
  components: {
    Bar,
    Bubble,
  },
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
class PlayerTypeResult extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: false }) readonly update!: boolean;
  @Prop({ default: false }) readonly showException!: boolean;
  @Prop({ default: false }) readonly showAll!: boolean;
  @Prop({ default: false }) readonly showDetails!: boolean;

  chartData: any = {
    labels: [],
    datasets: [],
  };

  get contrastColor(): string {
    return themeColors.getContrastColor();
  }

  /** one tick per type on both axes of the primary / secondary grid (fresh objects per axis) */
  setTypeTicks(axis: { ticks: { value: number }[] }): void {
    const count = Object.values(PlayerType).length;
    if (count > 0)
      axis.ticks = Array.from({ length: count }, (_, i) => ({ value: i }));
  }

  get chartHeight(): number {
    const headHeight = 5;
    const itemHeight = 3;
    // primary / secondary grid: one row per type plus room for the rotated axis labels
    if (this.showDetails)
      return Object.values(PlayerType).length * itemHeight + 2 * headHeight;
    const calcHeight = this.chartData.labels.length * itemHeight + headHeight;
    const minHeight = headHeight + itemHeight * 2;
    if (calcHeight < minHeight) return minHeight;
    return calcHeight;
  }

  getPlayTypeName(index: number): string {
    if (Number.isInteger(index)) {
      const playerTypeList = Object.values(PlayerType);
      return this.$t(
        `module.information.brainhex.enum.playerType.${playerTypeList[index]}`
      );
    }
    return '';
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateState);
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    cashService.deregisterAllGet(this.updateState);
    quizService.registerGetCountedTaskStates(
      this.taskId,
      this.updateState,
      EndpointAuthorisationType.MODERATOR,
      120
    );
  }

  playerTypeCount: { [key: string]: number[] } = {};
  playerTypeCombinedCount: { [key: string]: { [key: string]: number } } = {};
  playerTypeCountHate: { [key: string]: number } = {};

  formatCount(value: number): string {
    return formatWeightedCount(value, this.$i18n.locale);
  }

  primaryCount: { [key: string]: number } = {};
  secondaryCount: { [key: string]: number } = {};

  /**
   * Adds the weighted classes of one participant: each participant counts 1 per class,
   * split between tied types (see getClassWeights). The exception class is the lowest
   * value if it is negative.
   */
  countRanks(values: { [key: string]: number }): void {
    const weights = getClassWeights(values);
    for (const [type, weight] of Object.entries(weights.primary)) {
      if (type in this.primaryCount) this.primaryCount[type] += weight;
    }
    for (const [type, weight] of Object.entries(weights.secondary)) {
      if (type in this.secondaryCount) this.secondaryCount[type] += weight;
    }
    for (const [type, weight] of Object.entries(weights.exception)) {
      if (type in this.playerTypeCountHate)
        this.playerTypeCountHate[type] += weight;
    }
    for (const pair of weights.combined) {
      if (
        this.playerTypeCombinedCount[pair.primary]?.[pair.secondary] !==
        undefined
      )
        this.playerTypeCombinedCount[pair.primary][pair.secondary] +=
          pair.weight;
    }
    for (const item of weights.positions) {
      const counts = this.playerTypeCount[item.resultType];
      if (counts && item.position < counts.length)
        counts[item.position] += item.weight;
    }
  }

  updateState(result: TaskParticipantState[]): void {
    for (const playerType of Object.values(PlayerType)) {
      this.playerTypeCount[playerType] = [0, 0, 0, 0, 0, 0, 0];
      this.playerTypeCountHate[playerType] = 0;
      this.primaryCount[playerType] = 0;
      this.secondaryCount[playerType] = 0;
      this.playerTypeCombinedCount[playerType] = {};
      for (const playerType2 of Object.values(PlayerType)) {
        this.playerTypeCombinedCount[playerType][playerType2] = 0;
      }
    }
    for (const state of result) {
      if (state.parameter.playerTypeValues) {
        this.countRanks(state.parameter.playerTypeValues);
      }
    }
    if (this.resultData) {
      this.chartData.labels = this.resultData.labels;
      this.chartData.datasets = this.resultData.datasets;
      this.updateChart();
    }
  }

  get resultData(): any {
    const datasets: any[] = [];
    if (this.showDetails) {
      /*const randomColors = getRandomColorList(7);
      let index = 0;
      for (const playerType of Object.values(PlayerType)) {
        datasets.push({
          label: this.$t(
            `module.information.brainhex.enum.playerType.${playerType}`
          ),
          data: Object.keys(this.playerTypeCombinedCount).map(
            (item) => this.playerTypeCombinedCount[item][playerType]
          ),
          borderRadius: 5,
          borderSkipped: false,
          backgroundColor: randomColors[index],
          color: themeColors.getContrastColor(),
        });
        index++;
      }*/
      const playerTypeList = Object.values(PlayerType);
      const data: { x: number; y: number; r: number; v: number }[] = [];
      for (let i = 0; i < playerTypeList.length; i++) {
        const playerType1 = playerTypeList[i];
        for (let j = 0; j < playerTypeList.length; j++) {
          const playerType2 = playerTypeList[j];
          const value = this.playerTypeCombinedCount[playerType1][playerType2];
          if (value) {
            data.push({
              x: j,
              y: i,
              r: getBubbleRadius(value),
              v: value,
            });
          }
        }
      }
      datasets.push({
        data: data,
        borderRadius: 5,
        borderColor: themeColors.getYellowColor(),
        backgroundColor: themeColors.convertToRGBA(
          themeColors.getYellowColor(),
          0.5
        ),
        color: themeColors.getContrastColor(),
      });
    } else if (this.showAll) {
      const rateColors: string[] = [];
      const color1 = new Color(themeColors.getGreenColor());
      const color2 = new Color(themeColors.getRedColor());
      const min = 0;
      const max = 6;
      for (let i = min; i <= max; i++) {
        const color = color1.mix(color2, (1 / max) * i, {
          space: 'lch',
          outputSpace: 'srgb',
        }) as any;
        const hexColor = color.toString({ format: 'hex', collapse: false });
        rateColors.push(hexColor);
      }

      for (let i = 0; i < Object.keys(PlayerType).length; i++) {
        datasets.push({
          label: i + 1,
          data: Object.keys(this.playerTypeCount).map(
            (item) => this.playerTypeCount[item][i]
          ),
          borderRadius: 5,
          borderSkipped: false,
          backgroundColor: rateColors[i],
          color: themeColors.getContrastColor(),
        });
      }
    } else {
      datasets.push(
        {
          label: this.$t('module.information.brainhex.participant.primary'),
          data: Object.keys(this.playerTypeCount).map(
            (item) => this.primaryCount[item]
          ),
          borderRadius: 5,
          borderSkipped: false,
          backgroundColor: themeColors.getGreenColor(),
          color: themeColors.getContrastColor(),
        },
        {
          label: this.$t('module.information.brainhex.participant.secondary'),
          data: Object.keys(this.playerTypeCount).map(
            (item) => this.secondaryCount[item]
          ),
          borderRadius: 5,
          borderSkipped: false,
          backgroundColor: themeColors.getYellowColor(),
          color: themeColors.getContrastColor(),
        }
      );
      if (this.showException) {
        datasets.push({
          label: this.$t('module.information.brainhex.participant.exception'),
          data: Object.keys(this.playerTypeCount).map(
            (item) => this.playerTypeCountHate[item]
          ),
          borderRadius: 5,
          borderSkipped: false,
          backgroundColor: themeColors.getRedColor(),
          color: themeColors.getContrastColor(),
        });
      }
    }
    return {
      labels: Object.keys(this.playerTypeCount).map((item) =>
        this.$t(`module.information.brainhex.enum.playerType.${item}`)
      ),
      datasets: datasets,
    };
  }

  lastUpdateCall = '';
  async updateChart(): Promise<void> {
    const uuid = uuidv4();
    this.lastUpdateCall = uuid;
    await delay(100);
    if (uuid === this.lastUpdateCall) {
      if (this.$refs.chartRef) {
        const chartRef = this.$refs.chartRef as any;
        if (chartRef.chart) {
          chartRef.chart.data = toRaw(this.chartData);
          chartRef.chart.update();
        }
      }
    }
  }
}

export default PlayerTypeResult;
</script>

<style lang="scss" scoped>
.chartContainer {
  width: 100%;
}
</style>
