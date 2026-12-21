import * as Matter from 'matter-js/build/matter';
import * as PIXI from 'pixi.js';

/* eslint-disable @typescript-eslint/no-explicit-any*/

// Types of the GameContainer. They are re-exported by GameContainer.vue, so
// existing imports from the component keep working.

export type Vec2 = [number, number];

export enum BackgroundPosition {
  Stretch = 'stretch',
  Contain = 'contain',
  Cover = 'cover',
  None = 'none',
}

export enum BackgroundMovement {
  None = 'none',
  Pan = 'pan',
  Auto = 'auto',
  Map = 'map',
  Break = 'break',
}

export enum CollisionBorderType {
  None = 'none',
  Screen = 'screen',
  Background = 'background',
}

export interface CollisionRegion {
  path: [number, number][];
  source: any;
  options: {
    [key: string]: string | number | boolean | object;
  };
  filter: any[];
  color: string;
  alpha: number;
  text: string;
}

export interface CollisionRegionData {
  region: CollisionRegion;
  position: [number, number];
  relativePosition: [number, number];
  size: [number, number];
  body: Matter.Body | null;
  graphic: PIXI.Graphics | null;
  anchor: number;
}

export interface CollisionBounds {
  top: Matter.Body;
  bottom: Matter.Body;
  left: Matter.Body;
  right: Matter.Body;
  topPosition: [number, number];
  bottomPosition: [number, number];
  leftPosition: [number, number];
  rightPosition: [number, number];
  width: number;
  height: number;
}
