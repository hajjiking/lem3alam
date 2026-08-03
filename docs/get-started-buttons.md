# Get Started Buttons Audit

## Root Cause

Several marketing pages contained raw `// ...` editor notes inside Blade templates. Those lines were rendered into the final HTML and, in the worst case, sat directly between CTA anchors. On pages like `how-it-works`, that produced malformed link markup and made the `Get Started` buttons behave like dead or unreliable controls.

## Affected Areas

- `resources/views/pages/how-it-works.blade.php`
- `resources/views/pages/pricing.blade.php`
- `resources/views/pages/success-stories.blade.php`
- `resources/views/pages/tasker-guide.blade.php`
- Related marketing templates with the same raw-note pattern:
  - `resources/views/pages/careers.blade.php`
  - `resources/views/pages/press.blade.php`

## Fix Implemented

- Removed the raw `// ...` lines from the affected Blade templates.
- Restored valid standalone CTA anchors where markup had been corrupted.
- Normalized marketing CTA links to use `localized_route(...)` consistently.
- Wired register CTAs that represent a specific user path to query-prefill the registration role:
  - `type=client`
  - `type=tasker`
- Updated the public auth controller and register page so the selected CTA path preselects the matching account type.

## Safeguards Added

- Added `tests/Feature/MarketingGetStartedButtonsTest.php` to verify:
  - the affected pages render successfully
  - no raw editor-note fragments leak into HTML
  - expected CTA hrefs are present
- Added `playwright/tests/get-started-buttons.spec.ts` to exercise the main `Get Started` and signup CTAs across marketing pages in desktop and mobile browser projects.

## Verification

- Blade/PHP diagnostics checked after the fixes.
- Focused Laravel feature tests run for marketing CTA coverage.
- Focused Playwright coverage added for Chromium, Firefox, WebKit, and mobile Chromium projects.
