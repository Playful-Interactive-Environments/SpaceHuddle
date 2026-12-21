<template>
  <div class="drag-undo">
    <span v-if="lastMoved" class="drag-undo__info">
      {{ $t('moderator.molecule.dragUndo.lastMoved') }}:
      <span
        class="drag-undo__idea"
        role="button"
        @click="$emit('showLastMoved')"
      >
        {{ lastMoved.idea }}
      </span>
      <font-awesome-icon icon="arrow-right" class="drag-undo__arrow" />
      <span class="drag-undo__target">
        {{ lastMoved.target || $t('moderator.molecule.dragUndo.noTarget') }}
      </span>
    </span>
    <el-button
      size="small"
      :disabled="!canUndo"
      :title="$t('moderator.molecule.dragUndo.undoTitle')"
      @click="$emit('undo')"
    >
      <font-awesome-icon icon="rotate-left" />
      <span class="drag-undo__label">
        {{ $t('moderator.molecule.dragUndo.undo') }}
      </span>
    </el-button>
  </div>
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';

export interface LastMovedInfo {
  idea: string;
  target: string;
}

/**
 * Undo button for moving ideas by drag and drop, with the information which idea was moved
 * last and where to. Ctrl+Z (Cmd+Z) triggers the undo as long as no input field has the focus.
 */
@Options({
  emits: ['undo', 'showLastMoved'],
})
class DragUndo extends Vue {
  @Prop({ default: false }) readonly canUndo!: boolean;
  @Prop({ default: null }) readonly lastMoved!: LastMovedInfo | null;

  // bound in mounted: an arrow function as class field would not see the props
  keyListener: ((event: KeyboardEvent) => void) | null = null;

  onKeyDown(event: KeyboardEvent): void {
    if (!this.canUndo) return;
    if (!(event.ctrlKey || event.metaKey) || event.shiftKey) return;
    if (event.key.toLowerCase() !== 'z') return;
    const target = event.target as HTMLElement | null;
    if (
      target &&
      (target.isContentEditable ||
        ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName))
    )
      return;
    event.preventDefault();
    this.$emit('undo');
  }

  mounted(): void {
    this.keyListener = (event: KeyboardEvent) => this.onKeyDown(event);
    window.addEventListener('keydown', this.keyListener);
  }

  unmounted(): void {
    if (this.keyListener)
      window.removeEventListener('keydown', this.keyListener);
  }
}

export default DragUndo;
</script>

<style lang="scss" scoped>
.drag-undo {
  display: flex;
  width: 100%;
  align-items: center;
  justify-content: flex-end;
  gap: 0.75rem;
  min-height: 2rem;
  margin-bottom: 0.5rem;
  font-size: var(--font-size-small);
}

.drag-undo__info {
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.drag-undo__idea {
  font-weight: var(--font-weight-bold);
  cursor: pointer;
  text-decoration: underline dotted;
}

.drag-undo__arrow {
  margin: 0 0.35rem;
  color: var(--color-highlight-dark);
}

.drag-undo__target {
  font-weight: var(--font-weight-bold);
  color: var(--color-highlight-dark);
}

.drag-undo__label {
  margin-left: 0.4rem;
}
</style>
