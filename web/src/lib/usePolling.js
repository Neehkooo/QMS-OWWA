import { useEffect, useRef } from 'react'

// Calls `fn` immediately and then every `ms`. Never overlaps two calls.
// Skipped while the tab is hidden, so it saves data and wakes up fresh.
export function usePolling(fn, ms, deps = []) {
  const saved = useRef(fn)
  saved.current = fn

  useEffect(() => {
    let stopped = false
    let busy = false

    const tick = async () => {
      if (busy || stopped || document.hidden) return
      busy = true
      try {
        await saved.current()
      } catch {
        // The next tick tries again.
      } finally {
        busy = false
      }
    }

    tick()
    const id = setInterval(tick, ms)
    document.addEventListener('visibilitychange', tick)
    return () => {
      stopped = true
      clearInterval(id)
      document.removeEventListener('visibilitychange', tick)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, deps)
}
