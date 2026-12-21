<template>
  <el-collapse v-model="openHighScoreLevels">
    <el-collapse-item
      v-for="level of highScoreList"
      :key="level.levelId"
      :title="getLevelTitle(level.levelId)"
      :name="level.levelId"
    >
      <table class="highscore-table">
        <tr>
          <th />
          <th />
          <th @click="setSortColumn('collected')">
            {{ $t('module.playing.findit.participant.highscore.collected') }}
          </th>
          <th @click="setSortColumn('correctClassified')">
            {{ $t('module.playing.findit.participant.highscore.classified') }}
          </th>
          <th @click="setSortColumn('time')">
            {{ $t('module.playing.findit.participant.highscore.time') }}
          </th>
          <th @click="setSortColumn('stars')"></th>
        </tr>
        <tr
          v-for="(entry, index) of level.results
            .sort(
              (a, b) =>
                (b.parameter[sortColumn] - a.parameter[sortColumn]) * sortOrder
            )
            .slice(0, getDisplayCount(level))"
          :key="entry.participantId"
        >
          <td>{{ index + 1 }}.</td>
          <td>
            <font-awesome-icon
              v-if="entry.avatar"
              :icon="entry.avatar.symbol"
              :style="{ color: entry.avatar.color }"
            ></font-awesome-icon>
          </td>
          <td>{{ entry.parameter.collected }} / {{ entry.parameter.total }}</td>
          <td>
            {{ entry.parameter.correctClassified }} /
            {{ entry.parameter.classified }}
          </td>
          <td>
            {{ Math.round((entry.parameter.time / 60000) * 100) }}
          </td>
          <td>
            <el-rate
              v-model="entry.parameter.stars"
              size="large"
              :max="3"
              :disabled="true"
            />
          </td>
        </tr>
        <tr v-if="getDisplayCount(level) < level.results.length">
          <td>
            <el-button
              link
              @click="displayCount[level.levelId] = level.results.length"
              class="text-button"
            >
              ...
            </el-button>
          </td>
        </tr>
      </table>
    </el-collapse-item>
  </el-collapse>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import * as levelService from '@/services/level-service';
import * as taskService from '@/services/task-service';
import { Level, LevelResult, LevelResultGroup } from '@/types/api/Level';
import { Task } from '@/types/api/Task';
import { LevelWorkflowType } from '@/types/game/LevelWorkflowType';
import { filterCounted } from '@/utils/moderatorData';

const DEFAULT_DISPLAY_COUNT = 5;

@Options({
  components: {},
})
class Highscore extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: EndpointAuthorisationType.MODERATOR })
  authHeaderTyp!: EndpointAuthorisationType;
  results: LevelResult[] = [];
  task: Task | null = null;
  highScoreList: LevelResultGroup[] = [];
  displayCount: { [levelId: string]: number } = {};
  openHighScoreLevels: string[] = [];
  levels: Level[] = [];
  sortColumn = 'stars';
  sortOrder = 1;

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    if (this.taskId) {
      levelService.registerGetLevels(
        this.taskId,
        this.updateLevels,
        this.authHeaderTyp,
        3
      );
      levelService.registerGetLevelResults(
        this.taskId,
        this.updateResults,
        this.authHeaderTyp,
        5 * 60
      );
      if (!this.isOwnView)
        taskService.registerGetTaskById(
          this.taskId,
          this.updateTask,
          this.authHeaderTyp,
          60 * 60
        );
    }
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateResults);
    cashService.deregisterAllGet(this.updateLevels);
    cashService.deregisterAllGet(this.updateTask);
  }

  // participants only get their own results, which are always shown (also moderator test runs)
  get isOwnView(): boolean {
    return this.authHeaderTyp === EndpointAuthorisationType.PARTICIPANT;
  }

  getDisplayCount(level: LevelResultGroup): number {
    return this.displayCount[level.levelId] ?? DEFAULT_DISPLAY_COUNT;
  }

  setSortColumn(column: string): void {
    if (this.sortColumn === column) this.sortOrder *= -1;
    else this.sortOrder = 1;
    this.sortColumn = column;
  }

  updateResults(results: LevelResult[]): void {
    this.results = results;
    this.updateHighScore();
  }

  updateTask(task: Task): void {
    this.task = task;
    this.updateHighScore();
  }

  updateHighScore(): void {
    // results without highscore data only aggregate the tracking of a level
    const results = this.results.filter(
      (result) => result.parameter.stars !== undefined
    );
    const list = levelService.groupResultsByLevel(
      this.isOwnView ? results : filterCounted(results, this.task)
    );
    if (this.highScoreList.length === 0)
      this.openHighScoreLevels = list.map((item) => item.levelId);
    for (const level of list) {
      level.results.sort((a, b) => {
        if (b.parameter.stars === a.parameter.stars) {
          if (b.parameter.collected === a.parameter.collected) {
            return (
              b.parameter.correctClassified - a.parameter.correctClassified
            );
          }
          return b.parameter.collected - a.parameter.collected;
        }
        return b.parameter.stars - a.parameter.stars;
      });
    }
    this.highScoreList = list;
  }

  updateLevels(levels: Level[]): void {
    this.levels = levels.filter(
      (level) => level.parameter.state === LevelWorkflowType.approved
    );
  }

  getLevelTitle(levelId: string): string {
    const level = this.levels.find((item) => item.id === levelId);
    return level ? level.name : '';
  }
}

export default Highscore;
</script>

<style lang="scss" scoped>
.highscore-table {
  color: var(--color-playing);
  width: 100%;
}

.text-button {
  min-height: unset;
  margin: unset;
  padding: unset;
}
</style>
