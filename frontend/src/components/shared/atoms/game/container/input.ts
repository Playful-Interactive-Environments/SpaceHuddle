import { Vec2 } from './types';

// Pointer input of the GameContainer.

export interface ContainerClick {
  mousePosition: { x: number; y: number };
  // in percent of the screen / of the background, in game object coordinates
  relativeMousePositionToScreen: { x: number; y: number };
  relativeMousePositionToBackground: { x: number; y: number };
}

/** Data of the click event of the container (click on no game object). */
export function containerClick(
  mousePosition: { x: number; y: number },
  offsetRelativeToScreen: Vec2,
  screenSize: Vec2,
  offsetRelativeToBackground: Vec2,
  textureSize: Vec2
): ContainerClick {
  const relative = (offset: Vec2, size: Vec2): { x: number; y: number } => ({
    x: ((mousePosition.x + offset[0]) / size[0]) * 100,
    y: ((mousePosition.y + offset[1]) / size[1]) * 100,
  });
  return {
    mousePosition,
    relativeMousePositionToScreen: relative(offsetRelativeToScreen, screenSize),
    relativeMousePositionToBackground: relative(
      offsetRelativeToBackground,
      textureSize
    ),
  };
}

/** Is the pointer of the event inside the element (mouseout to a child)? */
function isInsideElement(event: MouseEvent, element: Element): boolean {
  const bounds = element.getBoundingClientRect();
  return (
    event.clientX > bounds.left &&
    event.clientX < bounds.right &&
    event.clientY > bounds.top &&
    event.clientY < bounds.bottom
  );
}

/** Should a pointer event end a manual pan? mouseout only if it really left the canvas. */
export function endsPan(
  event: MouseEvent | TouchEvent | null,
  canvas: Element | null | undefined
): boolean {
  if (!event || event.type !== 'mouseout') return true;
  if (event instanceof MouseEvent && canvas && event.target === canvas)
    return !isInsideElement(event, canvas);
  return false;
}
