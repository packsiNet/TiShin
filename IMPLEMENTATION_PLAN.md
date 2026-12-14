# Phase 0 · Persian luxury commerce

**Status** — Phases 6–10 add the customer dashboard, store operations, campaign controls, SMS integration, technical audit and release QA. See [verification](TESTING.md) and [deployment](DEPLOYMENT.md). Live provider onboarding and production infrastructure verification remain dependent on the staging environment and approved providers.

## 1. Workspace inspection

| Area | Observation |
| --- | --- |
| Workspace inventory | A recursive inventory of the workspace, including hidden paths, returned `IMPLEMENTATION_PLAN.md` and four visible directories with no listed entries (`.agents`, `.aws`, `.codex`, and `.git`). No `AGENTS.md`, WordPress root files, configuration, `wp-content`, dependency manifests, themes, or plugins were found. |
| Repository | The visible `.git` directory is read-only. Both `git status --short --branch` and `git rev-parse --show-toplevel` failed to recognize a repository. Branch, history, and remotes could not be established. |
| Runtime | PHP, MySQL and MariaDB clients and server binaries, WP-CLI, Composer, Docker, and Podman were unavailable on PATH. No WordPress instance or database connection was supplied or verified. |
| Available tools | Node.js 22.22.1, npm 9.2.0, Git 2.53.0, and Python 3.14.4 are available. |
| Working assumption | Plan for a new storefront in this workspace. Confirm whether an existing repository, store, or import is intended before provisioning. Reserve local and staging environments for fixtures and sandbox transactions. |

## 2. Technical architecture

- **Custom theme** — Native WordPress PHP rendering for the homepage, category and catalog pages, product pages, cart, checkout, and account. The theme owns template parts, semantic design tokens, styles, and progressive JavaScript. Use WooCommerce hooks and CSS first. Record any template overrides and review upstream changes on updates.
- **Business plugin** — Owns brand settings, scheduled campaigns, localization, sizing, customer features, operations, and integration adapters. Keep settings and private campaign records usable after a theme switch. Expose a small PHP interface for the theme and use the WordPress Settings API and Media Library for configuration. Keep catalog and checkout usable if optional enhancements are unavailable.
- **WooCommerce** — Owns product and variation records, prices, stock, reviews, customers, sessions, cart, discounts, taxes, shipping, orders, and refunds. Extend the admin and storefront through documented APIs. Propose native shortcode cart and checkout for launch because Persian address customizations and gateway extensions need one verified execution path. Assess Blocks if the selected integrations support the required fields, validation and payment flow. Record the supported checkout and versions before declaring compatibility. [WooCommerce shortcodes](https://woocommerce.com/document/woocommerce-shortcodes/) · [Classic checkout field hooks](https://developer.woocommerce.com/docs/code-snippets/customising-checkout-fields) · [Blocks field API](https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/additional-checkout-fields/)
- **Request boundaries** — Use existing WooCommerce flows for commerce mutations. Add namespaced REST endpoints only for business gaps such as bounded live product suggestions. Validate arguments and permissions server-side. For account mutations require authentication, CSRF protection and ownership checks. Provider callbacks use provider verification and replay controls. Keep customer prices and permissions authoritative on the server.
- **Background work** — Use WooCommerce's bundled Action Scheduler for retries and reconciliation, with a reliable staging and production runner. Read campaign visibility against current time and invalidate relevant caches at scheduled transitions. Redact personal data and secrets from operational logs. [Action Scheduler usage](https://actionscheduler.org/usage/)

## 3. Proposed directory structure

```text
TiShin/
├── README.md
├── IMPLEMENTATION_PLAN.md
├── <architecture, design, integration, and operations documents>
├── tests/
│   ├── unit/
│   ├── integration/
│   └── e2e/
└── wp-content/
    ├── themes/
    │   └── luxe-lingerie/
    │       ├── style.css
    │       ├── functions.php
    │       ├── front-page.php
    │       ├── inc/
    │       ├── template-parts/
    │       ├── assets/css/
    │       ├── assets/js/
    │       ├── assets/fonts/
    │       └── languages/
    └── plugins/
        └── luxe-commerce-core/
            ├── luxe-commerce-core.php
            ├── src/
            │   ├── Admin/
            │   ├── Catalog/
            │   ├── Customer/
            │   ├── Localization/
            │   ├── Integrations/
            │   └── Rest/
            └── languages/
```

Track custom sources and reproducible environment definitions. Provision WordPress core, WooCommerce, uploads, secrets and database separately. Add a theme `woocommerce/` override directory only when a specific template needs one.

## 4. Dependency plan

| Dependency | Proposed baseline and purpose |
| --- | --- |
| WordPress and WooCommerce | Stable supported pair, pinned when the environment is provisioned. Check provider extension compatibility against the same pair. |
| PHP and web server | PHP 8.4 candidate, with `intl`/ICU for dates, `mbstring` for Persian text, `mysqli` and cURL for connectivity, and an image backend with verified WebP/AVIF support. Serve over HTTPS. |
| MySQL | MySQL 8.4 LTS candidate, with InnoDB and utf8mb4. Confirm the target host and backups before pinning. |
| WordPress tools | WP-CLI for repeatable setup, fixture import, and operational checks. Use bundled Action Scheduler. |
| Typography and icons | Self-host Vazirmatn WOFF2 and retain its license. Use a small consistent SVG icon set, with Lucide as a candidate if its license and assets are included. |
| Browser code | CSS Grid, Flexbox, and native JavaScript first. Selectively load GSAP and ScrollTrigger on editorial pages if the prototype meets motion and performance goals. Evaluate Swiper if native gallery controls leave a demonstrated interaction gap. |
| Development tools | Composer for PHP development dependencies, PHPUnit for unit and integration checks, WordPress Coding Standards for PHP linting, Playwright for browser flows, and Lighthouse for performance measurement. Node remains a development tool. |

Record exact tested versions, lockfiles, licenses, and upgrade checks in Phase 2. [WordPress requirements](https://wordpress.org/about/requirements/) · [WooCommerce server recommendations](https://woocommerce.com/document/server-requirements/) · [Vazirmatn upstream](https://github.com/rastikerdar/vazirmatn)

## 5. Brand discovery plan

Phase 1 produces a comparable moodboard and presentation for each direction using rights-cleared references. Each board will cover a temporary Persian wordmark and logo direction, palette and contrast examples, type specimens, iconography, packaging, web photography and crops, social layouts, and a promotional sample.

| Direction | Initial art direction |
| --- | --- |
| Classic Luxury | Deep burgundy, champagne, and ivory. A formal Persian wordmark, warmer light, structured compositions, and restrained metallic packaging details. |
| Modern Feminine | Dusty rose, beige, and cream. A minimal Persian wordmark, diffuse light, textile close-ups, and quieter packaging. |
| Dark Luxury | Deep plum, black cherry, and warm nude. A compact wordmark, directional light, tonal packaging, and subtle metallic accents. |

Evaluate identical samples across all three directions using an RTL hero, a product card, a small packaging label, and a vertical social placement. Use Vazirmatn for functional text and assess Persian display lettering separately for legibility and licensing. Keep name, logos, favicon, palette, contact and footer content, social links, announcement, and section controls configurable. Publish packaging claims only after the owner confirms fulfillment practices.

## 6. UI and UX implementation plan

- **Homepage** — Build the announcement, header and mega menu, campaign hero, category entries, new arrivals and best sellers, featured collection, full-width editorial, product highlights, brand story, seasonal feature, reviews, social gallery, newsletter, and footer as reusable sections. Use campaign-managed desktop/mobile art direction, responsive images, posters and optional deferred muted video. Social and reviews depend on approved real content. Wire newsletter submission and consent to the selected service before enabling the form.
- **Catalog and product** — Combine editorial category landings with shareable server-side filters, ordering and pagination, live search, wishlist, quick view, and quick add. Filter by category, price, availability, sale, collection and WooCommerce attributes including size, color, cup and fabric. Confirm that combined filters and availability resolve to one purchasable variation where promised. Variable quick add requires a valid selection. Product pages use WooCommerce variation details and media, with zoom, fullscreen, video, size guidance, fabric, care, delivery, returns, reviews, complementary and recently viewed products. Start with WooCommerce lookup/query facilities and prove query cost on a representative catalog. [WooCommerce product queries](https://developer.woocommerce.com/docs/features/products/wc-get-products/)
- **Purchase and account** — Provide an RTL cart drawer with live WooCommerce totals and a full cart fallback, shipping eligibility, coupons and quantity controls. Checkout covers guest and signed-in shopping, localized addresses and errors, shipping and payment choice, and order confirmation. Account navigation covers orders, tracking, addresses, profile, wishlist, coupons, reviews and support. Show tracking and privacy claims from actual settings and fulfillment records.
- **Design and motion** — Use warm editorial palettes, asymmetric photography and restrained typography. Define semantic colors, type scale, grid, spacing, container widths, elevation, motion and interaction states. Prototype desktop, laptop, tablet, mobile, and 320–375 px layouts in RTL. Use CSS for responsive layouts and lightweight state transitions. Reserve choreography for image and hero reveals, gallery changes and limited desktop parallax. Honor reduced motion and retain readable content on script or media failure.
- **Accessibility and performance** — Test keyboard and touch, dialog focus and restoration, RTL scroll and direction, field-level and summary errors, screen readers, contrast and zoom. Prefer 44 px touch targets. Measure home, catalog, product and checkout with realistic media on a constrained mobile profile. Target good Core Web Vitals and Lighthouse 90+ where achievable. Size image slots, prioritize the hero poster, defer below-the-fold media, and exclude personalized and provider callback routes from shared caches. [WCAG 2.2](https://www.w3.org/TR/WCAG22/) · [Core Web Vitals](https://web.dev/articles/vitals)
- **Search visibility** — Maintain canonical product and category URLs, breadcrumbs, descriptive Persian titles, metadata, image alt text, Open Graph, and sitemap compatibility. Define which category and collection pages can be indexed and keep low-value filter combinations out of the index. Validate product and review markup against visible data. Use WordPress posts and pages for editorial and FAQ content.

## 7. Database and WooCommerce strategy

| Data | Proposed home |
| --- | --- |
| Orders, refunds, customers, products, variations, coupons, stock and reviews | WooCommerce APIs and native stores. Use `wc_get_order()`, `wc_get_orders()`, order objects and their metadata APIs. Enable HPOS in the target test environment and test any supported legacy storage path separately. |
| Brand settings and homepage configuration | Validated versioned WordPress options, with media referenced by attachment IDs. |
| Campaigns and size charts | Plugin-owned private post types with restricted editing and typed metadata. Model schedules and placement priority explicitly. Size chart resolution starts at product override, then category and brand rules, then global fallback. Validate measurements and report when a chart cannot recommend a size. |
| Wishlist and recent products | Account user metadata for modest lists and a bounded session or device list for guests. Define merge and removal behavior. Keep measurements session-local unless there is an approved reason to retain them. |
| Shipment tracking and provider receipts | WooCommerce order metadata for display references and validated status. Use versioned plugin tables only where atomic uniqueness and indexed retries justify them, such as provider event receipts, payment attempt claims and an SMS outbox. |
| Reporting | Use WooCommerce Analytics for baseline sales figures and bounded queries for custom operational views. Define net versus gross revenue, refunds, time ranges and order statuses before validating totals against WooCommerce. |

Build Persian administration around the native WooCommerce screens for inventory, orders, customers, coupons and reviews. Add a visual campaign editor with visibility, schedules and preview, and an operational dashboard for daily and monthly sales, order status counts, average order value, new customers, best sellers and low stock. Use dedicated capabilities for campaign editors and operations staff, and connect support and newsletter workflows to the approved operating model.

Version plugin schema and data migrations. Preserve data through theme switches and routine plugin deactivation. Test backup restoration, updates and HPOS before making compatibility declarations. Keep sandbox records out of production. [WooCommerce HPOS guidance](https://developer.woocommerce.com/docs/features/orders/high-performance-order-storage/recipe-book/)

## 8. Iranian localization and integrations

- **Language and direction** — Configure `fa_IR` and `Asia/Tehran`. Use WordPress translation functions with separate theme and plugin text domains, and test WooCommerce language packs and custom Persian admin labels. Use logical CSS, isolate mixed-direction SKUs and input values, and keep machine-facing identifiers stable. Retain standard date formats in APIs and structured data.
- **Toman** — Propose one WooCommerce currency configuration with whole Toman pricing and a dedicated store code such as `IRT`, subject to provider compatibility. WooCommerce owns prices and order totals. Apply Persian numerals and configurable grouping to display output only. For a provider documented to use rial at ten rial per Toman, convert once at the adapter boundary. For that contract, 125,000 Toman becomes 1,250,000 rial. Check limits, round-trip exactness, negative and partial refunds, taxes, coupon allocation and shipping before selecting launch rounding settings. Record requested and verified amounts with explicit units. For SEO, publish offer prices only with an accurate supported ISO currency and matching numeric amount derived through the central money module. Suppress offer markup until that mapping is validated. [Google product structured data](https://developers.google.com/search/docs/appearance/structured-data/product-snippet)
- **Jalali** — Prefer a shared PHP `intl`/ICU formatter with an explicit Persian calendar and Tehran timezone for account, admin, reports and delivery. Store and compare canonical instants. Convert campaign editor input and reporting boundaries to canonical instants, validating round trips, Nowruz, leap dates, and Tehran midnight. [PHP IntlDateFormatter](https://www.php.net/manual/en/class.intldateformatter.php)
- **Mobile and address** — Normalize Persian and Arabic-Indic digits, accept `09XXXXXXXXX` and `+989XXXXXXXXX`, and store a canonical `+98` mobile. Validate on the server. Apply one-time verification with expiry and attempt limits where required. Map versioned province/city codes to WooCommerce country, state and city fields. Validate recipient, street, building, unit, phone and ten-digit postal code under the selected shipping rules. Test billing, shipping, saved addresses and guest checkout.
- **Payments** — Use a WooCommerce gateway extension or adapter. Require server-side provider verification against the order, attempt, reference, currency and amount before WooCommerce completes payment. Use durable uniqueness and reconciliation for duplicate callbacks, timeouts and interrupted updates. Test declines, retry, mismatch and partial refund. Use a test-only mock while provider documentation or credentials are pending.
- **Shipping and SMS** — Start with native shipping zones, flat-rate and free shipping. Model city courier and national postal rates, estimates, consented recipient data and real shipment events through adapters. Queue configured Persian SMS templates for registration, verification and order lifecycle events. Use rate limits, deduplication keys, bounded retries and provider receipts. Reconcile uncertain sends before retrying where duplicate messages are possible. Keep notification text discreet and credentials server-side.

## 9. Risks and approvals

### Technical decisions

| Decision | Status and evidence needed |
| --- | --- |
| WordPress/PHP storefront with a separate business plugin | Required by the specification. Verify independent plugin operation and persisted settings through an actual theme switch in Phase 2. |
| PHP 8.4 and MySQL 8.4 LTS | Proposed provisioning targets. Pin the full stack once hosting, WordPress/WooCommerce versions, PHP extensions and provider compatibility are established. |
| Classic WooCommerce checkout with HPOS | Proposed launch combination. Verify Persian fields, guest and signed-in orders, stock, refunds and callbacks on the exact version matrix before declaring compatibility. |
| Site-wide Toman pricing, Persian display and Jalali presentation | Required market behavior. Finalize provider units, financial rounding, and date handling with staging fixtures. |
| Payment, SMS and shipping providers | Open owner decisions. Brand discovery and provider-neutral design can proceed after Phase 0 approval. Production integration depends on selected providers, documentation and sandbox access. |

### Risk register

| Risk | Mitigation or decision |
| --- | --- |
| Application source or runtime is elsewhere | Owner confirms source repository or a fresh project and identifies the development/staging host. Verify the runtime and deployment path before Phase 2. |
| Gateway, tax rounding, invoices or refunds disagree on units | Owner approves pricing, tax, invoicing and refund rules. Confirm written provider amount and settlement contracts, then reconcile sandbox cases against WooCommerce totals. |
| Provider integration cannot support checkout, HPOS, callback or hosting constraints | Owner selects providers and platform access, including a secure route for sandbox credentials. Verify official docs, extension behavior and connectivity from the target host before compatibility or launch approval. |
| Brand direction, imagery or policy copy is unsuitable for launch | Owner approves the concept, final name/logo, photography rights, product catalog, sizing charts, returns, discreet packaging, fulfillment promises, and marketing consent copy. |
| Sensitive data enters logs, caches or third-party messaging | Agree on retention and verification policies. Enforce least privilege and customer isolation, redact logs and notifications, and test caching and account data access in staging. |
| Campaign media or filters slow mobile purchasing | Compare real mobile crops early, measure with representative assets and data, and load editorial assets by page. Include cache expiry tests for campaigns and checkout. |
| Production change or release failure | Require explicit production deployment approval. Verify backup restoration, rollback, provider sandbox results and staging acceptance before release. |

**Current approval** — Select a Phase 1 concept to guide campaign art direction. The owner authorized the Phase 2 foundation before making that selection. Final naming and logo, production integrations and deployment retain their separate approval points.

## 10. Milestones and verification

| Phase | Deliverable and exit evidence |
| --- | --- |
| 0 · Inspection | Workspace report, architecture, dependencies, risk register, milestones and decision points. |
| 1 · Brand discovery | Three moodboards and presentations, comparative mobile and desktop samples, and owner direction approval. |
| 2 · Foundation | Reproducible WordPress/WooCommerce environment, theme and plugin, design tokens, RTL skeleton, dependency pins, activation and theme-switch checks. |
| 3 · Homepage | Editable sections and scheduled campaigns, all hero media paths, responsive and reduced-motion browser checks. |
| 4 · Storefront | Seeded variable product flows, variation stock and images, catalog filters, search, sizing, gallery, wishlist and additions against WooCommerce. |
| 5 · Commerce | Cart and classic checkout prototype, coupon and total checks, Iranian address validation, real shipping rules and test payment lifecycle including replay and refunds. |
| 6 · Account | Account and privacy flows, signed-in and guest cases, ownership tests, order history and real tracking states. |
| 7 · Administration | Campaign editor, inventory workflows, role checks, reporting and totals reconciled with WooCommerce. |
| 8 · Integrations | Provider sandbox evidence for payments, shipping and SMS. Mark any feature awaiting credentials, documentation, or provider verification as pending. |
| 9 · Technical audit | SEO validation, accessibility review, measured performance, security and dependency review, and remediation. |
| 10 · Final QA | Full staging regression on the pinned stack and checkout, HPOS verification, PHP and JS error review, backup and rollback rehearsal, owner acceptance and separate release approval. |

Create `BRAND_IDENTITY.md` in Phase 1. Maintain this plan and create `README.md`, `ARCHITECTURE.md`, `DESIGN_SYSTEM.md`, `DATABASE.md`, `INSTALLATION.md`, `TESTING.md`, and `CHANGELOG.md` from Phase 2. Add `API.md`, `PAYMENT_INTEGRATION.md`, `SHIPPING_INTEGRATION.md`, `SMS_INTEGRATION.md`, and `SECURITY.md` as their modules are designed and verified. Finalize `DEPLOYMENT.md` before the release rehearsal. After each phase, report functionality delivered, files created and modified, dependencies, test commands and results, limitations and remaining work.

## Phase 0 handoff

- **Delivered** — Inspection and planning. No application code, infrastructure or production content was created.
- **Files** — `IMPLEMENTATION_PLAN.md` was created in the initial Phase 0 pass and updated after the full workspace recheck. Dependencies installed — none.
- **Checks run** — Workspace listing and file inventory, Git discovery, executable and version checks, UI/UX reference queries, and upstream documentation review. No runtime or application tests could be run in the inspected environment.
- **Remaining work** — Owner review, Phase 1 brand discovery, and subsequent implementation. Source repository and hosting remain unconfirmed.
