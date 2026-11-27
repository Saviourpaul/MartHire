# Onboarding v2 Spike - Approach B: Unified Single-Column Wizard

## Phase 1: Setup & Routing
- [x] Add new route `organisations.onboarding.v2.show` (and related POST routes)
- [x] Add controller method `showV2` in `OrganizationOnboardingController`
- [x] Create new layout component `organization-onboarding-v2-layout`

## Phase 2: New Blade Views
- [x] Create `organisations/onboarding/v2/show.blade.php` (main entry)
- [x] Create `organisations/onboarding/v2/partials/stage.blade.php` (step content)
- [x] Create `organisations/onboarding/v2/partials/stepper.blade.php` (vertical stepper)
- [x] Create `organisations/onboarding/v2/partials/hero.blade.php` (Unsplash hero images)

## Phase 3: CSS Module
- [x] Create `resources/css/nw-onboarding-v2.css` with:
  - Single-column centered card (max 640px)
  - Vertical stepper at top
  - Inline hero images per step
  - Step-specific form styling
  - Mobile-first responsive design

## Phase 4: Unsplash Integration
- [x] Define step-specific Unsplash image URLs (curated, relevant photos)
- [x] Add image loading optimization (fetchpriority, lazy loading)

## Phase 5: JavaScript Adaptation
- [x] Update Alpine.js component to work with new DOM structure
- [x] Ensure AJAX transitions work with new layout

## Phase 6: Testing & Verification
- [x] Test all 4 steps: welcome → profile → team → finish
- [x] Test skip/back navigation
- [x] Test mobile responsiveness
- [x] Test AJAX transitions
- [x] Verify accessibility (skip links, ARIA, focus management)
