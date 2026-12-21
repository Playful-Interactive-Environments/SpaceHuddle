/**
 * Steps of the game. Kept outside of the components: output/Participant.vue imports the level
 * selection, which needs these steps too; importing them from Participant.vue was a circular
 * import.
 */
export enum GameStep {
  Select = 'select',
  Build = 'build',
  Play = 'play',
  Collect = 'collect',
}
