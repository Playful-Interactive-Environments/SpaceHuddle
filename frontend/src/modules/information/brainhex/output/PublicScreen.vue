<template>
  <PlayerTypeResult :task-id="taskId" />
</template>

<script lang="ts">
import { Options, Vue } from 'vue-class-component';
import { Prop } from 'vue-property-decorator';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import PlayerTypeResult from '@/modules/information/brainhex/organisms/PlayerTypeResult.vue';

@Options({
  components: { PlayerTypeResult },
})
class PublicScreen extends Vue {
  @Prop() readonly taskId!: string;
  @Prop({ default: EndpointAuthorisationType.MODERATOR })
  authHeaderTyp!: EndpointAuthorisationType;
}

export default PublicScreen;
</script>

<style lang="scss" scoped></style>
