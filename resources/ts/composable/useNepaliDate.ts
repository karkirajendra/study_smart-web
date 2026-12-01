import { ref } from 'vue'
import NepaliDate from 'nepali-date-converter'

export const BS_MONTHS = [
  'Baisakh',
  'Jestha',
  'Ashadh',
  'Shrawan',
  'Bhadra',
  'Ashwin',
  'Kartik',
  'Mangsir',
  'Poush',
  'Magh',
  'Falgun',
  'Chaitra',
]

export const BS_MONTH_ITEMS = BS_MONTHS.map((title, value) => ({ title, value }))
export const BS_DAY_ITEMS = Array.from({ length: 32 }, (_, i) => i + 1)

// Shared across all pickers, so a picker that remounts (e.g. via :key) keeps the mode.
export const calendarMode = ref<'AD' | 'BS'>('AD')

const pad = (n: number) => String(n).padStart(2, '0')

const format = (d: Date, monthOnly: boolean) =>
  monthOnly
    ? `${d.getFullYear()}-${pad(d.getMonth() + 1)}`
    : `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`

// BS (month is 0-11) -> AD string. Month-only uses the 1st day of the BS month.
export const bsToAd = (year: number, month: number, day: number, monthOnly: boolean): string =>
  format(new NepaliDate(year, month, monthOnly ? 1 : day).toJsDate(), monthOnly)

// AD string -> BS parts. For month-only we look at the 20th of the AD month, because
// a BS month always starts between roughly the 12th and 17th, so this round-trips
// exactly with bsToAd (Baisakh 2075 -> 2018-04 -> Baisakh 2075).
export const adToBs = (ad: string, monthOnly: boolean) => {
  const [y, m, d] = ad.split('-').map(Number)
  const bs = new NepaliDate(new Date(y, m - 1, monthOnly ? 20 : d || 1))

  return { year: bs.getYear(), month: bs.getMonth(), day: bs.getDate() }
}
