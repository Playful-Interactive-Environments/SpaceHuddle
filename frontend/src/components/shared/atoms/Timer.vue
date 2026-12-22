<template>
  <div class="timer" v-if="showTime">
    <span v-if="timeLeft !== null">{{
      showTime ? formattedTime : $t('shared.atom.timer.inactive')
    }}</span>
    <font-awesome-icon v-else icon="infinity" />
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop, Watch } from 'vue-property-decorator';
import * as timerService from '@/services/timer-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { TimerEntity } from '@/types/enum/TimerEntity';
import * as cashService from '@/services/cash-service';

@Options({
  components: {},
  emits: ['timerEnds'],
})

/* eslint-disable @typescript-eslint/no-explicit-any*/
class Timer extends Vue {
  @Prop({ default: TimerEntity.TASK }) entityName!: string;
  @Prop() entity!: any;
  @Prop({ default: EndpointAuthorisationType.MODERATOR })
  authHeaderTyp!: EndpointAuthorisationType;
  timeLeft: number | null = 0;
  interval!: any;
  readonly intervalTime = 1000;

  mounted(): void {
    document.addEventListener('visibilitychange', this.reloadTimer);
    this.startTimer();
  }

  get showTime(): boolean {
    return timerService.isActive(this.entity);
  }

  timerCash!: cashService.SimplifiedCashEntry<any>;
  @Watch('entity.id', { immediate: true })
  onEntityIdChanged(): void {
    let authHeaderTyp: EndpointAuthorisationType =
      EndpointAuthorisationType.MODERATOR;
    if (this.authHeaderTyp) authHeaderTyp = this.authHeaderTyp;
    this.timerCash = timerService.registerGet(
      this.entityName,
      this.entity.id,
      this.updateTimer,
      authHeaderTyp,
      20
    );
  }

  updateTimer(item: any): void {
    const remainingTime = timerService.getRemainingTime(item);
    const switchedOn = timerService.isSwitchedOn(item);
    this.timeLeft = remainingTime;
    timerService.setRemainingTime(this.entity, remainingTime);

    if (switchedOn !== timerService.isSwitchedOn(this.entity)) {
      timerService.setSwitchedOn(this.entity, switchedOn);
      if (!timerService.isActive(this.entity)) this.$emit('timerEnds');
    }
  }

  reloadTimer(): void {
    this.timerCash.refreshData();
  }

  @Watch('entity', { immediate: true, deep: true })
  onEntityChanged(val: any): void {
    if (this.showTime) {
      if (val) this.timeLeft = timerService.getRemainingTime(val);
    }
  }

  get formattedTime(): string {
    if (this.timeLeft !== null) {
      const minutes = Math.floor(this.timeLeft / 60);
      const seconds = this.timeLeft - minutes * 60;
      return `${minutes}:${seconds < 10 ? '0' + seconds : seconds}`;
    }
    return '';
  }

  startTimer(): void {
    clearInterval(this.interval);
    this.interval = setInterval(() => this.refreshTimer(), this.intervalTime);
  }

  refreshTimer(): void {
    if (this.timeLeft !== null) {
      this.timeLeft -= 1;
      if (this.timeLeft <= 0) {
        this.timeLeft = 0;
        this.$emit('timerEnds');
      }
      if (this.entity) {
        timerService.setRemainingTime(this.entity, this.timeLeft);
      }
    }
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateTimer);
  }

  unmounted(): void {
    this.deregisterAll();
    document.removeEventListener('visibilitychange', this.reloadTimer);
    clearInterval(this.interval);
  }
}

export default Timer;
</script>

<style lang="scss" scoped>
.timer {
  background-color: var(--module-color);
  color: white;
  font-weight: var(--font-weight-bold);
  min-width: 60px;
  padding: 0.5rem 0.8rem;
  border-radius: var(--border-radius-xs);
  text-align: center;
}
</style>
