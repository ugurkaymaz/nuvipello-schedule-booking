# Contributing

1. Open an issue first for anything larger than a small fix.
2. Fork, branch from `main`, keep one topic per pull request.
3. Run `composer lint` and `composer test`.
4. All user-facing strings use the `nuvipello-schedule-booking` text domain. English is the source language.
5. Escape on output, sanitise on input, check capability and nonce on every action. Do not add network calls without a documented opt-in.
6. Prefix every global (functions, hooks, options, post meta) with `nuvsb_`.
7. Update `CHANGELOG.md` and `readme.txt`.

By contributing you agree your work is licensed GPL-2.0-or-later.
