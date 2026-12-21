<template>
  <QuizResult
    :results="detailVotingResult"
    resultColumn="countParticipant"
    :change="false"
    :questionnaireType="
      countedTrackingResult.length > 0
        ? moduleQuestionnaireType
        : QuestionnaireType.SURVEY
    "
    :update="true"
  />
  <Highscore
    v-if="moduleQuestionnaireType !== QuestionnaireType.SURVEY"
    :tracking-result="countedTrackingResult"
  />
  <div
    v-for="(question, index) in questions.filter(
      (item) => item.questionType !== QuestionType.INFO
    )"
    :key="question.id!"
  >
    <h2>
      {{ index + 1 }}.
      {{ question.description ?? question.title }}
    </h2>
    <QuizResult
      :results="getQuestionResult(question)"
      :update="true"
      :questionnaireType="
        question.hasCorrectAnswer
          ? QuestionnaireType.QUIZ
          : QuestionnaireType.SURVEY
      "
      :questionType="question.questionType"
      :show-legend="true"
    />
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import * as cashService from '@/services/cash-service';
import * as taskParticipantService from '@/services/task-participant-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as quizService from '@/services/quiz-service';
import { TaskParticipantIterationStep } from '@/types/api/TaskParticipantIterationStep';
import {
  Choice,
  Question,
  QuestionResult,
  QuestionType,
} from '@/modules/information/quiz/types/Question';
import QuizResult from '@/modules/information/quiz/organisms/QuizResult.vue';
import {
  moduleNameValid,
  QuestionnaireType,
} from '@/modules/information/quiz/types/QuestionnaireType';
import { Task } from '@/types/api/Task';
import * as taskService from '@/services/task-service';
import Highscore from '@/modules/information/quiz/organisms/Highscore.vue';
import { filterCounted } from '@/utils/moderatorData';

@Options({
  components: { QuizResult, Highscore },
})
class ModuleStatistic extends Vue {
  @Prop() readonly taskId!: string;
  moduleQuestionnaireType: QuestionnaireType = QuestionnaireType.QUIZ;
  QuestionnaireType = QuestionnaireType;
  QuestionType = QuestionType;
  task: Task | null = null;
  questions: Question[] = [];
  choices: Choice[] = [];
  trackingResult: TaskParticipantIterationStep[] = [];

  get countedChoices(): Choice[] {
    return filterCounted(this.choices, this.task);
  }

  get countedTrackingResult(): TaskParticipantIterationStep[] {
    return filterCounted(this.trackingResult, this.task);
  }

  get detailVotingResult(): QuestionResult[] {
    if (this.countedTrackingResult.length > 0 && this.questions.length > 0) {
      return quizService.getCorrectnessResults(
        this.questions,
        this.countedTrackingResult
      );
    }
    return [];
  }

  getQuestionResult(question: Question): QuestionResult[] {
    return quizService.getQuestionResult(question, this.countedChoices);
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateTask);
    cashService.deregisterAllGet(this.updateFinalResult);
    cashService.deregisterAllGet(this.updateQuestions);
    cashService.deregisterAllGet(this.updateChoices);
  }

  unmounted(): void {
    this.deregisterAll();
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    this.deregisterAll();
    taskService.registerGetTaskById(this.taskId, this.updateTask);
    quizService.registerGetQuestions(
      this.taskId,
      this.updateQuestions,
      EndpointAuthorisationType.MODERATOR,
      20
    );
    taskParticipantService.registerGetIterationStepFinalList(
      this.taskId,
      this.updateFinalResult,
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

  updateTask(task: Task): void {
    this.task = task;
    const module = task.modules.find((module) => moduleNameValid(module.name));
    if (module && module.parameter) {
      if (module.parameter?.questionType) {
        this.moduleQuestionnaireType =
          QuestionnaireType[module.parameter.questionType.toUpperCase()];
      } else {
        this.moduleQuestionnaireType = QuestionnaireType.QUIZ;
      }
    }
  }

  updateQuestions(questions: Question[]): void {
    this.questions = questions;
  }

  updateFinalResult(result: TaskParticipantIterationStep[]): void {
    this.trackingResult = result;
  }

  updateChoices(choices: Choice[]): void {
    this.choices = choices;
  }
}

export default ModuleStatistic;
</script>

<style lang="scss" scoped>
h2 {
  font-size: var(--font-size-large);
  padding-top: 1rem;
}
</style>
