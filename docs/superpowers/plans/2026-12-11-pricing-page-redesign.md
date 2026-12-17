# Pricing Page Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Redesign the Marthire pricing page to professional SaaS standards with integrated billing toggle, equal-height pricing cards, polished comparison accordions, and refined FAQ section.

**Architecture:** Approach 1 — Move billing toggle from hero to directly above pricing grid as animated segmented control. Restructure cards using CSS subgrid (with flex fallback) for perfect equal-height alignment. Enhance all components with professional visual hierarchy, spacing, and interactions.

**Tech Stack:** Laravel Blade, Alpine.js, CSS Custom Properties, Vite/PostCSS, Playwright for E2E verification

**Spec:** This plan implements the Approach 1 design from the brainstorming conversation.

## Global Constraints

- Preserve existing pricing logic: Free ($0), Starter ($19/mo / $180/yr), Pro ($129/mo / $1,236/yr)
- Keep Alpine.js toggle synchronization across all three cards via `pricing-toggle` event
- Maintain existing route: `/pricing` → `Pricing.blade.php`
- Use existing design tokens: `--nw-forest`, `--nw-ink`, `--nw-muted`, `--nw-line`, `--nw-paper`, `--nw-soft`, `--nw-shadow`, `--nw-accent`, `--nw-bg`, `--nw-on-forest`
- Keep native `<details>/<summary>` for accordions (accessibility)
- Maintain `?plan=` query params on CTA buttons
- Support reduced motion via `prefers-reduced-motion`
- Mobile-first responsive: Desktop (≥1024px), Tablet (768-1023px), Mobile (<768px)

## Review Focus

1. **Toggle synchronization** — Clicking Monthly/Yearly must update all three card prices simultaneously via Alpine.js event dispatch
2. **Equal card heights** — CTAs must align horizontally across all cards at all breakpoints
3. **Mobile comparison labels** — `data-plan` labels must render as styled pills, not raw pseudo-elements
4. **Reduced motion** — All animations/transitions must disable when `prefers-reduced-motion: reduce`
5. **Keyboard accessibility** — Toggle, accordions, and buttons must be fully keyboard operable with visible focus states

---

### Task 1: Restructure Blade Template — Move Toggle, Add Semantic Structure

**Files:**
- Modify: `resources/views/Pricing.blade.php`

**Interfaces:**
- Consumes: Existing Alpine.js `yearly` state and `pricing-toggle` event pattern
- Produces: New DOM structure with toggle above grid, semantic card sections

- [ ] **Step 1: Move billing toggle from hero to above pricing grid**
  
  Remove toggle from `.nw-pricing-hero` section. Place it in `.nw-pricing-cards` section, immediately before `.nw-pricing-grid`, wrapped in `.nw-pricing-toggle-wrapper` for centering/max-width control.

- [ ] **Step 2: Restructure pricing card internals with semantic sections**
  
  Each `.nw-pricing-card` gets explicit child wrappers:
  - `.nw-pricing-card__header` (name, desc, badge)
  - `.nw-pricing-card__price-block` (price, period, yearly savings)
  - `.nw-pricing-card__features` (feature list)
  - `.nw-pricing-card__footer` (CTA button)
  
  This enables subgrid/flex alignment.

- [ ] **Step 3: Add `data-plan` attributes to comparison cells for mobile labels**
  
  Already partially done — verify all non-feature cells have `data-plan="Free|Starter|Pro"`.

- [ ] **Step 4: Add FAQ accordion icons**
  
  Add `<x-icon name="chevron-down" class="nw-faq-chevron" />` inside each `<summary>` for consistent indicator.

- [ ] **Step 5: Commit**

```bash
git add resources/views/Pricing.blade.php
git commit -m "feat(pricing): restructure template for integrated toggle and equal-height cards"
```

---

### Task 2: Redesign Billing Toggle as Animated Segmented Control

**Files:**
- Modify: `resources/css/nw-pricing.css`

**Interfaces:**
- Consumes: Toggle HTML structure from Task 1 (`.nw-pricing-toggle-wrapper`, `.nw-pricing-toggle`, labels with Alpine.js bindings)
- Produces: Modern segmented control with sliding animated indicator

- [ ] **Step 1: Write failing visual test for toggle states**
  
  Create temporary test verifying: inactive label has muted text, active label has white text on colored background, slider animates between positions, "Save 21%" visible only on Yearly.

- [ ] **Step 2: Implement toggle as CSS-only animated segmented control**
  
  New structure:
  ```css
  .nw-pricing-toggle {
    display: inline-flex;
    position: relative;
    background: var(--nw-line);
    border-radius: 12px;
    padding: 4px;
  }
  .nw-pricing-toggle::before { /* sliding indicator */ }
  .nw-pricing-toggle__label { /* transparent, z-index: 1 */ }
  .nw-pricing-toggle__label.is-active { color: var(--nw-on-forest); }
  .nw-pricing-toggle__save { /* integrated into Yearly label */ }
  ```
  
  Use `:has(.is-active:nth-child(2))` or Alpine-driven class on wrapper to position slider.

- [ ] **Step 3: Add hover/focus states and transitions**
  
  - Slider: `transform: translateX(...)` with `transition: transform .25s cubic-bezier(.16, 1, .3, 1)`
  - Labels: `transition: color .15s ease`
  - Focus-visible: outline on labels

- [ ] **Step 4: Responsive adjustments**
  
  - Tablet: full-width toggle with centered labels
  - Mobile: compact labels, "Save 21%" as badge on Yearly label

- [ ] **Step 5: Run test, verify in browser at all breakpoints**

- [ ] **Step 6: Commit**

```bash
git add resources/css/nw-pricing.css
git commit -m "feat(pricing): redesign billing toggle as animated segmented control"
```

---

### Task 3: Implement Equal-Height Card Grid with Subgrid/Flex

**Files:**
- Modify: `resources/css/nw-pricing.css`

**Interfaces:**
- Consumes: Card HTML with four semantic sections from Task 1
- Produces: Perfectly aligned cards at all breakpoints

- [ ] **Step 1: Write failing test for card alignment**
  
  Verify CTAs align horizontally across 3 cards on desktop; Pro card CTA aligns with others on tablet 2-col layout.

- [ ] **Step 2: Implement grid with subgrid (primary) + flex fallback**
  
  ```css
  .nw-pricing-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: clamp(20px, 3vw, 32px);
    align-items: stretch;
  }
  
  .nw-pricing-card {
    display: grid;
    grid-template-rows: auto auto 1fr auto; /* header, price, features, footer */
    /* subgrid when supported */
    @supports (grid-template-rows: subgrid) {
      grid-template-rows: subgrid;
    }
  }
  ```
  
  Fallback: flexbox column with `min-height` on features area calculated via CSS custom property.

- [ ] **Step 3: Style card sections with consistent spacing**
  
  - Header: `padding-bottom: 20px`, `border-bottom: 1px solid var(--nw-line)`
  - Price block: centered, generous vertical padding
  - Features: `flex: 1` (or `1fr`), `display: flex`, `flex-direction: column`, `gap: 14px`
  - Footer: `padding-top: 16px`, `border-top: 1px solid var(--nw-line)`, CTA full-width

- [ ] **Step 4: Feature item typography refinement**
  
  - Feature name (`<strong>`): `font-weight: 550`, `color: var(--nw-ink)`
  - Limit value: `color: var(--nw-muted)`, `font-weight: 400`
  - Icon: `20x20px`, `color: var(--nw-forest)`, `flex-shrink: 0`
  - Unavailable: muted text + `circle-x` icon in `var(--nw-muted)`

- [ ] **Step 5: Popular card emphasis**
  
  - Border: `2px solid var(--nw-forest)` (not 1px)
  - Shadow: elevated `0 24px 60px rgb(23 37 75 / 16%)`
  - Badge: integrated into header top edge, not absolute

- [ ] **Step 6: Responsive grid behavior**
  
  - Tablet: `repeat(2, 1fr)`, Pro spans full width, centered, `max-width: 480px`
  - Mobile: `1fr`, centered, `max-width: 400px`

- [ ] **Step 7: Run tests, verify alignment in browser at all breakpoints**

- [ ] **Step 8: Commit**

```bash
git add resources/css/nw-pricing.css
git commit -m "feat(pricing): implement equal-height card grid with subgrid/flex"
```

---

### Task 4: Polish Comparison Accordions

**Files:**
- Modify: `resources/css/nw-pricing.css`

**Interfaces:**
- Consumes: Existing comparison HTML with `data-plan` attributes
- Produces: Professional accordion with mobile-friendly comparison labels

- [ ] **Step 1: Style accordion headers**
  
  - Padding: `clamp(16px, 2vw, 20px) clamp(20px, 3vw, 28px)`
  - Icon: `22x22px`, `var(--nw-forest)`
  - Chevron: `20x20px`, `var(--nw-muted)`, smooth rotation
  - Hover: subtle background `color-mix(in srgb, var(--nw-forest) 4%, var(--nw-paper))`
  - Focus-visible: `outline: 3px solid var(--nw-accent)`, `outline-offset: -3px`

- [ ] **Step 2: Style comparison table**
  
  - Header row: uppercase, `11px`, `var(--nw-muted)`, letter-spacing `.05em`
  - Data rows: `14px`, `var(--nw-ink)`, feature cell `font-weight: 550`
  - Alternating row backgrounds: `color-mix(in srgb, var(--nw-forest) 2%, transparent)` on even rows
  - NA cells: `var(--nw-muted)`, italic

- [ ] **Step 3: Mobile comparison labels as styled pills**
  
  ```css
  @media (max-width: 767px) {
    .nw-comparison-cell:not(.nw-comparison-cell--feature)::before {
      content: attr(data-plan);
      display: inline-block;
      padding: 2px 8px;
      margin-right: 10px;
      font-size: 10px;
      font-weight: 650;
      letter-spacing: .04em;
      text-transform: uppercase;
      border-radius: 999px;
      background: var(--nw-soft);
      color: var(--nw-muted);
    }
    .nw-comparison-cell[data-plan="Free"]::before { background: color-mix(in srgb, var(--nw-muted) 15%, var(--nw-paper)); }
    .nw-comparison-cell[data-plan="Starter"]::before { background: color-mix(in srgb, var(--nw-forest) 15%, var(--nw-paper)); color: var(--nw-forest); }
    .nw-comparison-cell[data-plan="Pro"]::before { background: var(--nw-forest); color: #fff; }
  }
  ```

- [ ] **Step 4: First category open by default (already `open` attribute)**

- [ ] **Step 5: Run tests, verify in browser**

- [ ] **Step 6: Commit**

```bash
git add resources/css/nw-pricing.css
git commit -m "feat(pricing): polish comparison accordions with mobile pills"
```

---

### Task 5: Refine FAQ Accordions

**Files:**
- Modify: `resources/css/nw-pricing.css`

**Interfaces:**
- Consumes: FAQ HTML with chevron icons from Task 1
- Produces: Professional FAQ with consistent indicators and interactions

- [ ] **Step 1: Style FAQ accordion headers**
  
  - Padding: `clamp(18px, 2vw, 22px) clamp(20px, 3vw, 28px)`
  - Font: `clamp(14px, 1.6vw, 15px)`, `font-weight: 550`
  - Chevron icon: `22x22px`, `var(--nw-muted)`, rotates `90deg` on open
  - Hover: `color-mix(in srgb, var(--nw-forest) 4%, var(--nw-paper))`
  - Focus-visible: same as comparison

- [ ] **Step 2: Style FAQ content**
  
  - Padding: `0 clamp(20px, 3vw, 28px) clamp(18px, 2vw, 22px)`
  - Font: `clamp(13px, 1.5vw, 14px)`, `line-height: 1.7`, `var(--nw-muted)`

- [ ] **Step 3: Grid responsiveness**
  
  - Desktop: `repeat(2, 1fr)` max-width `960px`
  - Tablet: `repeat(2, 1fr)`
  - Mobile: `1fr`

- [ ] **Step 4: Run tests, verify in browser**

- [ ] **Step 5: Commit**

```bash
git add resources/css/nw-pricing.css
git commit -m "feat(pricing): refine FAQ accordions with consistent indicators"
```

---

### Task 6: Final Polish & Cross-Browser Verification

**Files:**
- Modify: `resources/css/nw-pricing.css`
- Test: `e2e/pricing.spec.ts`

**Interfaces:**
- Consumes: All previous tasks
- Produces: Production-ready pricing page

- [ ] **Step 1: Add fade-in animations with stagger**
  
  - Cards: `nw-fade-in` with `80ms` stagger
  - Comparison categories: `100ms` stagger
  - FAQ items: `80ms` stagger
  - Respect `prefers-reduced-motion`

- [ ] **Step 2: Verify toggle synchronization end-to-end**
  
  Playwright test: click Yearly → all three cards show yearly prices + savings text

- [ ] **Step 3: Visual regression at all breakpoints**
  
  Capture screenshots: 1440px, 991px, 768px, 375px

- [ ] **Step 4: Run full test suite**
  
  ```bash
  npx playwright test e2e/pricing.spec.ts --project=chromium --project=webkit --reporter=line
  ```
  
  All 10 pricing tests must pass.

- [ ] **Step 5: Commit**

```bash
git add resources/css/nw-pricing.css e2e/pricing.spec.ts
git commit -m "feat(pricing): final polish, animations, cross-browser verification"
```

---

## Plan Summary

| Task | Focus | Est. Effort |
|------|-------|-------------|
| 1 | Blade restructure | Low |
| 2 | Toggle redesign | Medium |
| 3 | Equal-height cards | Medium-High |
| 4 | Comparison accordions | Medium |
| 5 | FAQ accordions | Low-Medium |
| 6 | Polish & verify | Medium |

**Total: ~6 focused tasks, each independently verifiable.**

Ready to execute. Should I proceed with **Native execution** (I implement all tasks in this session, then final review) or **Subagent-driven** (fresh context per task)?