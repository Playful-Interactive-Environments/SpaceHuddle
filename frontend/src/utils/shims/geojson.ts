// Empty runtime module for 'geojson'.
// vue-maplibre-gl 5 keeps a side-effect `import "geojson"` in its build, but
// geojson only exists as a type package (@types/geojson). See vite.config.mts.
export {};
