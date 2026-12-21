<template>
  <div class="chartContainer" :style="{ height: `${chartHeight}rem` }">
    <Bar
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
          x: {
            ticks: {
              color: contrastColor,
              precision: 0,
            },
            grid: {
              display: false,
            },
            stacked: true,
          },
          // answer axis (yAxisID '1'): correct and incorrect in one bar per answer
          '1': {
            stacked: true,
          },
        },
        plugins: {
          legend: {
            display: showLegend && chartData.datasets.length > 1,
            position: 'top',
            align: 'end',
            labels: {
              boxWidth: 30,
              boxHeight: 30,
              color: contrastColor,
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
import { Bar } from 'vue-chartjs';
import {
  QuestionResult,
  QuestionType,
} from '@/modules/information/quiz/types/Question';
import Color from 'colorjs.io';
import { v4 as uuidv4 } from 'uuid';
import { delay } from '@/utils/wait';
import * as themeColors from '@/utils/themeColors';

type ResultColumn = 'ratingSum' | 'detailRatingSum' | 'countParticipant';

interface ChartLegend {
  color: string;
  name: string;
  condition: (result: QuestionResult) => boolean;
}

@Options({
  components: {
    Bar,
  },
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
class QuizResult extends Vue {
  @Prop({ default: [] }) readonly results!: QuestionResult[];
  @Prop({ default: false }) readonly update!: boolean;
  @Prop({ default: QuestionType.MULTIPLECHOICE })
  readonly questionType!: QuestionType;
  @Prop({ default: 'detailRatingSum' }) readonly resultColumn!: ResultColumn;
  @Prop({ default: true }) readonly showLegend!: true;

  QuestionType = QuestionType;

  chartData: any = {
    labels: [],
    datasets: [],
  };
  labelLineLimit = 2;

  get contrastColor(): string {
    return themeColors.getContrastColor();
  }

  get chartHeight(): number {
    const headHeight = 5;
    const itemHeight = 3;
    const calcHeight = this.chartData.labels.length * itemHeight + headHeight;
    const minHeight = headHeight + itemHeight * 2;
    if (calcHeight < minHeight) return minHeight;
    return calcHeight;
  }

  get legend(): ChartLegend[] {
    const legend: ChartLegend[] = [];
    if (this.questionType === QuestionType.ORDER) {
      const color1 = new Color(themeColors.getGreenColor());
      const color2 = new Color(themeColors.getRedColor());
      const orders = this.results.map((result) => result.order);
      const min = orders.length > 0 ? Math.min(...orders) : 0;
      const max =
        orders.length > 0 ? Math.max(...orders) : this.results.length - 1;
      for (let i = min; i <= max; i++) {
        const color = color1.mix(color2, (1 / max) * i, {
          space: 'lch',
          outputSpace: 'srgb',
        }) as any;
        const hexColor = color.toString({ format: 'hex', collapse: false });
        legend.push({
          color: hexColor,
          name: (i + 1).toString(),
          condition: (result) => result.rating === i,
        });
      }
    } else {
      const labelResult = (this as any).$t(
        'module.information.quiz.publicScreen.chartDataLabelResult'
      );
      legend.push({
        color: themeColors.getYellowColor(),
        name: labelResult,
        condition: () => true,
      });
    }
    return legend;
  }

  async mounted(): Promise<void> {
    if (this.resultData) {
      this.chartData.labels = this.resultData.labels;
      this.chartData.datasets = this.resultData.datasets;
      this.updateChart();
    }
  }

  @Watch('results', { immediate: true })
  onResultsChanged(): void {
    if (this.resultData) {
      this.chartData.labels = this.resultData.labels;
      this.chartData.datasets = this.resultData.datasets;
      this.updateChart();
    }
  }

  breakString(str: string, limit: number): string[] | string {
    if (str.length > limit) {
      const stringArray: string[] = [];
      let lineLimit = this.labelLineLimit;
      let i = 0;
      while (i <= str.length && lineLimit > 0) {
        let end = str.indexOf(' ', i + limit);
        if (end === -1) end = str.length;
        if (end > i + limit + 10) {
          end = str.lastIndexOf(' ', i + limit);
          if (end < i + limit - 10) end = i + limit;
        }
        let brokenString = str.substring(i, end);
        if (end < str.length && ![' ', ',', '.', '?', '!'].includes(str[end])) {
          brokenString += '-';
        }
        stringArray.push(brokenString);
        lineLimit--;
        i = end;
      }
      if (lineLimit == 0 && i + limit < str.length) {
        stringArray[stringArray.length - 1] =
          stringArray[stringArray.length - 1] + '...';
      }
      if (stringArray.length === 0) stringArray.push('');
      return stringArray;
    } else {
      return str;
    }
  }

  get resultData(): any {
    const items = this.results
      .filter(
        (value, index, self) =>
          self.findIndex((item) => item.id === value.id) === index
      )
      .sort((a, b) => a.order - b.order);
    const legend = this.legend;
    const rateColors: string[] = [];
    const color1 = new Color(themeColors.getRedColor());
    const color2 = new Color(themeColors.getGreenColor());
    const min = 0;
    const max = 4;
    for (let i = min; i <= max; i++) {
      const color = color1.mix(color2, (1 / max) * i, {
        space: 'lch',
        outputSpace: 'srgb',
      }) as any;
      const hexColor = color.toString({ format: 'hex', collapse: false });
      rateColors.push(hexColor);
    }
    const datasets = legend.map((l) => {
      return {
        label: l.name,
        backgroundColor:
          this.questionType !== QuestionType.RATING
            ? l.color
            : items.map((item) => rateColors[parseInt(item.title) - 1]),
        data: items.map((item) => {
          const result = this.results.find(
            (result) => result.id === item.id && l.condition(result)
          );
          return result ? result[this.resultColumn] : 0;
        }),
        borderRadius: {
          topRight: 5,
          bottomRight: 5,
          topLeft: 5,
          bottomLeft: 5,
        },
        borderSkipped: false,
        // as string: chart.js (>= 4.5) groups bars by the axis id keys (strings);
        // a numeric id is not found and shifts every bar by one category
        yAxisID: '1',
        color: themeColors.getContrastColor(),
      };
    });
    return {
      labels: items.map((item) => {
        if (this.questionType !== QuestionType.RATING) {
          const text = item.description ?? item.title;
          return this.breakString(
            this.$t(
              `module.information.brainhex.questions.${text
                .replaceAll('.', '')
                .replaceAll("'", '')}`
            ),
            34
          );
        }
        return this.$t(
          `module.information.brainhex.enum.rating.${item.title
            .replaceAll('.', '')
            .replaceAll("'", '')}`
        );
      }),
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

export default QuizResult;
</script>

<style lang="scss" scoped>
.chartContainer {
  width: 100%;
}

.participant-info {
  margin-top: 1rem;
}
</style>
