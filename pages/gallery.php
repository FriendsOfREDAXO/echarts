<?php

/**
 * Galerie: allgemeine Bausteine für Websites und Backend-Dashboards – jeweils Diagramm + kopierbarer Code.
 * Beispieldaten sind frei erfunden.
 */

use FriendsOfREDAXO\ECharts\ChartRenderer;

$isDe = rex_i18n::getLanguage() === 'de';
$t = static fn (string $de, string $en): string => $isDe ? $de : $en;
$intl = $isDe ? 'de-DE' : 'en-GB';
$num = static fn (float $n, int $d = 0): string => number_format($n, $d, $isDe ? ',' : '.', $isDe ? '.' : ',');
$developer = rex::getUser()?->hasPerm('echarts[developer]') ?? false;
$palette = ['--echarts-gallery-1', '--echarts-gallery-2', '--echarts-gallery-3', '--echarts-gallery-4', '--echarts-gallery-5', '--echarts-gallery-6'];

/** PHP-Quelltext eines Arrays (kurze Arrays einzeilig) */
$export = static function (mixed $value, int $level = 0) use (&$export): string {
    if (!is_array($value)) {
        return null === $value ? 'null' : var_export($value, true);
    }
    if ([] === $value) {
        return '[]';
    }
    $list = array_is_list($value);
    $items = [];
    foreach ($value as $key => $item) {
        $items[] = ($list ? '' : var_export($key, true) . ' => ') . $export($item, $level + 1);
    }
    $inline = '[' . implode(', ', $items) . ']';
    if (strlen($inline) <= 100 && !str_contains($inline, "\n")) {
        return $inline;
    }
    $pad = str_repeat('    ', $level);

    return "[\n" . $pad . '    ' . implode(",\n" . $pad . '    ', $items) . ",\n" . $pad . ']';
};
$code = static fn (array $options, int|string $height, string $before = '', string $var = '$options'): string => "<?php\nuse FriendsOfREDAXO\\ECharts\\ChartRenderer;\n\n" . $before
    . $var . ' = ' . (string) preg_replace("/\\[\\s*'name' => '([^']+)',\\s*'url' => '[^']*',?\\s*\\]/", "ChartRenderer::map('$1')", $export($options))
    . ";\n\necho ChartRenderer::render(" . $var . ', ' . var_export($height, true) . ');';

$show = static function (string $key, string $html, string $phpCode) use ($developer): void {
    echo '<div class="panel panel-default" id="gallery-' . rex_escape($key) . '">';
    echo '<div class="panel-heading"><h3 class="panel-title">' . rex_i18n::msg('echarts_gallery_' . $key . '_title') . '</h3></div>';
    echo '<div class="panel-body">';
    echo '<p class="text-muted">' . rex_i18n::rawMsg('echarts_gallery_' . $key . '_desc') . '</p>';
    if (!$developer) {
        echo $html . '</div></div>';

        return;
    }
    echo '<p class="text-muted small">' . rex_i18n::rawMsg('echarts_gallery_' . $key . '_dev') . '</p>';
    echo '<div class="row"><div class="col-lg-7">' . $html . '</div>';
    echo '<div class="col-lg-5"><pre>' . rex_escape($phpCode) . '</pre></div></div>';
    echo '</div></div>';
};

$years = ['2021', '2022', '2023', '2024', '2025', '2026'];
$regions = [$t('Nord', 'North'), $t('Süd', 'South'), $t('West', 'West')];
$regionValues = [
    [1240, 1385, 1510, 1490, 1720, 1865],
    [980, 1050, 1190, 1305, 1420, 1610],
    [640, 720, 705, 860, 940, 1015],
];

echo '<div class="echarts-gallery">';
echo '<div class="alert alert-info">' . rex_i18n::rawMsg($developer ? 'echarts_gallery_intro' : 'echarts_gallery_intro_editor') . '</div>';

$sections = [
    'table' => 'echarts_gallery_table_title',
    'stacked' => 'echarts_gallery_stacked_title',
    'a11y' => 'echarts_gallery_a11y_title',
    'regionmap' => 'echarts_gallery_regionmap_title',
    'worldmap' => 'echarts_gallery_worldmap_title',
    'morph' => 'echarts_gallery_morph_title',
    'metrics' => 'echarts_gallery_metrics_title',
    'calendar' => 'echarts_gallery_calendar_title',
    'ranking' => 'echarts_gallery_ranking_title',
    'progress' => 'echarts_gallery_progress_title',
    'hierarchy' => 'echarts_gallery_hierarchy_title',
    'drilldown' => 'echarts_gallery_drilldown_title',
    'sankey' => 'echarts_gallery_sankey_title',
    'responsive' => 'echarts_gallery_responsive_title',
];
echo '<ul class="list-inline">';
foreach ($sections as $key => $msg) {
    echo '<li><a href="#gallery-' . $key . '">' . rex_i18n::msg($msg) . '</a></li>';
}
if ($developer) {
    echo '<li><a href="#echarts-developer"><strong>' . rex_i18n::msg('echarts_developer_title') . '</strong></a></li>';
}
echo '</ul>';

/* 1 – Tabelle → Diagramm ------------------------------------------------------------------- */
$tableHtml = '<table class="table table-condensed" id="echarts-gallery-table"><caption>' . rex_escape($t('Projekte je Region', 'Projects by region')) . '</caption>'
    . '<thead><tr><th scope="col">' . rex_escape($t('Jahr', 'Year')) . '</th>';
foreach ($regions as $region) {
    $tableHtml .= '<th scope="col">' . rex_escape($region) . '</th>';
}
$tableHtml .= '</tr></thead><tbody>';
foreach ($years as $i => $year) {
    $tableHtml .= '<tr><th scope="row">' . $year . '</th>';
    foreach ($regionValues as $values) {
        $tableHtml .= '<td>' . $num($values[$i]) . '</td>';
    }
    $tableHtml .= '</tr>';
}
$tableHtml .= '</tbody></table>';
$tableOptions = [
    '_echartsAddon' => ['table' => '#echarts-gallery-table', 'tableSeriesType' => 'bar', 'numberLocale' => $intl, 'paletteFromCss' => $palette],
    'title' => ['text' => $t('Projekte je Region', 'Projects by region')],
    'legend' => ['bottom' => 0],
    'grid' => ['containLabel' => true, 'bottom' => 40],
];
$show(
    'table',
    ChartRenderer::render($tableOptions, 340) . '<details><summary>' . rex_escape($t('Quelltabelle', 'Source table')) . '</summary>' . $tableHtml . '</details>',
    $code($tableOptions, 340, "// " . $t('Tabelle im Inhalt, z. B. aus dem Editor', 'Table in the content, e.g. from the editor') . ":\n// <table id=\"echarts-gallery-table\"> <thead><tr><th>Jahr</th><th>Nord</th>…</tr></thead> <tbody>…</tbody> </table>\n\n")
);

/* 2 – Gestapelt und gruppiert ------------------------------------------------------------------ */
$totals = array_map(static fn (int $i): int => $regionValues[0][$i] + $regionValues[1][$i] + $regionValues[2][$i], array_keys($years));
$stackedOptions = [
    '_echartsAddon' => ['numberLocale' => $intl, 'paletteFromCss' => $palette],
    'title' => ['text' => $t('Gestapelt mit Summe', 'Stacked with total')],
    'tooltip' => ['trigger' => 'axis'],
    'legend' => ['bottom' => 0],
    'grid' => ['containLabel' => true, 'bottom' => 40],
    'xAxis' => ['type' => 'category', 'boundaryGap' => false, 'data' => $years],
    'yAxis' => ['type' => 'value'],
    'series' => array_merge(array_map(static fn (string $name, array $data): array => [
        'name' => $name, 'type' => 'line', 'stack' => 'total', 'areaStyle' => ['opacity' => 0.6], 'symbol' => 'none', 'data' => $data,
    ], $regions, $regionValues), [[
        'name' => $t('Summe', 'Total'), 'type' => 'line', 'data' => $totals, 'symbolSize' => 6,
        'lineStyle' => ['type' => 'dashed', 'color' => '#555'], 'itemStyle' => ['color' => '#555'],
        'label' => ['show' => true, 'position' => 'top', 'fontWeight' => 'bold'],
    ]]),
];
$groupedOptions = [
    '_echartsAddon' => ['numberLocale' => $intl, 'paletteFromCss' => $palette],
    'title' => ['text' => $t('Gruppiert zum Vergleich', 'Grouped for comparison')],
    'tooltip' => ['trigger' => 'axis', 'axisPointer' => ['type' => 'shadow']],
    'legend' => ['bottom' => 0],
    'grid' => ['containLabel' => true, 'bottom' => 40],
    'xAxis' => ['type' => 'category', 'data' => array_slice($years, -3)],
    'yAxis' => ['type' => 'value'],
    'series' => array_map(static fn (string $name, array $data): array => [
        'name' => $name, 'type' => 'bar', 'barGap' => '10%', 'data' => array_slice($data, -3),
        'label' => ['show' => true, 'position' => 'insideBottom', 'rotate' => 90, 'align' => 'left', 'verticalAlign' => 'middle', 'distance' => 8, 'color' => '#fff', 'fontSize' => 11],
    ], $regions, $regionValues),
];
$show(
    'stacked',
    '<div class="echarts-gallery-pair">' . ChartRenderer::render($stackedOptions, 340) . ChartRenderer::render($groupedOptions, 340) . '</div>',
    $code($stackedOptions, 340)
);

/* 3 – Barrierefreiheit ------------------------------------------------------------------------- */
$a11yOptions = [
    '_echartsAddon' => [
        'a11y' => ['description' => $t(
            'Säulendiagramm: Anfragen je Kanal im Jahr 2026. Am meisten über das Kontaktformular (4.210), am wenigsten per Post (380).',
            'Column chart: requests per channel in 2026. Most via the contact form (4,210), fewest by post (380).'
        )],
        'dataTable' => $t('Daten als Tabelle', 'Data as table'),
        'numberLocale' => $intl,
        'paletteFromCss' => $palette,
    ],
    'title' => ['text' => $t('Anfragen je Kanal 2026', 'Requests per channel 2026')],
    'tooltip' => ['trigger' => 'axis', 'axisPointer' => ['type' => 'shadow']],
    'grid' => ['containLabel' => true],
    'xAxis' => ['type' => 'category', 'data' => [$t('Formular', 'Form'), 'E-Mail', $t('Telefon', 'Phone'), 'Chat', $t('Post', 'Post')]],
    'yAxis' => ['type' => 'value'],
    'series' => [
        ['name' => $t('Erledigt', 'Resolved'), 'type' => 'bar', 'stack' => 'a', 'data' => [3890, 2410, 1690, 1120, 350]],
        ['name' => $t('Offen', 'Open'), 'type' => 'bar', 'stack' => 'a', 'data' => [320, 190, 160, 60, 30]],
    ],
    'legend' => ['bottom' => 0],
];
$show('a11y', ChartRenderer::render($a11yOptions, 340), $code($a11yOptions, 340));

/* 4 – Regionenkarte mit eigener GeoJSON ------------------------------------------------------- */
$stateValues = [
    'Baden-Württemberg' => 48, 'Bayern' => 61, 'Berlin' => 22, 'Brandenburg' => 14, 'Bremen' => 5, 'Hamburg' => 11,
    'Hessen' => 33, 'Mecklenburg-Vorpommern' => 9, 'Niedersachsen' => 37, 'Nordrhein-Westfalen' => 72, 'Rheinland-Pfalz' => 19,
    'Saarland' => 6, 'Sachsen' => 24, 'Sachsen-Anhalt' => 12, 'Schleswig-Holstein' => 15, 'Thüringen' => 13,
];
$places = [
    ['name' => 'Hamburg', 'value' => [9.99, 53.55, 12]],
    ['name' => 'Berlin', 'value' => [13.40, 52.52, 18]],
    ['name' => 'Köln', 'value' => [6.96, 50.94, 9]],
    ['name' => 'Frankfurt am Main', 'value' => [8.68, 50.11, 7]],
    ['name' => 'München', 'value' => [11.58, 48.14, 15]],
];
$regionMapOptions = [
    '_echartsAddon' => ['maps' => [ChartRenderer::map('de-bundeslaender')], 'numberLocale' => $intl],
    'title' => ['text' => $t('Einrichtungen je Bundesland', 'Facilities per state')],
    'tooltip' => ['trigger' => 'item'],
    'visualMap' => ['min' => 0, 'max' => 80, 'left' => 0, 'bottom' => 10, 'calculable' => true, 'seriesIndex' => 0, 'inRange' => ['color' => ['#e8f1fa', '#0072b2']]],
    'geo' => ['map' => 'de-bundeslaender', 'roam' => true, 'layoutCenter' => ['50%', '57%'], 'layoutSize' => '86%',
        'itemStyle' => ['borderColor' => '#fff'], 'emphasis' => ['itemStyle' => ['areaColor' => '#e69f00']]],
    'series' => [
        ['name' => $t('Einrichtungen', 'Facilities'), 'type' => 'map', 'geoIndex' => 0,
            'data' => array_map(static fn (string $name, int $value): array => ['name' => $name, 'value' => $value], array_keys($stateValues), $stateValues)],
        ['name' => $t('Standorte', 'Locations'), 'type' => 'scatter', 'coordinateSystem' => 'geo', 'symbolSize' => 12,
            'itemStyle' => ['color' => '#d55e00', 'borderColor' => '#fff', 'borderWidth' => 1.5], 'encode' => ['tooltip' => 2],
            'data' => $places],
    ],
];
$show(
    'regionmap',
    ChartRenderer::render($regionMapOptions, 520),
    $code($regionMapOptions, 520, '// ' . $t('Eigene Datei', 'Own file') . ": ChartRenderer::map('regionen', rex_url::media('regionen.geo.json'))\n// " . $t('Zuordnung per ID statt Name', 'Match by ID instead of name') . ": 'geo' => ['map' => 'regionen', 'nameProperty' => 'id']\n\n")
);

/* 5 – Weltkarte -------------------------------------------------------------------------------- */
$countries = [
    'BRA' => [$t('Brasilien', 'Brazil'), 87], 'COD' => [$t('DR Kongo', 'DR Congo'), 64], 'IDN' => [$t('Indonesien', 'Indonesia'), 71],
    'PER' => ['Peru', 38], 'COL' => [$t('Kolumbien', 'Colombia'), 45], 'MEX' => [$t('Mexiko', 'Mexico'), 29], 'GHA' => ['Ghana', 21],
    'KEN' => [$t('Kenia', 'Kenya'), 17], 'VNM' => ['Vietnam', 26], 'MYS' => [$t('Malaysia', 'Malaysia'), 19], 'IND' => [$t('Indien', 'India'), 33],
    'PNG' => [$t('Papua-Neuguinea', 'Papua New Guinea'), 14], 'ECU' => ['Ecuador', 16], 'CMR' => [$t('Kamerun', 'Cameroon'), 12],
];
$worldOptions = [
    '_echartsAddon' => ['maps' => [ChartRenderer::map('world')]],
    'title' => ['text' => $t('Projekte je Land', 'Projects per country')],
    'tooltip' => ['trigger' => 'item'],
    'visualMap' => ['min' => 0, 'max' => 90, 'left' => 0, 'bottom' => 10, 'text' => [$t('viele', 'many'), $t('wenige', 'few')], 'inRange' => ['color' => ['#d9f0e3', '#009e73', '#00563b']]],
    'series' => [[
        'name' => $t('Projekte', 'Projects'), 'type' => 'map', 'map' => 'world', 'nameProperty' => 'iso3', 'roam' => true,
        'itemStyle' => ['areaColor' => '#eef0f2', 'borderColor' => '#fff', 'borderWidth' => 0.5],
        'emphasis' => ['label' => ['show' => false], 'itemStyle' => ['areaColor' => '#e69f00']],
        'data' => array_map(static fn (string $iso, array $c): array => ['name' => $iso, 'value' => $c[1], 'tooltip' => rex_escape($c[0])], array_keys($countries), $countries),
    ]],
];
$show('worldmap', ChartRenderer::render($worldOptions, 460), $code($worldOptions, 460));

/* 5b – Karte ↔ Rangliste (Morph) ------------------------------------------------------------------ */
$sorted = $stateValues;
asort($sorted);
$morphItems = array_map(static fn (string $name, int $value): array => ['name' => $name, 'value' => $value], array_keys($sorted), $sorted);
$morphOptions = [
    '_echartsAddon' => [
        'maps' => [ChartRenderer::map('de-bundeslaender')],
        'numberLocale' => $intl,
        'viewsLabel' => $t('Darstellung', 'View'),
        'views' => [
            ['label' => $t('Karte', 'Map'), 'option' => [
                'series' => [['id' => 'values', 'type' => 'map', 'map' => 'de-bundeslaender', 'roam' => false,
                    'layoutCenter' => ['50%', '55%'], 'layoutSize' => '90%', 'animationDurationUpdate' => 1000, 'universalTransition' => true,
                    'itemStyle' => ['borderColor' => '#fff'], 'emphasis' => ['label' => ['show' => false], 'itemStyle' => ['areaColor' => '#e69f00']],
                    'data' => $morphItems]],
            ]],
            ['label' => $t('Rangliste', 'Ranking'), 'option' => [
                'grid' => ['left' => 10, 'right' => 40, 'top' => 50, 'bottom' => 10, 'containLabel' => true],
                'xAxis' => ['type' => 'value'],
                'yAxis' => ['type' => 'category', 'data' => array_keys($sorted), 'axisLabel' => ['interval' => 0]],
                'series' => [['id' => 'values', 'type' => 'bar', 'animationDurationUpdate' => 1000, 'universalTransition' => true,
                    'label' => ['show' => true, 'position' => 'right'], 'data' => $morphItems]],
            ]],
        ],
    ],
    'title' => ['text' => $t('Einrichtungen je Bundesland', 'Facilities per state')],
    'tooltip' => ['trigger' => 'item'],
    'visualMap' => ['min' => 0, 'max' => 80, 'right' => 10, 'bottom' => 10, 'orient' => 'vertical', 'calculable' => false, 'seriesIndex' => 0,
        'inRange' => ['color' => ['#c6dbef', '#0072b2']]],
];
$show('morph', ChartRenderer::render($morphOptions, 520), $code($morphOptions, 520, '// ' . $t('Gleiche Namen + gleiche Reihen-ID + universalTransition = animierter Übergang', 'Same names + same series ID + universalTransition = animated transition') . "\n\n"));

/* 6 – Kennzahl-Kacheln --------------------------------------------------------------------------- */
$months = $isDe ? ['Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'] : ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$metrics = [
    [$t('Besuche', 'Visits'), 48210, [39100, 41250, 40380, 44900, 45120, 48210], ['color' => '#0072b2']],
    [$t('Neue Anmeldungen', 'New sign-ups'), 312, [240, 266, 301, 288, 295, 312], ['color' => '#009e73']],
    [$t('Ø Antwortzeit', 'Avg. response time'), 3.4, [4.8, 4.5, 4.1, 3.9, 3.6, 3.4], ['unit' => 'h', 'decimals' => 1, 'invert' => true, 'color' => '#e69f00']],
    [$t('Fehlerseiten', 'Error pages'), 57, [31, 28, 35, 30, 33, 57], ['invert' => true, 'color' => '#d55e00']],
];
$metricsHtml = '<div class="rex-echarts-metrics">';
foreach ($metrics as [$label, $value, $trend, $settings]) {
    $metricsHtml .= ChartRenderer::metric($label, $value, array_combine($months, $trend), $settings);
}
$metricsHtml .= '</div>';
$show('metrics', $metricsHtml, "<?php\nuse FriendsOfREDAXO\\ECharts\\ChartRenderer;\n\necho '<div class=\"rex-echarts-metrics\">';\necho ChartRenderer::metric('" . $t('Besuche', 'Visits') . "', 48210, ['Jul' => 39100, 'Aug' => 41250, 'Sep' => 40380, '" . $months[3] . "' => 44900, 'Nov' => 45120, '" . $months[5] . "' => 48210]);\necho ChartRenderer::metric('" . $t('Ø Antwortzeit', 'Avg. response time') . "', 3.4, \$trend, [\n    'unit' => 'h',\n    'decimals' => 1,\n    'invert' => true,   // " . $t('sinkend = gut', 'falling = good') . "\n    'color' => '#e69f00',\n]);\necho '</div>';\n\n// " . $t('Ohne Verlauf: Vorwert für die Veränderung', 'Without trend: previous value for the change') . "\necho ChartRenderer::metric('" . $t('Mitglieder', 'Members') . "', 904, [], ['previous' => 871]);");

/* 7 – Kalender-Heatmap -------------------------------------------------------------------------- */
$year = (int) date('Y');
$calendarData = [];
for ($day = new DateTimeImmutable($year . '-01-01'); (int) $day->format('Y') === $year; $day = $day->modify('+1 day')) {
    $n = (int) $day->format('z');
    $weekend = (int) $day->format('N') >= 6;
    $calendarData[] = [$day->format('Y-m-d'), max(0, (int) round(6 + 4 * sin($n / 9) + ($n * 7 % 5) - ($weekend ? 6 : 0)))];
}
$calendarOptions = [
    'title' => ['text' => $t('Termine je Tag', 'Events per day') . ' ' . $year],
    'tooltip' => ['position' => 'top'],
    'visualMap' => ['type' => 'piecewise', 'orient' => 'horizontal', 'left' => 'center', 'bottom' => 0, 'pieces' => [
        ['min' => 0, 'max' => 0, 'label' => '0', 'color' => '#eef2f6'], ['min' => 1, 'max' => 4, 'label' => '1–4', 'color' => '#c6dbef'],
        ['min' => 5, 'max' => 8, 'label' => '5–8', 'color' => '#6baed6'], ['min' => 9, 'max' => 12, 'label' => '9–12', 'color' => '#2171b5'],
        ['min' => 13, 'label' => '13+', 'color' => '#08306b'],
    ]],
    'calendar' => [
        'top' => 80, 'left' => 40, 'right' => 10, 'cellSize' => ['auto', 15], 'range' => (string) $year,
        'itemStyle' => ['borderWidth' => 2, 'borderColor' => '#fff'], 'splitLine' => ['show' => false], 'yearLabel' => ['show' => false],
        'dayLabel' => ['firstDay' => 1, 'nameMap' => $isDe ? ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'] : 'EN'],
        'monthLabel' => ['nameMap' => $isDe ? ['Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'] : 'EN'],
    ],
    'series' => [['type' => 'heatmap', 'coordinateSystem' => 'calendar', 'data' => $calendarData]],
];
$calendarCodeOptions = $calendarOptions;
$calendarCodeOptions['series'][0]['data'] = '__DATA__';
$show('calendar', ChartRenderer::render($calendarOptions, 270), str_replace("'__DATA__'", '$data', $code(
    $calendarCodeOptions,
    270,
    '// ' . $t('Ein Eintrag je Tag: [Datum, Wert], z. B. aus einer YForm-Tabelle', 'One entry per day: [date, value], e.g. from a YForm table') . "\n\$data = [];\nforeach (rex_sql::factory()->getArray('SELECT DATE(start) d, COUNT(*) n FROM rex_events GROUP BY d') as \$row) {\n    \$data[] = [\$row['d'], (int) \$row['n']];\n}\n\n"
)));

/* 8 – Rangliste mit langen Beschriftungen -------------------------------------------------- */
$ranking = $isDe
    ? ['Beratungsstellen für Familien und Alleinerziehende' => 412, 'Kinder- und Jugendhilfeeinrichtungen' => 388, 'Weiterbildung und Qualifizierung' => 301,
        'Barrierefreiheit im öffentlichen Raum' => 276, 'Ehrenamtliche Initiativen im ländlichen Raum' => 233, 'Digitalisierung der Verwaltung' => 190,
        'Gesundheitsförderung und Prävention' => 162, 'Kultur' => 98]
    : ['Counselling services for families and single parents' => 412, 'Child and youth welfare facilities' => 388, 'Further education and training' => 301,
        'Accessibility in public spaces' => 276, 'Volunteer initiatives in rural areas' => 233, 'Digitalisation of public administration' => 190,
        'Health promotion and prevention' => 162, 'Culture' => 98];
arsort($ranking);
$rankingOptions = [
    '_echartsAddon' => ['numberLocale' => $intl],
    'title' => ['text' => $t('Anfragen je Thema', 'Requests per topic')],
    'tooltip' => ['trigger' => 'axis', 'axisPointer' => ['type' => 'shadow']],
    'grid' => ['left' => 10, 'right' => 50, 'containLabel' => true],
    'xAxis' => ['type' => 'value', 'show' => false],
    'yAxis' => ['type' => 'category', 'inverse' => true, 'data' => array_keys($ranking),
        'axisLabel' => ['width' => 190, 'overflow' => 'break', 'lineHeight' => 14], 'axisTick' => ['show' => false]],
    'series' => [['name' => $t('Anfragen', 'Requests'), 'type' => 'bar', 'data' => array_values($ranking), 'barMaxWidth' => 22,
        'itemStyle' => ['color' => '#0072b2', 'borderRadius' => [0, 3, 3, 0]], 'label' => ['show' => true, 'position' => 'right']]],
];
$show('ranking', ChartRenderer::render($rankingOptions, 420), $code($rankingOptions, 420, '// ' . $t('Sortieren in PHP, z. B. arsort($werte)', 'Sort in PHP, e.g. arsort($values)') . "\n\n"));

/* 9 – Donut mit Summe, Fortschritt -------------------------------------------------------------- */
$shares = [[$t('Online', 'Online'), 1840], [$t('Vor Ort', 'On site'), 1220], [$t('Telefon', 'Phone'), 640], [$t('Sonstige', 'Other'), 210]];
$sum = array_sum(array_column($shares, 1));
$donutOptions = [
    '_echartsAddon' => ['numberLocale' => $intl, 'paletteFromCss' => $palette],
    'title' => ['text' => $num($sum), 'subtext' => $t('Teilnahmen gesamt', 'Total participations'), 'left' => 'center', 'top' => '38%',
        'textStyle' => ['fontSize' => 26, 'fontWeight' => 'bold'], 'subtextStyle' => ['fontSize' => 12]],
    'tooltip' => ['trigger' => 'item'],
    'legend' => ['bottom' => 0],
    'series' => [['type' => 'pie', 'radius' => ['52%', '74%'], 'center' => ['50%', '45%'], 'avoidLabelOverlap' => true,
        'itemStyle' => ['borderColor' => '#fff', 'borderWidth' => 2], 'label' => ['show' => false],
        'data' => array_map(static fn (array $s): array => ['name' => $s[0], 'value' => $s[1]], $shares)]],
];
$ringOptions = [
    'title' => ['text' => $t('Zielerreichung', 'Target attainment'), 'left' => 'center'],
    'series' => [[
        'type' => 'gauge', 'startAngle' => 90, 'endAngle' => -270, 'min' => 0, 'max' => 100, 'radius' => '75%', 'center' => ['50%', '55%'],
        'pointer' => ['show' => false], 'progress' => ['show' => true, 'roundCap' => true, 'width' => 16, 'itemStyle' => ['color' => '#009e73']],
        'axisLine' => ['lineStyle' => ['width' => 16, 'color' => [[1, '#e6ebef']]]], 'splitLine' => ['show' => false], 'axisTick' => ['show' => false], 'axisLabel' => ['show' => false],
        'detail' => ['valueAnimation' => true, 'offsetCenter' => [0, 0], 'fontSize' => 28, 'fontWeight' => 'bold', 'formatter' => '{value} %'],
        'data' => [['value' => 73, 'name' => '']],
    ]],
];
$goals = [[$t('Anmeldungen', 'Sign-ups'), 92], [$t('Veranstaltungen', 'Events'), 64], [$t('Rückmeldungen', 'Feedback'), 41]];
$barProgressOptions = [
    'title' => ['text' => $t('Fortschritt je Ziel', 'Progress per goal')],
    'grid' => ['left' => 10, 'right' => 50, 'top' => 50, 'bottom' => 10, 'containLabel' => true],
    'xAxis' => ['type' => 'value', 'max' => 100, 'show' => false],
    'yAxis' => ['type' => 'category', 'inverse' => true, 'data' => array_column($goals, 0), 'axisLine' => ['show' => false], 'axisTick' => ['show' => false]],
    'series' => [['type' => 'bar', 'data' => array_column($goals, 1), 'barWidth' => 14, 'showBackground' => true,
        'backgroundStyle' => ['color' => '#e6ebef', 'borderRadius' => 7], 'itemStyle' => ['color' => '#0072b2', 'borderRadius' => 7],
        'label' => ['show' => true, 'position' => 'right', 'formatter' => '{c} %']]],
];
$show(
    'progress',
    '<div class="echarts-gallery-pair">' . ChartRenderer::render($donutOptions, 300) . ChartRenderer::render($ringOptions, 300) . '</div>' . ChartRenderer::render($barProgressOptions, 200),
    $code($donutOptions, 300) . "\n\n// " . $t('Ring statt Tacho', 'Ring instead of speedometer') . ":\n\$ring = " . $export($ringOptions['series'][0]) . ';'
);

/* 10 – Hierarchien: Treemap und Sunburst ----------------------------------------------------- */
$tree = [
    ['name' => $t('Bildung', 'Education'), 'children' => [['name' => $t('Schulen', 'Schools'), 'value' => 42], ['name' => $t('Weiterbildung', 'Further training'), 'value' => 27], ['name' => $t('Bibliotheken', 'Libraries'), 'value' => 11]]],
    ['name' => $t('Soziales', 'Social'), 'children' => [['name' => $t('Familien', 'Families'), 'value' => 36], ['name' => $t('Senioren', 'Seniors'), 'value' => 22], ['name' => $t('Jugend', 'Youth'), 'value' => 31]]],
    ['name' => $t('Umwelt', 'Environment'), 'children' => [['name' => $t('Wald', 'Forest'), 'value' => 24], ['name' => $t('Wasser', 'Water'), 'value' => 18], ['name' => $t('Klima', 'Climate'), 'value' => 29]]],
    ['name' => $t('Kultur', 'Culture'), 'children' => [['name' => $t('Museen', 'Museums'), 'value' => 14], ['name' => $t('Musik', 'Music'), 'value' => 9]]],
];
$treemapOptions = [
    '_echartsAddon' => ['paletteFromCss' => $palette],
    'title' => ['text' => 'Treemap'],
    'tooltip' => ['trigger' => 'item'],
    'series' => [['type' => 'treemap', 'name' => $t('Alle Bereiche', 'All areas'), 'top' => 40, 'roam' => false, 'nodeClick' => 'zoomToNode',
        'breadcrumb' => ['bottom' => 0], 'upperLabel' => ['show' => true, 'height' => 22, 'color' => '#1f2933', 'fontWeight' => 'bold'],
        'levels' => [['itemStyle' => ['borderWidth' => 0, 'gapWidth' => 4]], ['itemStyle' => ['gapWidth' => 1, 'borderColorSaturation' => 0.6]]],
        'data' => $tree]],
];
$sunburstOptions = [
    '_echartsAddon' => ['paletteFromCss' => $palette],
    'title' => ['text' => 'Sunburst'],
    'tooltip' => ['trigger' => 'item'],
    'series' => [['type' => 'sunburst', 'radius' => ['15%', '90%'], 'center' => ['50%', '55%'], 'sort' => 'desc',
        'itemStyle' => ['borderColor' => '#fff', 'borderWidth' => 2], 'label' => ['rotate' => 'radial', 'fontSize' => 11],
        'levels' => [[], ['label' => ['rotate' => 0, 'fontWeight' => 'bold']], ['label' => ['align' => 'right', 'minAngle' => 12]]],
        'data' => $tree]],
];
$show(
    'hierarchy',
    '<div class="echarts-gallery-pair">' . ChartRenderer::render($treemapOptions, 380) . ChartRenderer::render($sunburstOptions, 380) . '</div>',
    "<?php\nuse FriendsOfREDAXO\\ECharts\\ChartRenderer;\n\n\$tree = " . $export($tree) . ";\n\n// Treemap\necho ChartRenderer::render(['series' => [['type' => 'treemap', 'data' => \$tree]]], 380);\n// Sunburst\necho ChartRenderer::render(['series' => [['type' => 'sunburst', 'radius' => ['15%', '90%'], 'data' => \$tree]]], 380);"
);

/* 11 – Verschachtelt: per Klick in die Tiefe (Drill-down) ------------------------------------ */
$budget = [
    $t('Bildung', 'Education') => [
        $t('Schulbau', 'School buildings') => [$t('Neubau', 'New build') => 18.4, $t('Sanierung', 'Renovation') => 12.1, $t('Ausstattung', 'Equipment') => 4.3],
        $t('Digitale Schule', 'Digital school') => [$t('Geräte', 'Devices') => 6.2, $t('Netzwerk', 'Network') => 3.8, $t('Fortbildung', 'Training') => 1.9],
        $t('Ganztag', 'All-day care') => [$t('Personal', 'Staff') => 9.7, $t('Verpflegung', 'Catering') => 3.1],
    ],
    $t('Soziales', 'Social') => [
        $t('Familien', 'Families') => [$t('Beratung', 'Counselling') => 7.4, $t('Kinderbetreuung', 'Childcare') => 15.2],
        $t('Senioren', 'Seniors') => [$t('Begegnung', 'Meeting places') => 3.6, $t('Pflegeberatung', 'Care advice') => 4.9],
        $t('Inklusion', 'Inclusion') => [$t('Assistenz', 'Assistance') => 5.8, $t('Barrierefreiheit', 'Accessibility') => 4.4],
    ],
    $t('Umwelt', 'Environment') => [
        $t('Klimaschutz', 'Climate') => [$t('Gebäude', 'Buildings') => 8.9, $t('Mobilität', 'Mobility') => 7.2, $t('Energie', 'Energy') => 6.5],
        $t('Grünflächen', 'Green spaces') => [$t('Parks', 'Parks') => 4.1, $t('Bäume', 'Trees') => 2.7],
    ],
    $t('Kultur', 'Culture') => [
        $t('Bibliotheken', 'Libraries') => [$t('Medien', 'Media') => 2.2, $t('Öffnungszeiten', 'Opening hours') => 1.6],
        $t('Musikschule', 'Music school') => [$t('Unterricht', 'Lessons') => 3.4, $t('Instrumente', 'Instruments') => 0.9],
    ],
];
$sum = static fn (array $node): float => array_sum(array_map(static fn ($v) => is_array($v) ? array_sum($v) : $v, $node));
$levels = ['root' => ['title' => $t('Haushalt 2026 nach Bereich (Mio. €)', 'Budget 2026 by area (€m)'), 'label' => $t('Alle Bereiche', 'All areas'), 'categories' => [], 'values' => [], 'children' => []]];
$i = 0;
foreach ($budget as $area => $programmes) {
    $areaId = 'a' . $i++;
    $levels['root']['categories'][] = $area;
    $levels['root']['values'][] = round($sum($programmes), 1);
    $levels['root']['children'][] = $areaId;
    $levels[$areaId] = ['title' => $area . ': ' . $t('Programme', 'programmes'), 'label' => $area, 'categories' => [], 'values' => [], 'children' => []];
    $j = 0;
    foreach ($programmes as $programme => $measures) {
        $programmeId = $areaId . '-' . $j++;
        $levels[$areaId]['categories'][] = $programme;
        $levels[$areaId]['values'][] = round(array_sum($measures), 1);
        $levels[$areaId]['children'][] = $programmeId;
        $levels[$programmeId] = ['title' => $programme . ': ' . $t('Maßnahmen', 'measures'), 'label' => $programme, 'type' => 'pie',
            'categories' => array_keys($measures), 'values' => array_values($measures)];
    }
}
$drillOptions = [
    '_echartsAddon' => [
        'drilldown' => ['levels' => $levels, 'pathLabel' => $t('Ebene', 'Level'), 'showRootPath' => true],
        'numberLocale' => $intl,
        'numberFormat' => ['minimumFractionDigits' => 1, 'maximumFractionDigits' => 1],
        'paletteFromCss' => $palette,
        'dataTable' => true,
    ],
    'tooltip' => ['trigger' => 'axis'],
    'grid' => ['containLabel' => true, 'top' => 60],
    'xAxis' => ['type' => 'category', 'axisLabel' => ['interval' => 0, 'width' => 90, 'overflow' => 'break']],
    'yAxis' => ['type' => 'value'],
    'series' => [['type' => 'bar', 'barMaxWidth' => 60, 'colorBy' => 'data', 'itemStyle' => ['borderRadius' => [4, 4, 0, 0]], 'label' => ['show' => true, 'position' => 'top']]],
];
$drillCode = "<?php\nuse FriendsOfREDAXO\\ECharts\\ChartRenderer;\n\n// " . $t('Jede Ebene: Beschriftungen, Werte und optional die ID der Unterebene je Wert', 'Each level: labels, values and optionally the ID of the sub-level per value') . "\n\$levels = [\n    'root' => [\n        'title' => '" . $levels['root']['title'] . "',\n        'categories' => " . $export($levels['root']['categories'], 2) . ",\n        'values' => " . $export($levels['root']['values'], 2) . ",\n        'children' => " . $export($levels['root']['children'], 2) . ",\n    ],\n    'a0' => [\n        'title' => '" . $levels['a0']['title'] . "',\n        'categories' => " . $export($levels['a0']['categories'], 2) . ",\n        'values' => " . $export($levels['a0']['values'], 2) . ",\n        'children' => " . $export($levels['a0']['children'], 2) . ",\n    ],\n    'a0-0' => " . $export($levels['a0-0'], 1) . ",\n    // …\n];\n\n"
    . "\$options = " . $export(array_replace_recursive($drillOptions, ['_echartsAddon' => ['drilldown' => ['levels' => '__LEVELS__']]])) . ";\n\necho ChartRenderer::render(\$options, 420);";
$show('drilldown', ChartRenderer::render($drillOptions, 420), str_replace("'__LEVELS__'", '$levels', $drillCode));

/* 12 – Sankey: Mittelflüsse ------------------------------------------------------------------------ */
$sources = [$t('Land', 'State'), $t('Bund', 'Federal'), $t('Stiftungen', 'Foundations'), $t('Eigenmittel', 'Own funds')];
$areas = [$t('Bildung', 'Education'), $t('Soziales', 'Social'), $t('Umwelt', 'Environment')];
$uses = [$t('Personal', 'Staff'), $t('Sachmittel', 'Materials'), $t('Investitionen', 'Investment')];
$links = [
    [$sources[0], $areas[0], 420], [$sources[0], $areas[1], 310], [$sources[1], $areas[0], 180], [$sources[1], $areas[2], 260],
    [$sources[2], $areas[1], 90], [$sources[2], $areas[2], 120], [$sources[3], $areas[0], 60], [$sources[3], $areas[1], 75],
    [$areas[0], $uses[0], 410], [$areas[0], $uses[1], 150], [$areas[0], $uses[2], 100], [$areas[1], $uses[0], 330], [$areas[1], $uses[1], 145],
    [$areas[2], $uses[1], 110], [$areas[2], $uses[2], 270],
];
$sankeyOptions = [
    '_echartsAddon' => ['numberLocale' => $intl, 'paletteFromCss' => $palette],
    'title' => ['text' => $t('Mittelherkunft → Bereich → Verwendung (Tsd. €)', 'Funding source → area → use (k€)')],
    'tooltip' => ['trigger' => 'item'],
    'series' => [['type' => 'sankey', 'top' => 50, 'bottom' => 10, 'left' => 10, 'right' => 90, 'nodeGap' => 14, 'emphasis' => ['focus' => 'adjacency'],
        'lineStyle' => ['color' => 'gradient', 'opacity' => 0.35, 'curveness' => 0.5],
        'data' => array_map(static fn (string $n): array => ['name' => $n], array_merge($sources, $areas, $uses)),
        'links' => array_map(static fn (array $l): array => ['source' => $l[0], 'target' => $l[1], 'value' => $l[2]], $links)]],
];
$show('sankey', ChartRenderer::render($sankeyOptions, 420), $code($sankeyOptions, 420));

/* 13 – Responsiv: Media Queries von ECharts ---------------------------------------------------- */
$responsiveOptions = [
    'baseOption' => [
        'title' => ['text' => $t('Besuche je Monat', 'Visits per month')],
        'tooltip' => ['trigger' => 'axis'],
        'legend' => ['top' => 38],
        'grid' => ['top' => 80, 'containLabel' => true],
        'xAxis' => ['type' => 'category', 'data' => $isDe ? ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'] : ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']],
        'yAxis' => ['type' => 'value'],
        'series' => [
            ['name' => '2025', 'type' => 'bar', 'data' => [320, 302, 341, 374, 390, 450, 420, 380, 410, 440, 460, 520]],
            ['name' => '2026', 'type' => 'bar', 'data' => [350, 330, 380, 400, 430, 470, 460, 410, 450, 470, 500, 560]],
        ],
    ],
    'media' => [
        ['query' => ['maxWidth' => 600], 'option' => [
            'legend' => ['top' => 'auto', 'bottom' => 0],
            'grid' => ['top' => 40, 'bottom' => 40],
            'xAxis' => ['axisLabel' => ['rotate' => 45, 'width' => 60, 'overflow' => 'truncate']],
            'series' => [['barGap' => '0%'], ['barGap' => '0%']],
        ]],
    ],
];
$show('responsive', ChartRenderer::render($responsiveOptions, 360), $code($responsiveOptions, 360));

echo '</div>';

/* Für Entwickler: PHP-API, YForm-Demodaten, Karten aus GeoJSON, Umschalten mit SVG-Export (früher eigene Seite „Demo“) */
if ($developer) {
    echo '<h2 id="echarts-developer" class="echarts-developer-title">' . rex_i18n::msg('echarts_developer_title') . '</h2>';
    echo '<p class="text-muted">' . rex_i18n::rawMsg('echarts_developer_intro') . '</p>';
    // eigener Gültigkeitsbereich, damit sich die Variablen beider Teile nicht überschreiben
    (static function (): void {
        require __DIR__ . '/gallery.developer.php';
    })();
}
