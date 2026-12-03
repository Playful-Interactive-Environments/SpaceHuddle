/* eslint-disable @typescript-eslint/no-explicit-any*/

export enum ConnectState {
  ACTIVE = 'ACTIVE',
  FAILED = 'Failed',
}

export interface Avatar {
  id: string;
  color: string;
  symbol: string;
  nickname?: string | null;
  points?: number | null;
  // participant of a moderator: test data, only counted if task.includeModerator is set
  isModerator?: boolean;
}

export function convertAvatarToString(avatar: Avatar): string {
  return `${avatar.symbol}${avatar.color}`;
}

export interface Participant {
  participant: {
    id: string;
    browserKey: string;
    state: ConnectState;
    avatar: Avatar;
    language?: string | null;
    parameter: any;
  };
  token: {
    message: string;
    accessToken: string;
    tokenType: string;
    expiresIn: number;
  };
}

export interface ParticipantInfo {
  id: string;
  browserKey: string;
  state: ConnectState;
  avatar: Avatar;
  ideaCount: number;
  voteCount: number;
}
