/**
 * Ways of moving in Move It. Kept outside of the components: SelectChallenge, DriveToLocation
 * and the statistic import them, and a component importing another one led to a circular
 * import (the statistic could not be loaded).
 */
export enum NavigationType {
  speed = 'speed',
  acceleration = 'acceleration',
  speedDirection = 'speedDirection',
  accelerationDirection = 'accelerationDirection',
  joystick = 'joystick',
}

export enum MovingType {
  path = 'path',
  free = 'free',
}
