import type { ThemeDefinition } from 'vuetify'

// StudySmart brand palette — navy primary, mid-blue secondary (see resources/css/app.css)
export const staticPrimaryColor = '#0D4961'
export const staticPrimaryDarkenColor = '#0B3D52'
export const staticSecondaryColor = '#317CBF'
export const staticSecondaryDarkenColor = '#2A63A0'

// Navy is too dark to read as text/icon colour on dark surfaces, so dark mode
// uses a lifted navy instead of reusing the light-mode primary.
export const staticPrimaryDarkModeColor = '#4D9CC2'
export const staticPrimaryDarkenDarkModeColor = '#317CBF'

export const themes: Record<string, ThemeDefinition> = {
  light: {
    dark: false,
    colors: {
      // Primary Colors (Brand navy #0D4961)
      'primary': staticPrimaryColor,
      'on-primary': '#fff',
      'primary-darken-1': staticPrimaryDarkenColor,

      // Secondary Colors (Brand mid-blue #317CBF)
      'secondary': staticSecondaryColor,
      'secondary-darken-1': staticSecondaryDarkenColor,
      'on-secondary': '#fff',

      // Accent Color (Maple red — use sparingly)
      'accent': '#ec1e25',
      'accent-darken-1': '#c81419',
      'on-accent': '#fff',

      // Status Colors
      "success": "#16a34a",        // Green
      "success-darken-1": "#15803d",
      "info": "#317cbf",           // Brand mid-blue
      "info-darken-1": "#2a63a0",
      "warning": "#f59e0b",        // Amber
      "warning-darken-1": "#d97706",
      "error": "#c81419",          // Maple red, darkened for 4.5:1 text contrast on white
      "error-darken-1": "#a50f13",
      "on-success": "#ffffff",
      "on-info": "#ffffff",
      "on-warning": "#000000",
      "on-error": "#ffffff",

      // Background & Surface (Neutral canvas)
      'background': '#f7f9fa',
      'on-background': '#0f172a',
      'surface': '#ffffff',
      'surface-variant': '#eef2f7',
      'on-surface-variant': '#334155',
      'on-surface': '#0f172a',

      // Grey Scale (Slate palette)
      'grey-50': '#f8fafc',
      'grey-100': '#f1f5f9',
      'grey-200': '#e2e8f0',
      'grey-300': '#cbd5e1',
      'grey-400': '#94a3b8',
      'grey-500': '#64748b',
      'grey-600': '#475569',
      'grey-700': '#334155',
      'grey-800': '#1e293b',
      'grey-900': '#0f172a',

      // Legacy/Custom Colors
      'perfect-scrollbar-thumb': '#cbd5e1',
      'skin-bordered-background': '#fff',
      'skin-bordered-surface': '#fff',
      'expansion-panel-text-custom-bg': '#f7f9fa',
      'track-bg': '#f1f5f9',
      'chat-bg': '#f7f9fa',
    },

    variables: {
      'code-color': '#317cbf',
      'overlay-scrim-background': '#0f172a',
      'tooltip-background': '#1e293b',
      'overlay-scrim-opacity': 0.5,
      'hover-opacity': 0.04,
      'focus-opacity': 0.1,
      'selected-opacity': 0.08,
      'activated-opacity': 0.16,
      'pressed-opacity': 0.14,
      'dragged-opacity': 0.1,
      'disabled-opacity': 0.4,
      'border-color': '#0f172a',
      'border-opacity': 0.12,
      'table-header-color': '#f7f9fa',
      'high-emphasis-opacity': 0.9,
      'medium-emphasis-opacity': 0.7,

      // Shadows
      'shadow-key-umbra-color': '#0f172a',
      'shadow-xs-opacity': '0.16',
      'shadow-sm-opacity': '0.18',
      'shadow-md-opacity': '0.20',
      'shadow-lg-opacity': '0.22',
      'shadow-xl-opacity': '0.24',
    },
  },

  dark: {
    dark: true,
    colors: {
      // Primary Colors (Lifted navy so it stays legible on dark surfaces)
      'primary': '#4D9CC2',
      'on-primary': '#04212e',
      'primary-darken-1': '#317cbf',

      // Secondary Colors (Lifted mid-blue for dark mode)
      'secondary': '#75addd',
      'secondary-darken-1': '#528fd0',
      'on-secondary': '#04212e',

      // Accent Color (Softened maple red for dark mode)
      'accent': '#f87171',
      'accent-darken-1': '#ec1e25',
      'on-accent': '#fff',

      // Status Colors (Brighter for dark mode)
      'success': '#4ade80',
      'success-darken-1': '#22c55e',
      'on-success': '#052e16',
      'info': '#75addd',
      'info-darken-1': '#528fd0',
      'on-info': '#04212e',
      'warning': '#fbbf24',
      'warning-darken-1': '#f59e0b',
      'on-warning': '#451a03',
      'error': '#f87171',
      'error-darken-1': '#ef4444',
      'on-error': '#450a0a',

      // Background & Surface (Neutral slate layers)
      'background': '#020617',
      'on-background': '#f8fafc',
      'surface': '#0f172a',
      'on-surface': '#f8fafc',

      // Grey Scale (Inverted Slate)
      'grey-50': '#0f172a',
      'grey-100': '#1e293b',
      'grey-200': '#334155',
      'grey-300': '#475569',
      'grey-400': '#64748b',
      'grey-500': '#94a3b8',
      'grey-600': '#cbd5e1',
      'grey-700': '#e2e8f0',
      'grey-800': '#f1f5f9',
      'grey-900': '#ffffff',

      // Legacy/Custom Colors
      'perfect-scrollbar-thumb': '#334155',
      'skin-bordered-background': '#0f172a',
      'skin-bordered-surface': '#0f172a',
      'expansion-panel-text-custom-bg': '#1e293b',
      'track-bg': '#1e293b',
      'chat-bg': '#0f172a',
    },

    variables: {
      'code-color': '#75addd',
      'overlay-scrim-background': '#020617',
      'tooltip-background': '#f8fafc',
      'overlay-scrim-opacity': 0.5,
      'hover-opacity': 0.04,
      'focus-opacity': 0.1,
      'selected-opacity': 0.08,
      'activated-opacity': 0.16,
      'pressed-opacity': 0.14,
      'disabled-opacity': 0.4,
      'dragged-opacity': 0.1,
      'border-color': '#f8fafc',
      'border-opacity': 0.12,
      'table-header-color': '#1e293b',
      'high-emphasis-opacity': 0.9,
      'medium-emphasis-opacity': 0.7,

      // Shadows
      'shadow-key-umbra-color': '#020617',
      'shadow-xs-opacity': '0.20',
      'shadow-sm-opacity': '0.22',
      'shadow-md-opacity': '0.24',
      'shadow-lg-opacity': '0.26',
      'shadow-xl-opacity': '0.28',
    },
  },
}

export default themes