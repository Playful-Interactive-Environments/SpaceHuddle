<template>
  <div class="session-row">
    <SessionIcon class="session-row__icon" :session="session" />
    <div class="session-row__title">
      <router-link
        :to="`/session/${session.id}`"
        class="session-row__link twoLineText line-break"
      >
        {{ session.title }}
      </router-link>
      <span
        v-if="session.tags.length > 0"
        class="session-row__info oneLineText"
      >
        {{ session.tags.join(' · ') }}
      </span>
    </div>
    <SessionStateTags class="session-row__state" :session="session" />
    <!-- above the link of the title, so that the bar can show its tooltip -->
    <router-link
      :to="`/session/${session.id}`"
      class="session-row__bar"
      tabindex="-1"
    >
      <SessionTaskBar :session="session" />
    </router-link>
    <span class="session-row__info session-row__date">
      {{ formatDate(session.creationDate) }}
    </span>
    <SessionMenu :session="session" @updated="$emit('updated')" />
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { Session } from '@/types/api/Session';
import { formatDate } from '@/utils/date';
import SessionIcon from '@/components/moderator/molecules/SessionIcon.vue';
import SessionMenu from '@/components/moderator/organisms/cards/SessionMenu.vue';
import SessionStateTags from '@/components/moderator/molecules/SessionStateTags.vue';
import SessionTaskBar from '@/components/moderator/molecules/SessionTaskBar.vue';

/** A session as one line of the list view of the overview. */
@Options({
  components: { SessionIcon, SessionMenu, SessionStateTags, SessionTaskBar },
  emits: ['updated'],
})
class SessionRow extends Vue {
  @Prop({ required: true }) readonly session!: Session;

  formatDate = formatDate;
}

export default SessionRow;
</script>

<style lang="scss" scoped>
.session-row {
  position: relative;
  display: flex;
  align-items: center;
  gap: 1rem;
  min-height: 3.5rem;
  padding: 0.25rem 0.75rem;
  background-color: white;

  @media (hover: hover) {
    &:hover {
      background-color: var(--color-background-blue);
    }
  }

  &__icon {
    flex-shrink: 0;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: var(--border-radius-xs);
  }

  &__title {
    flex: 3;
    min-width: 0;
  }

  // the link covers the whole row, so that a click anywhere opens the session
  &__link {
    color: inherit;
    font-weight: var(--font-weight-semibold);

    &::after {
      content: '';
      position: absolute;
      inset: 0;
    }

    &:focus-visible::after {
      outline: 2px solid var(--color-dark-contrast);
      outline-offset: -2px;
    }
  }

  &__state {
    flex: 0 0 9rem;
  }

  &__bar {
    position: relative;
    z-index: 1;
    flex: 2;
    min-width: 0;
  }

  &__info {
    font-size: var(--font-size-small);
    color: var(--color-gray-dark);
  }

  &__date {
    flex: 0 0 5.5rem;
    text-align: right;
    font-variant-numeric: tabular-nums;
  }
}
</style>
