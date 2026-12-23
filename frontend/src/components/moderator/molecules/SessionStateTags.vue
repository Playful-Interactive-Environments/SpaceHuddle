<template>
  <span class="session-state">
    <span class="session-state__tag" :class="`session-state__tag--${state}`">
      <font-awesome-icon :icon="icon" />
      {{ $t(`enum.sessionState.${state}`) }}
    </span>
    <span
      v-if="expiresSoonDays !== null"
      class="session-state__tag session-state__tag--soon"
    >
      <font-awesome-icon icon="clock" />
      {{ $t('moderator.molecule.sessionState.expiresSoon', expiresSoonDays) }}
    </span>
  </span>
</template>

<script lang="ts">
import { Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { Session } from '@/types/api/Session';
import SessionState from '@/types/enum/SessionState';
import {
  getExpiresSoonDays,
  getSessionState,
} from '@/services/session-state-service';

const STATE_ICONS: { [key in SessionState]: string } = {
  [SessionState.RUNNING]: 'play',
  [SessionState.PLANNED]: 'calendar',
  [SessionState.TEMPLATE]: 'copy',
  [SessionState.FINISHED]: 'check',
  [SessionState.EXPIRED]: 'lock',
};

class SessionStateTags extends Vue {
  @Prop({ required: true }) readonly session!: Session;

  get state(): SessionState {
    return getSessionState(this.session);
  }

  get icon(): string {
    return STATE_ICONS[this.state];
  }

  get expiresSoonDays(): number | null {
    return getExpiresSoonDays(this.session);
  }
}

export default SessionStateTags;
</script>

<style lang="scss" scoped>
.session-state {
  display: inline-flex;
  flex-wrap: wrap;
  gap: 0.25rem;

  // the colour of the state is a light tint, so the text stays readable in every theme
  &__tag {
    --state-color: var(--color-gray-inactive);

    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.15rem 0.5rem;
    border-radius: var(--border-radius-xs);
    font-size: var(--font-size-xsmall);
    white-space: nowrap;
    color: var(--color-dark-contrast);
    background-color: color-mix(in srgb, var(--state-color) 25%, white);

    &--running {
      --state-color: var(--color-green);
    }

    &--planned {
      --state-color: var(--color-dark-contrast-light);
    }

    &--soon {
      --state-color: var(--color-yellow);
    }
  }
}
</style>
