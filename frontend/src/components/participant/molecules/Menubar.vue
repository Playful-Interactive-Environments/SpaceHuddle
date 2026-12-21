<template>
  <div class="menubar">
    <font-awesome-icon :icon="getIconName()" class="logo" />
    <!--<el-dropdown v-on:command="menuItemSelected($event)">
      <span class="el-dropdown-link">
        <font-awesome-icon icon="bars" />
      </span>
      <template #dropdown>
        <el-dropdown-menu>
          <el-dropdown-item command="publicScreen">
            <font-awesome-icon icon="desktop" />
          </el-dropdown-item>
          <el-dropdown-item command="join">
            <font-awesome-icon icon="sign-out-alt" />
          </el-dropdown-item>
        </el-dropdown-menu>
      </template>
    </el-dropdown>-->
  </div>
</template>

<script lang="ts">
import { Vue, Options } from 'vue-class-component';
import * as sessionService from '@/services/session-service';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import { Session } from '@/types/api/Session';
import * as cashService from '@/services/cash-service';

@Options({
  components: {},
})
class Menubar extends Vue {
  sessionId = '';

  mounted(): void {
    sessionService.registerGetParticipantSession(
      this.updateSession,
      EndpointAuthorisationType.PARTICIPANT,
      60 * 60
    );
  }

  getIconName(): string[] {
    return import.meta.env.VUE_APP_THEME == 'ecopolis'
      ? ['fac', 'EcopolisLogoWithName']
      : ['fac', 'logoWithName'];
  }

  updateSession(session: Session): void {
    this.sessionId = session.id;
  }

  deregisterAll(): void {
    cashService.deregisterAllGet(this.updateSession);
  }

  unmounted(): void {
    this.deregisterAll();
  }

  menuItemSelected(command: string): void {
    switch (command) {
      case 'publicScreen':
        window.open(
          this.$router.resolve(
            `/public-screen/${this.sessionId}/${EndpointAuthorisationType.PARTICIPANT}`
          ).href,
          '_self'
        );
        break;
      case 'join':
        this.$router.push('/join');
        break;
    }
  }
}

export default Menubar;
</script>

<style lang="scss" scoped>
.el-dropdown-link {
  color: white;
}

.menubar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  //margin-bottom: 1rem;
}

.logo {
  color: var(--color-brainstorming);
}
</style>
