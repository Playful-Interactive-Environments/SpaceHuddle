/* eslint-disable @typescript-eslint/no-explicit-any*/

export interface Category {
  id: string;
  timestamp: string;
  description: string;
  keywords: string;
  // API v2: column idea.color (v1: parameter.color)
  color?: string | null;
  parameter: any;
  image: string | null;
  link: string | null;
  order: number;
}

export const CategoryUndefined = 'undefined';

/**
 * Color of a category. API v2 delivers it as column (color), v1 data had it in parameter.color.
 */
export const getCategoryColor = (
  category: { color?: string | null; parameter?: any } | null | undefined
): string | undefined => {
  return category?.color || category?.parameter?.color || undefined;
};
