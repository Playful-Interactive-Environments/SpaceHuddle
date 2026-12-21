export const reloadCollapseTabs = async (
  openTabs: string[],
  oldTabs: string[],
  newTabs: string[],
  reloadTabState = false
): Promise<string[]> => {
  if (reloadTabState) return newTabs;
  else {
    const addedKeys = newTabs.filter((item) => oldTabs.indexOf(item) < 0);
    return openTabs.concat(addedKeys);
  }
};
