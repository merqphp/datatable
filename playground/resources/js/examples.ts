export const frontends = {
  react: 'React',
  vue: 'Vue · UI SDK',
  'vue-reka': 'Vue · Reka UI',
} as const

export const sources = {
  eloquent: 'Eloquent',
  scout: 'Scout',
  collection: 'Collection',
} as const

export type Frontend = keyof typeof frontends
export type Source = keyof typeof sources | 'array'
