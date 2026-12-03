<template>
  <div class="module-content">
    <div class="findit-options">
      <IdeaFilterBase
        v-model="filter"
        :use-state-filter="false"
        :sort-order-options="levelSortOrderOptions"
      />
      <el-container class="content-container">
        <el-aside v-if="selectedLevel">
          <el-tabs v-model="activeTab" v-if="selectedLevel" type="border-card">
            <el-tab-pane
              :label="$t('module.playing.findit.moderatorContent.tabs.play')"
              name="play"
            >
            </el-tab-pane>
            <el-tab-pane
              :label="$t('module.playing.findit.moderatorContent.tabs.edit')"
              name="edit"
              v-if="
                !selectedLevel.parameter.state ||
                selectedLevel.parameter.state !== LevelWorkflowType.approved
              "
            >
            </el-tab-pane>
          </el-tabs>
          <div style="height: 100%">
            <PlayState
              v-if="activeTab === 'play'"
              :taskId="taskId"
              :level="selectedLevel"
              :auth-header-typ="EndpointAuthorisationType.MODERATOR"
            ></PlayState>
            <LevelBuilder
              v-if="activeTab === 'edit'"
              :level="selectedLevel"
              v-model:level-type="selectedLevelType"
              :task-id="taskId"
              :auth-header-typ="EndpointAuthorisationType.MODERATOR"
              :gameConfig="gameConfig"
              :can-approve="true"
              :can-export="true"
              :collider-delta="20"
              :show-min-map="true"
              @approved="approved"
            ></LevelBuilder>
          </div>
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
                  '--level-type-color': getSettingsForLevel(gameConfig, element)
                    .color,
                }"
                @click="selectLevel(element)"
              >
                <template #icon>
                  <div class="level-icon">
                    <font-awesome-icon
                      :icon="getSettingsForLevel(gameConfig, element).icon"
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
                :text="$t('module.playing.findit.moderatorContent.add')"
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
          v-if="!settingsLevel.id && placeableList.length > 1"
          :label="$t('module.playing.findit.moderatorContent.levelType')"
          :prop="`parameter.type`"
        >
          <el-select
            v-model="settingsLevel.parameter.type"
            v-on:change="onTypeChanged"
          >
            <el-option
              v-for="configType of placeableList"
              :key="configType"
              :value="configType"
              :style="{
                color: getSettingsForLevelType(gameConfig, configType).color,
              }"
              :label="
                $t(
                  `module.playing.findit.participant.placeables.${configType}.name`
                )
              "
            >
              <font-awesome-icon
                :icon="getSettingsForLevelType(gameConfig, configType).icon"
              />
              &nbsp;
              {{
                $t(
                  `module.playing.findit.participant.placeables.${configType}.name`
                )
              }}
            </el-option>
          </el-select>
        </el-form-item>
        <el-form-item
          v-if="!settingsLevel.id && possiblePreConfigNameList.length > 0"
          :label="$t('module.playing.findit.moderatorContent.preConfig')"
          :prop="`preConfig`"
        >
          <el-select v-model="preConfig">
            <el-option
              value=""
              :label="$t('module.playing.findit.moderatorContent.noPreConfig')"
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
import LevelStatistic from '@/modules/playing/findit/organisms/LevelStatistic.vue';
import gameConfig from '@/modules/playing/findit/data/gameConfig.json';
import defaultLevelConfig from '@/modules/playing/findit/data/defaultLevels.json';
import LevelBuilder from '@/components/shared/organisms/game/LevelBuilder.vue';
import PlayState from '@/modules/playing/findit/organisms/PlayState.vue';
import * as configParameter from '@/utils/game/configParameter';
import { LevelWorkflowType } from '@/types/game/LevelWorkflowType';
import * as themeColors from '@/utils/themeColors';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import * as taskService from '@/services/task-service';
import { Task } from '@/types/api/Task';
import { Module } from '@/types/api/Module';
import ToolTip from '@/components/shared/atoms/ToolTip.vue';
import IdeaFilterBase, {
  defaultFilterData,
  FilterData,
} from '@/components/moderator/molecules/IdeaFilterBase.vue';
import { levelSortOrderOptions, sortLevels } from '@/utils/levelOrder';
import IdeaSortOrder from '@/types/enum/IdeaSortOrder';
import Highscore from '@/modules/playing/findit/organisms/Highscore.vue';

/* eslint-disable @typescript-eslint/no-explicit-any*/
const emptyParameter = {
  state: LevelWorkflowType.created,
  type: configParameter.getDefaultLevelType(gameConfig as any),
  items: [],
};

@Options({
  components: {
    IdeaFilterBase,
    Highscore,
    ToolTip,
    FontAwesomeIcon,
    PlayState,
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
  activeTab = 'play';
  gameConfig = gameConfig;
  showSettings = false;
  newLevel: Partial<Level> = {
    name: '',
    description: '',
    parameter: { ...emptyParameter },
  };
  settingsLevel = this.newLevel;
  module: Module | undefined = undefined;
  filter: FilterData = { ...defaultFilterData, stateFilter: [] };
  levelSortOrderOptions = levelSortOrderOptions;
  preConfig = '';

  getSettingsForLevel = configParameter.getSettingsForLevel;
  getSettingsForLevelType = configParameter.getSettingsForLevelType;
  LevelWorkflowType = LevelWorkflowType;

  get placeableList(): string[] {
    if (this.module && this.module.parameter.placeables) {
      return Object.keys(this.gameConfig).filter(
        (item) => item === this.module?.parameter.placeables
      );
    }
    return Object.keys(this.gameConfig);
  }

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
      this.module = task.modules.find((t) => t.name === 'findit');
    }
    emptyParameter.type = this.placeableList[0];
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
      this.selectedLevelType = '';
      this.selectedLevel = level;
      this.activeTab = 'play';
    } else {
      this.selectedLevel = null;
    }
  }

  approved(): void {
    this.activeTab = 'play';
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

  saveLevel(level: Level): void {
    levelService
      .putLevel(level, EndpointAuthorisationType.MODERATOR)
      .then(() => {
        this.refreshLevels();
      });
  }

  resetNewLevel(): void {
    this.settingsLevel = this.newLevel;
    this.newLevel.name = '';
    this.newLevel.description = '';
    this.newLevel.parameter = { ...emptyParameter };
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

.module-content {
  display: flex;
  flex: 1;
  flex-direction: column;
  .findit-options {
    min-height: 70%;
    display: flex;
    flex: 1;
    flex-direction: column;
    align-items: stretch;
    padding-bottom: 1rem;
  }
}

.el-tabs::v-deep(.el-tabs__content) {
  background-color: transparent;
  padding: 0;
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
