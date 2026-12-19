# Tailwind CSS Setup (Symfony + Twig)

## Aktueller Stand

Das Projekt nutzt Tailwind CSS v4 über die Standalone-CLI ohne Node-Build.
Die Quelldatei ist `assets/tailwind/source.css`; das erzeugte und versionierte
Stylesheet liegt unter `public/css/app.css`.

```bash
TAILWIND_CLI=/pfad/zur/tailwindcss ./scripts/build-css.sh
```

Ohne `TAILWIND_CLI` sucht das Skript nach `tailwindcss` im `PATH`.
Nach Änderungen an Templates oder Quell-CSS muss das produktive Stylesheet
neu gebaut und zusammen mit den Templates committed werden.

## Design-Tokens

Die Tokens stehen im `@theme`-Block der Quelldatei:

| Verwendung | Farbe | Hex |
|---|---|---|
| Primär (Deep Ocean) | primary | `#173B4A` |
| Primär dunkel/hell | primary-dark/primary-light | `#0F2A36` / `#1F4B5E` |
| Sekundär (Sage) | secondary | `#DCE9E4` |
| Sekundär weich | secondary-soft | `#EEF4F1` |
| Akzent (Sand) | accent | `#E7B66B` |
| Akzent Hover/weich | accent-hover/accent-soft | `#DFA64F` / `#FBF3E4` |
| Hintergrund (Warm White) | background | `#F5F4F0` |
| Text (Charcoal) | content | `#242B30` |
| Sekundärtext | muted | `#5D6A72` |

Daneben definiert der Block `font-sans`, `font-display` sowie die Schatten
`shadow-card` und `shadow-card-hover`.

## Selbst gehostete Fonts

Inter und Manrope liegen als variable TrueType-Fonts unter
`public/assets/fonts`. Die zugehörigen SIL-OFL-Lizenztexte liegen daneben.
`@font-face`-Regeln in `assets/tailwind/source.css` binden sie mit
`font-display: swap` ein. Es werden keine Google-Fonts-Stylesheets oder
Font-Dateien von Drittservern geladen.

## Regeln aus dem Plan

Mobile-first, dezente Animationen, ein primärer CTA pro Seite und
barrierearme Formulare. Gespeicherte Reisen und Planungsentwürfe verwenden
dieselben Karten-, Badge-, Budget- und Tagesplan-Komponenten.
