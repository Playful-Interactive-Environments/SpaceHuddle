import {
  renderer,
  RendererOptions,
  patchProp as defuPatchProp,
} from 'vue3-pixi';
import * as PIXI from 'pixi.js';
import GameObject from '@/types/game/gameObject/GameObject';
import { SpriteConverter } from '@/types/game/sprite/SpriteConverter';
import ParticlePlayer from '@/types/game/ParticlePlayer';

const ContainerRender: RendererOptions = {
  name: 'Container',
  createElement: () => new PIXI.Container(),
  remove: (node) => {
    node.destroy({ children: true });
  },
};

// vue3-pixi destroys the base texture of every removed sprite. Textures loaded via
// PIXI.Assets are shared (cache) and released with Assets.unload (utils/pixi.ts), so
// destroying them breaks other sprites and logs "A BaseTexture managed by Assets was
// destroyed instead of unloaded". Only textures not managed by Assets are destroyed.
const SpriteRender: RendererOptions = {
  name: 'Sprite',
  createElement: (props) =>
    new PIXI.Sprite(
      typeof props.texture === 'string'
        ? PIXI.Texture.from(props.texture)
        : props.texture
    ),
  remove: (node) => {
    const baseTexture = (node as PIXI.Sprite).texture?.baseTexture;
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    const managedByAssets = !!(baseTexture?.resource as any)?.internal;
    if (baseTexture && !managedByAssets && !baseTexture.destroyed)
      baseTexture.destroy();
    node.destroy();
  },
};

const GameObjectRender: RendererOptions = {
  name: 'GameObject',
  createElement: () => {
    return new GameObject();
  },
};

const SpriteConverterRender: RendererOptions = {
  name: 'SpriteConverter',
  createElement: (props) => {
    return new SpriteConverter(props.texture);
  },
};

const ParticlePlayerRender: RendererOptions = {
  name: 'ParticlePlayer',
  createElement: (props) =>
    new ParticlePlayer(props['max-size'] || props.maxSize, props.properties),
  patchProp: (el: ParticlePlayer, key, prev, next) => {
    switch (key) {
      case 'max-size':
      case 'properties':
        break;
      default:
        defuPatchProp(el, key, prev, next);
    }
  },
};

export default function initCustomPixiRenderer(): void {
  renderer.use([
    ContainerRender,
    SpriteRender,
    GameObjectRender,
    SpriteConverterRender,
    ParticlePlayerRender,
  ]);
}
