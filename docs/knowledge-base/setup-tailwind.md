# Tailwind CSS Setup (Symfony + Twig)

Stand: Dieses Projekt nutzt aktuell die handgeschriebene Palette-Datei
`assets/css/app.css` (Farbschema des Plans). Der dokumentierte Weg auf
Tailwind (ROADMAP) ist unten exakt beschrieben.

## Tailwind v4 mit Symfony AssetMapper (empfohlener Weg)

```bash
composer require symfonycasts/tailwind-bundle
php bin/console tailwind:init            # erstellt assets/styles/app.css mit @import "tailwindcss"
php bin/console tailwind:build --watch   # Dev-Watch; Bauen für Prod: tailwind:build
```

In `templates/base.html.twig` bleibt der Link auf
`{{ asset('styles/app.css') }}` – der AssetMapper liefert die kompilierte Datei.

## Design-Tokens des Projekts (aus dem Entwicklungsplan 3.2)

| Verwendung | Farbe | Hex |
|---|---|---|
| Primär (Deep Ocean) | primary | `#173B4A` |
| Sekundär (Sage) | secondary | `#DCE9E4` |
| Akzent (Sand) | accent | `#E7B66B` |
| Hintergrund (Warm White) | background | `#F5F4F0` |
| Text (Charcoal) | text | `#242B30` |

In Tailwind v4 als CSS-Variablen:

```css
@import "tailwindcss";

@theme {
    --color-primary: #173B4A;
    --color-secondary: #DCE9E4;
    --color-accent: #E7B66B;
    --color-background: #F5F4F0;
    --color-text: #242B30;
}
```

Verwendung: `bg-primary text-text`, `bg-accent rounded` usw.
Typografie: Inter oder Manrope (`--font-sans`).

## Warum aktuell noch `app.css`

1. Kein Node/Build-Setup in der Sandbox erforderlich (Projekt lief sofort)
2. CI bleibt ohne Frontend-Build-Schritt grün (Build-Schritt folgt mit der
   Tailwind-Migration als eigener, getesteter Change)

Regeln aus dem Plan: Mobile-first, dezente Animationen, jede Seite genau ein
primärer CTA, Barrierearmut.
