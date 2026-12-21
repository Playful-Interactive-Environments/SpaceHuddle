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
          duration: 2000,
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
      v-else-if="test"
      id="chartRef"
      ref="chartRef"
      :data="chartData"
      :options="{
        maintainAspectRatio: false,
        responsive: true,
        scales: {
          x: {
            min: minCount - 0.5,
            max: maxCount + 0.5,
            title: {
              display: true,
              text: $t(
                `module.information.personalityTest.${test}.participant.secondary`
              ),
            },
            afterBuildTicks: setTypeTicks,
            ticks: {
              color: contrastColor,
              precision: 0,
              stepSize: 1,
              autoSkip: false,
              callback: (value, index) => getResultTypeName(value),
            },
          },
          y: {
            min: minCount - 0.5,
            max: maxCount + 0.5,
            title: {
              display: true,
              text: $t(
                `module.information.personalityTest.${test}.participant.primary`
              ),
            },
            afterBuildTicks: setTypeTicks,
            ticks: {
              color: contrastColor,
              precision: 0,
              stepSize: 1,
              autoSkip: false,
              callback: (value, index) => getResultTypeName(value),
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
                  return `${getResultTypeName(
                    context[0].raw.y
                  )} / ${getResultTypeName(context[0].raw.x)}`;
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
import Color from 'colorjs.io';
import {
  formatWeightedCount,
  getBubbleRadius,
  getClassWeights,
  getResultTypeList,
} from '@/modules/information/personalityTest/types/ResultType';
import { getStateResultTypeValues } from '@/modules/information/personalityTest/types/ScoreStage';

@Options({
  components: {
    Bar,
    Bubble,
  },
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
class ResultTypeValuesChart extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: false }) readonly showAll!: boolean;
  @Prop({ default: false }) readonly showDetails!: boolean;
  @Prop({ default: 'big5' }) readonly test!: string;

  chartData: any = {
    labels: [],
    datasets: [],
  };

  get contrastColor(): string {
    return themeColors.getContrastColor();
  }

  /** one tick per type on both axes of the primary / secondary grid (fresh objects per axis) */
  setTypeTicks(axis: { ticks: { value: number }[] }): void {
    const count = this.ResultTypeList.length;
    if (count > 0)
      axis.ticks = Array.from({ length: count }, (_, i) => ({ value: i }));
  }

  get chartHeight(): number {
    const headHeight = 5;
    const itemHeight = 3;
    // primary / secondary grid: one row per type plus room for the rotated axis labels
    if (this.showDetails)
      return this.ResultTypeList.length * itemHeight + 2 * headHeight;
    const calcHeight = this.chartData.labels.length * itemHeight + headHeight;
    const minHeight = headHeight + itemHeight * 2;
    if (calcHeight < minHeight) return minHeight;
    return calcHeight;
  }

  get ResultTypeList(): string[] {
    return getResultTypeList(this.test);
  }

  get minCount(): number {
    return 0;
  }

  get maxCount(): number {
    return this.ResultTypeList.length - 1;
  }

  getResultTypeName(index: number): string {
    if (Number.isInteger(index)) {
      return this.$t(
        `module.information.personalityTest.${this.test}.result.${this.ResultTypeList[index]}.name`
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

  formatCount(value: number): string {
    return formatWeightedCount(value, this.$i18n.locale);
  }

  /** weighted rank positions per type (rank distribution chart) */
  resultTypeCount: { [key: string]: number[] } = {};
  primaryCount: { [key: string]: number } = {};
  secondaryCount: { [key: string]: number } = {};
  resultTypeCombinedCount: { [key: string]: { [key: string]: number } } = {};

  /**
   * Adds the weighted classes of one participant: each participant counts 1 per class,
   * split between tied types (see getClassWeights).
   */
  countRanks(values: { [key: string]: number }): void {
    const weights = getClassWeights(values);
    for (const [type, weight] of Object.entries(weights.primary)) {
      if (type in this.primaryCount) this.primaryCount[type] += weight;
    }
    for (const [type, weight] of Object.entries(weights.secondary)) {
      if (type in this.secondaryCount) this.secondaryCount[type] += weight;
    }
    for (const pair of weights.combined) {
      if (
        this.resultTypeCombinedCount[pair.primary]?.[pair.secondary] !==
        undefined
      )
        this.resultTypeCombinedCount[pair.primary][pair.secondary] +=
          pair.weight;
    }
    for (const item of weights.positions) {
      const counts = this.resultTypeCount[item.resultType];
      if (counts && item.position < counts.length)
        counts[item.position] += item.weight;
    }
  }

  updateState(result: TaskParticipantState[]): void {
    for (const resultType of this.ResultTypeList) {
      this.resultTypeCount[resultType] = this.ResultTypeList.map(() => 0);
      this.primaryCount[resultType] = 0;
      this.secondaryCount[resultType] = 0;
      this.resultTypeCombinedCount[resultType] = {};
      for (const resultType2 of this.ResultTypeList) {
        this.resultTypeCombinedCount[resultType][resultType2] = 0;
      }
    }
    for (const state of result) {
      const values = getStateResultTypeValues(this.test, state.parameter);
      if (values) this.countRanks(values);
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
      const resultTypeList = this.ResultTypeList;
      const data: { x: number; y: number; r: number; v: number }[] = [];
      for (let i = 0; i < resultTypeList.length; i++) {
        const resultType1 = resultTypeList[i];
        for (let j = 0; j < resultTypeList.length; j++) {
          const resultType2 = resultTypeList[j];
          const value = this.resultTypeCombinedCount[resultType1][resultType2];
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
      for (let i = this.minCount; i <= this.maxCount; i++) {
        const color = color1.mix(color2, (1 / this.maxCount) * i, {
          space: 'lch',
          outputSpace: 'srgb',
        }) as any;
        const hexColor = color.toString({ format: 'hex', collapse: false });
        rateColors.push(hexColor);
      }

      for (let i = 0; i < this.ResultTypeList.length; i++) {
        datasets.push({
          label: i + 1,
          data: Object.keys(this.resultTypeCount).map(
            (item) => this.resultTypeCount[item][i]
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
          label: this.$t(
            `module.information.personalityTest.${this.test}.participant.primary`
          ),
          data: Object.keys(this.resultTypeCount).map(
            (item) => this.primaryCount[item]
          ),
          borderRadius: 5,
          borderSkipped: false,
          backgroundColor: themeColors.getGreenColor(),
          color: themeColors.getContrastColor(),
        },
        {
          label: this.$t(
            `module.information.personalityTest.${this.test}.participant.secondary`
          ),
          data: Object.keys(this.resultTypeCount).map(
            (item) => this.secondaryCount[item]
          ),
          borderRadius: 5,
          borderSkipped: false,
          backgroundColor: themeColors.getYellowColor(),
          color: themeColors.getContrastColor(),
        }
      );
    }
    return {
      labels: Object.keys(this.resultTypeCount).map((item) =>
        this.$t(
          `module.information.personalityTest.${this.test}.result.${item}.name`
        )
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

export default ResultTypeValuesChart;
</script>

<style lang="scss" scoped>
.chartContainer {
  width: 100%;
}
</style>
