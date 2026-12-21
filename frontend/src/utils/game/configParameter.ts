import { Level } from '@/types/api/Level';
import * as placeable from '@/types/game/Placeable';

/* eslint-disable @typescript-eslint/no-explicit-any*/
// Only the level settings are read here, so any game config (the typed
// PlaceableConfig or a module's raw config json) is accepted.
type LevelSettingsConfig = { [levelType: string]: { settings: any } };

export function getDefaultLevelType(gameConfig: LevelSettingsConfig): string {
  if (Object.keys(gameConfig).length > 0) return Object.keys(gameConfig)[0];
  return '';
}

export function getGameConfigTypes(
  gameConfig: placeable.PlaceableConfig,
  levelType: string
): string[] {
  return Object.keys(gameConfig[levelType].categories);
}

export function getSettingsForLevelType(
  gameConfig: LevelSettingsConfig,
  levelType: string
): any {
  return gameConfig[levelType].settings;
}

export function getTypeForLevel(
  gameConfig: LevelSettingsConfig,
  level: Level
): string {
  return level.parameter.type
    ? level.parameter.type
    : getDefaultLevelType(gameConfig);
}

export function getItemsForLevel(
  gameConfig: placeable.PlaceableConfig,
  level: Level
): placeable.PlaceableBase[] {
  const items = level.parameter.items
    ? (level.parameter.items as placeable.PlaceableBase[])
    : (Object.values(level.parameter) as placeable.PlaceableBase[]).filter(
        (item) => Object.hasOwn(item, 'position')
      );
  const settings = getSettingsForLevel(gameConfig, level);
  for (const item of items) {
    if (!item.type) item.type = settings.defaultType;
  }
  return items;
}

export function getSettingsForLevel(
  gameConfig: LevelSettingsConfig,
  level: Level
): any {
  return getSettingsForLevelType(
    gameConfig,
    getTypeForLevel(gameConfig, level)
  );
}

export function getConfigForLevel(
  gameConfig: placeable.PlaceableConfig,
  level: Level
): any {
  return gameConfig[getTypeForLevel(gameConfig, level)];
}
