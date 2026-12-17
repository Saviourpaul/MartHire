# How It Works assets

## Product screenshots (`app/`)

The screenshots on the How It Works page are real captures of the Marthire application, taken with sample data. They show no real customer, candidate or account records.

- **Data:** a fictional workspace created by `database/seeders/MarketingShowcaseSeeder.php`. It includes Harbourline Logistics, Savanna Health Partners and their applicants. Seed it only into a throwaway database, never into a shared or production one.
- **Capture:** `scripts/capture-showcase-screenshots.cjs` signs in as the seeded accounts and captures each screen. It uses Playwright with Chrome, light theme, a 1280 × 800 viewport (390 × 844 for the phone view) and device pixel ratio 2. Each image is saved as WebP at two widths. The setup steps are in the script's header comment.
- **On the page:** `resources/views/components/app-screenshot.blade.php` renders each image inside a browser or phone frame with a responsive `srcset`. Every caption notes that the screen is shown with sample data.

| Files | Screen |
| --- | --- |
| `job-setup-{800,1600}.webp` | Organisation job creation form |
| `candidates-{800,1600}.webp` | Candidate list across jobs |
| `candidate-review-{800,1600}.webp` | Candidate review with hiring progress |
| `dashboard-{800,1600}.webp` | Organisation dashboard |
| `seeker-dashboard-{390,780}.webp` | Job seeker dashboard (phone) |
| `shortlist-{800,1600}.webp` | Candidates filtered to the shortlisted stage |
| `interview-schedule-{800,1600}.webp` | Interview scheduling form |
| `hire-confirmed-{800,1600}.webp` | Candidate marked as hired |

Recapture the screenshots whenever those screens change, so the page keeps showing the current product.

## Decorative backgrounds

These were retrieved on 31 October 2026 from the [Marthire How It Works reference page](https://marthire.sovereignrefinery.com/how-it-works). They are stored locally so the page does not depend on the reference server.

| Local file | Placement | Dimensions | Source |
| --- | --- | --- | --- |
| `banner.png` | Hero background | 1920 × 1102 | https://marthire.sovereignrefinery.com/assets/images/banner.png |
| `common-bg.png` | Hiring-process background | 1504 × 1104 | https://marthire.sovereignrefinery.com/assets/images/common-bg.png |
| `cta-bg.png` | Call-to-action background | 1600 × 584 | https://marthire.sovereignrefinery.com/assets/images/cta-bg.png |

The illustration PNGs that the page used before (`how-it-works-img-*.png`, `process-img-*.png`) were replaced by the screenshots above and removed.
