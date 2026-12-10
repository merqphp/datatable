import { defineConfig } from 'vitepress'

export default defineConfig({
  title: 'DataTable',
  description: 'Headless tables for Laravel and Inertia.',
  lang: 'en-US',
  themeConfig: {
    sidebar: [
      { text: 'Introduction', link: '/' },
      { text: 'Installation', link: '/installation' },
      { text: 'Basics', link: '/basics' },
      { text: 'Data sources', link: '/data-sources' },
      { text: 'Compose a DataTable', link: '/frontend-table' },
      { text: 'Row resources and selection', link: '/row-selection' },
      { text: 'Table actions', link: '/actions' },
      { text: 'Table settings', link: '/column-settings' },
      { text: 'Search and filters', link: '/search-and-filters' },
    ],
    search: {
      provider: 'local',
    },
  },
})
