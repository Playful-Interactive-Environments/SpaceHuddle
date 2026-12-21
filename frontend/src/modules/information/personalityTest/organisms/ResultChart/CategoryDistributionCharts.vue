<template>
  <div v-if="stages.length > 0" class="categoryDistribution">
    <p class="categoryDistribution__intro">
      {{
        $t(
          scoreSource === 'points'
            ? 'module.information.personalityTest.statistic.categoryIntroPoints'
            : 'module.information.personalityTest.statistic.categoryIntro'
        )
      }}
    </p>
    <div
      class="categoryDistribution__grid"
      :class="{
        'categoryDistribution__grid--single': categoryList.length === 1,
      }"
    >
      <div
        v-for="category in categoryList"
        :key="category.resultType"
        class="categoryDistribution__item"
      >
        <h3 class="categoryDistribution__title">{{ category.title }}</h3>
        <p class="categoryDistribution__subtitle">
          {{
            $t(
              scoreSource === 'points'
                ? 'module.information.personalityTest.statistic.summaryDistance'
                : 'module.information.personalityTest.statistic.summary',
              {
                count: category.participantCount,
                average: category.average,
              }
            )
          }}
        </p>
        <div class="categoryDistribution__chart">
          <Bar
            :data="category.chartData"
            :options="chartOptions"
            :plugins="chartPlugins"
          />
        </div>
      </div>
    </div>
  </div>
</template>

<script lang="ts">
import '@/utils/chartSetup';
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { Bar } from 'vue-chartjs';
import { Chart, ChartData, Plugin } from 'chart.js';
import { TaskParticipantState } from '@/types/api/TaskParticipantState';
import * as themeColors from '@/utils/themeColors';
import * as cashService from '@/services/cash-service';
import * as quizService from '@/services/quiz-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { getResultTypeList } from '@/modules/information/personalityTest/types/ResultType';
import {
  getScoreStageIndex,
  getShoppingDistanceStages,
  getShoppingTypeDistance,
  getShoppingTypeRanges,
  getScoreStages,
  getStateResultTypeValues,
  getScoreRange,
  ScoreStage,
} from '@/modules/information/personalityTest/types/ScoreStage';

interface CategoryDistribution {
  resultType: string;
  title: string;
  participantCount: number;
  average: string;
  chartData: ChartData<'bar'>;
}

/**
 * One histogram per result type: how many participants are in which score stage.
 * Anonymous, only counts are shown.
 */
/* eslint-disable @typescript-eslint/no-explicit-any*/
@Options({
  components: { Bar },
})
class CategoryDistributionCharts extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ required: true }) readonly test!: string;

  stages: ScoreStage[] = [];
  categoryList: CategoryDistribution[] = [];
  maxCount = 1;
  lastResult: TaskParticipantState[] = [];

  get contrastColor(): string {
    return themeColors.getContrastColor();
  }

  getStageLabel(stage: ScoreStage): string | string[] {
    const range =
      stage.min === stage.max ? `${stage.min}` : `${stage.min} – ${stage.max}`;
    // shopping distance: "inside the range" needs no number
    if (stage.labelKey && this.scoreSource === 'points')
      return this.$t(stage.labelKey);
    return stage.labelKey ? [this.$t(stage.labelKey), range] : range;
  }

  get chartOptions(): any {
    return {
      maintainAspectRatio: false,
      responsive: true,
      animation: { duration: 0 },
      layout: { padding: { top: 18 } },
      scales: {
        x: {
          grid: { display: false },
          ticks: { color: this.contrastColor, autoSkip: false },
          title: {
            display: this.scoreSource === 'points',
            text: this.$t(
              'module.information.personalityTest.statistic.distanceAxis'
            ),
            color: this.contrastColor,
          },
        },
        y: {
          beginAtZero: true,
          max: this.maxCount,
          ticks: { color: this.contrastColor, precision: 0, stepSize: 1 },
          title: {
            display: true,
            text: this.$t(
              'module.information.personalityTest.statistic.participantCount'
            ),
            color: this.contrastColor,
          },
        },
      },
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            title: (items: any[]) => {
              const label = items[0]?.label;
              if (Array.isArray(label)) return `${label[0]} (${label[1]})`;
              return label ?? '';
            },
            label: (item: any) =>
              this.$t('module.information.personalityTest.statistic.tooltip', {
                count: item.raw,
              }),
          },
        },
      },
    };
  }

  /** Writes the count on top of each bar and separates the negative stage from the positive ones. */
  get chartPlugins(): Plugin<'bar'>[] {
    const contrastColor = this.contrastColor;
    const hasNegativeStage = this.stages.some((stage) => stage.negative);
    return [
      {
        id: 'categoryDistributionLabels',
        afterDatasetsDraw: (chart: Chart<'bar'>) => {
          const ctx = chart.ctx;
          const meta = chart.getDatasetMeta(0);
          const data = chart.data.datasets[0]?.data ?? [];
          ctx.save();
          ctx.fillStyle = contrastColor;
          ctx.textAlign = 'center';
          ctx.textBaseline = 'bottom';
          ctx.font = 'bold 12px Helvetica, Arial, sans-serif';
          meta.data.forEach((bar: any, index: number) => {
            const value = data[index] as number;
            if (value > 0) ctx.fillText(`${value}`, bar.x, bar.y - 2);
          });
          if (hasNegativeStage && meta.data.length > 1) {
            const x = (meta.data[0].x + meta.data[1].x) / 2;
            const { top, bottom } = chart.chartArea;
            ctx.strokeStyle = contrastColor;
            ctx.lineWidth = 1;
            ctx.setLineDash([4, 3]);
            ctx.beginPath();
            ctx.moveTo(x, top);
            ctx.lineTo(x, bottom);
            ctx.stroke();
          }
          ctx.restore();
        },
      },
    ];
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateState);
  }

  @Watch('test', { immediate: true })
  onTestChanged(): void {
    this.stages =
      this.scoreSource === 'points'
        ? getShoppingDistanceStages()
        : getScoreStages(this.test);
    this.updateState(this.lastResult);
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

  /** shopping: one chart per type with the real total points of all participants */
  get scoreSource(): string {
    return getScoreRange(this.test)?.source ?? 'resultTypeValues';
  }

  /**
   * Collects the values per chart: one chart per result type. Shopping has no value per
   * type: each type chart shows the distance of the total points to the point range of
   * the type (0 = inside the range).
   */
  collectValues(result: TaskParticipantState[]): { [key: string]: number[] } {
    const values: { [key: string]: number[] } = {};
    if (this.scoreSource === 'points') {
      const points: number[] = [];
      for (const state of result) {
        const value = parseFloat(state.parameter?.points);
        if (!isNaN(value)) points.push(value);
      }
      for (const resultType of getResultTypeList(this.test))
        values[resultType] = points.map((value) =>
          getShoppingTypeDistance(resultType, value)
        );
      return values;
    }
    const resultTypeList = getResultTypeList(this.test);
    for (const resultType of resultTypeList) values[resultType] = [];
    for (const state of result) {
      const resultTypeValues = getStateResultTypeValues(
        this.test,
        state.parameter
      );
      if (!resultTypeValues) continue;
      for (const resultType of resultTypeList) {
        const value = resultTypeValues[resultType];
        if (typeof value === 'number') values[resultType].push(value);
      }
    }
    return values;
  }

  getChartTitle(key: string): string {
    if (this.scoreSource === 'points') {
      const range = getShoppingTypeRanges().find(
        (item) => item.resultType === key
      );
      const name = this.$t(
        `module.information.personalityTest.${this.test}.result.${key}.name`
      );
      return range
        ? `${name} (${range.min} – ${range.max} ${this.$t(
            'module.information.personalityTest.statistic.points'
          )})`
        : name;
    }
    return this.$t(
      `module.information.personalityTest.${this.test}.result.${key}.name`
    );
  }

  updateState(result: TaskParticipantState[]): void {
    this.lastResult = result;
    const values = this.collectValues(result);

    let maxCount = 1;
    this.categoryList = Object.keys(values).map((resultType) => {
      const stages = this.stages;
      const counts = stages.map(() => 0);
      for (const value of values[resultType]) {
        const index = getScoreStageIndex(stages, value);
        if (index >= 0) counts[index]++;
      }
      maxCount = Math.max(maxCount, ...counts);
      const sum = values[resultType].reduce((a, b) => a + b, 0);
      const average = values[resultType].length
        ? (sum / values[resultType].length).toLocaleString(this.$i18n.locale, {
            maximumFractionDigits: 1,
          })
        : '–';
      return {
        resultType,
        title: this.getChartTitle(resultType),
        participantCount: values[resultType].length,
        average,
        chartData: {
          labels: stages.map((stage) => this.getStageLabel(stage)),
          datasets: [
            {
              data: counts,
              borderRadius: 5,
              borderSkipped: false,
              backgroundColor: stages.map((stage) => stage.color),
            },
          ],
        },
      };
    });
    // same y scale for all categories so they can be compared, with headroom for the count labels
    this.maxCount = maxCount + 1;
  }
}

export default CategoryDistributionCharts;
</script>

<style lang="scss" scoped>
.categoryDistribution {
  margin-top: 2rem;
}

.categoryDistribution__intro {
  color: var(--color-dark-contrast);
  margin-bottom: 1rem;
}

.categoryDistribution__grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr));
  gap: 1.5rem;
}

.categoryDistribution__grid--single {
  grid-template-columns: minmax(18rem, 40rem);
}

.categoryDistribution__item {
  min-width: 0;
}

.categoryDistribution__title {
  font-weight: var(--font-weight-bold);
  color: var(--color-dark-contrast);
  margin: 0;
}

.categoryDistribution__subtitle {
  font-size: var(--font-size-small);
  color: var(--color-dark-contrast);
  opacity: 0.8;
  margin: 0 0 0.5rem;
}

.categoryDistribution__chart {
  position: relative;
  height: 14rem;
}
</style>
