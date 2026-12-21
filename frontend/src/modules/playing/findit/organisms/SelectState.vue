<template>
  <div>
    <div class="link new" @click="selection = !selection">
      <span class="link-text">
        {{ $t('module.playing.findit.participant.newLevel') }}
      </span>
      <div class="newLevelSelectionContainer" v-if="selection">
        <el-button class="backButtonSelection" type="primary">
          {{ $t('participant.molecules.moduleInfo.prev') }}</el-button
        >
        <div
          v-for="configType of placeableList"
          :key="configType"
          :style="{
            height: 100 / placeableList.length + '%',
            color: getSettingsForLevelType(gameConfig, configType).color,
            backgroundImage:
              'url(' +
              getSettingsForLevelType(gameConfig, configType).background +
              ')',
          }"
          class="newLevelSelection"
          @click="levelSelected(null, configType)"
        >
          <div
            class="selectionWhite"
            :style="{ height: 100 / placeableList.length + '%' }"
          ></div>
          <font-awesome-icon
            :icon="getSettingsForLevelType(gameConfig, configType).icon"
          />
          <p>
            {{
              $t(
                `module.playing.findit.participant.placeables.${configType}.name`
              )
            }}
          </p>
        </div>
      </div>
      <!--      <el-dropdown
        v-on:command="levelSelected(null, $event)"
        size="large"
        popper-class="select-new-level-type"
      >
        <span class="link-text">
          {{ $t('module.playing.findit.participant.newLevel') }}
        </span>
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item
              v-for="configType of Object.keys(gameConfig)"
              :key="configType"
              :command="configType"
              :style="{
                color: getSettingsForLevelType(gameConfig, configType).color,
              }"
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
            </el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>-->
    </div>
    <div v-if="!selection">
      <div
        class="link media"
        :class="{ own: isOwnLevel(level), notApproved: !isApproved(level) }"
        v-for="level of levels"
        :key="level.id"
        :style="{
          '--level-type-color': getSettingsForLevel(gameConfig, level).color,
        }"
        @click="levelSelected(level)"
      >
        <div class="media-left">
          <font-awesome-icon
            :icon="getSettingsForLevel(gameConfig, level).icon"
          />
        </div>
        <div class="media-content">{{ level.name }}</div>
        <div class="media-right">
          <div>
            <el-rate
              v-model="mapping[level.id]"
              size="large"
              :max="3"
              :disabled="true"
            />
          </div>
          <div>
            <font-awesome-icon icon="coins" />
            {{ getPointsForLevel(level.id) }} / {{ maxLevelPoints }}
          </div>
        </div>
      </div>
    </div>
  </div>
  <DrawerBottomOverlay v-model="showHighScore" class="highscore">
    <template v-slot:header>
      {{ $t('module.playing.findit.participant.highscore.header') }}
    </template>
    <Highscore
      :task-id="taskId"
      :auth-header-typ="EndpointAuthorisationType.PARTICIPANT"
    />
    <template v-slot:footer>
      <el-button type="primary" @click="showHighScore = false">
        {{ $t('module.playing.coolit.participant.confirm') }}
      </el-button>
    </template>
  </DrawerBottomOverlay>
  <el-button class="open-highscore" v-on:click="showHighScore = true">
    <font-awesome-icon icon="trophy" />
  </el-button>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { Level } from '@/types/api/Level';
import * as cashService from '@/services/cash-service';
import * as authService from '@/services/auth-service';
import * as levelService from '@/services/level-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as taskParticipantService from '@/services/task-participant-service';
import { TaskParticipantIterationStep } from '@/types/api/TaskParticipantIterationStep';
import { GameStep } from '@/modules/playing/findit/utils/gameStep';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { TrackingManager } from '@/types/tracking/TrackingManager';
import * as configParameter from '@/utils/game/configParameter';
import { LevelWorkflowType } from '@/types/game/LevelWorkflowType';
import DrawerBottomOverlay from '@/components/participant/molecules/DrawerBottomOverlay.vue';
import Highscore from '../organisms/Highscore.vue';

@Options({
  components: { FontAwesomeIcon, DrawerBottomOverlay, Highscore },
  emits: ['selectionDone'],
})
/* eslint-disable @typescript-eslint/no-explicit-any*/
class SelectState extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: {} }) readonly gameConfig!: any;
  @Prop() readonly trackingManager!: TrackingManager;
  @Prop({ default: true }) readonly openHighScore!: boolean;
  @Prop({ default: '' }) readonly placeables!: string;
  levels: Level[] = [];
  result: TaskParticipantIterationStep[] = [];
  mapping: { [key: string]: number } = {};
  selection = false;
  showHighScore = false;
  EndpointAuthorisationType = EndpointAuthorisationType;

  getSettingsForLevel = configParameter.getSettingsForLevel;
  getSettingsForLevelType = configParameter.getSettingsForLevelType;

  get maxLevelPoints(): number {
    return this.trackingManager.getStarPoints(3);
  }

  get placeableList(): string[] {
    return Object.keys(this.gameConfig).filter(
      (item) => !this.placeables || item === this.placeables
    );
  }

  getPointsForLevel(levelId: string): number {
    return this.trackingManager.getStarPoints(this.mapping[levelId]);
  }

  mounted(): void {
    this.showHighScore = this.openHighScore;
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateLevels);
    cashService.deregisterAllGet(this.updateIterationSteps);
  }

  getStarsForLevel(levelId: string): number {
    if (this.result) {
      const resultItem = this.result.find(
        (item) => item && item.ideaId === levelId
      );
      if (resultItem) return resultItem.parameter.stars;
    }
    return 0;
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    if (this.taskId) {
      levelService.registerGetLevels(
        this.taskId,
        this.updateLevels,
        EndpointAuthorisationType.PARTICIPANT,
        3
      );
      taskParticipantService.registerGetIterationStepList(
        this.taskId,
        this.updateIterationSteps,
        EndpointAuthorisationType.PARTICIPANT,
        2 * 60
      );
    }
  }

  updateLevels(levels: Level[]): void {
    this.levels = levels.filter(
      (item) =>
        item.parameter.state === LevelWorkflowType.approved || item.isOwn
    );
    this.calculateResult();
  }

  isApproved(level: Level): boolean {
    return level.parameter.state === LevelWorkflowType.approved;
  }

  updateIterationSteps(steps: TaskParticipantIterationStep[]): void {
    const levelList = steps
      .map((item) => item.ideaId)
      .filter(
        (value, index, self) =>
          self.findIndex((item) => item === value) === index
      );
    this.result = [];
    for (const levelId of levelList) {
      const played = steps
        .filter(
          (item) =>
            item.ideaId === levelId && item.parameter.step === GameStep.Play
        )
        .sort((a, b) => b.parameter.stars - a.parameter.stars);
      if (played.length > 0) this.result.push(played[0]);
    }
    this.calculateResult();
  }

  calculateResult(): void {
    if (this.levels && this.result) {
      const mapping: { [key: string]: number } = {};
      for (const level of this.levels) {
        mapping[level.id] = this.getStarsForLevel(level.id);
      }
      this.mapping = mapping;
    }
  }

  isOwnLevel(level: Level): boolean {
    return level.participantId === authService.getParticipantId();
  }

  levelSelected(level: Level | null, levelType: string | null = null) {
    if (!level) {
      this.$emit('selectionDone', levelType, null);
    } else {
      const levelType = configParameter.getTypeForLevel(this.gameConfig, level);
      this.$emit('selectionDone', levelType, level);
    }
  }
}

export default SelectState;
</script>

<style lang="scss">
.select-new-level-type {
  width: 90%;
}
</style>

<style lang="scss" scoped>
.link {
  background-color: var(--color-primary);
  color: white;
  border-radius: var(--border-radius);
  margin: 1rem;
  padding: 1rem;
}

.new {
  background-color: var(--color-dark-contrast-light);
}

.own {
  background-color: var(--color-informing);
}

.notApproved {
  background-color: var(--color-gray);
}

.el-rate {
  --el-rate-fill-color: white;
  --el-rate-disabled-void-color: var(--color-gray-inactive);
}

.el-dropdown {
  width: 100%;
  color: white;

  .link-text {
    width: 100%;
  }
}

.el-dropdown-menu {
  width: 100%;
}

.media-left {
  font-size: 2rem;
  background-color: white;
  color: var(--level-type-color);
  margin: -0.8rem;
  margin-right: 1rem;
  padding: 0.8rem;
  border-radius: calc(var(--border-radius) - 0.2rem) 0 0
    calc(var(--border-radius) - 0.2rem);
  width: 3.5rem;
  display: flex;
  justify-content: center;
  align-items: center;
}

.el-rate--large {
  height: unset;
}

.media {
  align-items: unset;
}

.media-right {
  font-size: var(--font-size-small);
}

:focus-visible {
  outline: unset;
}

.newLevelSelection {
  width: 100%;
  display: flex;
  justify-content: center;
  align-items: center;
  background-size: cover;
  flex-direction: column;
  outline: 0.5rem solid var(--color-background);
  svg {
    width: 30%;
    height: 30%;
    z-index: 110;
  }
  p {
    z-index: 110;
    font-size: var(--font-size-xlarge);
    font-weight: var(--font-weight-bold);
    margin-top: 6pt;
  }
  .selectionWhite {
    width: 100%;
    background-color: #ffffff;
    position: absolute;
    opacity: 60%;
    transition: opacity 1s ease-in-out;
    z-index: 100;
  }
}

.newLevelSelectionContainer {
  position: absolute;
  top: 0;
  left: 0;
  width: calc(100%);
  height: 100%;
  z-index: 100;
  .backButtonSelection {
    position: absolute;
    top: 0.5rem;
    left: 0.5rem;
    z-index: 150;
  }
}

.highscore:deep(.footer) {
  text-align: center;
  background-color: unset;
}

.highscore {
  --footer-height: 4rem;
}

.open-highscore {
  position: absolute;
  margin: 0;
  bottom: 0.2rem;
  right: 0.2rem;
  text-align: center;
  background-color: transparent;
}
</style>
