import { computed, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useTheme } from 'vuetify'

/** Site settings shared by the server (name, logo, contact, social, footer and more). */
export type SiteValues = Record<string, string | string[] | undefined>

export function useSite() {
  const page = usePage()

  return computed(() => (page.props.site ?? {}) as SiteValues)
}

/** A setting as text. Lists and missing values become an empty string. */
export const text = (site: SiteValues, key: string, fallback = ''): string => {
  const value = site[key]

  return typeof value === 'string' && value !== '' ? value : fallback
}

/** A setting as a list of lines (for "Label | value" lists). */
export const lines = (site: SiteValues, key: string): string[] => {
  const value = site[key]

  return Array.isArray(value) ? value : []
}

/**
 * Applies the brand's primary colour to the light theme, so buttons and links match the admin's choice.
 * Call from a layout's setup. Dark mode keeps its own colours.
 */
export function useBrandColours() {
  const theme = useTheme()
  const site = useSite()
  const apply = () => {
    const colour = text(site.value, 'brand.primary_color')
    if (/^#[0-9a-fA-F]{6}$/.test(colour)) {
      theme.themes.value.light.colors.primary = colour
    }
  }
  apply()
  watch(site, apply)
}
