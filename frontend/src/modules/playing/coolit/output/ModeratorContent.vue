<template>
  <div class="module-content">
    <div class="coolit-options">
      <IdeaFilterBase
        v-model="filter"
        :use-state-filter="false"
        :sort-order-options="levelSortOrderOptions"
      />

      <div class="level-layout" v-if="selectedLevel">
        <LevelBuilder
          :level="selectedLevel"
          v-model:level-type="selectedLevelType"
          :task-id="taskId"
          :auth-header-typ="EndpointAuthorisationType.MODERATOR"
          :gameConfig="gameConfig.obstacles"
          :can-rotate="false"
          :can-export="true"
          :collider-delta="0"
          :can-change-saturation="false"
          :can-change-layer="false"
          :can-scale="false"
          :can-approve="true"
          :custom-sort-order="(placeable) => placeable.position[1]"
          :custom-saturation="customSaturation"
          :custom-scale-factor="customScale"
        ></LevelBuilder>
      </div>
      <el-container class="content-container">
        <el-aside>
          <IdeaMap
            v-if="module"
            :ideas="levels"
            :parameter="module?.parameter"
            :calculateSize="false"
            :canChangePosition="() => true"
            v-model:selected-idea="selectedLevel"
            v-on:ideaPositionChanged="saveLevel"
          />
        </el-aside>
        <el-main>
          <draggable
            :model-value="displayLevels"
            @update:model-value="levels = $event"
            item-key="id"
            class="layout__columns"
            :disabled="!orderIsChangeable"
            @end="dragDone"
          >
            <template v-slot:item="{ element }">
              <LevelCard
                :level="element"
                :isDraggable="orderIsChangeable"
                v-model:collapse-levels="filter.collapseIdeas"
                :isSharable="element.parameter.items.length > 5"
                :share-state="
                  element.parameter.state === LevelWorkflowType.approved
                "
                :is-selected="
                  !!selectedLevel && selectedLevel.id === element.id
                "
                :background-color="getLevelColor(element)"
                @levelDeleted="refreshLevels()"
                @levelStartEdit="editLevel(element)"
                @customCommand="dropdownCommand($event, element)"
                @sharedStatusChanged="sharedStatusChanged(element, $event)"
                :style="{
                  '--level-type-color': getSettingsForLevel(
                    gameConfig.obstacles,
                    element
                  ).color,
                }"
                @click="selectLevel(element)"
              >
                <template #icon>
                  <div class="level-icon">
                    <font-awesome-icon
                      :icon="
                        getSettingsForLevel(gameConfig.obstacles, element).icon
                      "
                    />
                  </div>
                </template>
                <template #dropdown>
                  <el-dropdown-item command="statistic">
                    <ToolTip
                      :placement="'right'"
                      :text="
                        $t('moderator.organism.settings.ideaSettings.statistic')
                      "
                    >
                      <font-awesome-icon icon="chart-column" />
                    </ToolTip>
                  </el-dropdown-item>
                </template>
              </LevelCard>
            </template>
            <template v-slot:footer>
              <AddItem
                :text="$t('module.playing.coolit.moderatorContent.add')"
                :is-column="true"
                @addNew="editNewLevel"
              />
            </template>
          </draggable>
        </el-main>
      </el-container>
      <el-dialog
        v-model="showStatistic"
        :key="activeStatisticLevelId"
        width="calc(var(--app-width) * 0.8)"
      >
        <template #header>
          {{ $t('moderator.view.topicDetails.statistic') }}
        </template>
        <LevelStatistic
          :task-id="this.taskId"
          :level-id="activeStatisticLevelId"
        />
      </el-dialog>
      <LevelDetailSettings
        v-model:show-modal="showSettings"
        :taskId="taskId"
        :level="settingsLevel"
        @updateData="addData"
      >
        <el-form-item
          v-if="!settingsLevel.id"
          :label="$t('module.playing.coolit.moderatorContent.levelType')"
          :prop="`parameter.type`"
        >
          <el-select
            v-model="settingsLevel.parameter.type"
            v-on:change="onTypeChanged"
          >
            <el-option
              v-for="configType of Object.keys(gameConfig.obstacles)"
              :key="configType"
              :value="configType"
              :style="{
                color: getSettingsForLevelType(gameConfig.obstacles, configType)
                  .color,
              }"
              :label="
                $t(
                  `module.playing.coolit.participant.placeables.${configType}.name`
                )
              "
            >
              <font-awesome-icon
                :icon="
                  getSettingsForLevelType(gameConfig.obstacles, configType).icon
                "
              />
              &nbsp;
              {{
                $t(
                  `module.playing.coolit.participant.placeables.${configType}.name`
                )
              }}
            </el-option>
          </el-select>
        </el-form-item>
        <el-form-item
          v-if="!settingsLevel.id && possiblePreConfigNameList.length > 0"
          :label="$t('module.playing.coolit.moderatorContent.preConfig')"
          :prop="`preConfig`"
        >
          <el-select v-model="preConfig">
            <el-option
              value=""
              :label="$t('module.playing.coolit.moderatorContent.noPreConfig')"
            />
            <el-option
              v-for="name of possiblePreConfigNameList"
              :key="name"
              :value="name"
              :label="name"
            />
          </el-select>
        </el-form-item>
      </LevelDetailSettings>
    </div>
    <div class="Highscore">
      <Highscore :task-id="taskId" />
    </div>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { Level } from '@/types/api/Level';
import * as levelService from '@/services/level-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import LevelDetailSettings from '@/components/shared/organisms/game/LevelDetailSettings.vue';
import LevelCard from '@/components/shared/organisms/game/LevelCard.vue';
import draggable from 'vuedraggable';
import AddItem from '@/components/moderator/atoms/AddItem.vue';
import { IModeratorContent } from '@/types/ui/IModeratorContent';
import * as cashService from '@/services/cash-service';
import LevelStatistic from '@/modules/playing/coolit/organisms/LevelStatistic.vue';
import gameConfig from '@/modules/playing/coolit/data/gameConfig.json';
import defaultLevelConfig from '@/modules/playing/coolit/data/defaultLevels.json';
import LevelBuilder, {
  getLevelType,
} from '@/components/shared/organisms/game/LevelBuilder.vue';
import * as configParameter from '@/utils/game/configParameter';
import { LevelWorkflowType } from '@/types/game/LevelWorkflowType';
import * as themeColors from '@/utils/themeColors';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import * as taskService from '@/services/task-service';
import { Task } from '@/types/api/Task';
import { Module } from '@/types/api/Module';
import IdeaMap from '@/components/shared/organisms/IdeaMap.vue';
import * as placeable from '@/types/game/Placeable';
import ToolTip from '@/components/shared/atoms/ToolTip.vue';
import IdeaFilterBase, {
  defaultFilterData,
  FilterData,
} from '@/components/moderator/molecules/IdeaFilterBase.vue';
import { levelSortOrderOptions, sortLevels } from '@/utils/levelOrder';
import IdeaSortOrder from '@/types/enum/IdeaSortOrder';
import Highscore from '@/modules/playing/coolit/organisms/Highscore.vue';

/* eslint-disable @typescript-eslint/no-explicit-any*/
const emptyParameter = {
  state: LevelWorkflowType.created,
  type: configParameter.getDefaultLevelType(gameConfig.obstacles as any),
  items: [],
};

@Options({
  components: {
    IdeaFilterBase,
    Highscore,
    ToolTip,
    IdeaMap,
    FontAwesomeIcon,
    LevelBuilder,
    LevelStatistic,
    AddItem,
    LevelDetailSettings,
    LevelCard,
    draggable,
  },
})
export default class ModeratorContent extends Vue implements IModeratorContent {
  @Prop() readonly taskId!: string;
  levels: Level[] = [];
  activeStatisticLevelId: string | null = null;
  selectedLevel: Level | null = null;
  selectedLevelType = '';
  EndpointAuthorisationType = EndpointAuthorisationType;
  gameConfig = gameConfig;
  showSettings = false;
  newLevel: Partial<Level> = {
    name: '',
    description: '',
    parameter: { ...emptyParameter },
  };
  module: Module | null = null;
  filter: FilterData = { ...defaultFilterData, stateFilter: [] };
  levelSortOrderOptions = levelSortOrderOptions;
  preConfig = '';
  settingsLevel = this.newLevel;
  LevelWorkflowType = LevelWorkflowType;

  getSettingsForLevel = configParameter.getSettingsForLevel;
  getSettingsForLevelType = configParameter.getSettingsForLevelType;

  get showStatistic(): boolean {
    return !!this.activeStatisticLevelId;
  }

  set showStatistic(value: boolean) {
    if (!value) this.activeStatisticLevelId = null;
  }

  get possiblePreConfigNameList(): string[] {
    return Object.keys(defaultLevelConfig).filter(
      (name) => defaultLevelConfig[name].type === this.newLevel.parameter.type
    );
  }

  /** Levels filtered and sorted as chosen in the filter bar. */
  get displayLevels(): Level[] {
    return sortLevels(
      this.levels,
      this.filter.orderType,
      this.filter.orderAsc,
      this.filter.textFilter
    );
  }

  /** Drag and drop only in the manual order (ascending, unfiltered). */
  get orderIsChangeable(): boolean {
    return (
      this.filter.orderType === IdeaSortOrder.ORDER &&
      this.filter.orderAsc &&
      !this.filter.textFilter
    );
  }

  sharedStatusChanged(level: Level, value: boolean): void {
    if (this.selectedLevel && this.selectedLevel.id === level.id) {
      level = this.selectedLevel;
    }
    if (value) level.parameter.state = LevelWorkflowType.approved;
    else level.parameter.state = LevelWorkflowType.created;
    this.saveLevel(level);
  }

  getLevelColor(level: Level): string {
    if (level.parameter.state === LevelWorkflowType.approved) return 'white';
    return themeColors.getInformingColor('-light');
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateLevels);
    cashService.deregisterAllGet(this.updateTask);
  }

  customSaturation(placeable: placeable.Placeable): number {
    const placingRegions =
      gameConfig.obstacles[this.selectedLevelType].categories[placeable.type]
        .settings.placingRegions;
    const min = placingRegions[0][0][1] - 10;
    const max = placingRegions[0][2][1];
    return (placeable.position[1] - min) / (max - min);
  }

  customScale(placeable: placeable.Placeable): number {
    if (gameConfig.obstacles[this.selectedLevelType]) {
      const placingRegions =
        gameConfig.obstacles[this.selectedLevelType].categories[placeable.type]
          .settings.placingRegions;
      const min = placingRegions[0][0][1];
      const max = placingRegions[0][2][1];
      return ((placeable.position[1] - min) / (max - min)) * 0.75 + 0.5;
    }
    return 1;
  }

  unmounted(): void {
    this.deregisterAll();
  }

  @Watch('taskId', { immediate: true })
  reloadTaskSettings(): void {
    this.deregisterAll();
    levelService.registerGetLevels(
      this.taskId,
      this.updateLevels,
      EndpointAuthorisationType.MODERATOR,
      10
    );
    taskService.registerGetTaskById(
      this.taskId,
      this.updateTask,
      EndpointAuthorisationType.MODERATOR,
      60 * 60
    );
  }

  updateTask(task: Task): void {
    if (task.modules.length === 1) this.module = task.modules[0];
    else {
      const module = task.modules.find((t) => t.name === 'coolit');
      this.module = module ?? null;
    }
  }

  updateLevels(levels: Level[]): void {
    this.levels = [...levels].sort((a, b) => a.order - b.order);
  }

  refreshLevels(): void {
    levelService.refreshLevels(this.taskId);
  }

  dragDone(): void {
    this.levels.forEach((level, index) => {
      level.order = index;
      levelService.putLevel(
        { id: level.id, order: index },
        EndpointAuthorisationType.MODERATOR
      );
    });
  }

  dropdownCommand(command: string, level: Level): void {
    switch (command) {
      case 'statistic':
        this.activeStatisticLevelId = level.id;
        break;
    }
  }

  selectLevel(level: Level): void {
    if (this.selectedLevel !== level) {
      this.selectedLevelType = getLevelType(level, gameConfig.obstacles as any);
      this.selectedLevel = level;
    } else {
      this.selectedLevelType = '';
      this.selectedLevel = null;
    }
  }

  @Watch('showSettings', { immediate: true })
  onShowSettingsChanged(): void {
    if (this.showSettings) {
      this.newLevel.order = this.levels.length;
      this.newLevel.parameter = { ...emptyParameter };
    }
  }

  onTypeChanged(): void {
    this.preConfig = '';
  }

  @Watch('preConfig', { immediate: true })
  onPreConfigChanged(): void {
    if (this.preConfig) {
      this.newLevel.parameter.items = defaultLevelConfig[this.preConfig].items;
    } else this.newLevel.parameter.items = [];
  }

  addData(level: Level): void {
    if (!this.settingsLevel.id) {
      this.levels.push(level);
    } else {
      const index = this.levels.findIndex((item) => item.id === level.id);
      if (index > -1) {
        this.levels[index].name = level.name;
        this.levels[index].description = level.description;
      }
    }
    this.resetNewLevel();
  }

  resetNewLevel(): void {
    this.settingsLevel = this.newLevel;
    this.newLevel.name = '';
    this.newLevel.description = '';
    this.newLevel.parameter = { ...emptyParameter };
  }

  saveLevel(level: Level): void {
    levelService
      .putLevel(level, EndpointAuthorisationType.MODERATOR)
      .then(() => {
        this.refreshLevels();
      });
  }

  editNewLevel(): void {
    this.resetNewLevel();
    this.showSettings = true;
  }

  editLevel(level: Level): void {
    if (this.selectedLevel && this.selectedLevel.id === level.id) {
      level = this.selectedLevel;
    }
    this.settingsLevel = level;
    this.showSettings = true;
  }
}
</script>

<style scoped>
.level-icon {
  font-size: 2rem;
  margin: 0.8rem;
  color: var(--level-type-color);
}

.level-layout {
  height: 25rem;
  margin-bottom: 0.5rem;
}

.module-content {
  display: flex;
  flex: 1;
  flex-direction: column;
  padding-bottom: 1rem;
  .coolit-options {
    min-height: 70%;
    display: flex;
    flex: 1;
    flex-direction: column;
    align-items: stretch;
    padding-bottom: 1rem;
  }
}

@media only screen and (min-width: 950px) {
  .el-aside {
    overflow: hidden;
    --el-aside-width: 50%;
    padding-right: 2rem;
    display: flex;
    flex-direction: column;
    justify-content: stretch;
  }
}

@media only screen and (max-width: 949px) {
  .content-container {
    flex-direction: column;
  }
  .el-aside {
    overflow: hidden;
    --el-aside-width: 100%;
    display: flex;
    flex-direction: column;
    justify-content: stretch;
    height: 50vh;
  }
}
</style>
