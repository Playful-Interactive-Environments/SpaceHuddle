<template>
  <div>
    <h1 class="heading heading--medium">
      {{
        $t(
          `module.information.quiz.enum.questionType.${moduleQuestionnaireType}`
        )
      }}
    </h1>

    <div id="QuizDiv">
      <QuizResult
        v-if="editQuestion"
        :results="questionResult"
        :update="true"
        :questionnaireType="questionnaireType"
        :questionType="formData.questionType"
        :show-legend="true"
      />
      <QuizResult
        v-else-if="activeArea === TimelineArea.left"
        :results="detailVotingResult"
        resultColumn="countParticipant"
        :change="false"
        :questionnaireType="
          countedTrackingResult.length > 0
            ? moduleQuestionnaireType
            : QuestionnaireType.SURVEY
        "
        :questionType="formData.questionType"
        :update="true"
      />
      <Highscore v-else :tracking-result="countedTrackingResult" />
    </div>

    <ProcessTimeline
      v-model="questions"
      v-model:publicScreen="publicQuestion"
      v-model:activeItem="editQuestion"
      :entityName="TimerEntity.TASK"
      :canDisablePublicTimeline="true"
      :isLinkedToDetails="true"
      :startParticipantOnPublicChange="moderatedQuestionFlow"
      keyPropertyName="id"
      :defaultTimerSeconds="defaultQuestionTime"
      :hasParticipantToggle="moderatedQuestionFlow"
      :hasParticipantOption="hasParticipantOption"
      :canClickHome="true"
      :canDisableResult="moduleQuestionnaireType !== QuestionnaireType.SURVEY"
      :contentListIcon="(item) => null"
      :getKey="(item) => item.id"
      :getTitle="(item) => item.title"
      :getTimerEntity="(item) => task"
      :itemIsEquals="(a, b) => (!a && !b) || (a && b && a.id === b.id)"
      :hasPublicSlider="hasPublicSlider || !moderatedQuestionFlow"
      accentColor="var(--color-informing)"
      @changeOrder="dragDone"
      @changeActiveElement="onEditQuestionChanged"
      @homeClicked="homeClicked"
      @resultClicked="resultClicked"
      @changePublicScreen="changePublicScreen"
    >
    </ProcessTimeline>
    <div>
      <ValidationForm
        :form-data="formData"
        submit-label-key="module.information.quiz.moderatorContent.submit"
        v-on:submitDataValid="saveQuestion"
      >
        <el-form-item
          class="dependency"
          v-if="editQuestionIndex > 1"
          :label="$t('module.information.quiz.moderatorContent.dependency')"
          prop="dependenceQuestionId"
        >
          <el-select
            v-model="formData.dependenceQuestionId"
            class="question"
            :class="{
              'select--fullwidth': !formData.dependenceQuestionId,
            }"
          >
            <el-option
              :value="null"
              :label="$t('module.information.quiz.moderatorContent.none')"
            >
            </el-option>
            <el-option
              v-for="(question, index) in questions.slice(
                0,
                editQuestionIndex - 1
              )"
              :key="question.id"
              :value="question.id"
              :label="`${index + 1}. ${question.title}`"
            >
            </el-option>
          </el-select>
          <el-select
            v-model="formData.dependenceAnswer"
            class="answer"
            v-if="formData.dependenceQuestionId && dependencyIsVoteType()"
          >
            <el-option
              v-for="(answer, index) in dependencyAnswers"
              :key="answer.id"
              :value="answer.id"
              :label="`${index + 1}. ${answer.title}`"
            >
            </el-option>
          </el-select>
          <el-input
            class="answer"
            v-else-if="formData.dependenceQuestionId"
            v-model="formData.dependenceAnswer"
          />
        </el-form-item>
        <el-form-item
          v-if="
            moduleQuestionnaireType === QuestionnaireType.TALK &&
            canChangeHasAnswer
          "
          :label="$t('module.information.quiz.moderatorContent.hasAnswer')"
          prop="hasAnswer"
        >
          <el-switch v-model="hasAnswer" />
        </el-form-item>
        <el-form-item
          :label="$t('module.information.quiz.moderatorContent.questionType')"
          prop="questionType"
          :rules="[defaultFormRules.ruleRequired]"
        >
          <template #label>
            <div class="media">
              <span class="media-content">
                {{
                  $t('module.information.quiz.moderatorContent.questionType')
                }}
              </span>
              <span class="media-right" v-if="formData.id">
                <font-awesome-icon
                  icon="clone"
                  class="link"
                  @click="cloneQuestion"
                ></font-awesome-icon>
              </span>
              <span class="media-right" v-if="formData.id">
                <font-awesome-icon
                  icon="trash"
                  class="link"
                  @click="deleteQuestion"
                ></font-awesome-icon>
              </span>
              <span class="media-right" v-if="formData.id">
                <font-awesome-icon
                  icon="plus"
                  class="link"
                  @click="setupEmptyQuestion"
                ></font-awesome-icon>
              </span>
            </div>
          </template>
          <el-select v-model="formData.questionType" class="select--fullwidth">
            <el-option
              v-for="questionType in QuestionTypeList"
              :key="questionType"
              :value="questionType"
              :label="$t(`enum.questionType.${questionType}`)"
            >
            </el-option>
          </el-select>
        </el-form-item>
        <div class="image-layout">
          <div class="image-layout--form-data">
            <el-form-item
              :label="$t('module.information.quiz.moderatorContent.question')"
              prop="title"
              :rules="[
                defaultFormRules.ruleRequired,
                defaultFormRules.ruleToLong(255),
              ]"
            >
              <el-input
                v-model="formData.title"
                :placeholder="
                  $t('module.information.quiz.moderatorContent.questionExample')
                "
              />
            </el-form-item>
            <el-form-item
              :label="
                $t('module.information.quiz.moderatorContent.detailInfos')
              "
              prop="description"
              :rules="[defaultFormRules.ruleToLong(1000)]"
            >
              <MarkdownEditor
                v-model="formData.description"
                :placeholder="
                  $t(
                    'module.information.quiz.moderatorContent.detailInfosExample'
                  )
                "
              />
            </el-form-item>
            <el-form-item
              v-if="moderatedQuestionFlow || showResult"
              :label="
                $t('module.information.quiz.moderatorContent.explanation')
              "
              prop="explanation"
              :rules="[defaultFormRules.ruleToLong(1000)]"
            >
              <MarkdownEditor
                v-model="formData.explanation"
                :placeholder="
                  $t(
                    'module.information.quiz.moderatorContent.explanationExample'
                  )
                "
              />
            </el-form-item>
          </div>
          <div class="image-layout--image">
            <ImagePicker
              v-model:link="formData.link"
              v-model:image="formData.image"
            />
          </div>
        </div>
        <el-form-item
          v-for="(answer, index) in formAnswers"
          :key="index"
          :label="
            $t('module.information.quiz.moderatorContent.answer') +
            ' ' +
            (index + 1)
          "
          :prop="`answers[${index}].title`"
          :rules="[
            defaultFormRules.ruleRequired,
            defaultFormRules.ruleToLong(1000),
          ]"
        >
          <div class="media" v-if="index < formData.answers.length">
            <el-checkbox
              v-if="hasAnswer"
              class="media-left"
              v-model="answer.isCorrect"
              v-on:change="correctCheckboxChanged(answer)"
            ></el-checkbox>
            <el-input
              class="media-content"
              v-model="answer.title"
              :placeholder="
                $t('module.information.quiz.moderatorContent.answerExample')
              "
            />
            <ImagePicker
              class="answerImage"
              v-model:link="answer.link"
              v-model:image="answer.image"
            />
            <span
              class="icons"
              v-if="formData.answers.length > minAnswerCount"
              v-on:click="deleteAnswer(answer)"
            >
              <font-awesome-icon icon="trash" class="link" />
            </span>
          </div>
        </el-form-item>
        <el-form-item v-if="formData.questionType === QuestionType.ORDER">
          <draggable
            v-model="formData.answers"
            tag="ul"
            :component-data="{
              name: 'flip-list',
              type: 'transition',
            }"
            v-bind="dragOptions"
            group="orderAnswers"
            @start="dragging = true"
            @end="handleOrderChange"
            item-key="id"
          >
            <template #item="{ element }">
              <div class="orderDraggable">
                <h2 class="media-left">{{ element.order + 1 }}</h2>
                <el-input
                  v-model="element.title"
                  :placeholder="
                    $t('module.information.quiz.moderatorContent.answerExample')
                  "
                />
                <ImagePicker
                  class="answerImage"
                  v-model:link="element.link"
                  v-model:image="element.image"
                />
                <span
                  class="icons"
                  v-if="formData.answers.length > minAnswerCount"
                  v-on:click="deleteAnswer(element)"
                >
                  <font-awesome-icon icon="trash" class="link" />
                </span>
              </div>
            </template>
          </draggable>
        </el-form-item>
        <el-form-item
          v-if="
            formData.questionType === QuestionType.MULTIPLECHOICE ||
            formData.questionType === QuestionType.SINGLECHOICE ||
            formData.questionType === QuestionType.ORDER
          "
        >
          <AddItem
            :text="$t('module.information.quiz.moderatorContent.addAnswer')"
            @addNew="addAnswer"
          />
        </el-form-item>
        <el-form-item
          v-if="
            formData.questionType === QuestionType.NUMBER ||
            formData.questionType === QuestionType.SLIDER
          "
          :label="$t('module.information.quiz.moderatorContent.minValue')"
          prop="minValue"
          :rules="[defaultFormRules.ruleRequired, defaultFormRules.ruleNumber]"
        >
          <el-input-number
            v-model="formData.minValue"
            :min="0"
            :max="formData.maxValue ?? undefined"
          />
        </el-form-item>
        <el-form-item
          v-if="
            formData.questionType === QuestionType.NUMBER ||
            formData.questionType === QuestionType.RATING ||
            formData.questionType === QuestionType.SLIDER
          "
          :label="$t('module.information.quiz.moderatorContent.maxValue')"
          prop="maxValue"
          :rules="[defaultFormRules.ruleRequired, defaultFormRules.ruleNumber]"
        >
          <el-input-number
            v-model="formData.maxValue"
            :min="formData.minValue ? formData.minValue : 0"
            :max="formData.questionType === QuestionType.RATING ? 15 : 10000"
          />
        </el-form-item>
        <el-form-item
          v-if="
            isNumberQuestion(formData.questionType) &&
            questionnaireType === QuestionnaireType.QUIZ
          "
          :label="$t('module.information.quiz.moderatorContent.correctValue')"
          prop="correctValue"
          :rules="[defaultFormRules.ruleRequired, defaultFormRules.ruleNumber]"
        >
          <el-input-number
            v-model="formData.correctValue"
            :min="formData.minValue ? formData.minValue : 0"
            :max="formData.maxValue ?? undefined"
          />
        </el-form-item>
      </ValidationForm>
    </div>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import * as taskService from '@/services/task-service';
import * as topicService from '@/services/topic-service';
import * as sessionService from '@/services/session-service';
import * as quizService from '@/services/quiz-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import draggable from 'vuedraggable';
import AddItem from '@/components/moderator/atoms/AddItem.vue';
import ProcessTimeline, {
  TimelineArea,
} from '@/components/moderator/organisms/Timeline/ProcessTimeline.vue';
import ValidationForm from '@/components/shared/molecules/ValidationForm.vue';
import { defaultFormRules, ValidationRuleDefinition } from '@/utils/formRules';
import * as cashService from '@/services/cash-service';
import { TimerEntity } from '@/types/enum/TimerEntity';
import { convertToSaveVersion, Task } from '@/types/api/Task';
import {
  Answer,
  Choice,
  getQuestionResultStorageFromQuestionType,
  parseNumber,
  Question,
  QuestionResult,
  QuestionResultStorage,
  QuestionType,
  QuizQuestionType,
  SurveyQuestionType,
} from '@/modules/information/quiz/types/Question';
import QuizResult from '@/modules/information/quiz/organisms/QuizResult.vue';
import {
  moduleNameValid,
  QuestionnaireType,
} from '@/modules/information/quiz/types/QuestionnaireType';
import { IModeratorContent } from '@/types/ui/IModeratorContent';
import ImagePicker from '@/components/moderator/atoms/ImagePicker.vue';
import { Topic } from '@/types/api/Topic';
import * as taskParticipantService from '@/services/task-participant-service';
import { TaskParticipantIterationStep } from '@/types/api/TaskParticipantIterationStep';
import Highscore from '@/modules/information/quiz/organisms/Highscore.vue';
import MarkdownEditor from '@/components/shared/molecules/MarkdownEditor.vue';
import { filterCounted } from '@/utils/moderatorData';

/**
 * Edited question: the correct answer of number questions is edited as number.
 */
interface QuestionForm extends Question {
  correctValue: number | null;
}

const isNumberQuestion = (questionType: QuestionType): boolean =>
  questionType === QuestionType.NUMBER ||
  questionType === QuestionType.RATING ||
  questionType === QuestionType.SLIDER;

const isAnswerQuestion = (questionType: QuestionType): boolean =>
  getQuestionResultStorageFromQuestionType(questionType) ===
  QuestionResultStorage.ANSWERS;

@Options({
  components: {
    MarkdownEditor,
    Highscore,
    ImagePicker,
    ValidationForm,
    ProcessTimeline,
    AddItem,
    draggable,
    QuizResult,
  },
})
class ModeratorContent extends Vue implements IModeratorContent {
  defaultFormRules: ValidationRuleDefinition = defaultFormRules;

  @Prop() readonly taskId!: string;
  task: Task | null = null;
  sessionId!: string;
  questions: Question[] = [];
  publicQuestion: Question | null = null;
  publicTask: Task | null = null;
  editQuestion: Question | null = null;
  choices: Choice[] = [];
  trackingResult: TaskParticipantIterationStep[] = [];
  minAnswerCount = 2;
  answerCount = this.minAnswerCount;
  moduleQuestionnaireType: QuestionnaireType = QuestionnaireType.QUIZ;
  moderatedQuestionFlow = false;
  showResult = false;
  defaultQuestionTime: number | null = null;
  hasAnswer = true;

  QuestionnaireType = QuestionnaireType;
  QuestionType = QuestionType;
  activeArea: TimelineArea = TimelineArea.content;
  TimelineArea = TimelineArea;
  isNumberQuestion = isNumberQuestion;

  dragging = false;
  dragOptions = {
    animation: 200,
    group: 'description',
    disabled: false,
    ghostClass: 'ghost',
  };

  formData: QuestionForm = this.getEmptyQuestion();

  TimerEntity = TimerEntity;

  get QuestionTypeList(): QuestionType[] {
    return this.questionnaireType === QuestionnaireType.QUIZ
      ? QuizQuestionType
      : SurveyQuestionType;
  }

  get canChangeHasAnswer(): boolean {
    return QuizQuestionType.includes(this.formData.questionType);
  }

  get formAnswers(): Answer[] {
    if (
      this.formData.questionType === QuestionType.MULTIPLECHOICE ||
      this.formData.questionType === QuestionType.SINGLECHOICE
    )
      return this.formData.answers;
    return [];
  }

  get questionnaireType(): QuestionnaireType {
    if (this.hasAnswer) return QuestionnaireType.QUIZ;
    return QuestionnaireType.SURVEY;
  }

  get dependencyQuestion(): Question | undefined {
    return this.questions.find(
      (item) => item.id === this.formData.dependenceQuestionId
    );
  }

  get dependencyAnswers(): Answer[] {
    return this.dependencyQuestion?.answers ?? [];
  }

  dependencyIsVoteType(): boolean {
    const dependencyQuestionType = this.dependencyQuestion?.questionType;
    if (dependencyQuestionType) return isAnswerQuestion(dependencyQuestionType);
    return false;
  }

  /**
   * Answers of moderators (tests) only count if the task includes them.
   */
  get countedChoices(): Choice[] {
    return filterCounted(this.choices, this.task);
  }

  get countedTrackingResult(): TaskParticipantIterationStep[] {
    return filterCounted(this.trackingResult, this.task);
  }

  /**
   * Result of the edited question (stored version), or of all questions if a new question is edited.
   */
  get questionResult(): QuestionResult[] {
    const question = this.questions.find(
      (item) => item.id && item.id === this.formData.id
    );
    if (question)
      return quizService.getQuestionResult(question, this.countedChoices);
    return quizService.getQuestionsResult(this.questions, this.countedChoices);
  }

  get detailVotingResult(): QuestionResult[] {
    if (this.countedTrackingResult.length > 0 && this.questions.length > 0) {
      return quizService.getCorrectnessResults(
        this.questions,
        this.countedTrackingResult
      );
    }
    return this.questionResult;
  }

  questionCash!: quizService.QuestionsCashEntry;
  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    this.deregisterAll();
    this.task = null;
    taskService.registerGetTaskById(this.taskId, this.updateTask);
    this.questionCash = quizService.registerGetQuestions(
      this.taskId,
      this.updateQuestions,
      EndpointAuthorisationType.MODERATOR,
      20
    );
    quizService.registerGetTaskChoices(
      this.taskId,
      this.updateChoices,
      EndpointAuthorisationType.MODERATOR,
      20
    );
  }

  async changePublicScreen(
    publicQuestion: Question | null,
    area: TimelineArea
  ): Promise<void> {
    if (this.task) {
      const task = this.task;
      task.activeQuestionId = publicQuestion?.id ?? null;
      task.parameter['activeArea'] = area;
      await taskService.putTask({
        ...convertToSaveVersion(task),
        activeQuestionId: task.activeQuestionId,
      });
    }
  }

  setFormData(question: Question): void {
    this.formData = {
      ...question,
      description: question.description ?? '',
      explanation: question.explanation ?? '',
      answers: question.answers.map((answer) => {
        return { ...answer };
      }),
      correctValue: parseNumber(question.correctAnswer),
    };
    if (!this.formData.dependenceQuestionId) {
      this.formData.dependenceQuestionId = null;
      this.formData.dependenceAnswer = null;
    }
    this.hasAnswer = question.hasCorrectAnswer;
  }

  handleOrderChange(): void {
    this.dragging = false;
    this.formData.answers.forEach((answer, index) => {
      answer.order = index;
    });
  }

  @Watch('editQuestion', { immediate: true })
  async onEditQuestionChanged(): Promise<void> {
    if (this.editQuestion) this.setFormData(this.editQuestion);
  }

  @Watch('formData.questionType', { immediate: true })
  async onQuestionTypeChanged(): Promise<void> {
    if (this.formData.questionType === QuestionType.SINGLECHOICE) {
      const correctAnswers = this.formData.answers.filter(
        (item) => item.isCorrect
      );
      for (let i = 1; i < correctAnswers.length; i++) {
        correctAnswers[i].isCorrect = false;
      }
    }

    if (
      this.formData.questionType === QuestionType.NUMBER ||
      this.formData.questionType === QuestionType.SLIDER
    ) {
      if (!this.formData.minValue) this.formData.minValue = 0;
      if (!this.formData.maxValue) this.formData.maxValue = 100;
    } else if (this.formData.questionType === QuestionType.RATING) {
      this.formData.minValue = null;
      if (!this.formData.maxValue || this.formData.maxValue > 10)
        this.formData.maxValue = 10;
    } else {
      this.formData.maxValue = null;
      this.formData.minValue = null;
    }

    if (
      isAnswerQuestion(this.formData.questionType) &&
      this.formData.answers.length == 0
    ) {
      this.addAnswer();
      this.addAnswer();
    }
  }

  correctCheckboxChanged(answer: Answer): void {
    if (
      this.formData.questionType === QuestionType.SINGLECHOICE &&
      answer.isCorrect
    ) {
      this.formData.answers.forEach(
        (item) => (item.isCorrect = item === answer)
      );
    }
  }

  hasParticipantOption(item: Question): boolean {
    if (!this.publicTask || this.publicTask.id !== this.taskId) return false;
    if (this.publicQuestion && this.moderatedQuestionFlow)
      return item.id === this.publicQuestion.id;
    return false;
  }

  get editQuestionIndex(): number {
    const index = this.questions.findIndex(
      (question) => question.id === this.formData.id
    );
    if (index >= 0) return index + 1;
    return this.questions.length + 1;
  }

  setupEmptyQuestion(): void {
    this.formData = this.getEmptyQuestion();
    this.editQuestion = null;
  }

  homeClicked(): void {
    this.activeArea = TimelineArea.left;
    this.setupEmptyQuestion();
  }

  resultClicked(): void {
    this.activeArea = TimelineArea.right;
    this.setupEmptyQuestion();
  }

  addAnswer(): void {
    this.formData.answers.push(
      this.getEmptyAnswer(this.formData.answers.length)
    );
  }

  async deleteAnswer(answer: Answer): Promise<void> {
    if (answer.id && !(await quizService.deleteAnswer(answer.id))) return;
    const index = this.formData.answers.indexOf(answer);
    this.formData.answers.splice(index, 1);
    this.handleOrderChange();
  }

  /**
   * Data of the edited question for saving (without answer options).
   */
  getQuestionSaveData(): Partial<Question> {
    const data = this.formData;
    return {
      title: data.title,
      description: data.description,
      explanation: data.explanation,
      questionType: data.questionType,
      hasCorrectAnswer: this.hasAnswer,
      correctAnswer:
        isNumberQuestion(data.questionType) && data.correctValue !== null
          ? `${data.correctValue}`
          : null,
      minValue: data.minValue,
      maxValue: data.maxValue,
      dependenceQuestionId: data.dependenceQuestionId,
      dependenceAnswer: data.dependenceQuestionId
        ? data.dependenceAnswer
        : null,
      order: data.order,
      image: data.image,
      link: data.link,
      parameter: data.parameter,
    };
  }

  getAnswerSaveData(answer: Answer): Partial<Answer> {
    return {
      title: answer.title,
      isCorrect: answer.isCorrect,
      order: answer.order,
      image: answer.image,
      link: answer.link,
      parameter: answer.parameter,
    };
  }

  async saveQuestion(): Promise<void> {
    const questionId = this.formData.id;
    const hasAnswers = isAnswerQuestion(this.formData.questionType);
    if (questionId) {
      await quizService.putQuestion({
        ...this.getQuestionSaveData(),
        id: questionId,
      });
      if (hasAnswers) {
        await Promise.all(
          this.formData.answers.map(async (answer) => {
            if (answer.id) {
              await quizService.putAnswer({
                ...this.getAnswerSaveData(answer),
                id: answer.id,
              });
            } else {
              const newAnswer = await quizService.postAnswer(
                questionId,
                this.getAnswerSaveData(answer)
              );
              answer.id = newAnswer.id;
              answer.questionId = questionId;
            }
          })
        );
      } else if (
        this.editQuestion &&
        isAnswerQuestion(this.editQuestion.questionType)
      ) {
        for (const answer of this.editQuestion.answers) {
          if (answer.id) {
            await quizService.deleteAnswer(
              answer.id,
              EndpointAuthorisationType.MODERATOR,
              false
            );
          }
        }
        this.formData.answers = [];
      }
      this.questionCash.refreshData();
      this.editQuestion = {
        ...this.formData,
        answers: this.formData.answers.map((answer) => {
          return { ...answer };
        }),
      };
    } else {
      await quizService.postQuestion(this.taskId, {
        ...this.getQuestionSaveData(),
        answers: hasAnswers
          ? this.formData.answers.map((answer) =>
              this.getAnswerSaveData(answer)
            )
          : [],
      });
      this.questionCash.refreshData().then(() => {
        this.setupEmptyQuestion();
      });
    }
  }

  deleteQuestion(): void {
    if (this.formData.id) {
      quizService.deleteQuestion(this.formData.id).then((result) => {
        if (result) {
          this.questionCash.refreshData();
          this.setupEmptyQuestion();
        }
      });
    }
  }

  cloneQuestion(): void {
    if (this.formData.id) {
      quizService.cloneQuestion(this.formData.id).then(() => {
        this.questionCash.refreshData();
      });
    }
  }

  initQuestion = false;
  updateTask(task: Task): void {
    const init = !this.task;
    this.initQuestion = init;
    this.task = task;
    const module = task.modules.find((module) => moduleNameValid(module.name));
    if (module && module.parameter) {
      this.answerCount = module.parameter.answerCount;
      if (module.parameter?.questionType) {
        this.moduleQuestionnaireType =
          QuestionnaireType[module.parameter.questionType.toUpperCase()];
      } else {
        this.moduleQuestionnaireType = QuestionnaireType.QUIZ;
      }
      const questionFlowChanged =
        this.moderatedQuestionFlow !== module.parameter.moderatedQuestionFlow;
      this.moderatedQuestionFlow = module.parameter.moderatedQuestionFlow;
      this.showResult = module.parameter.showResult;
      if (init || questionFlowChanged) {
        this.registerPublicScreen();
      }
      this.defaultQuestionTime = module.parameter.defaultQuestionTime;
    } else if (init) {
      this.answerCount = 1;
      this.moduleQuestionnaireType = QuestionnaireType.QUIZ;
      this.moderatedQuestionFlow = false;
      this.showResult = false;
      this.defaultQuestionTime = null;
    }
    this.hasAnswer = this.moduleQuestionnaireType !== QuestionnaireType.SURVEY;
    if (init) {
      cashService.deregisterAllGet(this.updateFinalResult);
      if (
        this.moduleQuestionnaireType === QuestionnaireType.QUIZ ||
        this.moduleQuestionnaireType === QuestionnaireType.TALK
      ) {
        taskParticipantService.registerGetIterationStepFinalList(
          this.taskId,
          this.updateFinalResult,
          EndpointAuthorisationType.MODERATOR,
          20
        );
      }
    }
    this.initPublicQuestion();
  }

  updateQuestions(questions: Question[]): void {
    this.questions = questions;
    if (this.initQuestion) {
      this.initPublicQuestion();
      if (this.questions.length === 0) this.setupEmptyQuestion();
      else this.editQuestion = this.questions[0];
    }
    this.initQuestion = false;
  }

  updateChoices(choices: Choice[]): void {
    this.choices = choices;
  }

  updateFinalResult(result: TaskParticipantIterationStep[]): void {
    this.trackingResult = result;
  }

  initPublicQuestion(): void {
    const activeQuestionId = this.task?.activeQuestionId;
    const publicQuestion: Question | undefined = this.questions.find(
      (question) => question.id === activeQuestionId
    );
    if (publicQuestion) this.publicQuestion = publicQuestion;
  }

  @Watch('task.topicId', { immediate: true })
  onTopicIdChanged(newValue: string | null, oldValue: string | null): void {
    if (newValue)
      topicService.registerGetTopicById(
        newValue,
        this.updateTopic,
        EndpointAuthorisationType.MODERATOR,
        60 * 60
      );
    if (oldValue)
      topicService.deregisterGetTopicById(oldValue, this.updateTopic);
  }

  updateTopic(topic: Topic): void {
    this.sessionId = topic.sessionId;
    this.registerPublicScreen();
  }

  publicScreenRegistered = false;
  registerPublicScreen(): void {
    if (this.sessionId) {
      if (this.publicScreenRegistered && !this.moderatedQuestionFlow) {
        sessionService.deregisterGetPublicScreen(
          this.sessionId,
          this.updatePublicTask
        );
        this.publicTask = null;
        this.hasPublicSlider = false;
      } else if (this.moderatedQuestionFlow && !this.publicScreenRegistered) {
        this.publicScreenRegistered = true;
        sessionService.registerGetPublicScreen(
          this.sessionId,
          this.updatePublicTask,
          EndpointAuthorisationType.MODERATOR,
          30
        );
      }
      this.publicScreenRegistered = this.moderatedQuestionFlow;
    }
  }

  async reloadTaskSettings(): Promise<void> {
    //todo
  }

  hasPublicSlider = false;
  updatePublicTask(task: Task): void {
    if (task) {
      this.publicTask = task;
      this.hasPublicSlider = this.publicTask.id === this.taskId;
    } else {
      this.publicTask = null;
      this.hasPublicSlider = false;
    }
  }

  getEmptyAnswer(order: number): Answer {
    return {
      id: null,
      questionId: null,
      title: '',
      isCorrect: false,
      order: order,
      mediaId: null,
      image: null,
      link: null,
      parameter: {},
    };
  }

  getEmptyQuestion(): QuestionForm {
    const answers: Answer[] = [];
    for (let index = 0; index < this.answerCount; index++) {
      answers.push(this.getEmptyAnswer(index));
    }
    return {
      id: null,
      taskId: this.taskId ?? null,
      title: '',
      description: '',
      hint: null,
      explanation: '',
      questionType: QuestionType.MULTIPLECHOICE,
      hasCorrectAnswer: this.hasAnswer,
      correctAnswer: null,
      correctValue: null,
      dependenceQuestionId: null,
      dependenceAnswer: null,
      minValue: null,
      maxValue: null,
      points: null,
      order: this.questions.length,
      mediaId: null,
      image: null,
      link: null,
      parameter: {},
      answers: answers,
    };
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateTask);
    cashService.deregisterAllGet(this.updateTopic);
    cashService.deregisterAllGet(this.updateChoices);
    cashService.deregisterAllGet(this.updatePublicTask);
    cashService.deregisterAllGet(this.updateQuestions);
    cashService.deregisterAllGet(this.updateFinalResult);
  }

  unmounted(): void {
    this.deregisterAll();
  }

  async dragDone(list: Question[]): Promise<void> {
    list.forEach((question, index) => {
      if (question.id) {
        question.order = index;
        quizService.putQuestion({ id: question.id, order: index });
      }
    });
  }
}

export default ModeratorContent;
</script>

<style scoped lang="scss">
.el-input {
  --el-input-background-color: white;
}

.select--fullwidth {
  width: 100%;
}

.icons {
  height: 100%;
  align-items: center;
  margin: auto;
  padding-left: 0.5rem;
}

#QuizDiv {
  position: relative;

  width: auto;
  height: auto;
}

#noQuestionSelectedSpan {
  position: absolute;
  height: auto;
  width: auto;

  text-align: center;
  font-size: var(--font-size-large);

  left: 0;
  right: 0;
  top: 50%;
  margin-left: auto;
  margin-right: auto;
}

.image-layout {
  display: flex;
  flex-direction: row;
  justify-content: space-between;

  &--form-data {
    width: 100%;
  }
  &--image {
    width: 12rem;
    margin-top: 2rem;
    margin-left: 1rem;
  }
}

.answerImage.stack {
  min-width: 4.5rem;
  max-height: 2.5rem;
  margin-left: 0.5rem;
  font-size: 0.7rem;
  position: relative;
  top: -2rem;
}

.answerImage.stack:deep(.stack__action) {
  font-size: 1rem;
  gap: 0.3rem;
}

.orderDraggable {
  background-color: var(--color-dark-contrast-light);
  border-right: 2rem solid var(--color-primary);
  padding: 0.5rem 1rem;
  cursor: move;
  margin: 0.5rem 0;
  border-radius: 10px;
  display: flex;
  align-items: center;

  .answerImage.stack {
    max-height: unset;
    position: inherit;
    margin: 0 0.5rem;
  }
}

.orderDraggable h2 {
  font-weight: bold;
}

.ghost {
  background-color: var(--color-dark-contrast);
  color: white;
}

.dependency {
  .question {
    width: 60%;
  }

  .select--fullwidth {
    width: 100%;
  }

  .answer {
    padding-left: 0.5rem;
    width: 40%;
  }
}
</style>
