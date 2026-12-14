# Changelog

## 1.3.0 (2026-12-14)

- Galerie und Demo zu einer Seite **Beispiele** zusammengelegt: oben die Beispiele für alle mit `echarts[]`, darunter der Abschnitt **Für Entwickler** (PHP-API, YForm-Demodaten und Live-Chart, Karten aus GeoJSON, Umschalten mit SVG-Export), nur mit `echarts[developer]`
- Die alte Adresse `page=echarts/demo` leitet auf den Entwickler-Abschnitt weiter
- Einstellungen: Der Speichern-Knopf zeigte `[translate:save]` statt „Speichern“ – jetzt mit dem Core-Text `form_save`

## 1.2.0 (2026-12-06)

- `_echartsAddon.drilldown`: verschachtelte Diagramme – Klick auf einen Wert öffnet die Ebene darunter, animiert per `universalTransition` (`groupId`/`childGroupId`), auch mit Wechsel der Diagrammart (z. B. Säulen → Ring); Pfadleiste aus echten Knöpfen (tastaturbedienbar), Datentabelle folgt der Ebene
- `_echartsAddon.views`: mehrere Ansichten derselben Daten mit Umschaltknöpfen und animiertem Übergang, z. B. Karte ↔ Rangliste (Morph)
- Galerie: neue Beispiele „Verschachtelt: per Klick in die Tiefe“ (Bereich → Programm → Maßnahme) und „Karte ↔ Rangliste“
- Neues Recht `echarts[developer]`: Code, technische Hinweise, Demo und Readme nur noch damit (Admins haben es immer). Mit `echarts[]` allein sieht man nur die Galerie mit einfachen Beschreibungen, ohne PHP-Code
- Datentabelle: leere Kategorie-Achsen (z. B. bei Kreisdiagrammen) werden übersprungen

## 1.1.0 (2026-12-06)

- Neue Backend-Seite **Galerie**: allgemeine Bausteine mit kopierbarem Code – Tabelle → Diagramm, gestapelt/gruppiert, Barrierefreiheit, Regionenkarte aus eigener GeoJSON mit Standorten, Weltkarte, Kennzahl-Kacheln, Kalender-Heatmap, Rangliste mit langen Beschriftungen, Donut mit Summe, Fortschritt als Ring und Balken, Treemap/Sunburst, Sankey, responsive Media Queries
- `_echartsAddon.table`: Diagramm aus einer HTML-Tabelle im Inhalt (Tabelle bleibt als Alternative)
- `_echartsAddon.maps` + `ChartRenderer::map()`: GeoJSON-Karten per URL laden und registrieren; Weltkarte `world` (Natural Earth, gemeinfrei) mitgeliefert
- `_echartsAddon.numberLocale` / `numberFormat`: Zahlen per `Intl.NumberFormat` in Tooltip, Achsen, Beschriftungen und Datentabelle
- `_echartsAddon.a11y` (ARIA-Beschreibung, Decal-Muster) und `_echartsAddon.dataTable` (aufklappbare Datentabelle)
- `_echartsAddon.paletteFromCss`: Farben aus CSS-Variablen
- `ChartRenderer::metric()`: Kennzahl-Kachel mit Veränderung und Sparkline
- Keine Animation bei `prefers-reduced-motion: reduce`
- Frontend-Skripte mit CSP-Nonce (`rex_response::getNonce()`)
- Einstellungen nur noch für Admins: Benutzer mit dem Recht `echarts[]` (z. B. Redakteure) sehen Demo, Galerie und Readme
- Node-basiertes Vendor-Tooling ergänzt (`package.json`, `scripts/sync-echarts-vendor.mjs`)
- `echarts.min.js` kann nun per `npm` oder `pnpm` aktualisiert und in `assets/` synchronisiert werden
- `assets/echarts.vendor-version.txt` dokumentiert die verwendete Vendor-Version
- CI-Workflow `.github/workflows/vendor-sync-check.yml` prüft, dass Vendor-Dateien nach Sync committed sind

## 1.0.0 (2026-07-12)

- Erstes Release des Apache-ECharts-AddOns
- Builder-Integration mit Element `ECharts`
- Eigener Builder-Feldtyp `echarts_option`
- YForm-Value `echarts_option` inklusive Bootstrap-Template
- PHP-Helper für Module/Templates
- Demo-Seite mit gängigen Chart-Typen
