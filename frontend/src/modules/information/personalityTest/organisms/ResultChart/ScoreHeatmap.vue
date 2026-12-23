<template>
  <div v-if="columns.length > 0" class="scoreHeatmap">
    <p class="scoreHeatmap__intro">
      {{
        $t(
          scoreSource === 'points'
            ? 'module.information.personalityTest.statistic.introPoints'
            : 'module.information.personalityTest.statistic.intro'
        )
      }}
    </p>
    <div class="scoreHeatmap__scroll">
      <table class="scoreHeatmap__table">
        <thead>
          <tr>
            <th class="scoreHeatmap__corner">
              {{
                $t(
                  scoreSource === 'points'
                    ? 'module.information.personalityTest.statistic.distanceAxis'
                    : 'module.information.personalityTest.statistic.points'
                )
              }}
            </th>
            <th
              v-for="(column, index) in columns"
              :key="index"
              class="scoreHeatmap__columnHead"
            >
              <span
                v-if="column.labelKey && scoreSource !== 'points'"
                class="scoreHeatmap__stageName"
              >
                {{ $t(column.labelKey) }}
              </span>
              <span>{{ getRangeLabel(column) }}</span>
            </th>
            <th class="scoreHeatmap__columnHead scoreHeatmap__average">Ø</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.key">
            <th class="scoreHeatmap__rowHead">{{ row.title }}</th>
            <td
              v-for="(count, index) in row.counts"
              :key="index"
              class="scoreHeatmap__cell"
              :class="{ 'scoreHeatmap__cell--empty': count === 0 }"
              :style="
                count > 0
                  ? { backgroundColor: getCellColor(count, columns[index]) }
                  : {}
              "
              :title="
                $t(
                  scoreSource === 'points'
                    ? 'module.information.personalityTest.statistic.cellTitleDistance'
                    : 'module.information.personalityTest.statistic.cellTitle',
                  {
                    count: count,
                    range: getRangeLabel(columns[index]),
                  }
                )
              "
            >
              {{ count > 0 ? count : '' }}
            </td>
            <td class="scoreHeatmap__average">{{ row.average }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="scoreHeatmap__legend">
      {{
        $t(
          scoreSource === 'points'
            ? 'module.information.personalityTest.statistic.legendPoints'
            : 'module.information.personalityTest.statistic.legend',
          {
            count: participantCount,
          }
        )
      }}
    </p>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { TaskParticipantState } from '@/types/api/TaskParticipantState';
import * as cashService from '@/services/cash-service';
import * as quizService from '@/services/quiz-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { getResultTypeList } from '@/modules/information/personalityTest/types/ResultType';
import {
  getScoreColumns,
  getScoreRange,
  getScoreStageIndex,
  getShoppingDistanceStages,
  getShoppingTypeDistance,
  getStateResultTypeValues,
  ScoreStage,
} from '@/modules/information/personalityTest/types/ScoreStage';

/** colour intensity (%) of a cell with one participant; the highest count gets 100 % */
const MIN_INTENSITY = 45;

interface HeatmapRow {
  key: string;
  title: string;
  counts: number[];
  average: string;
}

/**
 * Anonymous statistic: how many participants reached which score per type.
 * The hue follows the score (negative red, low orange, high green), the intensity the
 * count of participants (0 light grey, highest count of the chart full colour).
 */
@Options({
  components: {},
})
class ScoreHeatmap extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ required: true }) readonly test!: string;

  columns: ScoreStage[] = [];
  rows: HeatmapRow[] = [];
  participantCount = 0;
  lastResult: TaskParticipantState[] = [];

  /** shopping: one row with the real total points, the point ranges are the types */
  get scoreSource(): string {
    return getScoreRange(this.test)?.source ?? 'resultTypeValues';
  }

  get maxCount(): number {
    return Math.max(0, ...this.rows.flatMap((row) => row.counts));
  }

  getCellColor(count: number, column: ScoreStage): string {
    const share = this.maxCount > 1 ? (count - 1) / (this.maxCount - 1) : 1;
    const intensity = MIN_INTENSITY + share * (100 - MIN_INTENSITY);
    return `color-mix(in srgb, ${column.color} ${intensity}%, transparent)`;
  }

  getRangeLabel(column: ScoreStage): string {
    if (column.labelKey && this.scoreSource === 'points')
      return this.$t(column.labelKey);
    return column.min === column.max
      ? `${column.min}`
      : `${column.min} – ${column.max}`;
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateState);
  }

  @Watch('test', { immediate: true })
  onTestChanged(): void {
    this.columns =
      this.scoreSource === 'points'
        ? getShoppingDistanceStages()
        : getScoreColumns(this.test);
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

  /**
   * Collects the values per row: one row per result type. Shopping has no value per type:
   * each row shows the distance of the total points to the point range of the type.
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

  getRowTitle(key: string): string {
    return this.$t(
      `module.information.personalityTest.${this.test}.result.${key}.name`
    );
  }

  updateState(result: TaskParticipantState[]): void {
    this.lastResult = result;
    const values = this.collectValues(result);
    let participantCount = 0;
    this.rows = Object.keys(values).map((key) => {
      const counts = this.columns.map(() => 0);
      for (const value of values[key]) {
        const index = getScoreStageIndex(this.columns, value);
        if (index >= 0) counts[index]++;
      }
      participantCount = Math.max(participantCount, values[key].length);
      const sum = values[key].reduce((a, b) => a + b, 0);
      return {
        key,
        title: this.getRowTitle(key),
        counts,
        average: values[key].length
          ? (sum / values[key].length).toLocaleString(this.$i18n.locale, {
              maximumFractionDigits: 1,
            })
          : '–',
      };
    });
    this.participantCount = participantCount;
  }
}

export default ScoreHeatmap;
</script>

<style lang="scss" scoped>
.scoreHeatmap {
  margin-top: 2rem;
  color: var(--color-dark-contrast);
}

.scoreHeatmap__intro {
  margin-bottom: 1rem;
}

.scoreHeatmap__scroll {
  overflow-x: auto;
}

.scoreHeatmap__table {
  border-collapse: separate;
  border-spacing: 3px;
  font-size: var(--font-size-small);
}

.scoreHeatmap__corner,
.scoreHeatmap__rowHead {
  text-align: left;
  font-weight: var(--font-weight-default);
  padding-right: 0.75rem;
  white-space: nowrap;
}

.scoreHeatmap__corner {
  opacity: 0.7;
  vertical-align: bottom;
}

.scoreHeatmap__columnHead {
  min-width: 2.75rem;
  padding: 0 0.25rem;
  white-space: nowrap;
  text-align: center;
  font-weight: var(--font-weight-default);
  vertical-align: bottom;

  span {
    display: block;
  }
}

.scoreHeatmap__stageName {
  font-size: var(--font-size-xsmall);
  opacity: 0.8;
}

.scoreHeatmap__cell {
  height: 2.5rem;
  min-width: 2.75rem;
  text-align: center;
  vertical-align: middle;
  font-weight: var(--font-weight-bold);
  border-radius: var(--border-radius-xs, 4px);
}

.scoreHeatmap__cell--empty {
  background-color: var(--color-dark-contrast);
  opacity: 0.06;
}

.scoreHeatmap__average {
  padding-left: 0.75rem;
  text-align: right;
  opacity: 0.8;
}

.scoreHeatmap__legend {
  margin-top: 0.5rem;
  font-size: var(--font-size-xsmall);
  opacity: 0.8;
}
</style>
