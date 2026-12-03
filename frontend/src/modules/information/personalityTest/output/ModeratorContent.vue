<template>
  <div v-if="task && this.questions.length > 0">
    <h1 class="heading heading--medium">
      {{ $t('module.information.personalityTest.description.title') }}
    </h1>
    <div class="question" v-if="editQuestion">
      {{ editQuestion.order + 1 }}.
      {{
        $t(
          `module.information.personalityTest.${test}.questions.${convertToI18nKey(
            editQuestion.description
          )}.text`
        )
      }}
    </div>
    <div v-if="editQuestion && questionConfig[editQuestion.order].resultType">
      {{
        $t(
          `module.information.personalityTest.${test}.result.${
            questionConfig[editQuestion.order].resultType
          }.name`
        )
      }}
    </div>

    <div id="QuizDiv">
      <QuizResult
        v-if="editQuestion"
        :results="questionResult"
        :update="true"
        :questionType="editQuestion.questionType"
        :show-legend="true"
        :test="test"
      />
      <QuizResult
        v-else-if="activeArea === TimelineArea.left"
        :results="participationResult"
        resultColumn="countParticipant"
        :change="false"
        :update="true"
        :test="test"
        :show-question-list="true"
      />
      <ResultTypeResult
        v-else
        :task-id="taskId"
        :chart-type="ResultChartType.MODERATOR"
        :test="test"
      />
    </div>

    <ProcessTimeline
      v-model="questions"
      v-model:publicScreen="publicQuestion"
      v-model:activeItem="editQuestion"
      :entityName="TimerEntity.TASK"
      :canDisablePublicTimeline="true"
      :isLinkedToDetails="true"
      keyPropertyName="id"
      :hasParticipantToggle="false"
      :hasParticipantOption="(item) => false"
      :canClickHome="true"
      :canDisableResult="true"
      :contentListIcon="(item) => null"
      :getKey="(item) => item.id"
      :getTitle="
        (item) => {
          if (questionConfig[item.order].resultType) {
            return $t(
              `module.information.personalityTest.${test}.result.${
                questionConfig[item.order].resultType
              }.name`
            );
          }
          return $t(
            `module.information.personalityTest.${test}.questions.${convertToI18nKey(
              questionConfig[item.order].question
            )}.keyword`
          );
        }
      "
      :getTimerEntity="(item) => task"
      :itemIsEquals="(a, b) => (!a && !b) || (a && b && a.id === b.id)"
      :canDrag="false"
      accentColor="var(--color-informing)"
      @homeClicked="homeClicked"
      @resultClicked="resultClicked"
      @changePublicScreen="changePublicScreen"
    >
    </ProcessTimeline>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import * as taskService from '@/services/task-service';
import * as quizService from '@/services/quiz-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import ProcessTimeline, {
  TimelineArea,
} from '@/components/moderator/organisms/Timeline/ProcessTimeline.vue';
import * as cashService from '@/services/cash-service';
import { TimerEntity } from '@/types/enum/TimerEntity';
import { convertToSaveVersion, Task } from '@/types/api/Task';
import {
  Choice,
  Question,
  QuestionResult,
  QuestionType,
} from '@/modules/information/quiz/types/Question';
import QuizResult from '@/modules/information/personalityTest/organisms/QuizResult.vue';
import { IModeratorContent } from '@/types/ui/IModeratorContent';
import * as taskParticipantService from '@/services/task-participant-service';
import { TaskParticipantIterationStep } from '@/types/api/TaskParticipantIterationStep';
import ResultTypeResult from '@/modules/information/personalityTest/organisms/ResultTypeResult.vue';
import surveyConfig from '@/modules/information/personalityTest/data/survey.json';
import { ResultChartType } from '@/modules/information/personalityTest/types/ResultChartType';
import { convertToI18nKey } from '@/modules/information/personalityTest/types/ResultType';
import { filterCounted } from '@/utils/moderatorData';

@Options({
  methods: { convertToI18nKey },
  components: {
    ResultTypeResult,
    ProcessTimeline,
    QuizResult,
  },
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
export default class ModeratorContent extends Vue implements IModeratorContent {
  ResultChartType = ResultChartType;
  @Prop() readonly taskId!: string;
  task: Task | null = null;
  test = '';
  questions: Question[] = [];
  publicQuestion: Question | null = null;
  editQuestion: Question | null = null;
  choices: Choice[] = [];
  trackingResult: TaskParticipantIterationStep[] = [];

  QuestionType = QuestionType;
  activeArea: TimelineArea = TimelineArea.content;
  TimelineArea = TimelineArea;
  TimerEntity = TimerEntity;

  get questionConfig(): any[] {
    if (surveyConfig[this.test]) {
      return surveyConfig[this.test].questions;
    }
    return [];
  }

  get countedChoices(): Choice[] {
    return filterCounted(this.choices, this.task);
  }

  get countedTrackingResult(): TaskParticipantIterationStep[] {
    return filterCounted(this.trackingResult, this.task);
  }

  get questionResult(): QuestionResult[] {
    if (!this.editQuestion) return [];
    return quizService.getQuestionResult(
      this.editQuestion,
      this.countedChoices
    );
  }

  get participationResult(): QuestionResult[] {
    if (this.countedTrackingResult.length > 0 && this.questions.length > 0) {
      return quizService.getParticipationResults(
        this.questions,
        this.countedTrackingResult
      );
    }
    return quizService.getQuestionsResult(this.questions, this.countedChoices);
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    this.deregisterAll();
    this.task = null;
    this.questions = [];
    taskService.registerGetTaskById(this.taskId, this.updateTask);
    quizService.registerGetQuestions(
      this.taskId,
      this.updateQuestions,
      EndpointAuthorisationType.MODERATOR,
      60 * 60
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

  homeClicked(): void {
    this.activeArea = TimelineArea.left;
    this.editQuestion = null;
  }

  resultClicked(): void {
    this.activeArea = TimelineArea.right;
    this.editQuestion = null;
  }

  updateTask(task: Task): void {
    const init = !this.task;
    this.test = task.modules[0].parameter.test;
    this.task = task;
    if (init) {
      cashService.deregisterAllGet(this.updateFinalResult);
      taskParticipantService.registerGetIterationStepFinalList(
        this.taskId,
        this.updateFinalResult,
        EndpointAuthorisationType.MODERATOR,
        20
      );
    }
    this.initPublicQuestion();
  }

  updateQuestions(questions: Question[]): void {
    if (this.questions.length === 0) {
      this.questions = questions;
      this.initPublicQuestion();
      this.editQuestion = this.questions[0];
    }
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

  async reloadTaskSettings(): Promise<void> {
    //todo
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateTask);
    cashService.deregisterAllGet(this.updateQuestions);
    cashService.deregisterAllGet(this.updateChoices);
    cashService.deregisterAllGet(this.updateFinalResult);
  }

  unmounted(): void {
    this.deregisterAll();
  }
}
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

.question {
  padding-top: 1rem;
  font-size: var(--font-size-xlarge);
}
</style>
