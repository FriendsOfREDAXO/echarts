# Apache ECharts AddOn

Dieses AddOn integriert Apache ECharts in REDAXO mit Fokus auf:

- Builder-Element für gängige Chart-Typen
- YForm-Value für Chart-Optionen als JSON
- Nutzung in Modulen und Templates per PHP-Helper
- Seite „Beispiele“ im Backend mit kopierbarem Code, dazu ein Abschnitt für Entwickler

Projektseite Apache ECharts:

- https://echarts.apache.org/

GitHub-Page Inhalt (Doku-Startseite):

- docs/index.md

## Features

- Chart-Typen: Balken, Linie, Fläche, Pie, Donut, Scatter
- Datenquellen im Builder:
  - Manuelle Werte im Format `Name|Wert|Link(optional)|Tooltip(optional)`
  - YForm-Tabelle (Label-/Value-Feld)
- Optionale volle JSON-Optionen als Override
- Automatisches Frontend-Asset-Loading bei erkannter Chart-Ausgabe
- Diagramm aus einer HTML-Tabelle, Karten aus GeoJSON-Dateien (Weltkarte mitgeliefert), Kennzahl-Kacheln
- Barrierefreiheit: ARIA-Beschreibung, Muster statt nur Farbe, aufklappbare Datentabelle, keine Animation bei „Bewegung reduzieren“

## Vendor Update (npm/pnpm)

Für `echarts.min.js` gibt es ein kleines Node-Tooling direkt im AddOn.

Arbeitsverzeichnis:

`public/redaxo/src/addons/echarts`

### Erstinstallation + Sync

Mit npm:

```bash
npm run vendor:install
```

Mit pnpm:

```bash
pnpm install
pnpm run vendor:sync
```

### ECharts auf aktuelle Version aktualisieren

Mit npm:

```bash
npm run vendor:update
```

Mit pnpm:

```bash
pnpm up echarts
pnpm run vendor:sync
```

Ergebnis:

- `assets/echarts.min.js` wird aus `node_modules/echarts/dist/echarts.min.js` aktualisiert
- `assets/echarts.vendor-version.txt` enthält die verwendete Vendor-Version
- `package-lock.json` hält die installierte Version reproduzierbar fest

CI-Prüfung:

- Workflow: `.github/workflows/vendor-sync-check.yml`
- Führt `npm ci` + `npm run vendor:sync` aus
- Schlägt fehl, wenn `assets/echarts.min.js` oder `assets/echarts.vendor-version.txt`
  nach dem Sync Änderungen haben (also nicht committed sind)

## Frontend Einbindung

### 1) Standardfall: automatisch

Wenn im finalen Frontend-HTML mindestens ein Chart-Container mit
`data-echarts-options` vorkommt, bindet das AddOn die Assets automatisch ein:

- `echarts-addon.css` im `<head>`
- `echarts.min.js` und `echarts-addon.js` vor `</body>`

Du musst dann in der Regel nur den Chart-HTML-Output rendern, z. B. in Modul,
Template oder Fragment.

Automatik optional deaktivieren:

Backend: `ECharts -> Einstellungen` und Checkbox
`Frontend-Assets automatisch einbinden` deaktivieren.

Danach bitte die Assets manuell einbinden (siehe Punkt 3).

### 2) Chart im Template/Modul per PHP ausgeben

```php
<?php
use FriendsOfREDAXO\ECharts\ChartRenderer;
use FriendsOfREDAXO\ECharts\PresetFactory;

$rows = [
  ['name' => 'Q1', 'value' => 120],
  ['name' => 'Q2', 'value' => 180],
  ['name' => 'Q3', 'value' => 150],
  ['name' => 'Q4', 'value' => 210],
];

$options = PresetFactory::fromType('bar', $rows, 'Umsatz 2026');
echo ChartRenderer::render($options, 380);
```

### Zusatzoptionen: `_echartsAddon`

Im Options-Array lässt sich unter `_echartsAddon` steuern, was das AddOn vor dem Rendern ergänzt
(der Schlüssel wird vor der Übergabe an ECharts entfernt). Beispiele für alles: Backend → Apache ECharts → Beispiele.

| Schlüssel | Wirkung |
|---|---|
| `table` | CSS-Selektor einer `<table>` im Inhalt: erste Zeile = Reihen, erste Spalte = Kategorien, Zahlen im Format von `numberLocale` bzw. der Seitensprache. Ohne eigene `series` entstehen sie automatisch. Die Tabelle bleibt sichtbar (Alternative ohne JavaScript). |
| `tableSeriesType`, `tableStack`, `tableHorizontal` | `bar`/`line`, gestapelt, liegend – für die automatisch erzeugten Reihen |
| `maps` | Liste von Karten `[['name' => …, 'url' => …]]` – GeoJSON wird geladen und per `echarts.registerMap()` registriert, bevor das Diagramm gezeichnet wird. Kurzform: `ChartRenderer::map('world')` (mitgeliefert) oder `ChartRenderer::map('regionen', rex_url::media('regionen.geo.json'))`. |
| `numberLocale`, `numberFormat` | Zahlen in Tooltip, Werteachsen, Beschriftungen und Datentabelle per `Intl.NumberFormat`, z. B. `'de-DE'` bzw. `['style' => 'percent']` |
| `a11y` | `true` oder `['description' => '…', 'decal' => true]`: ARIA-Beschreibung und Muster (Decals) |
| `dataTable` | `true` oder Beschriftung: aufklappbare Datentabelle unter dem Diagramm |
| `paletteFromCss` | Liste von CSS-Variablen, z. B. `['--brand-1', '--brand-2']` – Farben aus dem Theme |
| `drilldown` | Verschachtelte Diagramme: `['levels' => ['root' => ['title' => …, 'categories' => […], 'values' => […], 'children' => ['a', null, …]], 'a' => [… , 'type' => 'pie']]]`. Ein Klick auf einen Wert mit Unterebene öffnet sie (animiert), eine Pfadleiste aus Knöpfen über dem Diagramm führt zurück. Optional `root`, `type`, `pathLabel`, `showRootPath`. |
| `views`, `viewsLabel` | Mehrere Ansichten derselben Daten mit Umschaltknöpfen: `[['label' => 'Karte', 'option' => […]], ['label' => 'Rangliste', 'option' => […]]]`. In `option` steht nur der Unterschied zu den gemeinsamen Optionen. Gleiche Namen der Datenpunkte, gleiche Reihen-`id` und `universalTransition` ergeben einen animierten Übergang (Morph). |
| `startInViewport` | Animation erst, wenn das Diagramm sichtbar wird |
| `renderer` | `'svg'` statt Canvas |

Bei „Bewegung reduzieren“ (`prefers-reduced-motion`) im Betriebssystem werden alle Diagramme ohne Animation gezeichnet.

```php
<?php
use FriendsOfREDAXO\ECharts\ChartRenderer;

// Weltkarte, Länder per ISO-Code (Eigenschaften der Karte: name, name_de, iso3)
echo ChartRenderer::render([
    '_echartsAddon' => ['maps' => [ChartRenderer::map('world')], 'dataTable' => true],
    'tooltip' => ['trigger' => 'item'],
    'visualMap' => ['min' => 0, 'max' => 100],
    'series' => [['type' => 'map', 'map' => 'world', 'nameProperty' => 'iso3', 'data' => [
        ['name' => 'BRA', 'value' => 87, 'tooltip' => 'Brasilien'],
        ['name' => 'IDN', 'value' => 71, 'tooltip' => 'Indonesien'],
    ]]],
], 460);
```

### Kennzahl-Kacheln

```php
<?php
use FriendsOfREDAXO\ECharts\ChartRenderer;

echo '<div class="rex-echarts-metrics">';
echo ChartRenderer::metric('Besuche', 48210, ['Jul' => 39100, 'Aug' => 41250, 'Sep' => 48210]);
echo ChartRenderer::metric('Ø Antwortzeit', 3.4, $verlauf, ['unit' => 'h', 'decimals' => 1, 'invert' => true]);
echo '</div>';
```

Einstellungen: `unit`, `decimals`, `previous` (Vorwert, sonst vorletzter Verlaufswert), `color`, `invert` (sinkend = gut), `locale`, `height`.
Farben per CSS-Variablen `--rex-echarts-metric-*` anpassbar.

### Rechte

| Recht | Sieht |
|---|---|
| `echarts[]` | die Seite **Beispiele** – Diagramme mit einfachen Beschreibungen, ohne Code (z. B. für Redakteure, zum Stöbern) |
| `echarts[developer]` | zusätzlich Code und technische Hinweise zu jedem Beispiel, den Abschnitt **Für Entwickler** (PHP-API, YForm, GeoJSON-Karten) und das **Readme** |
| Admin | alles, dazu die **Einstellungen** und die optionalen Demo-Daten |

### 3) Manueller Asset-Fallback (nur falls nötig)

Nur verwenden, wenn der normale OUTPUT_FILTER bei dir nicht greift
(Spezial-Response, eigenes Rendering ohne `</head>`/`</body>` etc.) oder wenn
die Automatik per Config deaktiviert wurde.

```php
<?php
$addon = rex_addon::get('echarts');
echo '<link rel="stylesheet" href="' . $addon->getAssetsUrl('echarts-addon.css') . '">';
echo '<script defer src="' . $addon->getAssetsUrl('echarts.min.js') . '"></script>';
echo '<script defer src="' . $addon->getAssetsUrl('echarts-addon.js') . '"></script>';
```

## Manuelle Daten (Builder)

Interaktive Eingabe (Repeater):

- Datenpunkte als Liste mit `Label`, `Wert`, optional `Link (smart_link)`, optional `Tooltip`
- Farbe optional direkt pro Datenpunkt (Color-Picker)
- Optionale globale Standardfarbe als Fallback

CSV als dritte Eingabevariante:

- Datenquelle auf `CSV` stellen
- CSV-Inhalt einfügen (mit oder ohne Header)
- Trennzeichen wählen (`,`, `;`, `Tab`)
- Optional: Header aktivieren/deaktivieren

Empfohlene Header-Spalten:

- `label`, `value`, `link`, `tooltip`, `color`, `has_link`, `has_color`

Beispiel:

```csv
label,value,tooltip,color,has_color
Q1,120,Start,#111111,1
Q2,180,Wachstum,,0
```

Globale Optionen liegen im Modal `Einstellungen & Globals`:

- globale Standardfarbe
- Anzeigeoptionen (Legende, Tooltip, Labels, Grid)
- YForm-Quellfelder
- JSON-Override

Priorität der Farben:

- Datenpunkt-Farbe überschreibt alles
- Wenn keine Datenpunkt-Farbe gesetzt ist, wird die globale Standardfarbe genutzt
- Wenn auch diese leer ist, greift die automatische Default-Palette

Sichtbarkeit im Builder (conditional fields):

- Bei `Datenquelle = Manuell` werden nur manuelle Daten-/Farbfelder angezeigt
- Bei `Datenquelle = YForm` werden nur YForm-Felder angezeigt

Link-Regeln:

- SmartLink im Repeater unterstützt alle Typen: `intern`, `url`, `media`, `mail`, `tel`, `yform`
- SmartLink-Optionen werden berücksichtigt (z. B. PDF.js bei Media-PDF)
- Externe Links werden im neuen Tab geöffnet, interne im selben Tab

Beim Klick auf den Datenpunkt wird der Link geöffnet, wenn einer gesetzt ist.
Tooltip-Text wird angezeigt, wenn eine Tooltip-Spalte befüllt ist.

## Modul-Output Beispiel

```php
<?php
use FriendsOfREDAXO\ECharts\ChartRenderer;
use FriendsOfREDAXO\ECharts\PresetFactory;

$rows = [
  ['name' => 'Jan', 'value' => 120],
  ['name' => 'Feb', 'value' => 160],
  ['name' => 'Mär', 'value' => 185],
];

echo ChartRenderer::render(
  PresetFactory::fromType('line', $rows, 'Umsatztrend'),
  360
);
```

## YForm-Value

Definition:

`value|echarts_option|name|label|[height]|[required]|[notice]`

Beispiel:

`value|echarts_option|chart_json|Chart JSON|360|1|Bitte gültiges JSON eintragen`

## Builder

Elementname: `ECharts`

Wichtige Felder:

- Chart-Typ
- Höhe
- Datenquelle (manuell oder YForm)
- JSON-Override (`echarts_option`-Feldtyp)

## Optionale Demo-Daten (YForm)

Im Backend unter Demo kann eine optionale Beispieltabelle angelegt werden:

- Tabelle: `rex_echarts_demo_data`
- Felder für Builder-YForm-Quelle: `name` (Label), `value` (Wert)

Wichtig: Die Demo-Daten sind bewusst optional und jederzeit wieder entfernbar.
Über den Button „Demo-Daten entfernen“ wird die Tabelle komplett gelöscht.

## Hinweis

Das AddOn nutzt eine lokale `echarts.min.js` im Addon-Asset-Ordner.

## Lizenz

AddOn-Lizenz:

- MIT
- siehe `LICENSE.md`

Vendor (Apache ECharts):

- Projekt: https://echarts.apache.org/
- Lizenz: Apache License 2.0
- Lizenztext: https://www.apache.org/licenses/LICENSE-2.0

Weltkarte `assets/maps/world.geo.json`:

- Natural Earth 1:110m Admin 0 – Countries (gemeinfrei), https://www.naturalearthdata.com
- reduziert auf die Eigenschaften `name`, `name_de`, `iso3`, Koordinaten auf 2 Nachkommastellen, ohne Antarktis
