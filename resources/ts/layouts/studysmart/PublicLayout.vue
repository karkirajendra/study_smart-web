<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

const page = usePage()
const site = computed(() => (page.props.site ?? {}) as Record<string, string>)
const sections = computed(() => (page.props.sections ?? []) as { label: string; path: string }[])
// Menu items from the admin (Site content > Menu items) replace the default header links when there are any.
const menus = computed(() => (page.props.menus ?? { header: [], footer: [] }) as { header: { title: string; url: string }[]; footer: { title: string; url: string }[] })
const year = new Date().getFullYear()
</script>

<template>
  <v-app>
    <v-app-bar flat border>
      <v-container fluid class="d-flex align-center pa-0 px-4 px-md-8">
        <Link :href="route('home')" class="d-flex align-center text-decoration-none">
          <img src="/images/studysmart-logo.svg" alt="StudySmart" height="36" />
        </Link>
        <div class="d-none d-md-flex ga-1 ml-6 flex-wrap">
          <template v-if="menus.header.length">
            <v-btn v-for="m in menus.header" :key="m.url + m.title" variant="text" size="small" :href="m.url">{{ m.title }}</v-btn>
          </template>
          <template v-else>
            <v-btn v-for="s in sections" :key="s.path" variant="text" size="small" :href="route('content.index', { path: s.path })">{{ s.label }}</v-btn>
            <v-btn variant="text" size="small" :href="route('faq')">FAQs</v-btn>
            <v-btn variant="text" size="small" :href="route('contact')">Contact</v-btn>
          </template>
        </div>
        <v-spacer />
        <v-btn variant="text" :href="route('studysmart.login')">Sign in</v-btn>
        <v-btn color="primary" variant="flat" class="ml-2" :href="route('studysmart.register')">Create account</v-btn>
      </v-container>
    </v-app-bar>

    <v-main>
      <slot />
    </v-main>

    <v-footer border class="py-6">
      <v-container>
        <v-row>
          <v-col cols="12" md="6">
            <img src="/images/studysmart-logo.svg" alt="StudySmart" height="28" class="mb-2" />
            <div class="text-body-2 text-medium-emphasis">{{ site['site.footer_text'] }}</div>
            <div class="text-body-2 mt-2">Contact: <a :href="`mailto:${site['site.contact_email']}`">{{ site['site.contact_email'] }}</a></div>
          </v-col>
          <v-col cols="12" md="6" class="text-md-right">
            <div class="d-flex flex-wrap ga-4 justify-md-end">
              <Link v-for="p in (page.props.pages as { slug: string; title: string }[] | undefined) ?? []" :key="p.slug" :href="route('studysmart.cms', p.slug)" class="text-body-2">{{ p.title }}</Link>
              <a v-for="m in menus.footer" :key="m.url + m.title" :href="m.url" class="text-body-2">{{ m.title }}</a>
              <Link :href="route('contact')" class="text-body-2">Contact us</Link>
            </div>
          </v-col>
        </v-row>
        <div class="text-caption text-center text-medium-emphasis mt-6">© {{ year }} {{ site['site.name'] }}</div>
      </v-container>
    </v-footer>
  </v-app>
</template>
