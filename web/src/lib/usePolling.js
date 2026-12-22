import { useEffect, useRef } from 'react'

// Calls `fn` immediately and then every `ms`. Never overlaps two calls.
export function usePolling(fn, ms, deps = []) {
  const saved = useRef(fn)
  saved.current = fn

  useEffect(() => {
    let stopped = false
    let busy = false

    const tick = async () => {
      if (busy || stopped) return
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
    return () => {
      stopped = true
      clearInterval(id)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, deps)
}
