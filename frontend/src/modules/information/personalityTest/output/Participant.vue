<template>
  <ParticipantModuleDefaultContainer
    :task-id="taskId"
    :module="moduleName"
    :showLoadingState="showSavingState || !activeQuestionLoaded"
    :key="resultKey"
  >
    <div id="loadingScreen" v-if="loading">
      <span
        >{{
          $t('module.information.personalityTest.participant.waiting')
        }}...</span
      >
      <span
        id="loading"
        v-loading="true"
        element-loading-background="rgba(0, 0, 0, 0)"
      ></span>
    </div>
    <template #footer>
      <span class="previousNext">
        <el-button
          type="primary"
          class="el-button--submit"
          native-type="submit"
          :disabled="!hasPreviousQuestion"
          v-if="!submitScreen"
          @click="goToPreviousQuestion"
          :class="{ submitScreenButton: submitScreen }"
        >
          {{ $t('module.information.personalityTest.participant.previous') }}
        </el-button>
        <el-button
          type="primary"
          class="el-button--submit"
          native-type="submit"
          :disabled="!hasNextQuestion || !questionAnswered"
          v-if="hasNextQuestion && !submitScreen"
          @click="goToNextQuestion"
        >
          {{ $t('module.information.personalityTest.participant.next') }}
        </el-button>
        <el-button
          type="primary"
          class="el-button--submit"
          native-type="submit"
          :disabled="hasNextQuestion || !questionAnswered"
          v-if="!hasNextQuestion && !submitScreen"
          @click="goToSubmitScreen"
        >
          {{ $t('module.information.personalityTest.participant.submit') }}
        </el-button>
      </span>
    </template>
    <div class="question" v-if="activeQuestion">
      {{ activeQuestion.order + 1 }}.
      {{
        $t(
          `module.information.personalityTest.${test}.questions.${convertToI18nKey(
            activeQuestion.description ?? ''
          )}.text`
        )
      }}
    </div>
    <el-space
      direction="vertical"
      class="fill"
      v-if="activeQuestion && activeQuestionType === QuestionType.ORDER"
    >
      <draggable
        v-model="orderAnswers"
        tag="ul"
        :component-data="{
          name: 'flip-list',
          type: 'transition',
        }"
        v-bind="dragOptions"
        group="orderAnswers"
        @start="dragging = true"
        @end="handleOrderChange"
        item-key="answer"
      >
        <template #item="{ element }">
          <div class="media orderDraggable link outline-thick">
            <h2 class="media-left">
              {{ orderAnswers.indexOf(element) + 1 }}
            </h2>
            <p class="media-content">
              {{
                $t(
                  `module.information.personalityTest.${test}.answers.${convertToI18nKey(
                    element.title
                  )}`
                )
              }}
            </p>
          </div>
        </template>
      </draggable>
    </el-space>
    <el-space
      direction="vertical"
      class="fill"
      v-else-if="
        activeQuestion && activeQuestionType === QuestionType.SINGLECHOICE
      "
    >
      <el-radio-group
        v-model="activeAnswer.textValue"
        v-on:change="choiceChanged"
      >
        <el-radio
          v-for="answer in activeQuestion.answers"
          :key="answer.id"
          :value="answer.id"
          border
        >
          {{
            $t(
              `module.information.personalityTest.${test}.answers.${convertToI18nKey(
                answer.title
              )}`
            )
          }}
        </el-radio>
      </el-radio-group>
    </el-space>
    <div
      v-else-if="activeQuestion && activeQuestionType === QuestionType.RATING"
    >
      1 <font-awesome-icon icon="star" /> =
      {{ $t(`module.information.personalityTest.${test}.enum.rating.1`) }}
      <br />
      5 <font-awesome-icon icon="star" /> =
      {{ $t(`module.information.personalityTest.${test}.enum.rating.5`) }}
      <br />
      <el-rate
        :max="5"
        v-model="activeAnswer.numValue"
        size="large"
        v-on:change="inputChanged"
      ></el-rate>
    </div>
    <div
      v-else-if="activeQuestion && activeQuestionType === QuestionType.YESNO"
    >
      <el-radio-group
        v-model="activeAnswer.numValue"
        size="large"
        v-on:change="inputChanged"
      >
        <el-radio-button :value="1">{{
          $t(`module.information.personalityTest.participant.yes`)
        }}</el-radio-button>
        <el-radio-button :value="0">{{
          $t(`module.information.personalityTest.participant.no`)
        }}</el-radio-button>
      </el-radio-group>
    </div>
    <div id="submitScreen" v-if="activeAnswer.isSaved">
      <span>{{
        $t(
          `module.information.personalityTest.${test}.participant.thanksIndividual`
        )
      }}</span>
    </div>
    <ParticipantResult
      v-if="submitScreen && resultValue"
      :test="test"
      :result-value="resultValue"
    />
  </ParticipantModuleDefaultContainer>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import ParticipantModuleDefaultContainer from '@/components/participant/organisms/layout/ParticipantModuleDefaultContainer.vue';
import * as moduleService from '@/services/module-service';
import { Module } from '@/types/api/Module';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as quizService from '@/services/quiz-service';
import {
  Answer,
  Choice,
  ChoiceAnswerInput,
  getQuestionResultStorage,
  getQuestionResultStorageFromQuestionType,
  parseNumber,
  Question,
  QuestionResultStorage,
  QuestionType,
} from '@/modules/information/quiz/types/Question';
import * as cashService from '@/services/cash-service';
import draggable from 'vuedraggable';
import TaskParticipantStatesType from '@/types/enum/TaskParticipantStatesType';
import TaskParticipantIterationStepStatesType from '@/types/enum/TaskParticipantIterationStepStatesType';
import TaskParticipantIterationStatesType from '@/types/enum/TaskParticipantIterationStatesType';
import { TrackingManager } from '@/types/tracking/TrackingManager';
import { delay, until } from '@/utils/wait';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import {
  convertToI18nKey,
  ResultCalculation,
  ResultValue,
} from '@/modules/information/personalityTest/types/ResultType';
import ParticipantResult from '@/modules/information/personalityTest/organisms/ParticipantResult/default.vue';
import * as importService from '@/modules/information/personalityTest/utils/import';

interface AnswerValue {
  numValue: number | null;
  textValue: string | null;
  selectionList: string[];
  isSaved: boolean;
}

@Options({
  methods: { convertToI18nKey },
  components: {
    FontAwesomeIcon,
    ParticipantModuleDefaultContainer,
    draggable,
    ParticipantResult: ParticipantResult,
  },
})
/* eslint-disable @typescript-eslint/no-explicit-any*/
class Participant extends Vue {
  // provided by @Options (computed / methods); declared for type checking only
  declare convertToI18nKey: typeof convertToI18nKey;

  @Prop() readonly taskId!: string;
  @Prop() readonly moduleId!: string;
  @Prop({ default: false }) readonly useFullSize!: boolean;
  @Prop({ default: '' }) readonly backgroundClass!: string;
  activeQuestion: Question | null = null;
  module: Module | null = null;
  test = '';
  EndpointAuthorisationType = EndpointAuthorisationType;
  activeQuestionIndex = -1;
  questionCount = 0;

  trackingManager!: TrackingManager;

  activeAnswer: AnswerValue = {
    numValue: null,
    textValue: null,
    selectionList: [],
    isSaved: false,
  };
  // own choice (answer of the participant) per question id
  ownChoices: { [questionId: string]: Choice } = {};
  choicesLoaded = false;
  resultValue: ResultValue | null = null;
  calculation: ResultCalculation = new ResultCalculation();

  QuestionType = QuestionType;
  orderAnswers: Answer[] = [];
  dragging = false;
  dragOptions = {
    animation: 200,
    group: 'description',
    disabled: false,
    ghostClass: 'ghost',
  };

  submitScreen = false;
  resultKey = 0;

  get loading(): boolean {
    return this.questions.length === 0 || !this.choicesLoaded;
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    this.deregisterAll();
    if (this.taskId) {
      this.trackingManager = new TrackingManager(this.taskId, {});
      this.trackingManager.callbackUpdateState = this.updateState;
      this.trackingManager.callbackUpdateFinalStepList =
        this.updateStoredAnswers;
    }
    quizService.registerGetQuestions(
      this.taskId,
      this.updateQuestions,
      EndpointAuthorisationType.PARTICIPANT,
      60 * 60
    );
    quizService.registerGetTaskChoices(
      this.taskId,
      this.updateChoices,
      EndpointAuthorisationType.PARTICIPANT,
      60 * 60
    );
  }

  updateChoices(choices: Choice[]): void {
    const ownChoices: { [questionId: string]: Choice } = {};
    for (const choice of choices) ownChoices[choice.questionId] = choice;
    this.ownChoices = ownChoices;
    this.choicesLoaded = true;
    this.loadStoredAnswersForActiveQuestion();
  }

  setOwnChoice(questionId: string, choice: Choice | null): void {
    if (choice) this.ownChoices[questionId] = choice;
    else delete this.ownChoices[questionId];
  }

  async handleOrderChange(): Promise<void> {
    this.dragging = false;
    await this.changeOrderVotes();
  }

  get activeQuestionId(): string {
    if (this.activeQuestion && this.activeQuestion.id) {
      return this.activeQuestion.id;
    }
    return '';
  }

  get activeQuestionType(): QuestionType {
    if (this.activeQuestion) return this.activeQuestion.questionType;
    return QuestionType.RATING;
  }

  initData = true;
  mounted(): void {
    this.initData = true;
  }

  get hasNextQuestion(): boolean {
    return this.activeQuestionIndex + 1 < this.questionCount;
  }

  async trackState(): Promise<void> {
    let answers: string[] | number | null = null;
    if (
      getQuestionResultStorageFromQuestionType(this.activeQuestionType) ===
      QuestionResultStorage.ANSWERS
    ) {
      answers = [];
      if (this.activeQuestionType === QuestionType.ORDER) {
        for (const answer of this.orderAnswers) {
          if (answer.id) answers.push(answer.id);
        }
      } else if (this.activeQuestion && this.activeAnswer.textValue) {
        answers.push(this.activeAnswer.textValue);
      }
    } else {
      answers = this.activeAnswer.numValue;
    }
    if (this.trackingManager) {
      if (
        !this.trackingManager.iterationStep ||
        this.trackingManager.iterationStep.ideaId !== this.activeQuestionId ||
        this.trackingManager.iterationStep.iteration !==
          this.trackingManager.iteration?.iteration
      ) {
        await this.trackingManager.createInstanceStepPoints(
          this.activeQuestionId,
          TaskParticipantIterationStepStatesType.NEUTRAL,
          {
            answer: answers,
          },
          10,
          null,
          true,
          false,
          () => true
        );
      } else {
        await this.trackingManager.saveIterationStep(
          {
            answer: answers,
          },
          TaskParticipantIterationStepStatesType.NEUTRAL,
          null,
          10,
          true,
          null,
          false,
          () => true
        );
      }
    }
  }

  async submitAnswer(isSaved = false): Promise<void> {
    let hasChanges = false;
    this.activeAnswer.isSaved = isSaved;
    if (isSaved) {
      this.showSavingState = true;
    }
    if (
      getQuestionResultStorageFromQuestionType(this.activeQuestionType) ===
      QuestionResultStorage.VALUE
    ) {
      hasChanges = await this.saveValue();
    } else {
      hasChanges = await this.saveAnswers();
    }
    if (hasChanges) await this.trackState();
    if (isSaved) {
      this.showSavingState = false;
    }
  }

  /** save the answer of a value question (rating, yes / no) as choice.value */
  async saveValue(): Promise<boolean> {
    const questionId = this.activeQuestionId;
    if (!questionId) return false;
    let answerValue: number | null = null;
    if (
      this.activeQuestionType === QuestionType.RATING ||
      this.activeQuestionType === QuestionType.YESNO
    )
      answerValue = this.activeAnswer.numValue;
    const value = answerValue !== null ? answerValue.toString() : '';
    const choice = this.ownChoices[questionId];
    if (choice) {
      if (value !== '') {
        if (choice.value === value) return false;
        this.setOwnChoice(
          questionId,
          await quizService.putChoice(this.taskId, choice, { value: value })
        );
      } else {
        await quizService.deleteChoice(this.taskId, choice);
        this.setOwnChoice(questionId, null);
        this.activeAnswer.isSaved = false;
        this.activeAnswer.numValue = null;
        this.activeAnswer.textValue = null;
      }
      return true;
    } else if (value !== '') {
      this.setOwnChoice(
        questionId,
        await quizService.postChoice(this.taskId, questionId, { value: value })
      );
      return true;
    }
    return false;
  }

  /** save the chosen answer options (order: rating = position, single choice: rating = 1) */
  async saveAnswers(): Promise<boolean> {
    const questionId = this.activeQuestionId;
    if (
      !questionId ||
      this.activeAnswer.selectionList.length === 0 ||
      !this.activeQuestion?.answers.find(
        (item) => item.id === this.activeAnswer.selectionList[0]
      )
    ) {
      return false;
    }
    const answers: ChoiceAnswerInput[] = this.activeAnswer.selectionList.map(
      (answerId, index) => {
        return {
          id: answerId,
          rating: this.activeQuestionType === QuestionType.ORDER ? index : 1,
          detailRating: 1,
        };
      }
    );
    const choice = this.ownChoices[questionId];
    if (choice) {
      const unchanged =
        choice.answers.length === answers.length &&
        answers.every((answer) =>
          choice.answers.find(
            (chosen) =>
              chosen.id === answer.id && chosen.rating === answer.rating
          )
        );
      if (unchanged) return false;
      this.setOwnChoice(
        questionId,
        await quizService.putChoice(this.taskId, choice, { answers: answers })
      );
    } else {
      this.setOwnChoice(
        questionId,
        await quizService.postChoice(this.taskId, questionId, {
          answers: answers,
        })
      );
    }
    return true;
  }

  async inputChanged(): Promise<void> {
    await delay(100);
    this.questionAnswered = this.getQuestionAnswered();
  }

  async choiceChanged(): Promise<void> {
    if (this.activeAnswer.textValue) {
      this.activeAnswer.selectionList = [this.activeAnswer.textValue];
    }
    await delay(100);
    this.questionAnswered = this.getQuestionAnswered();
  }

  showSavingState = false;
  async goToNextQuestion(
    event: PointerEvent | null,
    initData = false
  ): Promise<void> {
    this.showSavingState = true;
    this.initData = initData;
    if (this.submitScreen) {
      this.submitScreen = false;
    }
    if (this.hasNextQuestion) {
      await this.submitAnswer();
      this.resetQuestion();
      this.activeQuestionIndex++;
      this.setActiveQuestion();
      this.reloadAnswers();
    } else await this.goToSubmitScreen();
    this.showSavingState = false;
  }

  async goToSubmitScreen(): Promise<void> {
    this.showSavingState = true;
    this.submitScreen = true;
    await this.submitAnswer();
    const answerList: { [key: string]: number | { [key: string]: number } } =
      {};
    for (const question of this.questions) {
      if (question.id && question.description) {
        const choice = this.ownChoices[question.id];
        if (
          question.questionType === QuestionType.RATING ||
          question.questionType === QuestionType.YESNO
        ) {
          answerList[question.description] = parseNumber(choice?.value) ?? NaN;
        } else {
          const orderList = quizService.getChosenAnswerIds(choice).reverse();
          const answerValues: { [key: string]: number } = {};
          for (const answer of question.answers) {
            if (answer.title) {
              answerValues[answer.title] =
                orderList.findIndex((item) => item === answer.id) + 1;
            }
          }
          answerList[question.description] = answerValues;
        }
      }
    }
    this.resultValue = this.calculation.calculateResult(answerList);
    this.resetQuestion();
    if (this.trackingManager) {
      await this.trackingManager.saveIteration(
        this.resultValue,
        TaskParticipantIterationStatesType.PARTICIPATED,
        null,
        true
      );
    }
    this.activeQuestionIndex++;
    this.setActiveQuestion();
    this.reloadAnswers();
    if (this.trackingManager) {
      await this.trackingManager.saveState(
        {
          answeredQuestionCount: this.questionCount,
          ...this.resultValue,
        },
        TaskParticipantStatesType.FINISHED
      );
    }
    this.showSavingState = false;
  }

  get hasPreviousQuestion(): boolean {
    return this.activeQuestionIndex > 0;
  }

  async goToPreviousQuestion(): Promise<void> {
    this.showSavingState = true;
    this.initData = false;
    if (this.submitScreen) {
      this.submitScreen = false;
    }
    if (this.hasPreviousQuestion) {
      await this.submitAnswer();
      this.resetQuestion();
      this.activeQuestionIndex--;
      this.setActiveQuestion();
      this.reloadAnswers();
    }
    this.showSavingState = false;
  }

  async changeOrderVotes(): Promise<void> {
    this.activeAnswer.selectionList = this.orderAnswers
      .filter((item) => item.id)
      .map((item) => item.id as string);
    this.questionAnswered = this.getQuestionAnswered();
  }

  get moduleName(): string {
    if (this.module) return this.module.name;
    return '';
  }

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
    this.test = module.parameter.test;
    importService.importCalculation(this.test).then((input) => {
      this.calculation = input;
    });
    if (this.activeQuestionIndex === -1) {
      this.activeQuestionIndex = 0;
      this.setActiveQuestion();
    }
    importService
      .importComponent('ParticipantResult', this.test)
      .then((component) => {
        if (this.$options.components) {
          this.$options.components['ParticipantResult'] = component as any;
          this.resultKey++;
        }
      });
  }

  setActiveQuestion(): void {
    const oldActiveQuestionIndex = this.questions.findIndex(
      (item) => this.activeQuestionId && item.id === this.activeQuestionId
    );
    if (oldActiveQuestionIndex !== this.activeQuestionIndex) {
      this.activeQuestionLoaded = false;
      this.resetQuestion(false);
      this.reloadAnswers();
      this.activeQuestion = this.questions[this.activeQuestionIndex];
    }
  }

  activeQuestionLoaded = false;
  @Watch('activeQuestion', { immediate: true })
  async onActiveQuestionChanged(
    newValue: Question | null,
    oldValue: Question | null
  ): Promise<void> {
    if (!newValue) {
      this.activeQuestionLoaded = true;
      return;
    }
    this.activeQuestionLoaded = false;
    const newQuestionResultStorage = getQuestionResultStorage(newValue);
    if (
      newQuestionResultStorage !== getQuestionResultStorage(oldValue) ||
      newValue.id !== oldValue?.id
    ) {
      cashService.deregisterAllGet(this.updateQuestionChoices);
      if (newValue.id) {
        if (this.activeQuestionType === QuestionType.ORDER) {
          this.loadSavedOrder();
        }

        if (newQuestionResultStorage === QuestionResultStorage.ANSWERS) {
          quizService.registerGetQuestionChoices(
            newValue.id,
            this.updateQuestionChoices,
            EndpointAuthorisationType.PARTICIPANT,
            60 * 60
          );
          this.prefetchNextQuestion(newValue.id);
        } else {
          this.loadStoredAnswersForActiveQuestion();
        }
      }
    }
  }

  get hasVotesForActiveQuestion(): boolean {
    return (
      this.activeAnswer.selectionList.length > 0 &&
      !!this.activeQuestion &&
      this.activeQuestion.answers.length > 0 &&
      !!this.activeQuestion.answers.find(
        (answer) =>
          answer.id && this.activeAnswer.selectionList.includes(answer.id)
      )
    );
  }

  /** own choice for the active answer option question */
  async updateQuestionChoices(choices: Choice[]): Promise<void> {
    const questionId = this.activeQuestionId;
    const choice = choices.find((item) => item.questionId === questionId);
    if (!questionId || (choices.length > 0 && !choice)) return;
    this.setOwnChoice(questionId, choice ?? null);
    const selectionList = quizService.getChosenAnswerIds(choice);
    this.activeAnswer.selectionList = selectionList;
    this.activeAnswer.isSaved = false;
    await until(
      () => this.activeQuestion && this.activeQuestion.answers.length > 0
    );
    if (
      this.activeQuestionType === QuestionType.SINGLECHOICE &&
      selectionList.length > 0
    ) {
      this.activeAnswer.textValue = selectionList[0];
    } else this.activeAnswer.textValue = null;
    if (questionId === this.activeQuestionId) {
      if (this.hasVotesForActiveQuestion) this.loadSavedOrder();
      await this.skipAnswerQuestions();
      this.activeQuestionLoaded = true;
    }
  }

  async loadSavedOrder(): Promise<void> {
    const isCorrectOrdered = (orderAnswers: Answer[]): boolean => {
      for (let i = 0; i < orderAnswers.length; i++) {
        if (orderAnswers[i].order !== i) return false;
      }
      return true;
    };

    const randomSort = (orderAnswers: Answer[], shuffleCount = 0): Answer[] => {
      orderAnswers = orderAnswers.sort(() => 0.5 - Math.random());
      if (isCorrectOrdered(orderAnswers) && orderAnswers.length > 1) {
        if (shuffleCount < 10)
          return randomSort(orderAnswers, shuffleCount + 1);
        else {
          const first = orderAnswers[0];
          orderAnswers[0] = orderAnswers[1];
          orderAnswers[1] = first;
        }
      }
      return orderAnswers;
    };

    if (this.activeQuestionType === QuestionType.ORDER) {
      if (!this.activeQuestion || this.activeQuestion.answers.length === 0)
        await until(
          () => this.activeQuestion && this.activeQuestion.answers.length > 0,
          1000
        );
      if (this.activeQuestion && this.activeQuestion.answers.length > 0) {
        const orderAnswers = [...this.activeQuestion.answers];
        if (this.hasVotesForActiveQuestion) {
          const sortOrder = this.activeAnswer.selectionList;
          const sortedVotes: Answer[] = [];
          for (let i = 0; i < sortOrder.length; i++) {
            const option = orderAnswers.find(
              (option) => option.id === sortOrder[i]
            );
            if (option) sortedVotes.push(option);
          }
          this.orderAnswers = sortedVotes;
        } else {
          this.orderAnswers = randomSort(orderAnswers);
          this.handleOrderChange().then(() => {
            this.questionAnswered = this.getQuestionAnswered();
          });
        }
      }
    }
  }

  storedAnswerList: { [key: number]: AnswerValue } = {};
  resetQuestion(resetPublicBaseInput = true): void {
    if (resetPublicBaseInput) {
      this.activeQuestion = null;
      this.storedAnswerList[this.activeQuestionIndex] = {
        ...this.activeAnswer,
      };
    }
    this.loadedValueChoiceId = null;
    this.activeAnswer.isSaved = false;
    this.activeAnswer.numValue = null;
    this.activeAnswer.textValue = null;
    this.activeAnswer.selectionList = [];
    this.activeQuestionLoaded = false;
    this.questionAnswered = false;
  }

  reloadAnswers(): void {
    if (this.storedAnswerList[this.activeQuestionIndex]) {
      const answer = this.storedAnswerList[this.activeQuestionIndex];
      this.activeAnswer.isSaved = false;
      this.activeAnswer.numValue = answer.numValue;
      this.activeAnswer.textValue = answer.textValue;
      this.activeAnswer.selectionList = [];
    }
  }

  // id of the own choice whose value is loaded into activeAnswer
  loadedValueChoiceId: string | null = null;
  async loadStoredAnswersForActiveQuestion(): Promise<void> {
    if (!this.activeQuestion?.id) return;
    if (
      this.activeQuestionType === QuestionType.RATING ||
      this.activeQuestionType === QuestionType.YESNO
    ) {
      const choice = this.ownChoices[this.activeQuestion.id];
      if (choice && choice.id === this.loadedValueChoiceId) {
        this.activeQuestionLoaded = true;
        this.questionAnswered = this.getQuestionAnswered();
        return;
      }
      this.loadedValueChoiceId = choice?.id ?? null;
      this.activeAnswer.isSaved = false;
      this.activeAnswer.numValue = parseNumber(choice?.value);
      if (!choice) this.activeAnswer.selectionList = [];
      await this.skipAnswerQuestions();
    }
    this.activeQuestionLoaded = true;
  }

  /**
   * Load the own answer of the following question in the background,
   * so that the next question is displayed without waiting.
   */
  prefetchNextQuestion(questionId: string): void {
    const index = this.questions.findIndex((item) => item.id === questionId);
    const next = index > -1 ? this.questions[index + 1] : null;
    if (next?.id)
      quizService.prefetchQuestionChoices(
        next.id,
        EndpointAuthorisationType.PARTICIPANT
      );
  }

  questions: Question[] = [];
  updateQuestions(questions: Question[]): void {
    this.questions = questions;
    this.loadProgress();
    this.questionCount = questions.length;
  }

  updateState(): void {
    if (this.trackingManager.state) {
      if (this.trackingManager.isFinished()) {
        this.questionCount =
          this.trackingManager.state.parameter.answeredQuestionCount;
        this.submitScreen = true;
      }
    }
  }

  updateStoredAnswers(): void {
    this.loadProgress(true);
  }

  storedProgressLoaded = false;
  loadProgress(changeState = false): void {
    if (this.storedProgressLoaded) return;
    const questionCount = this.questions.length;
    const stepCount = this.trackingManager.finalStepList.length;
    if (questionCount > 0 && this.trackingManager && stepCount > 0) {
      let activeIndex =
        stepCount < questionCount ? stepCount : questionCount - 1;
      for (let i = 0; i < questionCount; i++) {
        const trackingData = this.trackingManager.finalStepList.find(
          (item) => item.ideaId === this.questions[i].id
        );
        if (!trackingData && i < activeIndex) {
          activeIndex = i;
        }
      }
      this.activeQuestionIndex = activeIndex;
      this.setActiveQuestion();
      this.storedProgressLoaded = true;
    } else if (changeState && questionCount > 0 && this.trackingManager) {
      this.storedProgressLoaded = true;
    }
  }

  questionAnswered = false;
  getQuestionAnswered(): boolean {
    if (this.activeQuestionType === QuestionType.ORDER) {
      return this.hasVotesForActiveQuestion;
    } else if (this.activeQuestionType === QuestionType.SINGLECHOICE) {
      return this.activeAnswer.textValue !== null;
    } else if (
      this.activeQuestionType === QuestionType.RATING ||
      this.activeQuestionType === QuestionType.YESNO
    ) {
      return this.activeAnswer.numValue !== null;
    }
    return false;
  }

  async skipAnswerQuestions(): Promise<void> {
    this.questionAnswered = this.getQuestionAnswered();
    if (this.initData) {
      if (this.questionAnswered) await this.goToNextQuestion(null, true);
      else this.initData = false;
    }
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateModule);
    cashService.deregisterAllGet(this.updateQuestionChoices);
    cashService.deregisterAllGet(this.updateQuestions);
    cashService.deregisterAllGet(this.updateChoices);
  }

  unmounted(): void {
    this.deregisterAll();
    if (this.trackingManager) this.trackingManager.deregisterAll();
  }
}

export default Participant;
</script>

<style lang="scss" scoped>
.el-space:deep(.el-space__item) {
  width: 100%;
}

.el-footer {
  height: auto;
}

.module-content:deep(.question) {
  text-transform: none;
  font-weight: var(--font-weight-bold);
  font-size: var(--el-font-size-extra-large);
}

.previousNext {
  width: 100%;
  display: inline-flex;
  justify-content: space-between;

  .el-button {
    margin-left: unset;
    margin-right: unset;
  }
}

.el-button {
  padding: 1rem 2rem;
  justify-content: left;
}

div#loadingScreen {
  position: absolute;
  width: 100%;
  height: 100%;

  max-width: 760px;

  bottom: 0;
  left: 0;
  right: 0;
  margin-left: auto;
  margin-right: auto;

  background-color: var(--color-dark-contrast);

  display: flex;
  justify-items: center;
  align-items: center;
  flex-direction: column;

  opacity: 1;
  z-index: 2;
}

div#loadingScreen > span {
  width: 70%;
  text-align: center;
  color: white;
  font-size: var(--font-size-large);
  position: relative;
  margin: auto auto 0;
  left: 0;
  right: 0;
  top: 0;
  bottom: 0;
}

div#loadingScreen > span#loading {
  margin-top: 50px;
  margin-bottom: auto;
}

div#loadingScreen > span#loading:deep(.path) {
  stroke: white;
  stroke-width: 4;
}

.zeroOpacity {
  opacity: 0 !important;
  transition: 2s;
}

.hidden {
  display: none !important;
}

.el-space:deep(.outline-thick):hover {
  background-color: var(--color-dark-contrast);
  border-color: var(--color-dark-contrast-light);
  color: white;
}

.outline-thick {
  border-color: var(--el-button-border-color);
  border-width: 2px;
  border-style: solid;
}

.el-space:deep(.link) > span {
  width: 100%;
  white-space: pre-line;
  overflow-wrap: anywhere;
  text-align: left;
  margin-left: 4%;

  img {
    background-color: white;
  }
}

.el-space:deep(.link) {
  height: auto;
  padding: 2% 5% 2% 5%;
}

.el-space:deep(.fa-circle-check) > path {
  fill: var(--color-informing);
}

.el-space:deep(.fa-circle) > path {
  fill: var(--color-dark-contrast-light);
}

.el-button.submitScreenButton {
  width: 100%;
  text-align: center;
  display: flex;

  justify-content: center;
  justify-items: center;
  align-items: center;
  align-content: center;
}

#ScoreString {
  display: block;
  font-size: var(--font-size-xxxxlarge);
  font-weight: var(--font-weight-bold);
  margin-top: 2rem;
}

.el-button:deep(> span) {
  display: flex;
  flex-direction: row;
  justify-content: space-between;
}

.question-image {
  overflow: unset;
}

.question-image:deep(img.el-image__preview) {
  height: 5rem;
  object-fit: contain;
  background-color: var(--color-primary);
  //margin: -0.8rem -2.1rem -0.8rem 0.5rem;
  //border-radius: 0 0.8rem 0.8rem 0;
  border-radius: 0.8rem;
  max-width: unset;
  width: unset;
}

label {
  font-weight: var(--font-weight-semibold);
}

.el-slider:deep(.el-slider__stop) {
  width: 0.1px;
}

.media + .media {
  padding-top: 1rem;
}

.orderDraggable {
  background-color: var(--color-background);
  padding: 1rem;
  cursor: move;
  margin: 1rem 0;
  border-radius: 10px;
  display: flex;
  align-items: center;

  img {
    margin: -1rem;
  }
}

.orderDraggable h2 {
  font-weight: bold;
}

.ghost {
  background-color: var(--color-dark-contrast);
  color: white;
}

.media-left,
.media-right {
  margin: auto 0.5rem;
}

.fullwidth:deep(> span) {
  display: inline-block;
  width: 100%;
  text-align: center;
}

.module-content:deep(.participant-content) {
  padding-bottom: 1rem;
}

.el-rate {
  //margin-top: 1rem;
  flex-wrap: wrap;
  height: unset;
}

.el-rate:deep(.el-icon) {
  height: 2.5em;
  width: 2.5em;
  margin-top: 1rem;
  margin-right: 0.8rem;

  svg {
    height: 2.5em;
    width: 2.5em;
  }
}

#submitScreen {
  text-align: center;
}

#submitScreen > div {
  padding-bottom: 1rem;
  text-align: left;
}

.markdown .el-image:deep(img) {
  max-height: unset;
  padding: unset;
}

h1 {
  font-size: var(--font-size-large);
  font-weight: var(--font-weight-bold);
}

.el-radio {
  --color: var(--color-informing-dark);
  white-space: unset;
  height: unset;
  width: 100%;
  margin-top: 0.5rem;
  background-color: var(--color);
  --el-color-primary: white;
  --el-radio-text-color: white;
  padding-top: 0.5rem;
  padding-bottom: 0.5rem;

  &.is-checked {
    --color: var(--color-informing);
  }
}

.el-radio:deep(.el-radio__inner) {
  font-family: 'Font Awesome';
  --el-radio-input-width: 1.2rem;
  --el-radio-input-height: var(--el-radio-input-width);

  &:after {
    width: var(--el-radio-input-width);
    height: var(--el-radio-input-height);
    background-color: unset;
    content: '\f00c';
    color: var(--color-informing);
    text-align: center;
  }
}
</style>
