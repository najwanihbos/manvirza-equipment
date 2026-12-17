---
name: "MANVIRZA Precision Cinema"
description: "Light-first operational design system for MANVIRZA Equipment, uniting cinema-grade precision with high-clarity rental workflows and warehouse inventory management."
---

## Overview

**MANVIRZA Precision Cinema** is a Corporate / Modern operational design system built for **Manvirza Media Sinema**. It bridges two distinct user speeds on a single visual foundation: **discovery-led rental booking** for film students, production crews, and production houses, and **high-density operational control** for warehouse staff, technicians, and administrators.

The visual language draws directly from cinema production hardware—matte-black camera bodies, machined metal focus rings, and Manvirza's official Deep Cinema Slate (`#1E2E3A`) wordmark—paired with a clean, daylight-first surface hierarchy that keeps equipment photography crisp and multi-column inventory tables comfortable for long shifts.

## Colors

The palette anchors on **Deep Cinema Slate** (`#1E2E3A`), taken verbatim from the official Manvirza Media Sinema logo, paired with **Optical Cobalt** (`#0284C7`) for interactive focus and AI Assistant accents, and **Tungsten Amber** (`#B45309` for high-contrast primary CTAs, `#D97706` for highlights) inspired by camera tally lights and 3200K studio tungsten lamps.

- **Light-First Operational Surfaces:** Public catalogs and internal tables sit on neutral daylight surfaces (`#FBF9FA` / `#FFFFFF`) so dark hardware silhouettes stand out and warehouse staff avoid eye strain.
- **Dark Showcase Polarity:** Hero banners and promotional cinema strips use Deep Cinema Slate (`#1E2E3A`) and Cinema Obsidian (`#0F172A`) paired with the light-grey Manvirza logo variant.
- **Semantic Status Clarity:** Payment states (5 states) and inventory unit states (6 states) always pair semantic surface/text tokens with an icon and explicit text label—never color alone.

```yaml
colors:
  brand-slate: "#1E2E3A"
  brand-obsidian: "#0F172A"
  tungsten-amber: "#B45309"
  tungsten-amber-bright: "#D97706"
  optical-cobalt: "#0284C7"
  success: "#065F46"
  on-success: "#FFFFFF"
  success-container: "#ECFDF5"
  on-success-container: "#065F46"
  warning: "#92400E"
  on-warning: "#FFFFFF"
  warning-container: "#FFFBEB"
  on-warning-container: "#92400E"
  info: "#1E40AF"
  on-info: "#FFFFFF"
  info-container: "#EFF6FF"
  on-info-container: "#1E40AF"
  light:
    primary: "#081925"
    on-primary: "#FFFFFF"
    primary-container: "#1E2E3A"
    on-primary-container: "#D3E5F5"
    secondary: "#006398"
    on-secondary: "#FFFFFF"
    secondary-container: "#E7F2FF"
    on-secondary-container: "#00476E"
    tertiary: "#B45309"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#FFEDE5"
    on-tertiary-container: "#763300"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#FBF9FA"
    on-background: "#1B1C1C"
    surface: "#FBF9FA"
    surface-dim: "#DBD9DA"
    surface-bright: "#FFFFFF"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F5F3F4"
    surface-container: "#EFEDEE"
    surface-container-high: "#EAE8E8"
    surface-container-highest: "#E4E2E3"
    on-surface: "#1B1C1C"
    surface-variant: "#E0E3E8"
    on-surface-variant: "#43474B"
    outline: "#74777C"
    outline-variant: "#C3C7CB"
    inverse-surface: "#303031"
    inverse-on-surface: "#F2F0F1"
    inverse-primary: "#B8C9D8"
  dark:
    primary: "#B8C9D8"
    on-primary: "#22323E"
    primary-container: "#1E2E3A"
    on-primary-container: "#D3E5F5"
    secondary: "#93CCFF"
    on-secondary: "#003351"
    secondary-container: "#004B73"
    on-secondary-container: "#E7F2FF"
    tertiary: "#FFB68E"
    on-tertiary: "#532200"
    tertiary-container: "#4D1F00"
    on-tertiary-container: "#FFDBCA"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#131314"
    on-background: "#E4E2E3"
    surface: "#131314"
    surface-dim: "#131314"
    surface-bright: "#39393A"
    surface-container-lowest: "#0D0E0F"
    surface-container-low: "#1B1C1C"
    surface-container: "#1F2021"
    surface-container-high: "#292A2B"
    surface-container-highest: "#343536"
    on-surface: "#E4E2E3"
    surface-variant: "#43474B"
    on-surface-variant: "#C3C7CB"
    outline: "#8D9196"
    outline-variant: "#43474B"
    inverse-surface: "#E4E2E3"
    inverse-on-surface: "#303031"
    inverse-primary: "#50606E"
```

## Typography

A three-role technical pairing balances brand character with tabular precision:
- **Plus Jakarta Sans** handles display and section headlines, echoing the clean geometric proportions of the MANVIRZA wordmark.
- **Instrument Sans** serves all body copy, navigation, form labels, and AI Assistant dialogue with high legibility across desktop and mobile.
- **Red Hat Mono** is mandatory for `booking_code`, physical `asset_code` identifiers, rental rates (`Rp`), dates, and duration counters so tabular figures align vertically in invoices and warehouse tables.

```yaml
typography:
  display-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 40px
    fontWeight: 700
    lineHeight: 46px
    letterSpacing: -0.75px
  display-lg-mobile:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 30px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.5px
  headline-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 30px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.4px
  headline-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 22px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: -0.2px
  title-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: -0.1px
  body-lg:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Instrument Sans"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Instrument Sans"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Instrument Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  label-sm:
    fontFamily: "Instrument Sans"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.25px
  mono-md:
    fontFamily: "Red Hat Mono"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0px
  mono-sm:
    fontFamily: "Red Hat Mono"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
```

## Layout & Spacing

The public storefront uses a **Fixed-Max-Width 12-Column Grid** (`max-width: 1280px`) with `24px` desktop margins and `16px` mobile margins, while the Internal Operations Console uses a **Fluid Full-Width Workspace** anchored by a fixed `240px` left sidebar.

All spacing follows a strict `4px` base unit (`8px` primary rhythm). Component internal padding (`8px`–`16px`) stays strictly separate from section-level gaps (`32px`–`64px`). On mobile (`< 768px`), catalog sidebars collapse into bottom-sheet drawers, equipment detail pages pin a sticky bottom action bar, and warehouse data tables reflow into stacked action cards.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 24px
```

## Elevation & Depth

Hierarchy relies primarily on **low-contrast structural borders** (`1px solid outline-variant`) and subtle tonal surface shifts (`surface` vs `surface-container-lowest` vs `surface-container-low`) rather than heavy drop shadows. Hovering interactive catalog cards introduces a crisp ambient shadow (`0 4px 12px rgba(15, 23, 42, 0.08)`), while modals, slide-over inspection drawers, and sticky checkout summaries use a deeper `0 12px 32px rgba(15, 23, 42, 0.14)` shadow to establish clear Z-axis separation.

## Shapes

Corners are **machined and restrained**, avoiding overly bubbly pill-cards while remaining approachable. Inputs, status badges, and small buttons use `6px`, equipment cards and data panels use `10px`, and modals or drawers use `14px`. Pill shapes (`9999px`) are reserved exclusively for category filter chips and user avatars.

```yaml
rounded:
  sm: 6px
  DEFAULT: 10px
  md: 10px
  lg: 14px
  xl: 20px
  full: 9999px
```

## Motion & Micro-interaction

Motion is **crisp, mechanical, and functional**—never decorative. Interactive state transitions (hover, focus, toggle) complete in `100ms` so warehouse and booking actions feel immediate. Drawers and modals enter smoothly over `220ms` with a decelerating curve and exit faster in `150ms`. All animations respect `prefers-reduced-motion` and animate only `transform` and `opacity`.

```yaml
motion:
  state-change:
    duration: 100ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of Voice:** Clear, technical, and dependable—like an experienced rental house coordinator. Avoid hype, slang, or vague reassurances.
- **Capitalisation:** Sentence case for headings, buttons, and table headers; uppercase only for `asset_code` and `booking_code` identifiers.
- **Terminology:** Consistently use *"Peralatan"* / *"Alat"* (never alternating with *"Barang"* in customer-facing UI), *"Penyewaan"* for the rental process, *"Unit"* for physical serialized items, and *"Kode Booking"* for order references.
- **Action Labels:** Use specific verb-object phrases (*"Cek Ketersediaan"*, *"Tambah ke Keranjang"*, *"Kirim Bukti Pembayaran"*, *"Konfirmasi Alat Keluar"*)—never generic *"Submit"* or *"OK"*.
- **Error & Empty Copy:** State what happened and give a direct next action (e.g., *"Unit tidak tersedia pada tanggal ini. Ubah jadwal sewa atau tanya AI Assistant."*).
- **Formatting:** Indonesian Rupiah without decimals (`Rp 350.000 / hari`) and `DD MMM YYYY` dates (`02 Des 2026`).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
