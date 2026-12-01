import '../css/studysmart.css'
import 'remixicon/fonts/remixicon.css'
import type { DefineComponent } from 'vue'

import { createPortalApp } from '@/portal/createPortalApp'

/** StudySmart student portal. Same portal framework as the other template portals; pages live in pages/studysmart. */
const pages = import.meta.glob<{ default: DefineComponent }>('./pages/studysmart/**/*.vue')

void createPortalApp({
  portalName: 'StudySmart',
  pageDirectory: 'studysmart',
  pages,
  authLayout: () => import('./layouts/studysmart/AuthLayout.vue'),
  publicLayout: () => import('./layouts/studysmart/PublicLayout.vue'),
  dashboardLayout: () => import('./layouts/studysmart/DashboardLayout.vue'),
})
