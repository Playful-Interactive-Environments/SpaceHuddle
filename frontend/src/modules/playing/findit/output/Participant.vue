<template>
  <div ref="gameContainer" class="gameSpace">
    <module-info
      v-if="module"
      translation-path="module.playing.findit.participant.tutorial"
      image-directory="/assets/games/findit/tutorial"
      :module-info-entry-data-list="tutorialList"
      :info-type="`find-it-${gameStep}`"
      :active="gameState === GameState.Info"
      @infoRead="infoRead"
      :showTutorialOnlyOnce="
        (module.parameter.showTutorialOnlyOnce ||
          module.parameter.showTutorial === 1) &&
        !reloadTutorial
      "
      :show-tutorial="module.parameter.showTutorial !== 0"
    />
    <SelectState
      v-if="
        gameStep === GameStep.Select && gameState === GameState.Game && module
      "
      :task-id="taskId"
      :gameConfig="gameConfig"
      :tracking-manager="trackingManager"
      :open-high-score="levelDone"
      :placeables="module.parameter.placeables"
      @selectionDone="levelSelected"
    />
    <LevelBuilder
      v-if="gameStep === GameStep.Build && gameState === GameState.Game"
      :taskId="taskId"
      :level-type="selectedLevelType"
      :gameConfig="gameConfig"
      :show-min-map="true"
      @editFinished="editFinished"
    />
    <PlayState
      v-if="gameStep === GameStep.Play && gameState === GameState.Game"
      :taskId="taskId"
      :level="selectedLevel"
      @playFinished="playFinished"
    />
    <CollectedState
      v-if="gameStep === GameStep.Collect && gameState === GameState.Game"
      :level="selectedLevel"
      :play-state-result="playStateResult"
      @replayFinished="replayFinished"
    />
    <el-button
      v-if="gameStep === GameStep.Select && gameState === GameState.Game"
      class="tutorialButton"
      @click="
        () => {
          gameState = GameState.Info;
          reloadTutorial = true;
        }
      "
    >
      <font-awesome-icon :icon="['fas', 'lightbulb']" />&nbsp;
      {{ $t('module.playing.findit.participant.tutorial.menu') }}
    </el-button>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as moduleService from '@/services/module-service';
import { Module } from '@/types/api/Module';
import * as cashService from '@/services/cash-service';
import LevelBuilder, {
  BuildStateResult,
} from '@/components/shared/organisms/game/LevelBuilder.vue';
import PlayState, {
  PlayStateResult,
} from '@/modules/playing/findit/organisms/PlayState.vue';
import SelectState from '@/modules/playing/findit/organisms/SelectState.vue';
import ModuleInfo, {
  ModuleInfoEntryData,
} from '@/components/participant/molecules/ModuleInfo.vue';
import { TrackingManager } from '@/types/tracking/TrackingManager';
import TaskParticipantIterationStepStatesType from '@/types/enum/TaskParticipantIterationStepStatesType';
import { Level, LevelResult } from '@/types/api/Level';
import gameConfig from '@/modules/playing/findit/data/gameConfig.json';
import CollectedState from '@/modules/playing/findit/organisms/CollectedState.vue';
import { registerDomElement, unregisterDomElement } from '@/vunit';
import TaskParticipantIterationStatesType from '@/types/enum/TaskParticipantIterationStatesType';
import * as levelService from '@/services/level-service';

/**
 * Highscore value of a result: collected items, plus the correct classified items if all were collected.
 */
const getHighScoreRating = (parameter: Partial<PlayStateResult>): number => {
  const collected = parameter.collected ?? 0;
  return (
    collected +
    (collected === parameter.total ? parameter.correctClassified ?? 0 : 0)
  );
};

export enum GameStep {
  Select = 'select',
  Build = 'build',
  Play = 'play',
  Collect = 'collect',
}

enum GameState {
  Info = 'info',
  Game = 'game',
}

@Options({
  components: {
    CollectedState,
    ModuleInfo,
    LevelBuilder,
    PlayState,
    SelectState,
  },
  emits: ['update:useFullSize'],
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
export default class Participant extends Vue {
  @Prop() readonly taskId!: string;
  @Prop() readonly moduleId!: string;
  @Prop({ default: false }) readonly useFullSize!: boolean;
  @Prop({ default: '' }) readonly backgroundClass!: string;
  module: Module | null = null;
  selectedLevel: Level | null = null;
  selectedLevelType: string | null = null;
  //spritesheet!: PIXI.Spritesheet;
  playStateResult: PlayStateResult | null = null;
  highScore: LevelResult | null = null;
  results: LevelResult[] = [];
  levelDone = false;
  reloadTutorial = false;

  // Flag which indicates if the window size has finished calculating.
  sizeCalculated = false;

  // The general state of the game (tutorial, playing, ...) and smaller steps (edit-mode, play-mode, ...) within those states.
  gameStep = GameStep.Select;
  GameStep = GameStep;
  gameState = GameState.Game;
  GameState = GameState;

  trackingManager!: TrackingManager;

  gameConfig = gameConfig;

  // Vue Callbacks for mounting and unmounting / loading and unloading.
  domKey = '';
  mounted(): void {
    this.domKey = registerDomElement(
      this.$refs.gameContainer as HTMLElement,
      () => {
        document.body.style.overflowY = 'hidden';
        this.sizeCalculated = true;
      },
      500
    );
    levelService.registerGetLevelResults(
      this.taskId,
      this.updateHighScore,
      EndpointAuthorisationType.PARTICIPANT,
      60 * 60
    );
  }

  unmounted(): void {
    document.body.style.removeProperty('overflow-y');
    this.deregisterAll();
    unregisterDomElement(this.domKey);
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateModule);
    cashService.deregisterAllGet(this.updateHighScore);
    if (this.trackingManager) this.trackingManager.deregisterAll();
  }

  infoRead(): void {
    this.gameState = GameState.Game;
  }

  levelSelected(levelType: string, level: Level | null) {
    this.selectedLevelType = levelType;
    this.selectedLevel = level;
    this.loadHighScore();
    this.gameState = GameState.Info;
    this.gameStep = !level ? GameStep.Build : GameStep.Play;

    if (this.selectedLevel) {
      const levelId = this.selectedLevel.id;
      const result = this.results.find((item) => item.levelId === levelId);
      if (result) this.highScore = result;
    }

    if (this.trackingManager) {
      this.trackingManager.saveIteration({
        gameStep: this.gameStep,
        levelId: level?.id,
      });
    }
  }

  @Watch('gameState', { immediate: true })
  onGameStateChanged(): void {
    if (this.gameState !== GameState.Info) {
      this.reloadTutorial = false;
    }
  }

  // Watch and update the current module in case any changes happen.
  @Watch('moduleId', { immediate: true })
  onModuleIdChanged(): void {
    if (this.moduleId) {
      moduleService.registerGetModuleById(
        this.moduleId,
        this.updateModule,
        EndpointAuthorisationType.PARTICIPANT,
        60 * 60
      );
    }
  }

  updateModule(module: Module): void {
    this.module = module;
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    if (this.taskId) {
      this.trackingManager = new TrackingManager(this.taskId, {});
    }
  }

  // Get the filenames for the tutorial images. Should all have the same file extension!
  get tutorialList(): (string | ModuleInfoEntryData)[] {
    switch (this.gameStep) {
      case GameStep.Build:
        return [{ key: 'placing', texture: 'placing.gif' }];
      case GameStep.Play:
        return [{ key: 'finding', texture: 'finding.gif' }];
      case GameStep.Select:
        return [
          { key: 'placing', texture: 'placing.gif' },
          { key: 'finding', texture: 'finding.gif' },
        ];
    }
    return [];
  }

  // Callbacks when stages are finished.
  async editFinished(
    newLevelId: string | null,
    result: BuildStateResult
  ): Promise<void> {
    this.gameStep = GameStep.Select;
    this.gameState = GameState.Info;

    if (this.trackingManager && newLevelId) {
      (result as any).step = GameStep.Build;
      await this.trackingManager.createInstanceStep(
        newLevelId,
        TaskParticipantIterationStepStatesType.NEUTRAL,
        result,
        1,
        null,
        true
      );
    }

    if (this.trackingManager) {
      await this.trackingManager.saveIteration({
        gameStep: this.gameStep,
        levelId: null,
      });
    }
  }

  async playFinished(result: PlayStateResult): Promise<void> {
    this.playStateResult = result;
    this.gameStep = GameStep.Collect;
    //this.gameState = GameState.Info;

    if (this.trackingManager && this.selectedLevel) {
      (result as any).step = GameStep.Play;
      (result as any).state = this.selectedLevel?.parameter.state;
      (result as any).isOwn = this.selectedLevel?.isOwn;
      (result as any).finished = true;
      await this.trackingManager.createInstanceStep(
        this.selectedLevel.id,
        result.collected === result.total
          ? TaskParticipantIterationStepStatesType.CORRECT
          : TaskParticipantIterationStepStatesType.WRONG,
        result,
        result.stars,
        null,
        true,
        (item) => item.parameter.step === GameStep.Play
      );
    }
    this.saveHighScore();
  }

  async replayFinished(
    classified: string[],
    correctClassified: string[]
  ): Promise<void> {
    this.levelDone = true;
    this.gameStep = GameStep.Select;
    this.gameState = GameState.Info;
    const parameter = this.playStateResult;
    if (parameter) {
      parameter.classified = classified.length;
      parameter.correctClassified = correctClassified.length;
    }
    const isAllCollected = parameter && parameter.collected === parameter.total;
    const isAllCorrect = correctClassified.length === classified.length;
    if (isAllCorrect && isAllCollected && parameter) parameter.stars = 3;
    this.trackingManager.saveIterationStep(
      {
        correctClassified: correctClassified.length,
        classified: classified.length,
        stars: parameter?.stars,
      },
      correctClassified.length === classified.length
        ? TaskParticipantIterationStepStatesType.CORRECT
        : TaskParticipantIterationStepStatesType.WRONG,
      isAllCollected && isAllCorrect ? 3 : null,
      null,
      true,
      (item) => item.parameter.step === GameStep.Play
    );

    if (this.trackingManager) {
      await this.trackingManager.saveIteration(
        {
          gameStep: this.gameStep,
          levelId: null,
        },
        isAllCollected && isAllCorrect
          ? TaskParticipantIterationStatesType.WIN
          : TaskParticipantIterationStatesType.LOOS
      );
      if (isAllCollected && isAllCorrect) {
        this.trackingManager.setFinishedState(this.module, {
          rate: 3,
        });
      } else this.trackingManager.setFinishedState(this.module);
    }
    this.saveHighScore();
    this.selectedLevel = null;
  }

  updateHighScore(results: LevelResult[]): void {
    this.results = results;
    this.loadHighScore();
  }

  loadHighScore(): void {
    if (this.selectedLevel) {
      const levelId = this.selectedLevel.id;
      const result = this.results.find((item) => item.levelId === levelId);
      if (result) this.highScore = result;
      else this.highScore = null;
    } else this.highScore = null;
  }

  saveHighScore(): void {
    const parameter = this.playStateResult;
    if (!parameter || !this.selectedLevel) return;
    const rating = getHighScoreRating(parameter);
    if (this.highScore) {
      const highScoreRating = getHighScoreRating(this.highScore.parameter);
      if (
        highScoreRating < rating ||
        (highScoreRating === rating &&
          this.highScore.parameter.time <= parameter.time)
      ) {
        this.highScore.stars = parameter.stars;
        this.highScore.parameter = { ...parameter };
      }
      levelService.putLevelResult(this.taskId, {
        levelId: this.highScore.levelId,
        stars: this.highScore.stars,
        parameter: this.highScore.parameter,
      });
    } else {
      levelService
        .putLevelResult(this.taskId, {
          levelId: this.selectedLevel.id,
          stars: parameter.stars,
          parameter: parameter,
        })
        .then((result) => {
          this.highScore = result;
        });
    }
  }
}
</script>

<style lang="scss" scoped>
.gameSpace {
  position: relative;
}
.tutorialButton {
  position: absolute;
  margin: 0;
  bottom: 0.2rem;
  left: 0.2rem;
  text-align: center;
  background-color: transparent;
}
</style>
