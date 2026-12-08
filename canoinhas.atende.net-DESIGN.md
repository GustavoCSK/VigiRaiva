---
version: alpha
name: Canoinhas
description: |
  The Prefeitura de Canoinhas design system embodies institutional clarity with
  a modern, accessible public-service aesthetic. The visual language combines a
  slate-blue primary brand with clean neutrals and strategic color-blocking for
  semantic meaning. The design prioritizes legibility and wayfinding through
  sharp, rectilinear forms, abundant whitespace, and a restrained typography
  palette. The mood is trustworthy, professional, and citizen-centric —
  reflecting municipal governance that is transparent, navigable, and digitally
  inclusive. No drop shadows or gradients soften the edges; instead, elevation
  comes from stark background color shifts and strategic use of white space,
  creating a no-nonsense digital environment where information hierarchy is
  paramount.
source:
  url: "https://canoinhas.atende.net/"
  pagesAnalyzed: 1
  extractedAt: 2026-12-08
  tokensMeasured: true
colors:
  primary: "#4D7093"
  canvas: "#FBFBFB"
  ink: "#4F4F50"
  body: "#646464"
  hairline: "#E5E5E5"
  neutral-1: "#323232"
typography:
  heading-md:
    fontFamily: Rubik
    fontSize: 24px
    fontWeight: 500
    lineHeight: 1.25
    letterSpacing: 0px
    textTransform: uppercase
  heading-sm:
    fontFamily: Rubik
    fontSize: 18px
    fontWeight: 500
    lineHeight: 1.15
    letterSpacing: 0px
    textTransform: uppercase
  heading-xs:
    fontFamily: Rubik
    fontSize: 16.38px
    fontWeight: 400
    lineHeight: 1.15
    letterSpacing: 0px
  body-md:
    fontFamily: Rubik
    fontSize: 16px
    fontWeight: 300
    lineHeight: 1.15
    letterSpacing: 0px
  body-md-strong:
    fontFamily: Rubik
    fontSize: 16px
    fontWeight: 500
    lineHeight: 1.15
    letterSpacing: 0px
  body-sm:
    fontFamily: Rubik
    fontSize: 14px
    fontWeight: 400
    lineHeight: 1.15
    letterSpacing: 0px
  body-sm-loose:
    fontFamily: Rubik
    fontSize: 14px
    fontWeight: 400
    lineHeight: 1.29
    letterSpacing: 0px
  body-sm-strong:
    fontFamily: Rubik
    fontSize: 14px
    fontWeight: 500
    lineHeight: 1.29
    letterSpacing: 0px
    textTransform: uppercase
  body-xs:
    fontFamily: Rubik
    fontSize: 13px
    fontWeight: 400
    lineHeight: 1.15
    letterSpacing: 0px
  label-md:
    fontFamily: Rubik
    fontSize: 16px
    fontWeight: 400
    lineHeight: 1.15
    letterSpacing: 0px
  label-sm:
    fontFamily: Rubik
    fontSize: 14px
    fontWeight: 400
    lineHeight: 2.29
    letterSpacing: 0px
  caption:
    fontFamily: Rubik
    fontSize: 12px
    fontWeight: 400
    lineHeight: 1.15
    letterSpacing: 0px
rounded:
  none: 0px
  xs: 4px
spacing:
  xxs: 4px
  xs: 12px
  sm: 16px
  md: 20px
  lg: 44px
  xl: 152px
borderWidths:
  thin: 1px
  medium: 2px
elevationStrategy: color-blocking
themes:
  derived: dark   # the other theme is the site's measured palette
  light:
    bg: "#FBFBFB"
    surface: "#F3F3F3"
    surfaceRaised: "#ECECEC"
    text: "#4F4F50"
    textMuted: "#646464"
    border: "#E5E5E5"
    accent: "#4D7093"
    accentFg: "#FFFFFF"
    focusRing: "#4D7093"
    elevation: shadow
  dark:
    bg: "#0D0F11"
    surface: "#1C1D1F"
    surfaceRaised: "#28292B"
    text: "#F8F9FB"
    textMuted: "#9FA0A2"
    border: "#343537"
    accent: "#5E84AB"
    accentFg: "#0B0B0C"
    focusRing: "#4D7093"
    elevation: "border+surface"
components:
  button-filled:
    typography: "{typography.body-sm}"
    textColor: "{colors.primary}"
    border: "1px solid {colors.primary}"
    height: 45px
    padding: "1px 6px 1px 6px"
    rounded: "{rounded.xs}"
    backgroundColor: "rgb(255, 255, 255)"
  button-primary:
    typography: "{typography.body-sm}"
    textColor: "rgb(255, 255, 255)"
    height: 45px
    padding: "1px 6px 1px 6px"
    rounded: "{rounded.xs}"
    backgroundColor: "{colors.primary}"
  button-filled-sm:
    typography: "{typography.body-sm}"
    textColor: "{colors.ink}"
    border: "1px solid {colors.hairline}"
    height: 42px
    padding: "20px 30px 20px 30px"
    rounded: "{rounded.xs}"
    backgroundColor: "rgb(255, 255, 255)"
  button-icon:
    textColor: "rgb(255, 255, 255)"
    border: "2px solid {colors.primary}"
    height: 60px
    padding: "0px 20px 0px 20px"
    fontSize: 20px
    fontFamily: Rubik
    fontWeight: 300
    lineHeight: 1.15
    backgroundColor: "rgb(77, 112, 146)"
  card:
    typography: "{typography.body-sm}"
    textColor: "{colors.ink}"
    padding: "15px 0px 15px 0px"
  card-lg:
    typography: "{typography.body-sm}"
    textColor: "rgb(114, 161, 207)"
  card-featured:
    typography: "{typography.body-sm}"
    textColor: "rgb(255, 255, 255)"
    padding: "0px 10px 0px 10px"
    rounded: "{rounded.xs}"
    backgroundColor: "rgb(0, 28, 255)"
  card-featured-2:
    typography: "{typography.body-sm}"
    textColor: "rgb(255, 255, 255)"
    padding: "0px 10px 0px 10px"
    rounded: "{rounded.xs}"
    backgroundColor: "rgb(0, 90, 12)"
  badge-icon:
    typography: "{typography.body-sm}"
    textColor: "{colors.ink}"
    height: 50px
    backgroundColor: "rgb(225, 48, 108)"
  badge-icon-sm:
    textColor: "rgb(255, 255, 255)"
    height: 25px
    fontSize: 25px
    fontFamily: "Font Awesome 6 Brands"
    fontWeight: 400
    lineHeight: 1
  footer:
    typography: "{typography.body-sm}"
    textColor: "{colors.ink}"
  link:
    typography: "{typography.body-sm}"
    textColor: "rgb(255, 255, 255)"
    padding: "0px 10px 0px 10px"
    rounded: "{rounded.xs}"
    backgroundColor: "rgb(0, 160, 255)"
  link-2:
    typography: "{typography.body-sm}"
    textColor: "rgb(255, 255, 255)"
    padding: "0px 10px 0px 10px"
    rounded: "{rounded.xs}"
    backgroundColor: "rgb(247, 193, 57)"
states:
  other-hover:
    target: other
    state: hover
    textColor: "rgb(255, 152, 0)"
  button-hover:
    target: button
    state: hover
    textColor: "rgb(255, 255, 255)"
  input-focus:
    target: input
    state: focus
    transform: "translateY(-80%)"
  card-hover:
    target: card
    state: hover
    transform: "scale(0.97)"
  other-active:
    target: other
    state: active
    filter: "brightness(0.8)"
  badge-hover:
    target: badge
    state: hover
    filter: "brightness(0.9)"
  input-disabled:
    target: input
    state: disabled
    backgroundColor: "rgba(50, 50, 50, 0.2)"
  nav-focus:
    target: nav
    state: focus
    outline: none
  link-hover:
    target: link
    state: hover
    textDecoration: "underline 0.2rem"
  nav-hover:
    target: nav
    state: hover
    textDecoration: underline
breakpoints:
  - width: 375
    containerWidth: 345
    gridColumns: 3
    navLinksVisible: 0
    menuToggleVisible: true
    headingPx: 18
    bodyPx: 14
    sectionPaddingX: 0
  - width: 768
    containerWidth: 720
    gridColumns: 4
    navLinksVisible: 0
    menuToggleVisible: true
    headingPx: 18
    bodyPx: 14
    sectionPaddingX: 0
  - width: 1024
    containerWidth: 960
    gridColumns: 4
    navLinksVisible: 0
    menuToggleVisible: true
    headingPx: 18
    bodyPx: 14
    sectionPaddingX: 0
  - width: 1280
    containerWidth: 1140
    gridColumns: 4
    navLinksVisible: 0
    menuToggleVisible: true
    headingPx: 18
    bodyPx: 14
    sectionPaddingX: 0
  - width: 1440
    containerWidth: 1140
    gridColumns: 4
    navLinksVisible: 0
    menuToggleVisible: true
    headingPx: 18
    bodyPx: 14
    sectionPaddingX: 0
coverage:
  statesFound: 61
  gradientsFound: 0
  rolesUnassigned: 1
  archetypesUnnamed: 0
  archetypesDetected: 0
  responsiveMeasured: true
  stylesheetsBlocked: false
  semanticRampDeclared: false
---

# Design System Inspired by Prefeitura de Canoinhas

## 1. Visual Theme & Atmosphere

The Prefeitura de Canoinhas design system embodies institutional clarity with a modern, accessible public-service aesthetic. The visual language combines a slate-blue primary brand with clean neutrals and strategic color-blocking for semantic meaning. The design prioritizes legibility and wayfinding through sharp, rectilinear forms, abundant whitespace, and a restrained typography palette. The mood is trustworthy, professional, and citizen-centric — reflecting municipal governance that is transparent, navigable, and digitally inclusive. No drop shadows or gradients soften the edges; instead, elevation comes from stark background color shifts and strategic use of white space, creating a no-nonsense digital environment where information hierarchy is paramount.

**Key Characteristics**

- Slate-blue (`{colors.primary}` — `#4D7093`) as the sole brand accent, applied to CTAs, active states, and highlights
- Sharp, square corners (`{rounded.none}` — `0px`) on buttons and cards; small radius (`{rounded.xs}` — `4px`) on form inputs and images only
- Minimal shadow system; depth via color-blocking and surface contrast, not layered elevation
- Three-tier opacity scale (20%, 40%, 50%) for subtle overlays and disabled states
- Rubik typeface in weights 300–500, with generous line-height (1.15–2.29) for readability
- Semantic color blocks for service categories (blue, green, orange, red, teal) distinct from the brand accent
- Grid-driven card layouts with no visible borders; information density over ornamentation
- Responsive single-column layouts until desktop; navigation toggle present across all breakpoints

---

## 2. Color Palette & Roles

### Primary

- **Brand Accent** (`{colors.primary}` — `#4D7093`): Primary call-to-action fills, active states, link underlines, focus indicators, and brand identity markers. Applied to buttons, navigation focus, and input highlights.

### Neutral Scale

- **Canvas** (`{colors.canvas}` — `#FBFBFB`): Default page background and primary surface for all content areas.
- **Ink** (`{colors.ink}` — `#4F4F50`): Primary headings and display-level text requiring maximum contrast.
- **Body** (`{colors.body}` — `#646464`): Standard body copy, secondary headings, and descriptive text.
- **Label** (derived from body usage — `#646464`): Form labels and caption text.
- **Hairline** (`{colors.hairline}` — `#E5E5E5`): 1px dividers, subtle borders, and input field underlines.
- **Neutral-1** (`{colors.neutral-1}` — `#323232`): Deep neutral for rare high-contrast contexts; decorative use only.

### Surface & Interactive

- **Card/Container Default**: Transparent or white backgrounds; no border or shadow. Hover state applies opacity shift (`rgba(var(--cor-base-tema-rgb), 10%)`) or scale transform.
- **Button Primary Fill**: `#4D7093` text on white, or white text on `#4D7093` fill with no border.
- **Button Secondary/Ghost**: White background with thin (`1px`) or medium (`2px`) border in `#4D7093` or neutral.
- **Service Category Blocks** (semantic, not part of brand): `#0091D0` (blue), `#20C01D` (green), `#FFA600` (orange), `#FF221A` (red), `#009FB3` (teal).

---

## 3. Typography Rules

### Font Family

**Primary: Rubik**
Fallback: `Rubik, -apple-system, BlinkMacSystemFont, "Segoe UI", Helvetica, Arial, sans-serif`

No secondary or display font family is used; Rubik serves all roles.

### Hierarchy

| Role | Font | Size | Weight | Line Height | Letter Spacing | Notes |
|---|---|---|---|---|---|---|
| Heading Extra Small | Rubik | 16.38px | 400 | 1.15 | 0px | Measured on heading elements; lighter than other heading weights |
| Heading Small | Rubik | 18px | 500 | 1.15 | 0px | Section and card titles; uppercase on some instances |
| Heading Medium | Rubik | 24px | 500 | 1.25 | 0px | Page titles and major sections; uppercase |
| Body MD | Rubik | 16px | 300 | 1.15 | 0px | Primary body copy, descriptions, default reading text |
| Body MD Strong | Rubik | 16px | 500 | 1.15 | 0px | Emphasized body text, strong semantic signals |
| Body Small | Rubik | 14px | 400 | 1.15 | 0px | Secondary content, link text, form hints |
| Body Small Loose | Rubik | 14px | 400 | 1.29 | 0px | Body text with increased spacing; rare alternate line-height |
| Body Small Strong | Rubik | 14px | 500 | 1.29 | 0px | Uppercase labels or badges within tight containers |
| Body Extra Small | Rubik | 13px | 400 | 1.15 | 0px | Timestamps, metadata, tertiary information |
| Label MD | Rubik | 16px | 400 | 1.15 | 0px | Form labels and button text defaults |
| Label Small | Rubik | 14px | 400 | 2.29 | 0px | Form field placeholders and floating labels; very tight leading |
| Caption | Rubik | 12px | 400 | 1.15 | 0px | Photo captions, footnotes, and minimal-contrast contexts |

### Principles

- **Generous line-height ensures legibility** across all sizes; minimum 1.15 (`{typography.body-md}` — 16px ÷ 1.15 = 13.9px leading) prevents cramped layouts.
- **Weight progression** (300 for body, 400 for labels, 500 for headings) creates hierarchy without size bloat; all text remains within a compact range (12–24px).
- **Uppercase applied selectively** to headings and small badges, never body copy, maintaining civic professionalism without shouting.
- **Letter-spacing remains 0px** across the entire system; no tracking adjustments for any role.
- **No italic or script variants** in use; semantic strength comes from weight and color shifts alone.

---

## 4. Component Stylings

### Buttons

**Primary (Filled)**
- Background: `#4D7093`
- Color (text): `#FFFFFF`
- Font: `{typography.label-md}` — Rubik 16px, weight 400
- Height: 45px
- Padding: `{spacing.xs}` horizontal, `{spacing.xxs}` vertical (1px 6px)
- Border: none (0px)
- Border Radius: `{rounded.xs}` — 4px
- Cursor: pointer
- Hover: Background `#4D7093`, text white; opacity 1.0; focus outline `2px solid` brand accent at reduced opacity
- Active/Focus: Outline `2px solid` brand accent at reduced opacity (`var(--cor-base-tema-6)`)

**Secondary (Outline)**
- Background: `#FFFFFF`
- Color (text): `#4F4F50`
- Font: `{typography.label-md}` — Rubik 16px, weight 400
- Height: 45px
- Padding: `{spacing.xs}` horizontal, `{spacing.xxs}` vertical (1px 6px)
- Border: thin (`1px`) solid `#E5E5E5`
- Border Radius: `{rounded.xs}` — 4px
- Hover: Border color `#4D7093`, background white, text `#4F4F50`
- Active/Focus: Border `#4D7093`, outline 2px solid brand accent

**Small / Secondary**
- Background: `#FFFFFF`
- Color (text): `#4F4F50`
- Font: `{typography.label-sm}` — Rubik 14px, weight 400
- Height: 42px
- Padding: `{spacing.md}` (20px)
- Border: thin (`1px`) solid `#E5E5E5`
- Border Radius: `{rounded.xs}` — 4px
- Hover: Brightness 0.95 filter or opacity shift

**Icon Button**
- Background: `#4D7092` (near-brand)
- Color (text): `#FFFFFF`
- Font: Rubik 20px, weight 300
- Width/Height: 64px × 60px
- Padding: `0px` `{spacing.md}` (0px 20px)
- Border: medium (`2px`) solid `#4D7093`
- Border Radius: `0px 4px 4px 0px` (right corners only)
- Hover: Scale transform (1.03), box-shadow removed
- Active: Filter brightness 0.8

### Cards & Containers

**Default Card**
- Background: transparent or `#FFFFFF`
- Color (text): `#4F4F50`
- Font: `{typography.body-sm}` — Rubik 14px, weight 400
- Padding: `{spacing.xs}` vertical (15px 0px)
- Border: none (0px)
- Border Radius: `{rounded.none}` — 0px
- Box Shadow: none
- Hover: Scale 0.97 or 1.03, opacity shift to `rgba(77, 112, 147, 10%)` background, text may shift to white
- Focus: Outline color brand accent

**Featured Card (Service Block)**
- Background: Semantic color blocks (`#0091D0`, `#20C01D`, `#FFA600`, `#FF221A`, `#009FB3`)
- Color (text): `#FFFFFF`
- Font: `{typography.body-sm}` — Rubik 14px, weight 400
- Height: 50px
- Padding: `0px` `{spacing.xs}` (0px 10px)
- Width: 272.5px
- Border: none
- Border Radius: `{rounded.xs}` — 4px
- Box Shadow: none
- Hover: Filter brightness 0.9

---

### Inputs & Forms

**Text Input (Focus State)**
- Font: `{typography.label-sm}` — Rubik 14px, weight 400
- Line Height: 2.29
- Border Radius: `{rounded.xs}` — 4px
- Focus: Outline color brand accent (`var(--cor-base-tema)`), label floats (transform translateY -80%)
- Disabled: Color `var(--cor-cinza-medio-2)`, background `rgba(50, 50, 50, 0.2)`, opacity 0.4
- Border: thin (`1px`) in hairline or brand on focus

**Label (Floating)**
- Font: `{typography.label-md}` — Rubik 16px, weight 400
- Color: `#4F4F50` (default), brand accent on focus
- Transform: translateY 0 (default) → translateY(-80%) on input focus

---

### Navigation & Links

**Link (Inline)**
- Color: Brand accent (`#4D7093`) or white in dark contexts
- Font: `{typography.body-sm}` — Rubik 14px, weight 400
- Text Decoration: none (default), underline on hover (0.2rem)
- Hover: Color shifts to `#4D7093`, underline appears or brand text color applies

**Navigation Item (Header/Footer)**
- Color: `#4F4F50` (default)
- Font: `{typography.body-sm}` — Rubik 14px, weight 400
- Hover: Color `#4D7093`, background `rgba(77, 112, 147, 10%)` or `#4D7093` with white text, text-decoration underline
- Focus: Outline none initially (nav-specific override)

**Navigation Link (Service Category)**
- Color: Brand accent or semantic color (`#0091D0`, `#20C01D`, etc.)
- Font: `{typography.body-sm}` — Rubik 14px, weight 400
- Hover: Filter brightness adjustments or background color swap

---

### Badges

**Icon Badge (Service Label)**
- Background: Decorative color (e.g., `#E13068`)
- Color (text): `#4F4F50`
- Font: `{typography.body-sm}` — Rubik 14px, weight 400
- Width/Height: 50px × 50px
- Padding: 0px
- Border Radius: `{rounded.none}` — 0px
- Hover: Filter brightness 0.9

**Small Icon Badge**
- Background: transparent
- Color (icon): `#FFFFFF`
- Font: Font Awesome 6 Brands, 25px
- Width/Height: 22px × 25px
- Hover: Opacity 0, transform translateX or translateY

---

## 5. Layout Principles

### Spacing System

Base unit: **4px** (`{spacing.xxs}`)

**Scale:**
- `{spacing.xxs}` = 4px — micro spacing, padding within tight form fields
- `{spacing.xs}` = 12px — small padding, button internal spacing
- `{spacing.sm}` = 16px — standard section padding, card margins
- `{spacing.md}` = 20px — medium gap, prominent button padding
- `{spacing.lg}` = 44px — large vertical gap between major sections
- `{spacing.xl}` = 152px — hero section spacing, full-width component vertical margins

**Usage Context:**
- Buttons: `{spacing.xs}` horizontal (`12px`), `{spacing.xxs}` vertical (`4px`)
- Cards: `{spacing.xs}` vertical margin (`12px`), `{spacing.sm}` horizontal padding (`16px`) where applied
- Form inputs: `{spacing.md}` padding (`20px`) in label areas
- Section gaps: `{spacing.lg}` (`44px`) between content blocks; `{spacing.xl}` (`152px`) in hero regions

### Grid & Container

**Measured Container Widths:**
- 375px viewport: 345px content column
- 768px viewport: 720px content column
- 1024px+ viewport: 960px content column; max width 1140px at 1280px and beyond

**Column Strategy:** 4-column grid on all measured breakpoints (375px, 768px, 1024px, 1280px, 1440px). Cards and service blocks fill or span columns responsively.

**Section Patterns:** Horizontal card grids for service offerings (Radar da Transparência, Lista de Espera SUS, etc.) stack to 1–2 columns on mobile, 3–4 on desktop. Hero carousel spans full width with dot indicators.

### Whitespace Philosophy

Whitespace is generous and intentional, reinforcing information hierarchy and cognitive rest. No cramped layouts; instead, **vertical rhythm** via `{spacing.lg}` and `{spacing.md}` between sections creates visual breathing room. Horizontal padding scales from 0px on mobile (full-bleed hero images) to `{spacing.sm}`–`{spacing.md}` on desktop. Card-to-card gap: `{spacing.sm}` (`16px`). No background patterns or noise obscure the canvas (`{colors.canvas}` — `#FBFBFB`).

### Border Radius Scale

- `{rounded.none}` = 0px — Buttons, cards, and major containers; sharp, institutional feel
- `{rounded.xs}` = 4px — Form inputs, images, and secondary interactive elements; subtle softening without compromising sharpness

**Component Mapping:**
- Buttons: `{rounded.xs}` or `{rounded.none}` per variant (icon buttons: mixed — `0px 4px 4px 0px`)
- Cards: `{rounded.none}` — 0px
- Inputs: `{rounded.xs}` — 4px
- Images: `{rounded.xs}` — 4px
- Badges: `{rounded.none}` — 0px

### Border Widths

- **Thin** = 1px — Secondary buttons, input borders, subtle dividers
- **Medium** = 2px — Icon button borders, prominent focus states, semantic emphasis

---

## 6. Depth & Elevation

**Elevation Strategy: Color-Blocking**

This system uses **surface color shifts and opacity changes** rather than multi-layer shadows. There is no progressive shadow ladder; instead, elevation is implied by:

1. **Stark background contrast** — white cards on light canvas, colored cards (service blocks) on white backgrounds
2. **Opacity overlays** — hover states apply `rgba(77, 112, 147, 10%)` for subtle depth
3. **Transform effects** — scale (0.97, 1.03) and translateY for interactive feedback

**Shadow Usage:**
- Box-shadow: none (removed on all interactive elements: `box-shadow: unset`)
- No drop shadows, inner shadows, or blur spreads are employed
- Focus outlines replace shadow depth: `outline: 2px solid var(--cor-base-tema)` or `2px solid var(--cor-base-tema-6)` (reduced opacity)

**Layering Philosophy:** Clean, flat design with zero visual lift from shadows. All depth is psychological, driven by color semantics and spatial arrangement.

### Opacity Levels

- **20% (0.20)** — Subtle background overlay for disabled states, light hover backgrounds
- **40% (0.40)** — Medium emphasis for overlay masks or semi-transparent backgrounds
- **50% (0.50)** — Higher contrast overlays, more visible disabled or muted states

Applied in contexts like:
- Hover background: `rgba(77, 112, 147, 10%)` (10% opacity of brand RGB)
- Disabled input: `rgba(50, 50, 50, 0.2)` (20% opacity)
- Focus outline: `var(--cor-base-tema-6)` (reduced opacity via CSS variable, inferred ~40%)

### Z-index / Layering

| Layer | Z-index | Context |
|---|---|---|
| Base (default) | 1 | Standard page content |
| Base (secondary) | 2 | Slightly elevated content blocks |
| Base (tertiary) | 3 | Cards, secondary containers |
| Base (quaternary) | 4 | Overlaid modals or expanded regions |
| Base (quintet) | 5 | Top-level overlays |
| Dropdown | 10 | Menu dropdowns, select lists |
| Sticky/Navigation | 100 | Fixed headers, sticky navigation |
| Dropdown (high) | 99 | High-priority dropdowns or popovers |

Navigation and sticky elements (headers, accessibility toolbar) occupy z-index 100, ensuring they remain above all content. Standard dropdowns and select menus sit at z-index 10, above base content (1–5) but below modals or top-level overlays.

---

## 7. Do's and Don'ts

### Do

- **Use `#4D7093` for all primary CTAs** — This is the sole brand accent. Apply it to button fills, link underlines, and focus indicators consistently.
- **Maintain sharp corners (`0px` radius) on major UI elements** — Buttons and cards should feel institutional and precise; only inputs and images soften to `4px`.
- **Apply whitespace generously** — Use `{spacing.lg}` (`44px`) between sections and `{spacing.md}` (`20px`) between cards to prevent cognitive overload.
- **Stack service category blocks in a 4-column grid** — Maintain consistent width (272.5px) and height (50px) for the semantic color buttons (blue, green, orange, red, teal).
- **Float form labels on input focus** — Translate labels upward (`translateY(-80%)`) and shift color to brand accent to indicate active input.
- **Use Rubik weight 300 for body text** — This renders lighter and more readable than weight 400, supporting accessibility.
- **Apply transforms over shadows** — Use scale (0.97, 1.03) or translateY for hover feedback; no drop shadows.
- **Include a navigation toggle on all breakpoints** — The site shows a menu toggle even at 1440px; maintain this for consistency.
- **Provide sufficient focus outlines** — Use `outline: 2px solid #4D7093` or reduced-opacity variant for keyboard navigation.

### Don't

- **Do not invent new accent colors** — The system has one primary (`#4D7093`); semantic blocks (blue, green, orange, red, teal) are for service categories only, not error/success/warning.
- **Do not add drop shadows or blur effects** — Elevation comes from color shifts and opacity, never soft shadows.
- **Do not use rounded corners on buttons or cards** — These should be sharp (`0px`) to maintain the institutional aesthetic. Reserve `4px` radius for inputs and images only.
- **Do not vary typography weight or size within a paragraph** — Only headings should exceed 500 weight; body text should remain weight 300–400.
- **Do not apply text decoration other than underline on links** — No strikethrough, overline, or blink effects.
- **Do not reduce line-height below 1.15** — Legibility will suffer; `{typography.label-sm}` at 2.29 is an exception for compact labels.
- **Do not create custom color schemes for new content** — Reuse the extracted palette; introduce no new primary or accent colors.
- **Do not hide the navigation toggle on desktop** — This site keeps the toggle visible across all widths; do not collapse to full horizontal navigation at 1280px+.
- **Do not apply animation or transition effects** — The extraction shows only static hover/focus states; no motion design is documented.
- **Do not set z-index values below 1 or above 100 without explicit reason** — Stick to the measured scale (1–5 for base, 10 for dropdowns, 99–100 for sticky).

---

## 8. Responsive Behavior

### Breakpoints

| Breakpoint | Viewport Width | Content Column | Grid Columns | Heading Size | Body Size | Navigation | Key Changes |
|---|---|---|---|---|---|---|---|
| Mobile | 375px | 345px | 3 | 18px | 14px | Toggle menu | Full-bleed layout; cards stack vertically |
| Tablet | 768px | 720px | 4 | 18px | 14px | Toggle menu | Service grid 2–4 columns; carousel responsive |
| Desktop MD | 1024px | 960px | 4 | 18px | 14px | Toggle menu | Consistent 4-column grid; full container width |
| Desktop LG | 1280px | 1140px | 4 | 18px | 14px | Toggle menu | Max width capped; no layout changes |
| Desktop XL | 1440px | 1140px | 4 | 18px | 14px | Toggle menu | Max width maintained; content centered |

**Observations:**
- Heading and body font sizes **do not change** across breakpoints; layout adapts via column count and container width instead.
- Navigation toggle **remains visible** on all widths; no breakpoint collapses to horizontal navigation.
- Service card grid transitions from 3 columns (375px) to 4 (768px+), maintaining consistent sizing.
- Section padding-x remains 0px on mobile (full-bleed), expands to implicit padding on desktop within the container.

### Touch Targets

**Minimum interactive element size:** 44px × 44px (button icon size)
- Buttons: Height 42–45px minimum; width 165px for small, 308px for full-width
- Icon buttons: 60px × 64px (measured; exceeds touch minimum)
- Form inputs: 42–45px height with `{spacing.md}` padding; label floats on focus
- Link/tap areas: `{typography.body-sm}` text (14px) with 20–24px line-height provides adequate tap padding

**Spacing between interactive elements:** Minimum `{spacing.xs}` (`12px`) horizontal, `{spacing.sm}` (`16px`) vertical for distinct tap targets.

### Collapsing Strategy

**Mobile (375px):**
- Single-column stacking for service cards
- Hero carousel spans full width with dot indicators
- Form inputs scale to available width (345px content column)
- Navigation toggle present (menu collapses off-screen or expands over content)

**Tablet (768px):**
- Service cards scale to 2–4 columns in a grid; each card width ~180px
- Form sections remain single-column or 2-column layout
- Carousel responsively adjusts image sizing and caption placement

**Desktop (1024px+):**
- Consistent 4-column grid for service blocks (272.5px per card at 1140px max width)
- Multi-column forms introduce left/right panel layouts where relevant
- Max-width cap (1140px) prevents excessive horizontal stretching
- Whitespace increases via `{spacing.lg}` between sections

---

## 9. Agent Prompt Guide

### Quick Color Reference

- **Primary CTA / Buttons / Links:** Brand Accent (`{colors.primary}` — `#4D7093`)
- **Page Background:** Canvas (`{colors.canvas}` — `#FBFBFB`)
- **Heading Text:** Ink (`{colors.ink}` — `#4F4F50`)
- **Body Copy:** Body (`{colors.body}` — `#646464`)
- **Borders / Dividers / Hairline:** Hairline (`{colors.hairline}` — `#E5E5E5`)
- **Service Category Blocks:** Blue (`#0091D0`), Green (`#20C01D`), Orange (`#FFA600`), Red (`#FF221A`), Teal (`#009FB3`)

### Iteration Guide

1. **All buttons are sharp-cornered** (`{rounded.xs}` for inputs only). Primary buttons fill with `#4D7093` and white text; secondary buttons fill white with thin border and brand text color.

2. **Typography is Rubik only** — weight 300 for body, 400 for labels, 500 for headings. Never deviate from these weights. Line-height is never below 1.15 except for label placeholders (2.29).

3. **Elevation comes from color shifts, not shadows.** On hover, apply scale transforms (0.97 or 1.03) or background opacity changes (`rgba(77, 112, 147, 10%)`), never drop shadows. Remove `box-shadow: unset` on all interactive states.

4. **Focus indicators are `2px solid` outlines in brand accent or reduced-opacity variant** (`var(--cor-base-tema)` or `var(--cor-base-tema-6)`). Never relying on background color alone.

5. **Spacing follows the 4px base unit:** Use `{spacing.xs}` (12px) for tight button/card padding, `{spacing.sm}` (16px) for section margins, `{spacing.md}` (20px) for form padding, and `{spacing.lg}` (44px) for major vertical gaps.

6. **Navigation toggle is always visible**, even on desktop. No breakpoint hides it in favor of a horizontal menu.

7. **Service category cards maintain fixed dimensions** (272.5px × 50px) with semantic background colors. Hover applies brightness filter (0.9), not shadow or scale.

8. **Form labels float upward on input focus** via `transform: translateY(-80%)` and color shift to brand accent. Disabled inputs apply `rgba(50, 50, 50, 0.2)` background opacity.

9. **Grid is always 4 columns** (or fewer on mobile), with responsive card width; never introduce a 3-column or 5-column grid.

10. **Z-index layering:** Base content 1–5, dropdowns 10, sticky/nav 100. Never exceed 100 without explicit override.

---

## 10. Known Gaps

- **No semantic status colors (error/success/warning).** The extraction found no declared error, success, warning, or info states in the stylesheet. Service category colors (blue, green, orange, red, teal) are semantic only for service labels, not for form validation or alerts. If validation states are needed, they must be inferred from brand accent or neutral palette.

- **No interaction states beyond hover, focus, and active.** The extraction captured only the states explicitly defined in the site's CSS. Pressed, loading, skeleton, or placeholder states were not measured; implement them by extension (e.g., pressed = active state; loading = opacity 0.6).

- **No gradients or decorative patterns documented.** The site uses solid fills only; no mesh gradients, linear gradients, or background patterns were identified.

- **No dark mode or theme variants.** Only a single light theme was extracted. No CSS variables for dark mode, reduced-motion, or high-contrast variants are present in the measured data.

- **One neutral color (`#323232`) has no assigned role.** It appears decoratively but has no measured semantic purpose; use sparingly or omit entirely.

- **Shadow/elevation strategy inferred from absence.** No explicit shadow tokens were provided; the system was classified as "color-blocking" based on the removal of `box-shadow` and reliance on opacity and transform. Actual shadow values, if any exist beyond the measured states, are not documented.

- **No animation or transition values extracted.** Only static CSS properties and hover/focus states were captured. Motion timing, easing, and keyframe animations fall outside this documentation.

- **Surfaces behind authentication (login, admin panels) were not visited.** Only the public-facing citizen portal was analyzed. Authenticated user interfaces may employ additional component styles or color roles.

- **Form-specific states (validation, error messages, success confirmations) not explicitly measured.** Only the focus and disabled states for text inputs were extracted; inline error messages, helper text, or success indicators may require custom implementation.

- **Font weights 200, 600, 700, and beyond are not in use.** The system restricts itself to weights 300, 400, and 500. Bolder text defaults to weight 500; lighter defaults to weight 300.

---