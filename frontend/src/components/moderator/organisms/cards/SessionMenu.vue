<template>
  <el-dropdown
    v-if="isModerator"
    class="session-menu"
    trigger="click"
    @command="menuItemSelected"
  >
    <button
      type="button"
      class="session-menu__button"
      :aria-label="$t('moderator.organism.settings.sessionSettings.settings')"
    >
      <font-awesome-icon icon="ellipsis-h" />
    </button>
    <template #dropdown>
      <el-dropdown-item command="edit">
        {{ $t('moderator.organism.cards.sessionCard.edit') }}
      </el-dropdown-item>
      <el-dropdown-item command="clone">
        {{ $t('moderator.organism.cards.sessionCard.clone') }}
      </el-dropdown-item>
      <el-dropdown-item command="delete">
        {{ $t('moderator.organism.cards.sessionCard.delete') }}
      </el-dropdown-item>
    </template>
  </el-dropdown>
  <SessionSettings
    v-model:show-modal="showSettings"
    :session-id="sessionEditId"
    @sessionUpdated="onSessionUpdated"
  />
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { ElMessageBox } from 'element-plus';
import { Session } from '@/types/api/Session';
import * as sessionService from '@/services/session-service';
import { withScreenLoading } from '@/services/feedback-service';
import SessionSettings from '@/components/moderator/organisms/settings/SessionSettings.vue';
import UserType from '@/types/enum/UserType';

/** Edit, clone or delete a session of the overview. */
@Options({
  components: { SessionSettings },
  emits: ['updated'],
})
class SessionMenu extends Vue {
  @Prop({ required: true }) readonly session!: Session;

  sessionEditId = '';
  showSettings = false;

  get isModerator(): boolean {
    return (
      this.session.role === UserType.MODERATOR ||
      this.session.role === UserType.OWNER
    );
  }

  menuItemSelected(command: string): void {
    switch (command) {
      case 'clone':
        this.cloneSession();
        break;
      case 'edit':
        this.sessionEditId = this.session.id;
        this.showSettings = true;
        break;
      case 'delete':
        this.deleteSession();
        break;
      default:
        break;
    }
  }
  onSessionUpdated(): void {
    this.showSettings = false;
    // If a session has been cloned, navigate to the new session
    if (this.session.id !== this.sessionEditId) {
      this.$router.push(`/session/${this.sessionEditId}`);
    } else {
      this.$emit('updated');
    }
  }

  async cloneSession(): Promise<void> {
    try {
      await ElMessageBox.confirm(
        this.$t('moderator.organism.cards.sessionCard.clonePrompt'),
        this.$t('moderator.organism.cards.sessionCard.clone'),
        {
          boxType: 'confirm',
          confirmButtonText: this.$t(
            'moderator.organism.cards.sessionCard.clone'
          ),
        }
      );
      const clonedSession = await withScreenLoading(() =>
        sessionService.clone(this.session.id)
      );
      this.sessionEditId = clonedSession.id;
      this.showSettings = true;
    } catch {
      // do nothing if the MessageBox is declined
    }
  }
  async deleteSession(): Promise<void> {
    setTimeout(() => {
      sessionService.remove(this.session.id).then((deleted) => {
        if (deleted) {
          sessionService.refreshGetSessionList();
          this.$emit('updated');
        }
      });
    }, 100);
  }
}

export default SessionMenu;
</script>

<style lang="scss" scoped>
.session-menu {
  // above the link that covers the whole card or row
  position: relative;
  z-index: 1;

  &__button {
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 2.5rem;
    min-height: 2.5rem;
    border: none;
    border-radius: 50%;
    color: inherit;
    background: none;
    cursor: pointer;

    @media (hover: hover) {
      &:hover {
        background-color: var(--color-transparent);
      }
    }
  }
}
</style>
