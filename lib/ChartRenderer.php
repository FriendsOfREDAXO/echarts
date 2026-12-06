<?php

declare(strict_types=1);

namespace FriendsOfREDAXO\ECharts;

use rex_i18n;
use rex_path;
use rex_url;

final class ChartRenderer
{
    /**
     * @param array<string, mixed> $options
     * @param array<string, string> $attributes
     */
    public static function render(array $options, string|int $height = 360, array $attributes = []): string
    {
        $json = json_encode($options, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json) || $json === '') {
            return '';
        }

        $base64 = base64_encode($json);
        $style = 'height:' . self::normalizeHeight($height) . ';';
        $class = 'rex-echarts-chart';

        if (isset($attributes['class']) && $attributes['class'] !== '') {
            $class .= ' ' . trim($attributes['class']);
            unset($attributes['class']);
        }

        if (isset($attributes['style']) && $attributes['style'] !== '') {
            $style .= $attributes['style'];
            unset($attributes['style']);
        }

        $htmlAttrs = [];
        foreach ($attributes as $key => $value) {
            if ($value === '') {
                continue;
            }
            $htmlAttrs[] = rex_escape($key) . '="' . rex_escape($value) . '"';
        }

        return '<div class="' . rex_escape($class) . '" style="' . rex_escape($style) . '" data-echarts-options="' . rex_escape($base64) . '"'
            . ($htmlAttrs !== [] ? ' ' . implode(' ', $htmlAttrs) : '') . '></div>';
    }

    /**
     * Karte für `_echartsAddon.maps`: GeoJSON wird beim Anzeigen geladen und per echarts.registerMap() registriert.
     *
     *   ChartRenderer::map('world')                                  // mitgelieferte Karte assets/maps/world.geo.json
     *   ChartRenderer::map('regions', rex_url::media('regions.geo.json'))   // eigene GeoJSON-Datei
     *
     * @return array{name: string, url: string}
     */
    public static function map(string $name, ?string $url = null): array
    {
        if ($url === null) {
            $file = $name . '.geo.json';
            $path = rex_path::addonAssets('echarts', 'maps/' . $file);
            $url = rex_url::addonAssets('echarts', 'maps/' . $file) . (is_file($path) ? '?v=' . filemtime($path) : '');
        }

        return ['name' => $name, 'url' => $url];
    }

    /**
     * Kennzahl-Kachel: große Zahl, Veränderung gegenüber Vorwert und kleiner Verlauf (Sparkline).
     *
     * @param array<int|string, int|float> $trend Werte in Reihenfolge; Schlüssel (z. B. Monate) erscheinen im Tooltip
     * @param array{unit?: string, decimals?: int, previous?: int|float|null, color?: string, invert?: bool, locale?: string, height?: int} $settings
     *        invert: sinkende Werte sind gut (z. B. Fehler, Kosten)
     */
    public static function metric(string $label, int|float $value, array $trend = [], array $settings = []): string
    {
        $locale = (string) ($settings['locale'] ?? rex_i18n::getLanguage());
        $decimals = (int) ($settings['decimals'] ?? 0);
        $comma = str_starts_with(strtolower($locale), 'de');
        $format = static fn (float $number, int $digits): string => number_format($number, $digits, $comma ? ',' : '.', $comma ? '.' : ',');
        $unit = (string) ($settings['unit'] ?? '');
        $color = (string) ($settings['color'] ?? '#2f6fb5');

        $html = '<div class="rex-echarts-metric">';
        $html .= '<div class="rex-echarts-metric-label">' . rex_escape($label) . '</div>';
        $html .= '<div class="rex-echarts-metric-value">' . rex_escape($format((float) $value, $decimals) . ($unit !== '' ? "\u{00A0}" . $unit : '')) . '</div>';

        $previous = $settings['previous'] ?? null;
        if ($previous === null && count($trend) > 1) {
            $values = array_values($trend);
            $previous = $values[count($values) - 2];
        }
        if (is_numeric($previous) && (float) $previous !== 0.0) {
            $change = ((float) $value - (float) $previous) / abs((float) $previous) * 100;
            $good = ($settings['invert'] ?? false) ? $change < 0 : $change > 0;
            $class = abs($change) < 0.05 ? 'is-neutral' : ($good ? 'is-up' : 'is-down');
            $arrow = abs($change) < 0.05 ? '→' : ($change > 0 ? '▲' : '▼');
            $html .= '<div class="rex-echarts-metric-change ' . $class . '">' . $arrow . ' ' . rex_escape(($change > 0 ? '+' : '') . $format($change, 1) . "\u{00A0}%") . '</div>';
        }

        if (count($trend) > 1) {
            $labels = array_map('strval', array_keys($trend));
            $html .= self::render([
                'animation' => false,
                'grid' => ['left' => 2, 'right' => 2, 'top' => 6, 'bottom' => 2],
                'tooltip' => ['trigger' => 'axis', 'confine' => true],
                'xAxis' => ['type' => 'category', 'show' => false, 'boundaryGap' => false, 'data' => $labels],
                'yAxis' => ['type' => 'value', 'show' => false, 'scale' => true],
                'series' => [[
                    'name' => $label,
                    'type' => 'line',
                    'smooth' => true,
                    'symbol' => 'none',
                    'data' => array_values($trend),
                    'lineStyle' => ['width' => 2, 'color' => $color],
                    'areaStyle' => ['color' => $color, 'opacity' => 0.12],
                ]],
            ], ((int) ($settings['height'] ?? 56)) . 'px', ['class' => 'rex-echarts-sparkline', 'aria-hidden' => 'true']);
        }

        return $html . '</div>';
    }

    private static function normalizeHeight(string|int $height): string
    {
        if (is_int($height)) {
            return max(120, $height) . 'px';
        }

        $trimmed = trim($height);
        if ($trimmed === '') {
            return '360px';
        }

        if (preg_match('/^\d+$/', $trimmed) === 1) {
            return $trimmed . 'px';
        }

        return $trimmed;
    }
}
