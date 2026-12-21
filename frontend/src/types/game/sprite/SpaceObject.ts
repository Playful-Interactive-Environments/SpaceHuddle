import GameContainer from '@/components/shared/atoms/game/GameContainer.vue';

export interface SpaceObject {
  setGameContainer(gameContainer: InstanceType<typeof GameContainer>): void;
  calculateRelativePosition(): void;
}
