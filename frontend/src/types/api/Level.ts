import { Avatar } from '@/types/api/Participant';

/* eslint-disable @typescript-eslint/no-explicit-any*/

/**
 * Types of levels (column level.type).
 * - design: level built in the level builder (coolit, findit)
 * - game: game instance (shopit multiplayer)
 * - vehicle: generated level per vehicle type (moveit tracking)
 * - run: generated level for runs of a task without own level
 */
export enum LevelType {
  DESIGN = 'design',
  GAME = 'game',
  VEHICLE = 'vehicle',
  RUN = 'run',
}

export const MAX_LEVEL_NAME_LENGTH = 60;
export const MAX_LEVEL_DESCRIPTION_LENGTH = 2000;

/**
 * Level of a game (table level).
 */
export interface Level {
  id: string;
  type: LevelType;
  name: string;
  description: string | null;
  // participants only see active levels of other participants
  isActive: boolean;
  order: number;
  // game specific level data (e.g. level builder: state, type, items; shopit: game state)
  parameter: any;
  participantId: string | null;
  mediaId: string | null;
  creationDate: string;
  // participant request: level was created by the participant
  isOwn: boolean;
  avatar: Avatar | null;
}

/**
 * Aggregated best result (highscore) of a participant for a level (table level_result).
 */
export interface LevelResult {
  levelId: string;
  participantId: string;
  timestamp: string;
  count: number;
  stars: number;
  points: number;
  playtime: number | null;
  hasWon: boolean | null;
  // game specific highscore data
  parameter: any;
  isOwn: boolean;
  avatar: Avatar | null;
}

/**
 * Results of all participants for one level.
 */
export interface LevelResultGroup {
  levelId: string;
  results: LevelResult[];
}
