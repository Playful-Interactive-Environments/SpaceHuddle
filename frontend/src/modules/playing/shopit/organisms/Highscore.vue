<template>
  <table class="highscore-table">
    <tr>
      <th />
      <th />
      <th @click="setSortColumn('pointsSpent')">
        {{ $t('module.playing.shopit.participant.highscore.pointsSpent') }}
      </th>
      <th @click="setSortColumn('co2')">
        {{ $t('module.playing.shopit.participant.highscore.co2') }}
      </th>
      <th @click="setSortColumn('water')">
        {{ $t('module.playing.shopit.participant.highscore.water') }}
      </th>
      <th @click="setSortColumn('lifetime')">
        {{ $t('module.playing.shopit.participant.highscore.lifetime') }}
      </th>
      <th @click="setSortColumn('rate')"></th>
    </tr>
    <tr
      v-for="(entry, index) of highScoreList
        .sort(
          (a, b) =>
            (b.parameter[sortColumn] - a.parameter[sortColumn]) * sortOrder
        )
        .slice(0, highScoreCount)"
      :key="entry.participantId"
    >
      <td>{{ index + 1 }}.</td>
      <td>
        <font-awesome-icon
          :icon="entry.avatar?.symbol"
          :style="{ color: entry.avatar?.color }"
        ></font-awesome-icon>
      </td>
      <td>{{ Math.round(entry.parameter.pointsSpent * 10) / 10 }}</td>
      <td>
        {{ Math.round(entry.parameter.co2 * 10) / 10 }}
      </td>
      <td>
        {{ Math.round(entry.parameter.water * 10) / 10 }}
      </td>
      <td>
        {{ Math.round(entry.parameter.lifetime * 10) / 10 }}
      </td>
      <td>
        <el-rate
          v-model="entry.parameter.rate"
          size="large"
          :max="3"
          :disabled="true"
        />
      </td>
    </tr>
    <tr v-if="highScoreCount < highScoreList.length">
      <td>
        <el-button
          link
          @click="highScoreCount = highScoreList.length"
          class="text-button"
        >
          ...
        </el-button>
      </td>
    </tr>
  </table>
</template>

<script lang="ts">
import { Prop, Watch } from 'vue-property-decorator';
import { Options, Vue } from 'vue-class-component';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import * as levelService from '@/services/level-service';
import * as taskService from '@/services/task-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import { LevelResult } from '@/types/api/Level';
import { Task } from '@/types/api/Task';
import { filterCounted } from '@/utils/moderatorData';

/**
 * Shopit saves its highscore (rate, pointsSpent, co2, ...) in the parameter of the level result of the
 * task's run level. Results which only aggregate traces (e.g. of game instances) have no rate.
 */
export const isShopitHighscore = (result: LevelResult): boolean =>
  !!result.parameter && 'rate' in result.parameter;

@Options({
  components: { FontAwesomeIcon },
  emits: ['selectionDone'],
})
class Highscore extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: EndpointAuthorisationType.MODERATOR })
  authHeaderTyp!: EndpointAuthorisationType;
  highScoreList: LevelResult[] = [];
  results: LevelResult[] = [];
  task: Task | null = null;
  sortColumn = 'rate';
  sortOrder = 1;

  mounted(): void {
    levelService.registerGetLevelResults(
      this.taskId,
      this.updateResults,
      this.authHeaderTyp,
      5 * 60
    );
    taskService.registerGetTaskById(
      this.taskId,
      this.updateTask,
      this.authHeaderTyp,
      60 * 60
    );
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateResults);
    cashService.deregisterAllGet(this.updateTask);
  }

  setSortColumn(column: string): void {
    if (this.sortColumn === column) this.sortOrder *= -1;
    else this.sortOrder = 1;
    this.sortColumn = column;
  }

  updateResults(results: LevelResult[]): void {
    this.results = results;
  }

  updateTask(task: Task): void {
    this.task = task;
  }

  highScoreCount = 0;
  @Watch('results')
  @Watch('task')
  updateHighScore(): void {
    // participants only get their own results (also a moderator testing the game)
    const results =
      this.authHeaderTyp === EndpointAuthorisationType.PARTICIPANT
        ? this.results
        : filterCounted(this.results, this.task);
    this.highScoreList = results.filter(isShopitHighscore).sort((a, b) => {
      if (b.stars === a.stars) {
        return a.parameter.pointsSpent - b.parameter.pointsSpent;
      }
      return b.stars - a.stars;
    });
    if (this.highScoreList.length > 5) {
      this.highScoreCount = this.highScoreCount ?? 5;
    } else this.highScoreCount = this.highScoreList.length;
  }
}

export default Highscore;
</script>

<style lang="scss" scoped>
.highscore-table {
  color: var(--color-playing);
  width: 100%;
}

.highscore:deep(.footer) {
  text-align: center;
  background-color: unset;
}

.highscore {
  --footer-height: 4rem;
}

.text-button {
  min-height: unset;
  margin: unset;
  padding: unset;
}
</style>
