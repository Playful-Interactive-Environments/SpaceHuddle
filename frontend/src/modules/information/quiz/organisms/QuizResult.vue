<template>
  <div
    v-if="
      questionType === QuestionType.TEXT || questionType === QuestionType.IMAGE
    "
  >
    <IdeaFilterBase
      :sort-order-options="ideaSortOrderOptions"
      v-model="filter"
    />
    <div class="layout__columns">
      <IdeaCard
        v-for="(item, index) in filteredResults"
        :key="index"
        :idea="item"
        :canBeChanged="false"
        :isSharable="false"
        v-model:collapseIdeas="filter.collapseIdeas"
      >
        <div
          class="participant-info"
          v-if="filter.orderType === IdeaSortOrder.PARTICIPANT"
        >
          <span
            v-for="avatar in item.avatar"
            :key="avatar.symbol"
            :style="{ color: avatar.color }"
          >
            <font-awesome-icon :icon="avatar.symbol" />&nbsp;
          </span>
        </div>
      </IdeaCard>
    </div>
  </div>
  <div v-else class="chartContainer" :style="{ height: `${chartHeight}rem` }">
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
            display:
              showLegend &&
              (questionnaireType !== QuestionnaireType.SURVEY ||
                chartData.datasets.length > 1),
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
import { QuestionnaireType } from '@/modules/information/quiz/types/QuestionnaireType';
import {
  QuestionResult,
  QuestionType,
} from '@/modules/information/quiz/types/Question';
import IdeaCard from '@/components/moderator/organisms/cards/IdeaCard.vue';
import Color from 'colorjs.io';
import { v4 as uuidv4 } from 'uuid';
import { delay } from '@/utils/wait';
import * as themeColors from '@/utils/themeColors';
import { Idea, MAX_KEYWORDS_LENGTH } from '@/types/api/Idea';
import IdeaFilterBase, {
  defaultFilterData,
  FilterData,
} from '@/components/moderator/molecules/IdeaFilterBase.vue';
import * as ideaService from '@/services/idea-service';
import IdeaSortOrder from '@/types/enum/IdeaSortOrder';
import { SortOrderOption } from '@/types/api/OrderGroup';
import { convertAvatarToString } from '@/types/api/Participant';

/**
 * Title and collapsible text of a free answer, analogous to an idea card:
 * long answers show the title of the participant (or the shortened answer) and the full answer as description.
 */
const getAnswerCardText = (
  result: QuestionResult
): { keywords: string; description: string } => {
  if (result.description)
    return { keywords: result.title, description: result.description };
  if (result.title.length <= MAX_KEYWORDS_LENGTH)
    return { keywords: result.title, description: '' };
  const shortText = result.title.slice(0, MAX_KEYWORDS_LENGTH);
  const wordEnd = shortText.lastIndexOf(' ');
  return {
    keywords: `${wordEnd > 0 ? shortText.slice(0, wordEnd) : shortText} …`,
    description: result.title,
  };
};

interface ChartLegend {
  color: string;
  name: string;
  conditionAnswer: (result: QuestionResult) => boolean;
  conditionQuestion: (result: QuestionResult) => boolean;
}

@Options({
  components: {
    IdeaFilterBase,
    Bar,
    IdeaCard,
  },
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
class QuizResult extends Vue {
  @Prop({ default: [] }) readonly results!: QuestionResult[];
  @Prop({ default: false }) readonly update!: boolean;
  @Prop({ default: QuestionnaireType.QUIZ })
  readonly questionnaireType!: QuestionnaireType;
  @Prop({ default: QuestionType.MULTIPLECHOICE })
  readonly questionType!: QuestionType;
  @Prop({ default: 'detailRatingSum' }) readonly resultColumn!:
    'ratingSum' | 'detailRatingSum' | 'countParticipant';
  @Prop({ default: true }) readonly showLegend!: true;

  QuestionType = QuestionType;
  QuestionnaireType = QuestionnaireType;
  IdeaSortOrder = IdeaSortOrder;

  chartData: any = {
    labels: [],
    datasets: [],
  };
  labelLineLimit = 2;
  filter: FilterData = { ...defaultFilterData };

  get ideaSortOrderOptions(): SortOrderOption[] {
    return ['TIMESTAMP', 'ALPHABETICAL', 'PARTICIPANT', 'COUNT', 'STATE'].map(
      (orderType) => {
        return { orderType: orderType.toLowerCase(), ref: null };
      }
    );
  }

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
          conditionAnswer: (result) => result.rating === i,
          conditionQuestion: () => true,
        });
      }
    } else {
      if (this.questionnaireType !== QuestionnaireType.QUIZ) {
        const labelResult = (this as any).$t(
          'module.information.quiz.publicScreen.chartDataLabelResult'
        );
        legend.push({
          color: themeColors.getYellowColor(),
          name: labelResult,
          conditionAnswer: () => true,
          conditionQuestion: (result) =>
            this.questionnaireType === QuestionnaireType.SURVEY ||
            !result.hasCorrectAnswer,
        });
      }

      if (this.questionnaireType !== QuestionnaireType.SURVEY) {
        const labelCorrect = (this as any).$t(
          'module.information.quiz.publicScreen.chartDataLabelCorrect'
        );
        const labelIncorrect = (this as any).$t(
          'module.information.quiz.publicScreen.chartDataLabelIncorrect'
        );
        legend.push({
          color: themeColors.getGreenColor(),
          name: labelCorrect,
          conditionAnswer: (result) => result.isCorrect,
          conditionQuestion: (result) =>
            this.questionnaireType === QuestionnaireType.QUIZ ||
            result.hasCorrectAnswer,
        });
        legend.push({
          color: themeColors.getRedColor(),
          name: labelIncorrect,
          conditionAnswer: (result) => !result.isCorrect,
          conditionQuestion: (result) =>
            this.questionnaireType === QuestionnaireType.QUIZ ||
            result.hasCorrectAnswer,
        });
      }
    }
    return legend;
  }

  /**
   * Free answers in the display shape of IdeaCard / IdeaFilterBase.
   */
  get filteredResults(): Idea[] {
    let list = ideaService.filterIdeas(
      this.results.map((item) => {
        const text = getAnswerCardText(item);
        return {
          id: item.id,
          state: 'NEW',
          timestamp: item.timestamp ?? '',
          description: text.description,
          keywords: text.keywords,
          image: null,
          imageTimestamp: null,
          link: null,
          order: item.order,
          orderGroup: '',
          orderText: '',
          avatar: item.avatarList,
          category: { id: '', name: '', parameter: {} },
          parameter: {},
          participantId: null,
          isOwn: false,
          count: item.countParticipant,
        };
      }),
      this.filter.stateFilter,
      this.filter.textFilter
    );
    switch (this.filter.orderType) {
      case IdeaSortOrder.TIMESTAMP:
        list = list.sort((a, b) => a.timestamp.localeCompare(b.timestamp));
        break;
      case IdeaSortOrder.ALPHABETICAL:
        list = list.sort((a, b) => a.keywords.localeCompare(b.keywords));
        break;
      case IdeaSortOrder.PARTICIPANT:
        list = list.sort((a, b) =>
          convertAvatarToString(a.avatar[0]).localeCompare(
            convertAvatarToString(b.avatar[0])
          )
        );
        break;
      case IdeaSortOrder.COUNT:
        list = list.sort((a, b) => a.count - b.count);
        break;
      case IdeaSortOrder.STATE:
        list = list.sort((a, b) => a.state.localeCompare(b.state));
        break;
    }
    if (!this.filter.orderAsc) {
      return list.reverse();
    }
    return list;
  }

  async mounted(): Promise<void> {
    this.filter.orderType = IdeaSortOrder.ALPHABETICAL;
    if (this.resultData) {
      this.chartData.labels = this.resultData.labels;
      this.chartData.datasets = this.resultData.datasets;
      this.checkLabels();
      this.updateChart();
    }
  }

  @Watch('results', { immediate: true })
  onResultsChanged(): void {
    if (this.resultData) {
      this.chartData.labels = this.resultData.labels;
      this.chartData.datasets = this.resultData.datasets;
      this.checkLabels();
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
    const datasets = legend.map((l) => {
      return {
        label: l.name,
        backgroundColor: l.color,
        data: items.map((item) => {
          const results = this.results.filter(
            (result) => result.id === item.id
          );
          for (const result of results) {
            if (l.conditionQuestion(item) && l.conditionAnswer(result))
              return result[this.resultColumn];
          }
          return 0;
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
      labels: items.map((item) => this.breakString(item.title, 34)),
      datasets: datasets,
    };
  }

  checkLabels(): void {
    const labelCorrect = (this as any).$t(
      'module.information.quiz.publicScreen.chartDataLabelCorrect'
    );
    const labelIncorrect = (this as any).$t(
      'module.information.quiz.publicScreen.chartDataLabelIncorrect'
    );

    let deleteCorrect;
    let deleteIncorrect;

    for (let i = 0; i < this.chartData.datasets.length; i++) {
      if (this.chartData.datasets[i].label == labelCorrect) {
        let count = 0;
        for (let j = 0; j < this.chartData.datasets[i].data.length; j++) {
          if (this.chartData.datasets[i].data[j] > 0) {
            count++;
          }
        }
        if (count <= 0) {
          deleteCorrect = i;
        }
      }
      if (this.chartData.datasets[i].label == labelIncorrect) {
        let count = 0;
        for (let j = 0; j < this.chartData.datasets[i].data.length; j++) {
          if (this.chartData.datasets[i].data[j] > 0) {
            count++;
          }
        }
        if (count <= 0) {
          deleteCorrect = i;
        }
      }
    }
    if (deleteCorrect != undefined) {
      this.chartData.datasets.splice(deleteCorrect, 1);
    }
    if (deleteIncorrect != undefined) {
      this.chartData.datasets.splice(deleteIncorrect, 1);
    }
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
