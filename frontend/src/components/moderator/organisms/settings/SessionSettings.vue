<template>
  <ValidationForm
    :form-data="formData"
    :use-default-submit="false"
    v-on:submitDataValid="save"
    v-on:reset="reset"
  >
    <el-dialog v-model="showDialog" :before-close="handleClose">
      <template #header>
        <span class="el-dialog__title">{{
          sessionId
            ? $t('moderator.organism.settings.sessionSettings.headerEdit')
            : $t('moderator.organism.settings.sessionSettings.header')
        }}</span>
        <br />
        <br />
        <p>
          {{ $t('moderator.organism.settings.sessionSettings.info') }}
        </p>
      </template>

      <SessionTemplateSelect v-if="!sessionId" v-model="template" />
      <el-form-item
        prop="title"
        :label="$t('moderator.organism.settings.sessionSettings.title')"
        :rules="[
          defaultFormRules.ruleRequired,
          defaultFormRules.ruleToLong(255),
        ]"
      >
        <el-input
          v-model="formData.title"
          :placeholder="
            $t('moderator.organism.settings.sessionSettings.titleExample')
          "
        />
      </el-form-item>
      <el-form-item
        prop="description"
        :label="$t('moderator.organism.settings.sessionSettings.description')"
        :rules="[defaultFormRules.ruleToLong(1000)]"
      >
        <el-input
          type="textarea"
          v-model="formData.description"
          :rows="3"
          :placeholder="
            $t('moderator.organism.settings.sessionSettings.descriptionExample')
          "
        />
      </el-form-item>
      <el-form-item
        prop="tags"
        :label="$t('moderator.organism.settings.sessionSettings.tags')"
        :rules="[defaultFormRules.ruleItemsToLong(maxTagLength)]"
      >
        <SessionTagSelect v-model="formData.tags" />
      </el-form-item>
      <el-form-item
        v-if="isAdmin"
        prop="visibility"
        :label="$t('moderator.organism.settings.sessionSettings.visibility')"
      >
        <el-select v-model="formData.visibility">
          <el-option
            v-for="key in SessionVisibilityType"
            :key="key"
            :value="key"
            :label="$t(`enum.sessionVisibilityType.${key}`)"
          />
        </el-select>
      </el-form-item>
      <el-form-item
        prop="expirationDate"
        :label="
          $t('moderator.organism.settings.sessionSettings.expirationDate')
        "
        :rules="[defaultFormRules.ruleRequired, defaultFormRules.ruleDate]"
      >
        <el-date-picker
          v-model="formData.expirationDate"
          type="date"
          :placeholder="
            $t(
              'moderator.organism.settings.sessionSettings.expirationDatePlaceholder'
            )
          "
        >
        </el-date-picker>
      </el-form-item>
      <el-form-item
        :label="$t('moderator.organism.settings.sessionSettings.theme')"
        prop="theme"
      >
        <el-select v-model="formData.theme">
          <el-option
            value=""
            :label="$t('moderator.organism.settings.sessionSettings.default')"
          />
          <el-option
            value="calendar"
            :label="$t('moderator.organism.settings.sessionSettings.calendar')"
          />
        </el-select>
      </el-form-item>
      <el-form-item
        :label="
          $t('moderator.organism.settings.sessionSettings.topicActivation')
        "
        prop="topicActivation"
      >
        <el-select v-model="formData.topicActivation">
          <el-option
            v-for="key in TopicActivation"
            :key="key"
            :value="key"
            :label="$t(`enum.topicActivation.${key}`)"
          />
        </el-select>
      </el-form-item>
      <el-form-item
        v-if="showCoins"
        :label="
          $t('moderator.organism.settings.sessionSettings.startingPoints')
        "
        prop="startingPoints"
      >
        <el-input-number
          v-model="formData.startingPoints"
          :min="0"
          :max="1000"
          :step="100"
        />
      </el-form-item>
      <el-form-item
        v-if="!sessionId"
        prop="customKey"
        :label="$t('moderator.organism.settings.sessionSettings.customKey')"
      >
        <el-switch v-model="hasAutoKey" />
        <el-input v-if="!hasAutoKey" v-model="formData.connectionKey" />
      </el-form-item>
      <template #footer>
        <FromSubmitItem
          :form-state-message="formData.stateMessage"
          submit-label-key="moderator.organism.settings.sessionSettings.submit"
          :disabled="isSaving"
        />
      </template>
    </el-dialog>
  </ValidationForm>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import { AxiosError } from 'axios';

import * as sessionService from '@/services/session-service';
import { getSingleTranslatedErrorMessage } from '@/services/exception-service';
import ValidationForm, {
  ValidationFormCall,
} from '@/components/shared/molecules/ValidationForm.vue';
import FromSubmitItem from '@/components/shared/molecules/FromSubmitItem.vue';
import { defaultFormRules, ValidationRuleDefinition } from '@/utils/formRules';
import { ValidationData } from '@/types/ui/ValidationRule';
import { Session } from '@/types/api/Session';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import { TopicActivation } from '@/types/enum/TopicActivation';
import { SessionVisibilityType } from '@/types/enum/SessionVisibilityType';
import { getUserRole } from '@/services/auth-service';
import { UserRoleType } from '@/types/enum/UserRoleType';
import SessionTagSelect from '@/components/moderator/molecules/SessionTagSelect.vue';
import SessionTemplateSelect from '@/components/moderator/molecules/SessionTemplateSelect.vue';

const MAX_TAG_LENGTH = 25;

@Options({
  components: {
    SessionTagSelect,
    SessionTemplateSelect,
    ValidationForm,
    FromSubmitItem,
  },
  emits: ['sessionUpdated', 'update:showModal', 'update:sessionId'],
})
/* eslint-disable @typescript-eslint/no-explicit-any*/
class SessionSettings extends Vue {
  defaultFormRules: ValidationRuleDefinition = defaultFormRules;
  @Prop({ default: false }) showModal!: boolean;
  @Prop({}) sessionId!: string;

  today = new Date();
  maxTagLength = MAX_TAG_LENGTH;
  sessionCash!: cashService.SimplifiedCashEntry<Session>;
  hasAutoKey = true;
  session: Session | null = null;
  template: Session | null = null;

  formData: ValidationData = {
    title: '',
    description: '',
    tags: [],
    theme: '',
    topicActivation: TopicActivation.ALWAYS,
    visibility: SessionVisibilityType.PRIVATE,
    startingPoints: 0,
    connectionKey: null,
    expirationDate: new Date(this.today.setMonth(this.today.getMonth() + 1)),
  };

  TopicActivation = TopicActivation;
  SessionVisibilityType = SessionVisibilityType;

  get showCoins(): boolean {
    return JSON.parse(import.meta.env.VUE_APP_SHOW_COINS);
  }

  get isAdmin(): boolean {
    return getUserRole() === UserRoleType.ADMIN;
  }

  showDialog = false;
  @Watch('showModal', { immediate: false, flush: 'post' })
  async onShowModalChanged(showModal: boolean): Promise<void> {
    this.showDialog = showModal;
  }
  @Watch('sessionId', { immediate: true })
  onSessionIdChanged(id: string): void {
    this.deregisterAll();
    if (id) {
      this.sessionCash = sessionService.registerGetById(
        this.sessionId,
        this.updateSession,
        EndpointAuthorisationType.MODERATOR,
        60 * 60
      );
      this.template = null;
    } else {
      this.reset();
    }
  }

  @Watch('template', { immediate: true })
  onTemplateChanged(): void {
    if (this.template) {
      this.formData.title = this.template.title;
      this.formData.description = this.template.description;
      this.formData.tags = [...this.template.tags];
      this.formData.theme = this.template.theme ?? '';
      this.formData.topicActivation = this.template.topicActivation ?? '';
      this.formData.visibility = SessionVisibilityType.PRIVATE;
      this.formData.startingPoints =
        this.template.parameter?.startingPoints ?? 0;
    } else {
      this.reset();
    }
  }

  updateSession(session: Session): void {
    this.session = session;
    this.formData.title = session.title;
    this.formData.description = session.description;
    this.formData.tags = [...session.tags];
    this.formData.theme = session.theme ?? '';
    this.formData.topicActivation = session.topicActivation ?? '';
    this.formData.visibility =
      session.visibility ?? SessionVisibilityType.PRIVATE;
    this.formData.startingPoints = session.parameter?.startingPoints ?? 0;
    this.formData.connectionKey = session.connectionKey;
    this.formData.expirationDate = new Date(session.expirationDate);
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateSession);
  }

  unmounted(): void {
    this.deregisterAll();
  }

  handleClose(done: { (): void }): void {
    done();
    this.reset();
    this.$emit('update:showModal', false);
  }

  reset(): void {
    this.template = null;
    if (!this.sessionId) {
      this.hasAutoKey = true;
      this.formData.title = '';
      this.formData.description = '';
      this.formData.tags = [];
      this.formData.theme = null;
      this.formData.topicActivation = TopicActivation.ALWAYS;
      this.formData.visibility = SessionVisibilityType.PRIVATE;
      this.formData.startingPoints = 0;
      this.formData.connectionKey = null;
      this.formData.expirationDate = new Date(
        this.today.setMonth(this.today.getMonth() + 1)
      );
      this.formData.call = ValidationFormCall.CLEAR_VALIDATE;
    } else if (this.session) {
      this.formData.title = this.session.title;
      this.formData.description = this.session.description;
      this.formData.tags = [...this.session.tags];
      this.formData.theme = this.session.theme ?? '';
      this.formData.topicActivation = this.session.topicActivation ?? '';
      this.formData.visibility =
        this.session.visibility ?? SessionVisibilityType.PRIVATE;
      this.formData.startingPoints =
        this.session.parameter?.startingPoints ?? 0;
      this.formData.connectionKey = this.session.connectionKey;
      this.formData.expirationDate = new Date(this.session.expirationDate);
    }
  }

  get isoExpirationDate(): string {
    this.formData.expirationDate.setHours(1);
    return this.formData.expirationDate.toISOString().slice(0, 10);
  }

  isSaving = false;
  async save(): Promise<void> {
    this.isSaving = true;
    const data: any = {
      title: this.formData.title,
      description: this.formData.description,
      tags: this.formData.tags,
      theme: this.formData.theme,
      topicActivation: this.formData.topicActivation,
      visibility: this.formData.visibility,
      expirationDate: this.isoExpirationDate,
      parameter: this.showCoins
        ? { startingPoints: this.formData.startingPoints }
        : {},
    };
    try {
      if (this.sessionId) await this.updateExisting(data);
      else await this.createNew(data);
      sessionService.refreshGetTags();
    } catch (error) {
      this.formData.stateMessage = getSingleTranslatedErrorMessage(
        error as AxiosError
      );
    }
    this.isSaving = false;
  }

  private async createNew(data: any): Promise<void> {
    if (!this.hasAutoKey && this.formData.connectionKey)
      data.connectionKey = this.formData.connectionKey;
    const session = this.template
      ? await sessionService.createFromTemplate(this.template.id, data)
      : await sessionService.post(data);
    this.$emit('update:showModal', false);
    this.$emit('sessionUpdated');
    this.reset();
    this.$router.push({
      name: 'moderator-session-details',
      params: {
        sessionId: session.id,
      },
    });
  }

  private async updateExisting(data: any): Promise<void> {
    await sessionService.put({ id: this.sessionId, ...data });
    this.$emit('update:showModal', false);
    this.$emit('update:sessionId', null);
    this.$emit('sessionUpdated');
    if (this.sessionCash) this.sessionCash.refreshData();
  }
}

export default SessionSettings;
</script>
