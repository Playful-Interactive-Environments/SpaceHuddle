<template>
  <el-card class="session-card" shadow="never" :body-style="{ padding: 0 }">
    <div class="session-card__head">
      <SessionIcon class="session-card__icon" :session="session" />
      <div class="session-card__menu">
        <SessionMenu :session="session" @updated="$emit('updated')" />
      </div>
    </div>
    <div class="session-card__body">
      <SessionStateTags :session="session" />
      <h2 class="heading heading--small threeLineText line-break">
        <router-link :to="`/session/${session.id}`" class="session-card__link">
          {{ session.title }}
        </router-link>
      </h2>
      <p v-if="session.description" class="oneLineText line-break">
        {{ session.description }}
      </p>
      <p class="session-card__info">
        {{ formatDate(session.creationDate) }} ·
        {{
          $t('moderator.molecule.sessionInfo.participants', participantCount)
        }}
      </p>
      <!-- above the link of the title, so that the bar can show its tooltip -->
      <router-link
        :to="`/session/${session.id}`"
        class="session-card__bar"
        tabindex="-1"
      >
        <SessionTaskBar :session="session" />
      </router-link>
      <p class="session-card__info">
        {{ $t('moderator.molecule.sessionInfo.topics', session.topicCount) }}
        <template v-if="session.taskCount > 0">
          ·
          {{
            $t(
              'moderator.molecule.sessionInfo.tasksDone',
              { done: doneCount },
              session.taskCount
            )
          }}
        </template>
      </p>
      <ul v-if="session.tags.length > 0" class="session-card__tags">
        <li v-for="tag in session.tags" :key="tag" class="session-card__tag">
          {{ tag }}
        </li>
      </ul>
      <SessionCode
        class="session-card__code"
        :code="session.connectionKey"
        button-type="primary"
      />
    </div>
  </el-card>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { Session } from '@/types/api/Session';
import { formatDate } from '@/utils/date';
import { getDoneCount } from '@/services/session-state-service';
import SessionCode from '@/components/moderator/molecules/SessionCode.vue';
import SessionIcon from '@/components/moderator/molecules/SessionIcon.vue';
import SessionMenu from '@/components/moderator/organisms/cards/SessionMenu.vue';
import SessionStateTags from '@/components/moderator/molecules/SessionStateTags.vue';
import SessionTaskBar from '@/components/moderator/molecules/SessionTaskBar.vue';

@Options({
  components: {
    SessionCode,
    SessionIcon,
    SessionMenu,
    SessionStateTags,
    SessionTaskBar,
  },
  emits: ['updated'],
})
class SessionCard extends Vue {
  @Prop({ required: true }) readonly session!: Session;

  formatDate = formatDate;

  get participantCount(): number {
    return this.session.participantCount ?? 0;
  }

  get doneCount(): number {
    return getDoneCount(this.session);
  }
}

export default SessionCard;
</script>

<style lang="scss" scoped>
.session-card {
  position: relative;
  height: 100%;
  margin-bottom: 0;

  @media (hover: hover) {
    &:hover {
      border-color: var(--color-dark-contrast-light);
    }
  }

  &:deep(.el-card__body) {
    display: flex;
    flex-direction: column;
  }

  &__head {
    position: relative;
  }

  &__icon {
    height: 4rem;
    font-size: var(--font-size-xlarge);
  }

  &__menu {
    position: absolute;
    top: 0.25rem;
    right: 0.25rem;
  }

  &__body {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 0.5rem;
    padding: 1rem;
  }

  // the link covers the whole card, so that a click anywhere opens the session
  &__link {
    color: inherit;

    &::after {
      content: '';
      position: absolute;
      inset: 0;
    }

    &:focus-visible::after {
      outline: 2px solid var(--color-dark-contrast);
      outline-offset: -2px;
      border-radius: var(--border-radius-xs);
    }
  }

  &__bar {
    position: relative;
    z-index: 1;
  }

  &__info {
    font-size: var(--font-size-small);
    color: var(--color-gray-dark);
  }

  &__tags {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem;
  }

  &__tag {
    padding: 0.15rem 0.5rem;
    border-radius: var(--border-radius-xs);
    font-size: var(--font-size-xsmall);
    overflow-wrap: anywhere;
    background-color: var(--color-background-dark);
  }

  &__code {
    position: relative;
    z-index: 1;
    margin-top: auto;
    padding-top: 0.5rem;
  }
}
</style>
