<template>
  <ParticipantModuleDefaultContainer :task-id="taskId" :module="moduleName">
    <ParticipantResult
      v-if="result"
      :player-types="result.playerTypes"
      :player-type-exceptions="result.playerTypeExceptions"
      :player-type-values="result.playerTypeValues"
    />
  </ParticipantModuleDefaultContainer>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import ParticipantModuleDefaultContainer from '@/components/participant/organisms/layout/ParticipantModuleDefaultContainer.vue';
import ParticipantResult from '@/modules/information/brainhex/organisms/ParticipantResult.vue';
import * as moduleService from '@/services/module-service';
import * as cashService from '@/services/cash-service';
import { Module } from '@/types/api/Module';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { TrackingManager } from '@/types/tracking/TrackingManager';

/**
 * View for participants who have finished the test: shows the stored evaluation (task state parameter).
 */
@Options({
  components: {
    ParticipantModuleDefaultContainer,
    ParticipantResult,
  },
})
/* eslint-disable @typescript-eslint/no-explicit-any*/
class ParticipantFinished extends Vue {
  @Prop() readonly taskId!: string;
  @Prop() readonly moduleId!: string;
  @Prop({ default: false }) readonly useFullSize!: boolean;
  @Prop({ default: '' }) readonly backgroundClass!: string;
  module: Module | null = null;
  trackingManager!: TrackingManager;

  get moduleName(): string {
    if (this.module) return this.module.name;
    return '';
  }

  // stored evaluation of the participant (task state parameter)
  result: any = null;

  updateState(): void {
    const parameter = this.trackingManager?.state?.parameter;
    this.result = parameter?.playerTypes?.length > 0 ? parameter : null;
  }

  @Watch('taskId', { immediate: true })
  onTaskIdChanged(): void {
    if (this.trackingManager) this.trackingManager.deregisterAll();
    if (this.taskId) {
      this.trackingManager = new TrackingManager(this.taskId, {});
      this.trackingManager.callbackUpdateState = this.updateState;
    }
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
  }

  unmounted(): void {
    cashService.deregisterAllGet(this.updateModule);
    if (this.trackingManager) this.trackingManager.deregisterAll();
  }
}

export default ParticipantFinished;
</script>

<style lang="scss" scoped></style>
