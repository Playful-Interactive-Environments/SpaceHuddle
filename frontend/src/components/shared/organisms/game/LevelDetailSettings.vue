<template>
  <ValidationForm
    :form-data="formData"
    :use-default-submit="false"
    v-on:submitDataValid="save"
    v-on:reset="reset"
  >
    <el-dialog
      v-model="showSettings"
      width="calc(var(--app-width) * 0.8)"
      :before-close="handleClose"
    >
      <template #header>
        <span class="el-dialog__title">{{
          $t('moderator.organism.settings.ideaSettings.header')
        }}</span>
      </template>
      <el-form-item
        :label="$t('moderator.organism.settings.ideaSettings.keywords')"
        prop="name"
        :rules="[
          defaultFormRules.ruleRequired,
          defaultFormRules.ruleToLong(MAX_LEVEL_NAME_LENGTH),
        ]"
      >
        <el-input
          v-model="formData.name"
          :placeholder="
            $t('moderator.organism.settings.ideaSettings.keywordsExample')
          "
        />
        <span
          class="info"
          :class="{ error: MAX_LEVEL_NAME_LENGTH < formData.name.length }"
        >
          {{
            $t('module.brainstorming.default.participant.remainingCharacters')
          }}:
          {{ MAX_LEVEL_NAME_LENGTH - formData.name.length }}
        </span>
      </el-form-item>
      <el-form-item
        :label="$t('moderator.organism.settings.ideaSettings.description')"
        prop="description"
        :rules="[defaultFormRules.ruleToLong(MAX_LEVEL_DESCRIPTION_LENGTH)]"
      >
        <MarkdownEditor
          v-model="formData.description"
          :placeholder="
            $t('moderator.organism.settings.ideaSettings.descriptionExample')
          "
        />
        <span
          class="info"
          :class="{
            error: MAX_LEVEL_DESCRIPTION_LENGTH < formData.description.length,
          }"
        >
          {{
            $t('module.brainstorming.default.participant.remainingCharacters')
          }}:
          {{ MAX_LEVEL_DESCRIPTION_LENGTH - formData.description.length }}
        </span>
      </el-form-item>
      <slot></slot>
      <template #footer>
        <FromSubmitItem
          :form-state-message="formData.stateMessage"
          submit-label-key="moderator.organism.settings.ideaSettings.submit"
          :disabled="isSaving"
        />
      </template>
    </el-dialog>
  </ValidationForm>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import * as levelService from '@/services/level-service';
import {
  Level,
  MAX_LEVEL_DESCRIPTION_LENGTH,
  MAX_LEVEL_NAME_LENGTH,
} from '@/types/api/Level';
import { ValidationRuleDefinition, defaultFormRules } from '@/utils/formRules';
import { ValidationData } from '@/types/ui/ValidationRule';
import ValidationForm, {
  ValidationFormCall,
} from '@/components/shared/molecules/ValidationForm.vue';
import FromSubmitItem from '@/components/shared/molecules/FromSubmitItem.vue';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import MarkdownEditor from '@/components/shared/molecules/MarkdownEditor.vue';

/**
 * Dialog to create a level or to edit name and description of a level.
 * Additional level settings can be added in the default slot.
 */
@Options({
  components: {
    ValidationForm,
    FromSubmitItem,
    MarkdownEditor,
  },
  emits: ['update:showModal', 'updateData'],
})
class LevelDetailSettings extends Vue {
  defaultFormRules: ValidationRuleDefinition = defaultFormRules;

  @Prop({ default: false }) showModal!: boolean;
  @Prop() taskId!: string;
  // level to edit; without id a new level is created
  @Prop() level!: Partial<Level>;
  @Prop({ default: EndpointAuthorisationType.MODERATOR })
  authHeaderTyp!: EndpointAuthorisationType;

  MAX_LEVEL_NAME_LENGTH = MAX_LEVEL_NAME_LENGTH;
  MAX_LEVEL_DESCRIPTION_LENGTH = MAX_LEVEL_DESCRIPTION_LENGTH;

  formData: ValidationData = {
    name: '',
    description: '',
  };

  showSettings = false;
  isSaving = false;

  mounted(): void {
    this.reset();
  }

  handleClose(done: { (): void }): void {
    this.reset();
    done();
    this.$emit('update:showModal', false);
  }

  reset(): void {
    this.formData.name = this.level.name ?? '';
    this.formData.description = this.level.description ?? '';
    this.formData.call = ValidationFormCall.CLEAR_VALIDATE;
  }

  @Watch('showModal', { immediate: true })
  onShowModalChanged(showModal: boolean): void {
    this.showSettings = showModal;
    this.reset();
  }

  @Watch('level', { immediate: true, deep: true })
  onLevelChanged(): void {
    if (!this.showSettings) this.reset();
  }

  async save(): Promise<void> {
    this.isSaving = true;
    this.level.name = this.formData.name;
    this.level.description = this.formData.description;
    const result = this.level.id
      ? await levelService.putLevel(this.level, this.authHeaderTyp)
      : await levelService.postLevel(
          this.taskId,
          this.level,
          this.authHeaderTyp
        );
    this.$emit('updateData', result);
    this.reset();
    this.showSettings = false;
    this.$emit('update:showModal', false);
    this.isSaving = false;
  }
}

export default LevelDetailSettings;
</script>
