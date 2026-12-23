<template>
  <section class="session-group">
    <h2 v-if="hasHeader">
      <button
        type="button"
        class="session-group__header"
        :aria-expanded="isExpanded"
        @click="isExpanded = !isExpanded"
      >
        <font-awesome-icon
          :icon="isExpanded ? 'chevron-down' : 'chevron-right'"
        />
        <span class="line-break">
          {{ group.titleKey ? $t(group.titleKey) : group.title }}
        </span>
        <span class="session-group__count">{{ group.sessions.length }}</span>
      </button>
    </h2>
    <template v-if="isExpanded || !hasHeader">
      <div v-if="view === SessionView.LIST" class="session-group__list">
        <SessionRow
          v-for="session in group.sessions"
          :key="session.id"
          :session="session"
          @updated="$emit('updated')"
        />
      </div>
      <div v-else class="session-group__cards">
        <SessionCard
          v-for="session in group.sessions"
          :key="session.id"
          :session="session"
          @updated="$emit('updated')"
        />
      </div>
    </template>
  </section>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { SessionGroup } from '@/services/session-group-service';
import { SessionView } from '@/types/enum/SessionOverviewDisplay';
import SessionCard from '@/components/moderator/organisms/cards/SessionCard.vue';
import SessionRow from '@/components/moderator/organisms/cards/SessionRow.vue';

/** Collapsible group of the session overview, as cards or as list. */
@Options({
  components: { SessionCard, SessionRow },
  emits: ['updated'],
})
class SessionGroupSection extends Vue {
  @Prop({ required: true }) readonly group!: SessionGroup;
  @Prop({ default: SessionView.CARDS }) readonly view!: SessionView;
  @Prop({ default: true }) readonly hasHeader!: boolean;

  isExpanded = true;

  SessionView = SessionView;

  created(): void {
    this.isExpanded = !this.group.collapsed;
  }
}

export default SessionGroupSection;
</script>

<style lang="scss" scoped>
.session-group {
  margin-bottom: 1.5rem;

  &__header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    width: 100%;
    min-height: 2.5rem;
    margin-bottom: 0.5rem;
    padding: 0;
    border: none;
    font-family: inherit;
    font-size: var(--font-size-large);
    font-weight: var(--font-weight-semibold);
    text-align: left;
    color: var(--color-dark-contrast);
    background: none;
    cursor: pointer;

    svg {
      width: 1rem;
    }
  }

  &__count {
    padding: 0.1rem 0.6rem;
    border-radius: var(--border-radius-xs);
    font-size: var(--font-size-small);
    background-color: var(--color-background-dark);
  }

  &__cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 17rem), 1fr));
    gap: 1rem;
  }

  &__list {
    display: flex;
    flex-direction: column;
    gap: 1px;
    border: 1px solid var(--color-gray);
    border-radius: var(--border-radius-xs);
    background-color: var(--color-gray);
    overflow: hidden;
  }
}
</style>
