<template>
  <el-collapse v-model="openHighScoreCategories">
    <el-collapse-item
      v-for="(categoryData, category) of highScoreList"
      :key="category"
      :title="$t(`module.playing.moveit.enums.vehicles.${category}.category`)"
      :name="category"
    >
      <el-collapse-item
        v-for="(vehicleData, vehicle) of categoryData"
        :key="vehicle"
        :title="
          $t(`module.playing.moveit.enums.vehicles.${category}.${vehicle}`)
        "
        :name="vehicle"
      >
        <table class="highscore-table">
          <tr>
            <th />
            <th />
            <th @click="setSortColumn('collectedCount')">
              <el-tooltip
                :content="
                  $t('module.playing.moveit.participant.drivingStats.collected')
                "
              >
                <font-awesome-icon icon="atom" />
              </el-tooltip>
            </th>
            <th @click="setSortColumn('averageSpeed')">
              <el-tooltip
                :content="
                  $t('module.playing.moveit.participant.drivingStats.avgSpeed')
                "
              >
                <font-awesome-icon icon="gauge" />
              </el-tooltip>
            </th>
            <th @click="setSortColumn('maxSpeed')">
              <el-tooltip
                :content="
                  $t('module.playing.moveit.participant.drivingStats.maxSpeed')
                "
              >
                <font-awesome-icon icon="gauge-high" />
              </el-tooltip>
            </th>
            <th @click="setSortColumn('consumption')">
              <el-tooltip
                :content="
                  $t(
                    'module.playing.moveit.participant.drivingStats.consumption'
                  )
                "
              >
                <font-awesome-icon icon="gas-pump" />
              </el-tooltip>
            </th>
            <th @click="setSortColumn('persons')" v-if="category === 'bus'">
              <el-tooltip
                :content="
                  $t('module.playing.moveit.participant.drivingStats.persons')
                "
              >
                <font-awesome-icon icon="people-group" />
              </el-tooltip>
            </th>
            <th @click="setSortColumn('percentage')">
              <font-awesome-icon icon="star" />
            </th>
          </tr>
          <tr
            v-for="(entry, index) of vehicleData
              .sort(
                (a, b) =>
                  (b.value[sortColumn] - a.value[sortColumn]) * sortOrder
              )
              .slice(0, highScoreCount[category][vehicle])"
            :key="entry.avatar.symbol"
          >
            <td>{{ index + 1 }}.</td>
            <td>
              <font-awesome-icon
                :icon="entry.avatar.symbol"
                :style="{ color: entry.avatar.color }"
              ></font-awesome-icon>
            </td>
            <td>
              {{ entry.value.collectedCount }} / {{ entry.value.totalCount }}
            </td>
            <td>
              {{ Math.round(entry.value.averageSpeed) }}
              {{ $t('module.playing.moveit.enums.units.km/h') }}
            </td>
            <td>
              {{ Math.round(entry.value.maxSpeed) }}
              {{ $t('module.playing.moveit.enums.units.km/h') }}
            </td>
            <td>
              {{ Math.round(entry.value.consumption * 1000) / 1000 }}
              <span v-if="isElectric(category, vehicle)">
                {{ $t('module.playing.moveit.enums.units.kw') }}
              </span>
              <span v-else>
                {{ $t('module.playing.moveit.enums.units.liters') }}
              </span>
            </td>
            <td v-if="category === 'bus'">
              {{ Math.round(entry.value.persons) }}
            </td>
            <td>
              <el-rate
                v-model="entry.value.rate"
                size="large"
                :max="3"
                :disabled="true"
              />
            </td>
          </tr>
          <tr v-if="highScoreCount[category][vehicle] < vehicleData.length">
            <td>
              <el-button
                link
                @click="highScoreCount[category][vehicle] = vehicleData.length"
                class="text-button"
              >
                ...
              </el-button>
            </td>
          </tr>
        </table>
      </el-collapse-item>
    </el-collapse-item>
  </el-collapse>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { LevelResult } from '@/types/api/Level';
import * as cashService from '@/services/cash-service';
import * as levelService from '@/services/level-service';
import * as taskService from '@/services/task-service';
import { Task } from '@/types/api/Task';
import { Avatar } from '@/types/api/Participant';
import { filterCounted } from '@/utils/moderatorData';
import gameConfig from '@/modules/playing/moveit/data/gameConfig.json';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';

interface HighscoreData {
  [key: string]: {
    [key: string]: {
      avatar: Avatar;
      value: {
        percentage: number;
        rate: number;
        totalCount: number;
        collectedCount: number;
        averageSpeed: number;
        maxSpeed: number;
        consumption: number;
        persons: number;
      };
    }[];
  };
}

@Options({
  components: { FontAwesomeIcon },
})
class Highscore extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: EndpointAuthorisationType.MODERATOR })
  authHeaderTyp!: EndpointAuthorisationType;
  highScoreList: HighscoreData = {};
  openHighScoreCategories: string[] = [];
  sortColumn = 'percentage';
  sortOrder = 1;
  task: Task | null = null;
  results: LevelResult[] = [];

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    if (this.taskId) {
      taskService.registerGetTaskById(
        this.taskId,
        this.updateTask,
        this.authHeaderTyp,
        60 * 60
      );
      levelService.registerGetLevelResults(
        this.taskId,
        this.updateResults,
        this.authHeaderTyp,
        5 * 60
      );
    }
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateTask);
    cashService.deregisterAllGet(this.updateResults);
  }

  updateTask(task: Task): void {
    this.task = task;
    this.updateHighScore();
  }

  updateResults(results: LevelResult[]): void {
    this.results = results;
    this.updateHighScore();
  }

  setSortColumn(column: string): void {
    if (this.sortColumn === column) this.sortOrder *= -1;
    else this.sortOrder = 1;
    this.sortColumn = column;
  }

  highScoreCount: {
    [key: string]: {
      [key: string]: number;
    };
  } = {};
  updateHighScore(): void {
    const data: HighscoreData = {};
    for (const result of filterCounted(this.results, this.task)) {
      const vehicle = result.parameter.vehicle;
      if (!vehicle || !result.avatar) continue;
      if (!data[vehicle.category]) data[vehicle.category] = {};
      if (!data[vehicle.category][vehicle.type])
        data[vehicle.category][vehicle.type] = [];
      data[vehicle.category][vehicle.type].push({
        avatar: result.avatar,
        value: result.parameter,
      });
    }
    for (const category of Object.keys(data)) {
      if (Object.keys(this.highScoreList).length === 0)
        this.openHighScoreCategories.push(category);
      if (!this.highScoreCount[category]) this.highScoreCount[category] = {};
      for (const vehicle of Object.keys(data[category])) {
        if (Object.keys(this.highScoreList).length === 0)
          this.openHighScoreCategories.push(vehicle);
        data[category][vehicle] = data[category][vehicle].sort(
          (a, b) => b.value.percentage - a.value.percentage
        );
        if (data[category][vehicle].length > 5) {
          const oldCount = this.highScoreCount[category][vehicle];
          this.highScoreCount[category][vehicle] = oldCount ?? 5;
        } else
          this.highScoreCount[category][vehicle] =
            data[category][vehicle].length;
      }
    }
    this.highScoreList = data;
  }

  isElectric(category: string, type: string): boolean {
    const vehicle = gameConfig.vehicles[category].types.find(
      (item) => item.name === type
    );
    if (vehicle) return vehicle.fuel === 'electricity';
    return false;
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
