# badge

- 2026-10-13 — own `tk:badge.close` written inside a linked badge: the close dismisses the badge but a link with `wire:navigate` (the default) still navigates; proposed making `badge/close.blade.php` stop mousedown/mouseup/click and dispatch the dismiss itself — user chose to keep the partial fix, no reason given (Claude's recommendation: rare case with `closable` as the alternative, not worth extra handlers on every badge close); partial fix kept (`z-1` on the close, `preventDefault()` in `dismissible.js`)
