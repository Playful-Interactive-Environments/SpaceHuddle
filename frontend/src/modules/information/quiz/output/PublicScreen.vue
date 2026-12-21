<template>
  <PublicBase
    :taskId="taskId"
    :authHeaderTyp="authHeaderTyp"
    :default-question-state="QuestionState.RESULT_STATISTICS"
    v-on:changePublicQuestion="changePublicQuestion"
    v-on:changePublicAnswers="changePublicAnswers"
    v-on:changeQuizState="changeQuizState"
  >
    <template #answers>
      <el-space
        direction="vertical"
        class="fill"
        v-if="
          activeQuestionType === QuestionType.MULTIPLECHOICE ||
          activeQuestionType === QuestionType.SINGLECHOICE
        "
      >
        <div
          v-for="answer in publicAnswerList"
          :key="answer.answer.id!"
          class="answer"
          :class="{
            correct: answer.answer.isCorrect && answer.isFinished,
            wrong: !answer.answer.isCorrect && answer.isFinished,
            plain: answer.isHighlightedTemporarily,
          }"
        >
          {{ answer.answer.title }}
          <img
            v-if="answer.answer.image"
            :src="answer.answer.image"
            class="question-image"
            alt=""
          />
          <img
            v-if="answer.answer.link && !answer.answer.image"
            :src="answer.answer.link"
            class="question-image"
            alt=""
          />
        </div>
      </el-space>
      <el-space
        direction="vertical"
        class="fill"
        v-if="activeQuestionType === QuestionType.ORDER"
      >
        <div
          v-for="(answer, index) in orderAnswers"
          :key="answer.answer.id!"
          class="answer"
          :class="{ correct: state === QuestionState.RESULT_ANSWER }"
        >
          {{ index + 1 }}.
          {{ answer.answer.title }}
          <img
            v-if="answer.answer.image"
            :src="answer.answer.image"
            class="question-image"
            alt=""
          />
          <img
            v-if="answer.answer.link && !answer.answer.image"
            :src="answer.answer.link"
            class="question-image"
            alt=""
          />
        </div>
      </el-space>
      <div class="slider" v-if="activeQuestionType === QuestionType.SLIDER">
        <p>{{ activeQuestion?.minValue }}</p>
        <el-slider
          :min="activeQuestion?.minValue ?? 0"
          :max="activeQuestion?.maxValue ?? 0"
          :disabled="true"
          size="large"
          input-size="large"
          v-model="answerValue"
          :marks="marks"
        />
        <p>{{ activeQuestion?.maxValue }}</p>
      </div>
      <div class="numbers" v-if="activeQuestionType === QuestionType.NUMBER">
        <div
          :class="{
            'numbers-correct':
              answerValue === correctValue &&
              state === QuestionState.RESULT_ANSWER,
          }"
        >
          <p>{{ answerValue }}</p>
        </div>
      </div>
      <el-space
        v-else-if="activeQuestionType === QuestionType.INFO"
        class="questionInfo"
      >
        {{ activeQuestion?.description }}
      </el-space>
    </template>
  </PublicBase>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import PublicBase, {
  PublicAnswerData,
} from '@/modules/information/quiz/organisms/PublicBase.vue';
import {
  parseNumber,
  Question,
  QuestionType,
} from '@/modules/information/quiz/types/Question';
import { QuestionState } from '@/modules/information/quiz/types/QuestionState';

@Options({
  computed: {
    QuestionState() {
      return QuestionState;
    },
  },
  components: {
    PublicBase,
  },
})
class PublicScreen extends Vue {
  // provided by @Options (computed / methods); declared for type checking only
  declare QuestionState: typeof QuestionState;

  @Prop() readonly taskId!: string;
  @Prop({ default: EndpointAuthorisationType.MODERATOR })
  authHeaderTyp!: EndpointAuthorisationType;
  publicAnswerList: PublicAnswerData[] = [];
  activeQuestion: Question | null = null;

  QuestionType = QuestionType;

  orderAnswers: PublicAnswerData[] = [];
  answerValue = 0;

  get isModerator(): boolean {
    return this.authHeaderTyp === EndpointAuthorisationType.MODERATOR;
  }

  get activeQuestionType(): QuestionType {
    return this.activeQuestion?.questionType ?? QuestionType.MULTIPLECHOICE;
  }

  get correctValue(): number | null {
    return parseNumber(this.activeQuestion?.correctAnswer);
  }

  changePublicQuestion(question: Question | null): void {
    this.activeQuestion = question;
  }

  marks: { [value: number]: string } = {};
  changePublicAnswers(answers: PublicAnswerData[]): void {
    this.publicAnswerList = answers;
    if (this.activeQuestionType === QuestionType.ORDER) {
      if (
        this.orderAnswers.length !== this.publicAnswerList.length ||
        (this.publicAnswerList.length > 0 &&
          !this.orderAnswers.find(
            (answer) => this.publicAnswerList[0].answer.id === answer.answer.id
          ))
      ) {
        this.orderAnswers = this.publicAnswerList;
      }
      if (this.state !== QuestionState.RESULT_ANSWER) {
        this.orderAnswers = this.orderAnswers.sort(() => 0.5 - Math.random());
      } else {
        this.orderAnswers = this.orderAnswers.sort(
          (a, b) => a.answer.order - b.answer.order
        );
      }
    } else if (
      this.activeQuestionType === QuestionType.SLIDER ||
      this.activeQuestionType === QuestionType.NUMBER
    ) {
      if (this.activeQuestion) {
        if (this.state === QuestionState.RESULT_ANSWER) {
          this.answerValue = this.correctValue ?? 0;
          this.marks[this.answerValue] = this.answerValue.toString();
        } else {
          this.marks = {};
          const min = this.activeQuestion.minValue ?? 0;
          const max = this.activeQuestion.maxValue ?? 0;
          this.answerValue = Math.round(Math.random() * (max - min) + min);
        }
      }
    }
  }

  state: QuestionState = QuestionState.ACTIVE_WAIT_FOR_VOTE;
  changeQuizState(state: QuestionState): void {
    this.state = state;
  }
}

export default PublicScreen;
</script>

<style lang="scss" scoped>
.answer {
  --el-button-text-color: var(--el-color-white);
  --el-button-bg-color: var(--color-dark-contrast);
  --el-button-border-color: var(--color-dark-contrast-light);

  border: 3px solid var(--color-primary);
  border-radius: var(--border-radius);
  padding: 1rem 3rem;
  font-weight: var(--font-weight-semibold);
  text-transform: uppercase;
  //text-align: center;
  //color: white;
  //background-color: var(--color-primary);
  border-color: var(--el-button-border-color);
  color: var(--el-button-text-color);
  background-color: var(--el-button-bg-color);
  display: flex;
  justify-content: space-between;
  align-items: center;

  img {
    background-color: white;
  }
}

.plain {
  --el-button-text-color: var(--el-color-primary);
  --el-button-bg-color: var(--el-color-primary-light-9);
  --el-button-border-color: var(--color-dark-contrast-light);
}

.correct {
  --el-button-border-color: var(--color-brainstorming);
}

.wrong {
  --el-button-border-color: var(--color-evaluating);
}

.question-image {
  height: 5rem;
  object-fit: contain;
  background-color: var(--color-primary);
  border-radius: 0.8rem;
}

.slider {
  display: flex;
  align-items: center;
  width: 40vw;
  gap: 1.5rem;

  div {
    flex-grow: 1;
  }

  p {
    font-size: 1.5rem;
    font-weight: bold;
    font-style: italic;
  }
}

.numbers div {
  width: 10vw;
  min-height: 5rem;
  font-size: 1.5rem;
  background-color: var(--color-dark-contrast);
  color: white;
  display: flex;
  justify-content: center;
  align-items: center;
  border-radius: 10px;
  text-align: center;
}

.numbers div.numbers-correct {
  background-color: var(--color-brainstorming);
}
</style>
