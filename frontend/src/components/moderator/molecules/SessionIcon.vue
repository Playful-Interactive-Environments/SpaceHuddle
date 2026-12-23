<template>
  <span class="session-icon" :style="colors">
    <font-awesome-icon :icon="look.icon" />
  </span>
</template>

<script lang="ts">
import { Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import { Session } from '@/types/api/Session';
import { getSessionLook, SessionLook } from '@/services/session-state-service';

/** Symbol of a session in the colours of its most frequent task category. */
class SessionIcon extends Vue {
  @Prop({ required: true }) readonly session!: Session;

  get look(): SessionLook {
    return getSessionLook(this.session);
  }

  get colors(): { [key: string]: string } {
    const category = this.look.category;
    if (!category) return {};
    return {
      '--icon-color': `var(--color-${category}-dark)`,
      '--icon-background': `var(--color-${category}-light)`,
    };
  }
}

export default SessionIcon;
</script>

<style lang="scss" scoped>
.session-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--icon-color, var(--color-gray-dark));
  background-color: color-mix(
    in srgb,
    var(--icon-background, var(--color-background-dark)) 50%,
    white
  );
}
</style>
