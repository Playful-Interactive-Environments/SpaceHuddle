<template>
  <div v-if="!moduleId" class="card-section">
    <el-card
      v-for="test in Object.keys(surveyConfig)"
      :key="test"
      @click="modelValue.test = test"
      :class="{
        selectedModule: modelValue.test === test,
      }"
    >
      <h2
        class="heading heading--regular line-break"
        style="overflow: hidden; white-space: nowrap; text-overflow: ellipsis"
      >
        {{
          $t(`module.information.personalityTest.${test}.moderatorConfig.name`)
        }}
      </h2>
      <div class="card-icon">
        <font-awesome-icon
          :icon="[surveyConfig[test].iconPrefix, surveyConfig[test].icon]"
        />
      </div>
      <p>
        {{
          $t(
            `module.information.personalityTest.${test}.moderatorConfig.description`
          )
        }}
      </p>
    </el-card>
  </div>
  <div v-else class="card-section">
    <el-card>
      <h2
        class="heading heading--regular line-break"
        style="overflow: hidden; white-space: nowrap; text-overflow: ellipsis"
      >
        {{
          $t(
            `module.information.personalityTest.${modelValue.test}.moderatorConfig.name`
          )
        }}
      </h2>
      <div class="card-icon">
        <font-awesome-icon
          :icon="[
            surveyConfig[modelValue.test].iconPrefix,
            surveyConfig[modelValue.test].icon,
          ]"
        />
      </div>
      <p>
        {{
          $t(
            `module.information.personalityTest.${modelValue.test}.moderatorConfig.description`
          )
        }}
      </p>
    </el-card>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { CustomInit } from '@/types/ui/CustomParameter';
import CustomConfig from '@/modules/information/quiz/organisms/CustomConfig.vue';
import surveyConfig from '@/modules/information/personalityTest/data/survey.json';
import * as quizService from '@/services/quiz-service';
import {
  Answer,
  QuestionType,
} from '@/modules/information/quiz/types/Question';
import { QuestionnaireType } from '@/modules/information/quiz/types/QuestionnaireType';

@Options({
  components: { CustomConfig },
  emits: ['update'],
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
class ModeratorConfig extends Vue implements CustomInit {
  @Prop() readonly rulePropPath!: string;
  @Prop() readonly moduleId!: string;
  @Prop() readonly taskId!: string;
  @Prop() readonly topicId!: string;
  @Prop({ default: {} }) modelValue!: any;
  @Prop({ default: {} }) formData!: any;

  surveyConfig = surveyConfig;

  @Watch('modelValue', { immediate: true })
  async onModelValueChanged(): Promise<void> {
    if (this.modelValue && !this.modelValue.questionType) {
      this.modelValue.questionType = QuestionnaireType.SURVEY;
    }
    if (this.modelValue && !this.modelValue.test) {
      this.modelValue.test = Object.keys(surveyConfig)[0];
    }
  }

  async initCreationData(taskId: string): Promise<void> {
    const questions = surveyConfig[this.modelValue.test].questions;
    for (let i = 0; i < questions.length; i++) {
      const config = questions[i];
      const hasOptions =
        config.type === QuestionType.ORDER ||
        config.type === QuestionType.SINGLECHOICE ||
        config.type === QuestionType.MULTIPLECHOICE;
      quizService.postQuestion(taskId, {
        title: i.toString(),
        description: config.question,
        questionType: config.type,
        parameter: {
          resultType: config.resultType,
        },
        order: i,
        answers:
          hasOptions && config.options
            ? config.options.map(
                (option: { answer: string; resultType?: string }, j: number) =>
                  this.createAnswer(option.answer, j, option.resultType)
              )
            : [],
      });
    }
  }

  createAnswer(title: string, order: number, resultType?: string): Answer {
    return {
      id: null,
      questionId: null,
      title: title,
      isCorrect: false,
      order: order,
      mediaId: null,
      image: null,
      link: null,
      parameter: { resultType: resultType },
    };
  }
}

export default ModeratorConfig;
</script>

<style lang="scss" scoped>
.card-section {
  display: flex;
  flex-direction: row;
  flex-wrap: wrap;
}

.el-card {
  width: 23.75%;
  min-width: 15em;
  margin: 0.625%;

  border-width: 2px;
  border-color: var(--color-primary);
  --el-card-padding: 0.7rem 1rem;
  word-break: break-word;
  background-color: white;
  border-style: dashed;
  text-align: center;
  font-size: var(--font-size-default);
}

.card-icon {
  text-align: center;
  width: 100%;
  font-size: 40pt;
}

h2 {
  margin: 0;
}
p {
  margin: 0;
}

.selectedModule {
  background-color: var(--color-dark-contrast-light);
  h2 {
    color: white;
  }
  p {
    color: white;
  }
  .card-icon {
    color: white;
  }
}
</style>
