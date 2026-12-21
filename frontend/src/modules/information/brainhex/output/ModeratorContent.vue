<template>
  <div>
    <h1 class="heading heading--medium">
      {{ $t('module.information.brainhex.description.title') }}
    </h1>
    <div class="question" v-if="editQuestion">
      {{ editQuestion.order + 1 }}.
      {{
        $t(
          `module.information.brainhex.questions.${(
            editQuestion.description ?? ''
          )
            .replaceAll('.', '')
            .replaceAll("'", '')}`
        )
      }}
    </div>
    <div
      v-if="
        editQuestion && surveyConfig.questions[editQuestion.order].playerType
      "
    >
      {{
        $t(
          `module.information.brainhex.enum.playerType.${
            surveyConfig.questions[editQuestion.order].playerType
          }`
        )
      }}
    </div>

    <div id="QuizDiv">
      <QuizResult
        v-if="editQuestion"
        :results="editQuestionResult"
        :update="true"
        :questionType="editQuestion.questionType"
        :show-legend="true"
      />
      <QuizResult
        v-else-if="activeArea === TimelineArea.left"
        :results="questionsResult"
        resultColumn="countParticipant"
        :change="false"
        :update="true"
      />
      <PlayerTypeResult v-else :task-id="taskId" :show-exception="true" />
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
          if (surveyConfig.questions[item.order].playerType) {
            return $t(
              `module.information.brainhex.enum.playerType.${
                surveyConfig.questions[item.order].playerType
              }`
            );
          }
          return $t(`module.information.brainhex.moderatorContent.order`);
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
import * as topicService from '@/services/topic-service';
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
import QuizResult from '@/modules/information/brainhex/organisms/QuizResult.vue';
import { IModeratorContent } from '@/types/ui/IModeratorContent';
import { Topic } from '@/types/api/Topic';
import * as taskParticipantService from '@/services/task-participant-service';
import { TaskParticipantIterationStep } from '@/types/api/TaskParticipantIterationStep';
import PlayerTypeResult from '@/modules/information/brainhex/organisms/PlayerTypeResult.vue';
import surveyConfig from '@/modules/information/brainhex/data/survey.json';
import { filterCounted } from '@/utils/moderatorData';

@Options({
  components: {
    PlayerTypeResult,
    ProcessTimeline,
    QuizResult,
  },
})
class ModeratorContent extends Vue implements IModeratorContent {
  @Prop() readonly taskId!: string;
  task: Task | null = null;
  sessionId!: string;
  questions: Question[] = [];
  publicQuestion: Question | null = null;
  editQuestion: Question | null = null;
  choices: Choice[] = [];
  trackingResult: TaskParticipantIterationStep[] = [];

  QuestionType = QuestionType;
  activeArea: TimelineArea = TimelineArea.content;
  TimelineArea = TimelineArea;
  TimerEntity = TimerEntity;
  surveyConfig = surveyConfig;

  get countedChoices(): Choice[] {
    return filterCounted(this.choices, this.task);
  }

  get countedTrackingResult(): TaskParticipantIterationStep[] {
    return filterCounted(this.trackingResult, this.task);
  }

  get editQuestionResult(): QuestionResult[] {
    if (!this.editQuestion) return [];
    return quizService.getQuestionResult(
      this.editQuestion,
      this.countedChoices
    );
  }

  get questionsResult(): QuestionResult[] {
    if (this.countedTrackingResult.length > 0 && this.questions.length > 0)
      return quizService.getCorrectnessResults(
        this.questions,
        this.countedTrackingResult
      );
    return quizService.getQuestionsResult(this.questions, this.countedChoices);
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    this.deregisterAll();
    this.task = null;
    this.questions = [];
    this.choices = [];
    this.trackingResult = [];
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
  }

  async reloadTaskSettings(): Promise<void> {
    //todo
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateTask);
    cashService.deregisterAllGet(this.updateTopic);
    cashService.deregisterAllGet(this.updateQuestions);
    cashService.deregisterAllGet(this.updateChoices);
    cashService.deregisterAllGet(this.updateFinalResult);
  }

  unmounted(): void {
    this.deregisterAll();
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
