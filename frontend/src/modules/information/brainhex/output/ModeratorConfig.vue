<template>
  <div>&nbsp;</div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { CustomInit } from '@/types/ui/CustomParameter';
import CustomConfig from '@/modules/information/quiz/organisms/CustomConfig.vue';
import surveyConfig from '@/modules/information/brainhex/data/survey.json';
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

  @Watch('modelValue', { immediate: true })
  async onModelValueChanged(): Promise<void> {
    if (this.modelValue && !this.modelValue.questionType) {
      this.modelValue.questionType = QuestionnaireType.SURVEY;
    }
  }

  async initCreationData(taskId: string): Promise<void> {
    for (let i = 0; i < surveyConfig.questions.length; i++) {
      const config = surveyConfig.questions[i];
      const options =
        config.type === QuestionType.ORDER ? (config.options ?? []) : [];
      quizService.postQuestion(taskId, {
        title: i.toString(),
        description: config.question,
        questionType: config.type as QuestionType,
        parameter: {
          playerType: config.playerType,
        },
        order: i,
        answers: options.map((option, j) => {
          const answer: Answer = {
            id: null,
            questionId: null,
            title: option.answer,
            isCorrect: false,
            order: j,
            mediaId: null,
            image: null,
            link: null,
            parameter: {
              playerType: option.playerType,
            },
          };
          return answer;
        }),
      });
    }
  }
}

export default ModeratorConfig;
</script>
