import {ref} from 'vue'

const STORAGE_KEY = 'sg-theme'
const systemDark = window.matchMedia('(prefers-color-scheme: dark)')

let readStored = () => {
  try {
    return localStorage.getItem(STORAGE_KEY)
  } catch (e) {
    return null
  }
}

let stored = readStored()
const mode = ref(stored === 'light' || stored === 'dark' ? stored : 'auto')

const apply = () => {
  const dark = mode.value === 'auto' ? systemDark.matches : mode.value === 'dark'
  document.documentElement.dataset.bsTheme = dark ? 'dark' : 'light'
}

systemDark.addEventListener('change', () => {
  if (mode.value === 'auto') apply()
})

apply()

export function useTheme() {
  return {
    mode,
    setMode(value) {
      mode.value = value
      try {
        localStorage.setItem(STORAGE_KEY, value)
      } catch (e) {
        // Storage can be unavailable (private mode); the choice still works for this session.
      }
      apply()
    }
  }
}
