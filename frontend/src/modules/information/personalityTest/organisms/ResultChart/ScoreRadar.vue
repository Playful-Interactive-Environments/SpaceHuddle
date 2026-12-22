<template>
  <div v-if="datasets.length > 0" class="scoreRadar">
    <p class="scoreRadar__intro">
      {{
        $t(
          isPointsTest
            ? 'module.information.personalityTest.statistic.radarIntroPoints'
            : 'module.information.personalityTest.statistic.radarIntro'
        )
      }}
    </p>
    <div class="scoreRadar__scroll">
      <RadarChart
        :labels="resultTypes"
        :datasets="datasets"
        :test="test"
        :size="CHART_SIZE"
        :range="range"
        :selected-participant-ids="highlightedIds"
        :default-color="DEFAULT_COLOR"
        :show-average="showAverage"
      />
    </div>
    <el-switch
      v-model="showAverage"
      :active-text="
        $t('module.information.personalityTest.statistic.radarShowAverage')
      "
    />
    <p class="scoreRadar__hint">
      {{ $t('module.information.personalityTest.statistic.radarHighlight') }}
      <el-button
        link
        :disabled="highlightedIds.length === 0"
        @click="highlights = {}"
      >
        {{
          $t('module.information.personalityTest.statistic.radarHighlightReset')
        }}
      </el-button>
    </p>
    <div class="scoreRadar__profiles">
      <button
        v-for="(dataset, index) in datasets"
        :key="dataset.avatar.id"
        type="button"
        class="scoreRadar__profile"
        :class="{
          'scoreRadar__profile--active': highlights[dataset.avatar.id],
        }"
        :aria-pressed="!!highlights[dataset.avatar.id]"
        :aria-label="getProfileLabel(dataset, index)"
        :title="getProfileLabel(dataset, index)"
        @click="toggleHighlight(dataset.avatar.id)"
      >
        <RadarChart
          :labels="resultTypes"
          :datasets="[dataset]"
          :test="test"
          :size="PROFILE_SIZE"
          :levels="2"
          :range="range"
          :default-color="dataset.avatar.color"
          :show-average="false"
          :show-labels="false"
          :opacity="false"
        />
      </button>
    </div>
    <p class="scoreRadar__legend">
      {{
        $t('module.information.personalityTest.statistic.radarLegend', {
          count: datasets.length,
          min: range.min,
          max: range.max,
        })
      }}
    </p>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import RadarChart from '@/components/moderator/organisms/analytics/subOrganisms/radarChart.vue';
import { Avatar } from '@/types/api/Participant';
import { TaskParticipantState } from '@/types/api/TaskParticipantState';
import * as cashService from '@/services/cash-service';
import * as quizService from '@/services/quiz-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import {
  getPrimarySecondaryIndices,
  getResultTypeList,
} from '@/modules/information/personalityTest/types/ResultType';
import {
  getScoreRange,
  getStateResultTypeValues,
  SHOPPING_AFFINITY_MAX,
} from '@/modules/information/personalityTest/types/ScoreStage';

const CHART_SIZE = 360;
const PROFILE_SIZE = 48;
const DEFAULT_COLOR = 'var(--color-dark-contrast-light)';
/** without the evaluating colour, which is used for the average */
const HIGHLIGHT_COLORS = [
  'var(--color-informing)',
  'var(--color-brainstorming)',
  'var(--color-playing)',
  'var(--color-structuring)',
  'var(--color-highlight)',
];

interface RadarDataset {
  data: number[];
  avatar: Avatar;
}

/**
 * Radar chart with one axis per result type: the profile of every participant
 * and the average profile of the group. Single profiles can be highlighted; they stay
 * anonymous, so neither the symbol nor the colour of the participant's avatar is used.
 */
@Options({
  components: { RadarChart },
})
class ScoreRadar extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ required: true }) readonly test!: string;

  readonly CHART_SIZE = CHART_SIZE;
  readonly PROFILE_SIZE = PROFILE_SIZE;
  readonly DEFAULT_COLOR = DEFAULT_COLOR;

  states: TaskParticipantState[] = [];
  showAverage = true;
  /** colour of each highlighted profile by avatar id */
  highlights: Record<string, string> = {};

  get highlightedIds(): string[] {
    return Object.keys(this.highlights);
  }

  /** shopping: only total points, the axes show the affinity to each type */
  get isPointsTest(): boolean {
    return getScoreRange(this.test)?.source === 'points';
  }

  get resultTypes(): string[] {
    return getResultTypeList(this.test);
  }

  /** sorted by primary type, so similar profiles are next to each other */
  get datasets(): RadarDataset[] {
    const datasets: RadarDataset[] = [];
    for (const state of this.states) {
      const values = getStateResultTypeValues(this.test, state.parameter);
      if (!values) continue;
      datasets.push({
        data: this.resultTypes.map((type) => values[type] ?? this.minValue),
        avatar: {
          id: state.avatar.id,
          color: this.highlights[state.avatar.id] ?? DEFAULT_COLOR,
          symbol: '',
        },
      });
    }
    return datasets.sort(
      (a, b) => this.getPrimaryIndex(a) - this.getPrimaryIndex(b)
    );
  }

  getPrimaryIndex(dataset: RadarDataset): number {
    const { primary } = getPrimarySecondaryIndices(dataset.data);
    return primary[0] ?? this.resultTypes.length;
  }

  getProfileLabel(dataset: RadarDataset, index: number): string {
    const types = getPrimarySecondaryIndices(dataset.data)
      .primary.map((typeIndex) =>
        this.$t(
          `module.information.personalityTest.${this.test}.result.${this.resultTypes[typeIndex]}.name`
        )
      )
      .join(', ');
    return this.$t(
      'module.information.personalityTest.statistic.radarProfile',
      { number: index + 1, types: types || '–' }
    );
  }

  /** Every highlighted profile gets the colour that is used the least at the moment. */
  toggleHighlight(id: string): void {
    if (this.highlights[id]) {
      delete this.highlights[id];
      return;
    }
    const used = Object.values(this.highlights);
    const getUsage = (color: string): number =>
      used.filter((item) => item === color).length;
    this.highlights[id] = HIGHLIGHT_COLORS.reduce((best, color) =>
      getUsage(color) < getUsage(best) ? color : best
    );
  }

  get minValue(): number {
    return this.isPointsTest ? 0 : (getScoreRange(this.test)?.min ?? 0);
  }

  /**
   * The centre is the lowest possible score. The edge is the highest score reached, as the
   * possible maximum is hardly ever reached and would leave only tiny profiles.
   */
  get range(): { min: number; max: number } {
    const max = this.isPointsTest
      ? SHOPPING_AFFINITY_MAX
      : Math.max(...this.datasets.flatMap((dataset) => dataset.data));
    return { min: this.minValue, max };
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateState);
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    cashService.deregisterAllGet(this.updateState);
    this.highlights = {};
    quizService.registerGetCountedTaskStates(
      this.taskId,
      this.updateState,
      EndpointAuthorisationType.MODERATOR,
      120
    );
  }

  updateState(result: TaskParticipantState[]): void {
    this.states = result;
  }
}

export default ScoreRadar;
</script>

<style lang="scss" scoped>
.scoreRadar {
  margin-top: 2rem;
  color: var(--color-dark-contrast);
}

.scoreRadar__scroll {
  overflow-x: auto;
}

// the labels stand out over the chart: keeps them reachable when the chart has to scroll
.scoreRadar__scroll > .radarChartContainer {
  min-width: max-content;
  padding: 0 1.5rem;
}

.scoreRadar__hint {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0 1rem;
  margin: 0.5rem 0;
  font-size: var(--font-size-small);
}

.scoreRadar__profiles {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.scoreRadar__profile {
  padding: 0.4rem;
  border: 2px solid transparent;
  border-radius: var(--border-radius-small);
  background: none;
  cursor: pointer;
  opacity: 0.5;
  transition: opacity 0.3s ease;

  &:focus-visible {
    outline: 2px solid var(--color-dark-contrast);
  }

  @media (hover: hover) {
    &:hover {
      opacity: 0.8;
    }
  }

  @media (prefers-reduced-motion: reduce) {
    transition: none;
  }
}

.scoreRadar__profile--active,
.scoreRadar__profile--active:hover {
  border-color: var(--color-dark-contrast);
  opacity: 1;
}

.scoreRadar__legend {
  margin-top: 0.5rem;
  font-size: var(--font-size-xsmall);
  opacity: 0.8;
}
</style>
