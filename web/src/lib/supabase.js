import { createClient } from '@supabase/supabase-js'

const url = import.meta.env.VITE_SUPABASE_URL
const key = import.meta.env.VITE_SUPABASE_PUBLISHABLE_KEY

// True when the hosting site has the Supabase URL and publishable key.
export const supabaseReady = Boolean(url && key)

// The client is always created so the app can render. When the settings are
// missing, the app shows a setup notice instead of a blank page.
export const supabase = createClient(
  supabaseReady ? url : 'https://placeholder.supabase.co',
  supabaseReady ? key : 'public-anon-key'
)
