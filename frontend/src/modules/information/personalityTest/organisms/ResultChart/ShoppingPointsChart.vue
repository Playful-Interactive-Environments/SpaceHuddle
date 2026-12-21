<template>
  <div class="shoppingPoints">
    <p class="shoppingPoints__intro">
      {{ $t('module.information.personalityTest.statistic.pointsChartIntro') }}
    </p>
    <ul class="shoppingPoints__legend">
      <li v-for="range in typeRanges" :key="range.resultType">
        <span
          class="shoppingPoints__swatch"
          :style="{ backgroundColor: range.color }"
        />
        {{ $t(range.labelKey) }}: {{ range.min }} – {{ range.max }}
        {{ $t('module.information.personalityTest.statistic.points') }}
      </li>
    </ul>
    <div class="shoppingPoints__chart">
      <Bar :data="chartData" :options="chartOptions" :plugins="chartPlugins" />
    </div>
    <p class="shoppingPoints__summary">
      {{
        $t('module.information.personalityTest.statistic.summary', {
          count: participantCount,
          average: average,
        })
      }}
    </p>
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
import {
  getScoreRange,
  getShoppingTypeRanges,
  ShoppingTypeRange,
} from '@/modules/information/personalityTest/types/ScoreStage';

/**
 * Shopping: the reached total points (10..50) of all participants as histogram.
 * The point ranges of the types are highlighted as colored bands behind the bars.
 * Anonymous, only counts are shown.
 */
/* eslint-disable @typescript-eslint/no-explicit-any*/
@Options({
  components: { Bar },
})
class ShoppingPointsChart extends Vue {
  @Prop() readonly taskId!: string;

  readonly test = 'shopping';
  counts: number[] = [];
  participantCount = 0;
  average = '–';

  get contrastColor(): string {
    return themeColors.getContrastColor();
  }

  get points(): number[] {
    const range = getScoreRange(this.test);
    if (!range) return [];
    return Array.from(
      { length: range.max - range.min + 1 },
      (_, i) => range.min + i
    );
  }

  get typeRanges(): (ShoppingTypeRange & { color: string })[] {
    const colors = [
      themeColors.getStructuringColor(),
      themeColors.getBrainstormingColor(),
      themeColors.getInformingColor(),
      themeColors.getPlayingColor(),
    ];
    return getShoppingTypeRanges().map((range, index) => ({
      ...range,
      color: colors[index % colors.length].trim(),
    }));
  }

  getTypeColor(points: number): string {
    const range = this.typeRanges.find(
      (item) => points >= item.min && points <= item.max
    );
    return range?.color ?? this.contrastColor;
  }

  get chartData(): ChartData<'bar'> {
    return {
      labels: this.points.map((value) => `${value}`),
      datasets: [
        {
          data: this.counts,
          borderRadius: 3,
          borderSkipped: false,
          backgroundColor: this.points.map((value) => this.getTypeColor(value)),
        },
      ],
    };
  }

  get maxCount(): number {
    return Math.max(1, ...this.counts) + 1;
  }

  get chartOptions(): any {
    return {
      maintainAspectRatio: false,
      responsive: true,
      animation: { duration: 0 },
      layout: { padding: { top: 20 } },
      scales: {
        x: {
          grid: { display: false },
          ticks: {
            color: this.contrastColor,
            autoSkip: false,
            maxRotation: 0,
            // label every 5 points, the type ranges are named in the bands and the legend
            callback: (_: any, index: number) => {
              const value = this.points[index];
              return value % 5 === 0 ? `${value}` : '';
            },
          },
          title: {
            display: true,
            text: this.$t(
              'module.information.personalityTest.statistic.totalPoints'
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
            title: (items: any[]) =>
              `${items[0]?.label} ${this.$t(
                'module.information.personalityTest.statistic.points'
              )}`,
            label: (item: any) =>
              this.$t('module.information.personalityTest.statistic.tooltip', {
                count: item.raw,
              }),
          },
        },
      },
    };
  }

  /** Draws the point range of each type as a colored band with its name behind the bars. */
  get chartPlugins(): Plugin<'bar'>[] {
    const typeRanges = this.typeRanges;
    const points = this.points;
    const contrastColor = this.contrastColor;
    const typeNames = typeRanges.map((range) => this.$t(range.labelKey));
    return [
      {
        id: 'shoppingTypeBands',
        beforeDatasetsDraw: (chart: Chart<'bar'>) => {
          const xScale = chart.scales.x;
          const { top, bottom } = chart.chartArea;
          const ctx = chart.ctx;
          const step = points.length > 1 ? xScale.width / points.length : 0;
          ctx.save();
          typeRanges.forEach((range, index) => {
            const start =
              xScale.getPixelForValue(points.indexOf(range.min)) - step / 2;
            const end =
              xScale.getPixelForValue(points.indexOf(range.max)) + step / 2;
            ctx.globalAlpha = 0.15;
            ctx.fillStyle = range.color;
            ctx.fillRect(start, top, end - start, bottom - top);
            ctx.globalAlpha = 1;
            ctx.strokeStyle = range.color;
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(start, top);
            ctx.lineTo(end, top);
            ctx.stroke();
            ctx.fillStyle = contrastColor;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';
            ctx.font = 'bold 11px Helvetica, Arial, sans-serif';
            ctx.fillText(
              typeNames[index],
              (start + end) / 2,
              top - 4,
              end - start
            );
          });
          ctx.restore();
        },
        afterDatasetsDraw: (chart: Chart<'bar'>) => {
          const ctx = chart.ctx;
          const meta = chart.getDatasetMeta(0);
          const data = chart.data.datasets[0]?.data ?? [];
          ctx.save();
          ctx.fillStyle = contrastColor;
          ctx.textAlign = 'center';
          ctx.textBaseline = 'bottom';
          ctx.font = 'bold 11px Helvetica, Arial, sans-serif';
          meta.data.forEach((bar: any, index: number) => {
            const value = data[index] as number;
            if (value > 0) ctx.fillText(`${value}`, bar.x, bar.y - 2);
          });
          ctx.restore();
        },
      },
    ];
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

  updateState(result: TaskParticipantState[]): void {
    const counts = this.points.map(() => 0);
    const values: number[] = [];
    for (const state of result) {
      const value = parseFloat(state.parameter?.points);
      if (isNaN(value)) continue;
      values.push(value);
      const index = this.points.indexOf(Math.round(value));
      if (index >= 0) counts[index]++;
    }
    this.counts = counts;
    this.participantCount = values.length;
    this.average = values.length
      ? (values.reduce((a, b) => a + b, 0) / values.length).toLocaleString(
          this.$i18n.locale,
          { maximumFractionDigits: 1 }
        )
      : '–';
  }
}

export default ShoppingPointsChart;
</script>

<style lang="scss" scoped>
.shoppingPoints {
  margin-top: 2rem;
  color: var(--color-dark-contrast);
}

.shoppingPoints__intro {
  margin-bottom: 0.5rem;
}

.shoppingPoints__legend {
  display: flex;
  flex-wrap: wrap;
  gap: 0.25rem 1.25rem;
  margin: 0 0 0.75rem;
  padding: 0;
  list-style: none;
  font-size: var(--font-size-small);
}

.shoppingPoints__swatch {
  display: inline-block;
  width: 0.9rem;
  height: 0.9rem;
  margin-right: 0.3rem;
  border-radius: 3px;
  vertical-align: middle;
}

.shoppingPoints__chart {
  position: relative;
  height: 18rem;
}

.shoppingPoints__summary {
  margin-top: 0.25rem;
  font-size: var(--font-size-small);
  opacity: 0.8;
}
</style>
