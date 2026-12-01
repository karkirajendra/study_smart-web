import { createInertiaApp, usePage } from '@inertiajs/vue3'
import { useHead } from '@unhead/vue'
import { createHead } from '@unhead/vue/client'
import { computed, createApp, h, nextTick, type App, type Component, type DefineComponent } from 'vue'

import { initSnotifyHelper } from '@/composable/useSnotify'
import { registerPlugins } from '@/utils/plugins'
import Vue3ConfirmDialogBox from 'vue3-confirm-dialog-box'
import '@/assets/styles/confirm-dialog-box.scss'
import Vue3Notification from 'vue3-notification'

type PageModule = { default: DefineComponent }
type LayoutModule = { default: Component }
type PageImporter = () => Promise<PageModule>
type LayoutImporter = () => Promise<LayoutModule>
type PageWithLayout = DefineComponent & { layout?: Component }

interface PortalAppOptions {
  portalName: string
  pageDirectory: string
  pages: Record<string, PageImporter>
  authLayout: LayoutImporter
  publicLayout?: LayoutImporter
  dashboardLayout: LayoutImporter
}

const PAGE_TITLE_OVERRIDES: Readonly<Record<string, string>> = {}

function pageTitle(componentName?: string): string {
  if (!componentName) return ''

  const pageName = componentName.split('/').filter(Boolean).at(-1) ?? ''
  const override = PAGE_TITLE_OVERRIDES[pageName]

  if (override) return override

  return pageName
    .replace(/([a-z0-9])([A-Z])/g, '$1 $2')
    .replace(/[-_]+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
}

function portalPageTitle(componentName: string | undefined, portalName: string): string {
  const title = pageTitle(componentName)

  return title ? `${title} - ${portalName}` : portalName
}

function installPortalPlugins(app: App): void {
  registerPlugins(app)
  app.use(Vue3Notification)
  app.use(Vue3ConfirmDialogBox, { componentName: 'Vue3ConfirmDialogBox' })
  initSnotifyHelper(app.config.globalProperties.$snotify)
}

export function createPortalApp(options: PortalAppOptions): Promise<void> {
  const head = createHead()

  return createInertiaApp({
    resolve: async (name: string) => {
      const path = `./pages/${options.pageDirectory}/${name}.vue`
      const importer = options.pages[path]

      if (!importer) throw new Error(`Page not found: ${path}`)

      const layoutImporter = name.startsWith('public/') && options.publicLayout
        ? options.publicLayout
        : name.startsWith('auth/')
          ? options.authLayout
          : options.dashboardLayout

      const [pageModule, layoutModule] = await Promise.all([importer(), layoutImporter()])
      const page = pageModule.default as PageWithLayout

      page.layout ??= layoutModule.default

      return page
    },

    setup({ el, App: InertiaApp, props, plugin }) {
      const app = createApp({
        setup() {
          const page = usePage()

          useHead({
            title: computed(() => portalPageTitle(page.component, options.portalName)),
          }, {
            tagPriority: 'low',
          })

          return () => h(InertiaApp, props)
        },
      })

      app.use(plugin)
      app.use(head)
      installPortalPlugins(app)
      app.mount(el)

      void nextTick().then(async () => {
        await head.render()

        window.requestAnimationFrame(() => {
          const currentTitle = document.title.trim()
          const locationTitle = `${window.location.host}${window.location.pathname}`

          const isLocationTitle = currentTitle === window.location.href
            || currentTitle === locationTitle
            || currentTitle === window.location.pathname

          if (!currentTitle || currentTitle === options.portalName || isLocationTitle) {
            document.title = portalPageTitle(props.initialPage.component, options.portalName)
          }
        })
      })
    },
  })
}
