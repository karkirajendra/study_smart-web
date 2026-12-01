<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { lines, text, useBrandColours, useSite } from '../../composables/useSite'

useBrandColours()
const page = usePage()
const site = useSite()
const drawer = ref(false)
const year = new Date().getFullYear()

interface Link_ { title: string; url: string }
const sections = computed(() => (page.props.sections ?? []) as { label: string; path: string }[])
const menus = computed(() => (page.props.menus ?? { header: [], footer: [] }) as { header: Link_[]; footer: Link_[] })

/** The header links: menu items from the admin, or the default section links. */
const headerLinks = computed<Link_[]>(() => {
  if (menus.value.header.length) return menus.value.header

  return [
    ...sections.value.map(s => ({ title: s.label, url: route('content.index', { path: s.path }) })),
    { title: 'FAQs', url: route('faq') },
    { title: 'Contact', url: route('contact') },
  ]
})

/** Up to five links in the bar; the rest go under "More" so the header stays on one line. */
const shownLinks = computed(() => headerLinks.value.slice(0, 5))
const moreLinks = computed(() => headerLinks.value.slice(5))

const logo = computed(() => text(site.value, 'brand.logo', '/images/studysmart-logo.svg'))
const siteName = computed(() => text(site.value, 'site.name', 'StudySmart'))

const socials = computed(() =>
  [
    { key: 'social.facebook', icon: 'ri-facebook-circle-line', label: 'Facebook' },
    { key: 'social.instagram', icon: 'ri-instagram-line', label: 'Instagram' },
    { key: 'social.x', icon: 'ri-twitter-x-line', label: 'X' },
    { key: 'social.linkedin', icon: 'ri-linkedin-box-line', label: 'LinkedIn' },
    { key: 'social.youtube', icon: 'ri-youtube-line', label: 'YouTube' },
  ].map(s => ({ ...s, url: text(site.value, s.key) })).filter(s => s.url !== ''),
)

const footerLinks = computed(() =>
  lines(site.value, 'footer.links').map(line => {
    const [title, url] = line.split('|').map(s => s.trim())

    return { title: title ?? line, url: url ?? '#' }
  }),
)

const copyright = computed(() => text(site.value, 'footer.copyright', `© ${year} ${siteName.value}`))
</script>

<template>
  <v-app>
    <v-app-bar flat border color="surface" class="public-bar">
      <v-container fluid class="d-flex align-center pa-0 px-4 px-md-8" style="max-width: 1200px">
        <v-app-bar-nav-icon class="d-md-none" aria-label="Open menu" @click="drawer = !drawer" />
        <Link :href="route('home')" class="d-flex align-center text-decoration-none mr-6" aria-label="Home">
          <img :src="logo" :alt="siteName" height="34" style="width: auto" />
        </Link>
        <nav class="d-none d-md-flex align-center ga-1" aria-label="Main">
          <v-btn v-for="l in shownLinks" :key="l.url + l.title" variant="text" size="small" class="text-none" :href="l.url">{{ l.title }}</v-btn>
          <v-menu v-if="moreLinks.length" location="bottom">
            <template #activator="{ props: menuProps }">
              <v-btn v-bind="menuProps" variant="text" size="small" class="text-none" append-icon="ri-arrow-down-s-line">More</v-btn>
            </template>
            <v-list density="compact" min-width="200">
              <v-list-item v-for="l in moreLinks" :key="'m' + l.url + l.title" :href="l.url" :title="l.title" />
            </v-list>
          </v-menu>
        </nav>
        <v-spacer />
        <v-btn variant="text" class="d-none d-sm-flex text-none" :href="route('studysmart.login')">Sign in</v-btn>
        <v-btn color="primary" variant="flat" class="ml-2 text-none" rounded="lg" :href="route('studysmart.register')">Create account</v-btn>
      </v-container>
    </v-app-bar>

    <v-navigation-drawer v-model="drawer" temporary location="left" width="290">
      <div class="pa-4"><img :src="logo" :alt="siteName" height="30" style="width: auto" /></div>
      <v-list nav density="comfortable">
        <v-list-item v-for="l in headerLinks" :key="l.url + l.title" :href="l.url" :title="l.title" rounded="lg" />
        <v-divider class="my-2" />
        <v-list-item :href="route('studysmart.login')" title="Sign in" prepend-icon="ri-login-box-line" rounded="lg" />
        <v-list-item :href="route('studysmart.register')" title="Create account" prepend-icon="ri-user-add-line" rounded="lg" />
      </v-list>
    </v-navigation-drawer>

    <v-main class="public-main">
      <slot />
    </v-main>

    <footer class="site-footer">
      <v-container style="max-width: 1200px" class="py-12">
        <v-row>
          <v-col cols="12" md="4">
            <img :src="logo" :alt="siteName" height="32" style="width: auto" class="mb-4" />
            <p class="text-body-2 text-medium-emphasis mb-4" style="max-width: 320px">{{ site['site.footer_text'] }}</p>
            <div v-if="socials.length" class="d-flex ga-1">
              <v-btn v-for="s in socials" :key="s.key" :href="s.url" :icon="s.icon" variant="text" size="small" target="_blank" rel="noopener" :aria-label="s.label" />
            </div>
          </v-col>
          <v-col cols="6" md="2">
            <div class="text-overline mb-3">Explore</div>
            <div class="d-flex flex-column ga-2">
              <a v-for="l in headerLinks" :key="'f' + l.url + l.title" :href="l.url" class="footer-link">{{ l.title }}</a>
            </div>
          </v-col>
          <v-col cols="6" md="2">
            <div class="text-overline mb-3">Help</div>
            <div class="d-flex flex-column ga-2">
              <a v-for="l in footerLinks" :key="l.url + l.title" :href="l.url" class="footer-link">{{ l.title }}</a>
              <a v-for="l in menus.footer" :key="'m' + l.url + l.title" :href="l.url" class="footer-link">{{ l.title }}</a>
            </div>
          </v-col>
          <v-col v-if="site['footer.show_contact'] !== '0'" cols="12" md="4">
            <div class="text-overline mb-3">Contact</div>
            <div class="d-flex flex-column ga-2 text-body-2">
              <a v-if="text(site, 'site.contact_email')" :href="`mailto:${text(site, 'site.contact_email')}`" class="footer-link">
                <v-icon icon="ri-mail-line" size="16" class="mr-1" />{{ text(site, 'site.contact_email') }}
              </a>
              <span v-if="text(site, 'contact.phone')"><v-icon icon="ri-phone-line" size="16" class="mr-1" />{{ text(site, 'contact.phone') }}</span>
              <span v-if="text(site, 'contact.support_hours')"><v-icon icon="ri-time-line" size="16" class="mr-1" />{{ text(site, 'contact.support_hours') }}</span>
              <span v-if="text(site, 'contact.address')" style="white-space: pre-line"><v-icon icon="ri-map-pin-line" size="16" class="mr-1" />{{ text(site, 'contact.address') }}</span>
              <a v-if="text(site, 'contact.map_url')" :href="text(site, 'contact.map_url')" target="_blank" rel="noopener" class="footer-link">View on map</a>
            </div>
          </v-col>
        </v-row>
        <div class="footer-bottom d-flex flex-wrap justify-space-between ga-2 text-caption text-medium-emphasis mt-10 pt-6">
          <span>{{ copyright }}</span>
          <span>Built for students who want a plan they can follow.</span>
        </div>
      </v-container>
    </footer>
  <!-- Global toast and confirm dialog (same setup as the consultancy portal) -->
    <Vue3ConfirmDialogBox />
    <Vue3Notify />
  </v-app>
</template>

<style scoped>
.public-bar {
  backdrop-filter: saturate(160%) blur(8px);
}
.public-main {
  background: linear-gradient(180deg, rgb(var(--v-theme-primary), 0.06), transparent 380px), rgb(var(--v-theme-background));
}
.site-footer {
  background: rgb(var(--v-theme-surface));
  border-top: 1px solid rgb(var(--v-theme-on-surface), 0.08);
}
.footer-link {
  color: inherit;
  text-decoration: none;
  font-size: 0.9rem;
}
.footer-link:hover {
  color: rgb(var(--v-theme-primary));
  text-decoration: underline;
}
.footer-bottom {
  border-top: 1px solid rgb(var(--v-theme-on-surface), 0.08);
}
</style>
