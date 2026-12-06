(function () {
  'use strict';

  function decodeOptions(encoded) {
    if (!encoded) {
      return null;
    }

    try {
      var binary = atob(encoded);
      var json;

      if (typeof TextDecoder !== 'undefined') {
        var bytes = new Uint8Array(binary.length);
        for (var i = 0; i < binary.length; i += 1) {
          bytes[i] = binary.charCodeAt(i);
        }
        json = new TextDecoder('utf-8').decode(bytes);
      } else {
        json = decodeURIComponent(escape(binary));
      }

      return JSON.parse(json);
    } catch (error) {
      return null;
    }
  }

  function pickTooltipFromParams(params) {
    if (!params) {
      return '';
    }

    if (Array.isArray(params)) {
      if (params.length === 0) {
        return '';
      }

      var referenceIndex = typeof params[0].dataIndex === 'number' ? params[0].dataIndex : null;
      if (referenceIndex === null) {
        return '';
      }

      for (var i = 0; i < params.length; i += 1) {
        var item = params[i];

        if (!item || !item.data || typeof item.data !== 'object') {
          continue;
        }

        if (typeof item.dataIndex === 'number' && item.dataIndex !== referenceIndex) {
          continue;
        }

        if (item && item.data && typeof item.data === 'object' && typeof item.data.tooltip === 'string' && item.data.tooltip !== '') {
          return item.data.tooltip;
        }
      }
      return '';
    }

    if (params.data && typeof params.data === 'object' && typeof params.data.tooltip === 'string' && params.data.tooltip !== '') {
      return params.data.tooltip;
    }

    return '';
  }

  function optionsContainCustomTooltip(options) {
    if (!options || !Array.isArray(options.series)) {
      return false;
    }

    for (var i = 0; i < options.series.length; i += 1) {
      var series = options.series[i];
      if (!series || !Array.isArray(series.data)) {
        continue;
      }
      for (var j = 0; j < series.data.length; j += 1) {
        var point = series.data[j];
        if (point && typeof point === 'object' && !Array.isArray(point) && typeof point.tooltip === 'string' && point.tooltip !== '') {
          return true;
        }
      }
    }

    return false;
  }

  function ensureCustomTooltipFormatter(options) {
    if (!optionsContainCustomTooltip(options)) {
      return;
    }

    if (!options.tooltip || typeof options.tooltip !== 'object') {
      options.tooltip = { trigger: 'item' };
    }

    options.tooltip.formatter = function (params) {
      if (Array.isArray(params) && params.length > 0) {
        var first = params[0];
        var title = (first.axisValueLabel || first.name || '').toString();
        var lines = [];
        if (title !== '') {
          lines.push(title);
        }
        for (var i = 0; i < params.length; i += 1) {
          var p = params[i];
          var value = p && p.value;
          if (Array.isArray(value)) {
            value = value.length > 1 ? value[1] : value[0];
          }
          if (value === null || typeof value === 'undefined' || value === '') {
            continue;
          }
          lines.push((p.marker || '') + (p.seriesName || '') + ': ' + value);
        }

        var axisDefault = lines.join('<br/>');
        var axisCustom = pickTooltipFromParams(params);
        if (axisCustom !== '') {
          return axisCustom + '<br/>' + axisDefault;
        }

        return axisDefault;
      }

      if (params && typeof params === 'object') {
        var pv = params.value;
        if (Array.isArray(pv)) {
          pv = pv.length > 1 ? pv[1] : pv[0];
        }
        var pname = (params.name || params.seriesName || '').toString();
        var itemCustom = pickTooltipFromParams(params);
        var valueLine = '';
        if (pname !== '') {
          valueLine = pname + ': ' + pv;
        } else {
          valueLine = String(pv);
        }

        if (itemCustom !== '') {
          return itemCustom + '<br/>' + valueLine;
        }

        return valueLine;
      }

      return '';
    };
  }

  function exportChartAsPdf(chart, fileName) {
    var imageUrl = chart.getDataURL({
      type: 'png',
      pixelRatio: 2,
      backgroundColor: '#ffffff',
      excludeComponents: ['toolbox']
    });

    if (typeof imageUrl !== 'string' || imageUrl.length < 200) {
      imageUrl = chart.getDataURL({
        type: 'svg',
        pixelRatio: 2,
        backgroundColor: '#ffffff',
        excludeComponents: ['toolbox']
      });
    }

    var popup = window.open('', '_blank');
    if (!popup) {
      return;
    }

    var title = (fileName || 'chart').toString();
    popup.document.open();
    popup.document.write('<!doctype html><html><head><meta charset="utf-8"><title>' + title + '</title></head><body></body></html>');
    popup.document.close();

    popup.document.body.style.margin = '0';
    popup.document.body.style.padding = '16px';
    popup.document.body.style.background = '#ffffff';
    popup.document.body.style.fontFamily = 'Arial,sans-serif';

    var img = popup.document.createElement('img');
    img.alt = 'chart';
    img.style.maxWidth = '100%';
    img.style.height = 'auto';
    img.style.display = 'block';
    img.style.margin = '0 auto';

    var triggerPrint = function () {
      popup.focus();
      popup.print();
    };

    var toolbar = popup.document.createElement('div');
    toolbar.style.marginBottom = '12px';

    var printButton = popup.document.createElement('button');
    printButton.type = 'button';
    printButton.textContent = 'PDF drucken';
    printButton.style.padding = '8px 12px';
    printButton.style.border = '1px solid #355070';
    printButton.style.background = '#355070';
    printButton.style.color = '#ffffff';
    printButton.style.borderRadius = '4px';
    printButton.style.cursor = 'pointer';
    printButton.onclick = triggerPrint;

    var hint = popup.document.createElement('span');
    hint.textContent = '  oder Cmd/Ctrl+P';
    hint.style.marginLeft = '8px';
    hint.style.color = '#555';
    hint.style.fontSize = '12px';

    toolbar.appendChild(printButton);
    toolbar.appendChild(hint);

    img.onload = function () {};

    img.onerror = function () {
      hint.textContent = '  Vorschau konnte nicht geladen werden.';
      hint.style.color = '#b00020';
    };

    popup.document.body.appendChild(toolbar);
    popup.document.body.appendChild(img);
    img.src = imageUrl;
  }

  function getPdfOutConfig() {
    if (!window.rex || !window.rex.echarts_pdf_export || typeof window.rex.echarts_pdf_export !== 'object') {
      return null;
    }

    var cfg = window.rex.echarts_pdf_export;
    if (!cfg.enabled || !cfg.url || !cfg.token) {
      return null;
    }

    return cfg;
  }

  function applySansSerifTypography(chart) {
    if (!chart || typeof chart.setOption !== 'function') {
      return;
    }

    var fontFamily = 'DejaVu Sans, Arial, Helvetica, sans-serif';
    chart.setOption({
      textStyle: { fontFamily: fontFamily },
      title: { textStyle: { fontFamily: fontFamily }, subtextStyle: { fontFamily: fontFamily } },
      legend: { textStyle: { fontFamily: fontFamily } },
      toolbox: { textStyle: { fontFamily: fontFamily } },
      xAxis: { axisLabel: { fontFamily: fontFamily }, nameTextStyle: { fontFamily: fontFamily } },
      yAxis: { axisLabel: { fontFamily: fontFamily }, nameTextStyle: { fontFamily: fontFamily } },
      radar: { name: { textStyle: { fontFamily: fontFamily } } }
    }, false, true);
  }

  function decodeSvgDataUrl(dataUrl) {
    if (dataUrl.indexOf('data:image/svg+xml;base64,') === 0) {
      var base64 = dataUrl.substring('data:image/svg+xml;base64,'.length);
      return decodeURIComponent(escape(atob(base64)));
    }

    var comma = dataUrl.indexOf(',');
    if (comma === -1) {
      return '';
    }

    return decodeURIComponent(dataUrl.substring(comma + 1));
  }

  function encodeSvgDataUrl(svgText) {
    return 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(svgText)));
  }

  function normalizeSvgFonts(dataUrl) {
    if (dataUrl.indexOf('data:image/svg+xml') !== 0) {
      return dataUrl;
    }

    var svg = decodeSvgDataUrl(dataUrl);
    if (!svg) {
      return dataUrl;
    }

    var fontStyle = '<style>text,tspan{font-family:DejaVu Sans,Arial,Helvetica,sans-serif !important;}</style>';
    if (svg.indexOf('<defs>') !== -1) {
      svg = svg.replace('<defs>', '<defs>' + fontStyle);
    } else {
      svg = svg.replace(/<svg([^>]*)>/, '<svg$1><defs>' + fontStyle + '</defs>');
    }

    return encodeSvgDataUrl(svg);
  }

  function rasterizeSvgToPng(svgDataUrl, width, height) {
    return new Promise(function (resolve, reject) {
      var img = new Image();
      img.onload = function () {
        try {
          var canvas = document.createElement('canvas');
          var w = Math.max(640, Math.round(width * 2));
          var h = Math.max(360, Math.round(height * 2));
          canvas.width = w;
          canvas.height = h;

          var ctx = canvas.getContext('2d');
          if (!ctx) {
            reject(new Error('no-canvas-context'));
            return;
          }

          ctx.fillStyle = '#ffffff';
          ctx.fillRect(0, 0, w, h);
          ctx.drawImage(img, 0, 0, w, h);
          resolve(canvas.toDataURL('image/png'));
        } catch (error) {
          reject(error);
        }
      };

      img.onerror = function () {
        reject(new Error('svg-rasterize-failed'));
      };

      img.src = svgDataUrl;
    });
  }

  function getChartImageDataForPdf(chart) {
    applySansSerifTypography(chart);

    var imageUrl = chart.getDataURL({
      type: 'png',
      pixelRatio: 2,
      backgroundColor: '#ffffff',
      excludeComponents: ['toolbox']
    });

    if (typeof imageUrl !== 'string' || imageUrl.length < 200) {
      imageUrl = chart.getDataURL({
        type: 'svg',
        pixelRatio: 2,
        backgroundColor: '#ffffff',
        excludeComponents: ['toolbox']
      });
    }

    if (typeof imageUrl === 'string' && imageUrl.indexOf('data:image/svg+xml') === 0) {
      var normalized = normalizeSvgFonts(imageUrl);
      var width = typeof chart.getWidth === 'function' ? chart.getWidth() : 1200;
      var height = typeof chart.getHeight === 'function' ? chart.getHeight() : 700;
      return rasterizeSvgToPng(normalized, width, height).catch(function () {
        return normalized;
      });
    }

    return Promise.resolve(imageUrl);
  }

  function getChartTitle(chart, fallback) {
    try {
      var option = chart.getOption();
      var title = option && option.title && option.title[0] && option.title[0].text ? option.title[0].text : '';
      if (typeof title === 'string' && title.trim() !== '') {
        return title.trim();
      }
    } catch (error) {
      // ignore
    }

    return fallback;
  }

  function exportChartWithPdfOut(chart, fileName) {
    var cfg = getPdfOutConfig();
    if (!cfg) {
      return false;
    }

    var safeName = (fileName || 'chart').toString();
    var chartTitle = getChartTitle(chart, safeName);

    getChartImageDataForPdf(chart)
      .then(function (imageUrl) {
        var formData = new FormData();
        formData.append('_csrf_token', cfg.token);
        formData.append('image_data', imageUrl);
        formData.append('file_name', safeName);
        formData.append('chart_title', chartTitle);
        formData.append('page_title', document.title || '');
        formData.append('source_url', window.location.href || '');

        return fetch(cfg.url, {
          method: 'POST',
          credentials: 'same-origin',
          body: formData
        });
      })
      .then(function (response) {
        var contentType = response.headers.get('content-type') || '';
        if (!response.ok || contentType.indexOf('application/pdf') === -1) {
          throw new Error('PDF export failed');
        }
        return response.blob();
      })
      .then(function (blob) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = safeName + '.pdf';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
      })
      .catch(function () {
        window.alert('PDF-Export fehlgeschlagen. Bitte PDFOut-Konfiguration prüfen.');
      });

    return true;
  }

  function applyAddonToolboxFeatures(options, chart) {
    if (!options || !options.toolbox || typeof options.toolbox !== 'object') {
      return;
    }

    var feature = options.toolbox.feature;
    if (!feature || typeof feature !== 'object') {
      return;
    }

    var pdfFeature = feature.myExportPdf;
    if (!pdfFeature || typeof pdfFeature !== 'object' || !pdfFeature.__echarts_addon_pdf) {
      return;
    }

    var pdfTitle = typeof pdfFeature.title === 'string' && pdfFeature.title !== '' ? pdfFeature.title : 'PDF';
    var pdfIcon = typeof pdfFeature.icon === 'string' && pdfFeature.icon !== '' ? pdfFeature.icon : null;
    var pdfName = typeof pdfFeature.name === 'string' && pdfFeature.name !== '' ? pdfFeature.name : 'chart';

    feature.myExportPdf = {
      show: true,
      title: pdfTitle,
      icon: pdfIcon,
      onclick: function () {
        if (!exportChartWithPdfOut(chart, pdfName)) {
          window.alert('PDF-Export ist nur mit installiertem PDFOut-AddOn verfügbar.');
        }
      }
    };
  }

  function hasTimelineOptions(options) {
    if (!options || typeof options !== 'object') {
      return false;
    }

    if (options.baseOption && options.baseOption.timeline) {
      return true;
    }

    return !!options.timeline;
  }

  function applyTimelineViewportStart(chart, options, addonMeta, element) {
    if (!hasTimelineOptions(options)) {
      return;
    }

    var timelineMeta = addonMeta && addonMeta.timeline && typeof addonMeta.timeline === 'object'
      ? addonMeta.timeline
      : null;

    if (!timelineMeta || timelineMeta.startInViewport !== true) {
      return;
    }

    var pauseWhenOutOfView = timelineMeta.pauseWhenOutOfView === true;
    var once = timelineMeta.once !== false;

    var play = function () {
      chart.dispatchAction({
        type: 'timelinePlayChange',
        playState: true
      });
    };

    var pause = function () {
      chart.dispatchAction({
        type: 'timelinePlayChange',
        playState: false
      });
    };

    if (typeof IntersectionObserver === 'undefined') {
      play();
      return;
    }

    var hasStarted = false;
    var observer = new IntersectionObserver(function (entries) {
      for (var i = 0; i < entries.length; i += 1) {
        var entry = entries[i];
        if (entry.target !== element) {
          continue;
        }

        if (entry.isIntersecting) {
          play();
          hasStarted = true;
          if (once && !pauseWhenOutOfView) {
            observer.unobserve(element);
          }
          continue;
        }

        if (pauseWhenOutOfView && hasStarted) {
          pause();
        }
      }
    }, {
      root: null,
      threshold: 0.35
    });

    observer.observe(element);
  }

  /* ---------- Karten (GeoJSON per URL), Tabellen, Zahlenformat, Barrierefreiheit ---------- */

  var mapRequests = {};

  function loadMap(def) {
    if (!def || typeof def.name !== 'string' || typeof def.url !== 'string' || def.name === '' || def.url === '') {
      return Promise.resolve();
    }
    if (typeof window.echarts.getMap === 'function' && window.echarts.getMap(def.name)) {
      return Promise.resolve();
    }
    if (!mapRequests[def.name]) {
      mapRequests[def.name] = fetch(def.url, { credentials: 'same-origin' })
        .then(function (response) {
          if (!response.ok) {
            throw new Error('ECharts map "' + def.name + '": HTTP ' + response.status);
          }
          return response.json();
        })
        .then(function (geoJson) {
          window.echarts.registerMap(def.name, geoJson);
        })
        .catch(function (error) {
          delete mapRequests[def.name];
          throw error;
        });
    }
    return mapRequests[def.name];
  }

  function prefersReducedMotion() {
    return typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function resolveLocale(addonMeta) {
    if (typeof addonMeta.numberLocale === 'string' && addonMeta.numberLocale !== '') {
      return addonMeta.numberLocale;
    }
    var lang = document.documentElement.getAttribute('lang');
    return lang ? lang : undefined;
  }

  function usesDecimalComma(locale) {
    try {
      return (1.5).toLocaleString(locale).indexOf(',') !== -1;
    } catch (error) {
      return false;
    }
  }

  function parseNumber(text, decimalComma) {
    var value = String(text || '').replace(/[^0-9,.\-]/g, '');
    if (value === '' || value === '-') {
      return null;
    }
    value = decimalComma ? value.replace(/\./g, '').replace(',', '.') : value.replace(/,/g, '');
    var number = Number(value);
    return isFinite(number) ? number : null;
  }

  function cellText(cell) {
    return (cell.textContent || '').replace(/\s+/g, ' ').trim();
  }

  /** Erste Zeile = Spaltennamen, erste Spalte = Kategorien, übrige Zellen = Zahlen (tfoot wird ignoriert). */
  function tableToSource(table, decimalComma) {
    var headRow = table.tHead && table.tHead.rows.length ? table.tHead.rows[0] : table.rows[0];
    if (!headRow) {
      return null;
    }
    var source = [Array.prototype.map.call(headRow.cells, cellText)];
    var bodies = table.tBodies.length ? Array.prototype.slice.call(table.tBodies) : [table];
    bodies.forEach(function (body) {
      Array.prototype.forEach.call(body.rows, function (row) {
        if (row === headRow || row.parentNode === table.tFoot) {
          return;
        }
        var cells = Array.prototype.map.call(row.cells, function (cell, index) {
          return index === 0 ? cellText(cell) : parseNumber(cellText(cell), decimalComma);
        });
        if (cells.length > 1) {
          source.push(cells);
        }
      });
    });
    return source.length > 1 ? source : null;
  }

  function applyTableSource(options, addonMeta) {
    if (typeof addonMeta.table !== 'string' || addonMeta.table === '') {
      return;
    }
    var table = document.querySelector(addonMeta.table);
    if (!table || table.tagName !== 'TABLE') {
      return;
    }
    var source = tableToSource(table, usesDecimalComma(resolveLocale(addonMeta)));
    if (!source) {
      return;
    }
    options.dataset = { source: source };

    if (Array.isArray(options.series) && options.series.length > 0) {
      return;
    }
    var type = typeof addonMeta.tableSeriesType === 'string' ? addonMeta.tableSeriesType : 'bar';
    var horizontal = addonMeta.tableHorizontal === true;
    options.series = [];
    for (var i = 1; i < source[0].length; i += 1) {
      var series = { type: type, encode: horizontal ? { y: 0, x: i } : { x: 0, y: i } };
      if (addonMeta.tableStack) {
        series.stack = 'total';
      }
      if (type === 'line' && addonMeta.tableStack) {
        series.areaStyle = {};
      }
      options.series.push(series);
    }
    if (!options.xAxis && !options.yAxis) {
      options.xAxis = { type: horizontal ? 'value' : 'category' };
      options.yAxis = { type: horizontal ? 'category' : 'value' };
    }
    if (!options.legend) {
      options.legend = {};
    }
    if (!options.tooltip) {
      options.tooltip = { trigger: 'axis' };
    }
  }

  function numberFormatter(addonMeta) {
    if (!addonMeta.numberLocale && !addonMeta.numberFormat) {
      return null;
    }
    try {
      var format = new Intl.NumberFormat(resolveLocale(addonMeta), addonMeta.numberFormat || {});
      return function (value) {
        return typeof value === 'number' ? format.format(value) : value;
      };
    } catch (error) {
      return null;
    }
  }

  function applyNumberLocale(options, formatter) {
    if (!formatter) {
      return;
    }
    if (options.tooltip && typeof options.tooltip === 'object' && !options.tooltip.formatter && !options.tooltip.valueFormatter) {
      options.tooltip.valueFormatter = formatter;
    }
    (Array.isArray(options.series) ? options.series : []).forEach(function (series) {
      if (series && series.label && series.label.show && !series.label.formatter && series.type !== 'pie' && series.type !== 'sankey') {
        series.label.formatter = function (params) {
          return formatter(plainValue(params.value));
        };
      }
    });
    ['xAxis', 'yAxis', 'radiusAxis'].forEach(function (key) {
      var axes = options[key];
      if (!axes) {
        return;
      }
      (Array.isArray(axes) ? axes : [axes]).forEach(function (axis) {
        if (axis && axis.type === 'value') {
          axis.axisLabel = axis.axisLabel || {};
          if (!axis.axisLabel.formatter) {
            axis.axisLabel.formatter = formatter;
          }
        }
      });
    });
  }

  /** Farben aus CSS-Variablen (z. B. des Themes): paletteFromCss: ['--brand-1', '--brand-2'] */
  function applyCssPalette(options, addonMeta, element) {
    if (!Array.isArray(addonMeta.paletteFromCss) || addonMeta.paletteFromCss.length === 0 || typeof window.getComputedStyle !== 'function') {
      return;
    }
    var style = window.getComputedStyle(element);
    var colors = addonMeta.paletteFromCss.map(function (name) {
      return String(name).indexOf('--') === 0 ? style.getPropertyValue(name).trim() : '';
    }).filter(function (value) {
      return value !== '';
    });
    if (colors.length > 0) {
      options.color = colors;
    }
  }

  function applyA11y(options, addonMeta) {
    if (!addonMeta.a11y) {
      return;
    }
    var aria = options.aria && typeof options.aria === 'object' ? options.aria : {};
    aria.enabled = true;
    if (addonMeta.a11y === true || addonMeta.a11y.decal !== false) {
      aria.decal = aria.decal || { show: true };
    }
    if (typeof addonMeta.a11y === 'object' && typeof addonMeta.a11y.description === 'string') {
      aria.label = aria.label || {};
      aria.label.description = addonMeta.a11y.description;
    }
    options.aria = aria;
  }

  function plainValue(value) {
    if (value && typeof value === 'object' && !Array.isArray(value)) {
      value = value.value;
    }
    if (Array.isArray(value)) {
      return value[value.length - 1];
    }
    return value;
  }

  /** Tabelle aus dem gerenderten Diagramm: Dataset, Kategorie-Achse + Serien, oder Name/Wert-Serien (Kreis, Karte, Treemap). */
  function chartToRows(option) {
    var dataset = Array.isArray(option.dataset) ? option.dataset[0] : option.dataset;
    if (dataset && Array.isArray(dataset.source) && Array.isArray(dataset.source[0])) {
      return dataset.source;
    }
    var series = Array.isArray(option.series) ? option.series : [];
    var category = null;
    ['xAxis', 'yAxis'].forEach(function (key) {
      var axes = Array.isArray(option[key]) ? option[key] : [];
      axes.forEach(function (axis) {
        if (!category && axis && axis.type === 'category' && axis.show !== false && Array.isArray(axis.data) && axis.data.length > 0) {
          category = axis.data;
        }
      });
    });
    if (category) {
      var rows = [[''].concat(series.map(function (s) { return s.name || ''; }))];
      category.forEach(function (label, index) {
        rows.push([plainValue(label)].concat(series.map(function (s) {
          return Array.isArray(s.data) ? plainValue(s.data[index]) : '';
        })));
      });
      return rows;
    }
    var named = [];
    series.forEach(function (s) {
      (Array.isArray(s.data) ? s.data : []).forEach(function (item) {
        if (item && typeof item === 'object' && item.name !== undefined && item.value !== undefined) {
          named.push([item.name, plainValue(item.value)]);
        }
      });
    });
    return named.length ? [['', '']].concat(named) : null;
  }

  function appendDataTable(element, chart, addonMeta, formatter) {
    var next = element.nextElementSibling;
    if (next && next.classList.contains('rex-echarts-datatable')) {
      next.parentNode.removeChild(next);
    }
    var rows = chartToRows(chart.getOption());
    if (!rows || rows.length < 2) {
      return;
    }
    var label = typeof addonMeta.dataTable === 'string' && addonMeta.dataTable !== ''
      ? addonMeta.dataTable
      : (/^de/i.test(document.documentElement.getAttribute('lang') || '') ? 'Daten als Tabelle' : 'Data as table');
    var details = document.createElement('details');
    details.className = 'rex-echarts-datatable';
    var summary = document.createElement('summary');
    summary.textContent = label;
    details.appendChild(summary);
    var wrap = document.createElement('div');
    wrap.className = 'rex-echarts-datatable-scroll';
    var table = document.createElement('table');
    var thead = table.createTHead().insertRow();
    rows[0].forEach(function (text) {
      var th = document.createElement('th');
      th.scope = 'col';
      th.textContent = text === null || text === undefined ? '' : String(text);
      thead.appendChild(th);
    });
    var tbody = table.createTBody();
    rows.slice(1).forEach(function (row) {
      var tr = tbody.insertRow();
      row.forEach(function (value, index) {
        var cell = document.createElement(index === 0 ? 'th' : 'td');
        if (index === 0) {
          cell.scope = 'row';
        }
        var shown = index > 0 && formatter ? formatter(value) : value;
        cell.textContent = shown === null || shown === undefined ? '' : String(shown);
        tr.appendChild(cell);
      });
    });
    wrap.appendChild(table);
    details.appendChild(wrap);
    element.parentNode.insertBefore(details, element.nextSibling);
  }

  /**
   * Verschachtelte Diagramme (Drill-down): _echartsAddon.drilldown = {
   *   root: 'root', type: 'bar', pathLabel: '…',
   *   levels: { root: { title, label, categories: [...], values: [...], children: ['idA', null, …], type: 'bar'|'pie' }, idA: {…} }
   * }
   * Klick auf einen Wert mit Unterebene öffnet sie (animiert per universalTransition), die Pfadleiste darüber führt zurück.
   */
  function createDrilldown(element, chart, options, addonMeta, formatter) {
    var config = addonMeta.drilldown;
    var rootId = config && typeof config.root === 'string' ? config.root : 'root';
    if (!config || typeof config !== 'object' || !config.levels || !config.levels[rootId]) {
      return null;
    }
    var levels = config.levels;
    var base = {};
    Object.keys(options).forEach(function (key) {
      base[key] = options[key];
    });
    var baseSeries = Array.isArray(options.series) && options.series[0] ? options.series[0] : {};
    var path = [];
    var current = rootId;

    var nav = document.createElement('nav');
    nav.className = 'rex-echarts-drill-path';
    nav.setAttribute('aria-label', typeof config.pathLabel === 'string' ? config.pathLabel : 'Drill-down');
    element.parentNode.insertBefore(nav, element);

    function levelName(id) {
      var level = levels[id] || {};
      return String(level.label || level.title || id);
    }

    function build(id) {
      var level = levels[id];
      var type = level.type || config.type || baseSeries.type || 'bar';
      var isPie = type === 'pie';
      var categories = Array.isArray(level.categories) ? level.categories : [];
      var data = (Array.isArray(level.values) ? level.values : []).map(function (value, index) {
        // groupId = eigene Ebene, childGroupId = Unterebene: so teilt universalTransition den Wert in die Unterebene auf
        var item = { name: categories[index] !== undefined ? String(categories[index]) : String(index), value: value, groupId: id };
        var child = Array.isArray(level.children) ? level.children[index] : null;
        if (child && levels[child]) {
          item.childGroupId = child;
          item.cursor = 'pointer';
        } else {
          item.cursor = 'default';
        }
        return item;
      });
      var series = {};
      Object.keys(baseSeries).forEach(function (key) {
        series[key] = baseSeries[key];
      });
      series.id = 'rex-echarts-drill';
      series.type = type;
      series.data = data;
      series.universalTransition = { enabled: true, divideShape: 'clone' };
      delete series.dataGroupId;
      if (isPie) {
        series.radius = level.radius || ['32%', '68%'];
        series.center = ['50%', '56%'];
        series.label = { show: true, formatter: '{b}' };
        delete series.barMaxWidth;
      }
      var option = {};
      Object.keys(base).forEach(function (key) {
        option[key] = base[key];
      });
      option.series = [series];
      option.title = Object.assign({}, base.title || {}, { text: level.title || (base.title && base.title.text) || '' });
      option.tooltip = Object.assign({}, base.tooltip || {}, { trigger: isPie ? 'item' : 'axis' });
      option.xAxis = Object.assign({}, base.xAxis || { type: 'category' }, { show: !isPie, data: isPie ? [] : categories });
      option.yAxis = Object.assign({}, base.yAxis || { type: 'value' }, { show: !isPie });
      return option;
    }

    function renderPath() {
      while (nav.firstChild) {
        nav.removeChild(nav.firstChild);
      }
      path.concat([current]).forEach(function (id, index, all) {
        if (index > 0) {
          var sep = document.createElement('span');
          sep.className = 'rex-echarts-drill-sep';
          sep.setAttribute('aria-hidden', 'true');
          sep.textContent = '›';
          nav.appendChild(sep);
        }
        if (index === all.length - 1) {
          var here = document.createElement('span');
          here.setAttribute('aria-current', 'location');
          here.textContent = levelName(id);
          nav.appendChild(here);
          return;
        }
        var button = document.createElement('button');
        button.type = 'button';
        button.textContent = levelName(id);
        button.addEventListener('click', function () {
          current = id;
          path = path.slice(0, index);
          show();
        });
        nav.appendChild(button);
      });
      nav.hidden = path.length === 0 && config.showRootPath !== true;
    }

    var shownType = null;

    function show() {
      var option = build(current);
      var type = option.series[0].type;
      chart.setOption(option, type === shownType ? {} : { notMerge: true });
      shownType = type;
      renderPath();
      if (addonMeta.dataTable) {
        appendDataTable(element, chart, addonMeta, formatter);
      }
    }

    chart.on('click', function (params) {
      if (params && params.seriesId === 'rex-echarts-drill' && params.data && params.data.childGroupId && levels[params.data.childGroupId]) {
        path.push(current);
        current = params.data.childGroupId;
        show();
      }
    });

    var root = build(rootId);
    shownType = root.series[0].type;
    Object.keys(root).forEach(function (key) {
      options[key] = root[key];
    });
    renderPath();
    return { show: show };
  }

  /**
   * Mehrere Ansichten derselben Daten mit Umschaltknöpfen, z. B. Karte ↔ Rangliste:
   * _echartsAddon.views = [{ label: 'Karte', option: {…} }, { label: 'Rangliste', option: {…} }], viewsLabel: '…'
   * Gemeinsames (Titel, Tooltip, Farben) steht in den Optionen, je Ansicht nur der Unterschied. Gleiche Namen der
   * Datenpunkte + universalTransition in den Reihen ergeben den animierten Übergang (Morph).
   */
  function createViews(element, chart, options, addonMeta, formatter) {
    var views = Array.isArray(addonMeta.views) ? addonMeta.views.filter(function (view) {
      return view && typeof view === 'object' && view.option && typeof view.option === 'object';
    }) : [];
    if (views.length < 2) {
      return null;
    }
    var base = {};
    Object.keys(options).forEach(function (key) {
      base[key] = options[key];
    });

    function build(index) {
      var option = {};
      Object.keys(base).forEach(function (key) {
        option[key] = base[key];
      });
      var extra = JSON.parse(JSON.stringify(views[index].option));
      Object.keys(extra).forEach(function (key) {
        option[key] = extra[key] && typeof extra[key] === 'object' && !Array.isArray(extra[key]) && base[key] && typeof base[key] === 'object' && !Array.isArray(base[key])
          ? Object.assign({}, base[key], extra[key])
          : extra[key];
      });
      applyNumberLocale(option, formatter);
      return option;
    }

    var group = document.createElement('div');
    group.className = 'rex-echarts-views';
    group.setAttribute('role', 'group');
    group.setAttribute('aria-label', typeof addonMeta.viewsLabel === 'string' ? addonMeta.viewsLabel : 'View');
    var buttons = views.map(function (view, index) {
      var button = document.createElement('button');
      button.type = 'button';
      button.textContent = String(view.label || index + 1);
      button.setAttribute('aria-pressed', index === 0 ? 'true' : 'false');
      button.addEventListener('click', function () {
        if (button.getAttribute('aria-pressed') === 'true') {
          return;
        }
        buttons.forEach(function (other) {
          other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
        });
        chart.setOption(build(index), true);
        if (addonMeta.dataTable) {
          appendDataTable(element, chart, addonMeta, formatter);
        }
      });
      group.appendChild(button);
      return button;
    });
    element.parentNode.insertBefore(group, element);

    var first = build(0);
    Object.keys(first).forEach(function (key) {
      options[key] = first[key];
    });
    return group;
  }

  function initChartElement(element) {
    if (!element || element.dataset.echartsInitialized === '1' || element.dataset.echartsInitialized === 'pending') {
      return;
    }

    if (typeof window.echarts === 'undefined') {
      return;
    }

    var options = decodeOptions(element.getAttribute('data-echarts-options'));
    if (!options) {
      return;
    }

    var addonMeta = options._echartsAddon && typeof options._echartsAddon === 'object'
      ? options._echartsAddon
      : {};
    if (options._echartsAddon) {
      delete options._echartsAddon;
    }

    if (prefersReducedMotion()) {
      options.animation = false;
    }
    applyTableSource(options, addonMeta);
    var formatter = numberFormatter(addonMeta);
    applyNumberLocale(options, formatter);
    applyA11y(options, addonMeta);
    applyCssPalette(options, addonMeta, element);

    var maps = Array.isArray(addonMeta.maps) ? addonMeta.maps : [];
    if (maps.length > 0) {
      element.dataset.echartsInitialized = 'pending';
      Promise.all(maps.map(loadMap))
        .then(function () {
          renderChartElement(element, options, addonMeta, formatter);
        })
        .catch(function (error) {
          element.dataset.echartsInitialized = 'error';
          if (window.console) {
            window.console.error(error);
          }
        });
      return;
    }

    renderChartElement(element, options, addonMeta, formatter);
  }

  function renderChartElement(element, options, addonMeta, formatter) {
    ensureCustomTooltipFormatter(options);

    var initOpts = {};
    if (addonMeta.renderer === 'svg') {
      initOpts.renderer = 'svg';
    }

    var chart = window.echarts.init(element, null, initOpts);
    applyAddonToolboxFeatures(options, chart);
    createDrilldown(element, chart, options, addonMeta, formatter);
    createViews(element, chart, options, addonMeta, formatter);

    var renderChart = function () {
      chart.setOption(options);
      applyTimelineViewportStart(chart, options, addonMeta, element);
      element.dataset.echartsInitialized = '1';
      if (addonMeta.dataTable) {
        appendDataTable(element, chart, addonMeta, formatter);
      }
    };

    var startInViewport = addonMeta && addonMeta.startInViewport === true;
    if (startInViewport) {
      element.dataset.echartsInitialized = 'pending';

      if (typeof IntersectionObserver === 'undefined') {
        renderChart();
      } else {
        var observer = new IntersectionObserver(function (entries) {
          for (var i = 0; i < entries.length; i += 1) {
            var entry = entries[i];
            if (entry.target === element && entry.isIntersecting) {
              observer.unobserve(element);
              renderChart();
              break;
            }
          }
        }, {
          root: null,
          threshold: 0.35
        });

        observer.observe(element);
      }
    } else {
      renderChart();
    }

    chart.on('click', function (params) {
      var link = '';
      var linkTarget = '_self';

      if (params && params.data && typeof params.data === 'object' && !Array.isArray(params.data)) {
        if (typeof params.data.link === 'string' && params.data.link !== '') {
          link = params.data.link;
        } else if (params.data.link && typeof params.data.link === 'object' && typeof params.data.link.href === 'string' && params.data.link.href !== '') {
          link = params.data.link.href;
          if (typeof params.data.link.target === 'string' && params.data.link.target !== '') {
            linkTarget = params.data.link.target;
          }
        }

        if (typeof params.data.link_target === 'string' && params.data.link_target !== '') {
          linkTarget = params.data.link_target;
        }
      }

      if (!link && params && typeof params.seriesIndex === 'number' && options && Array.isArray(options.series)) {
        var series = options.series[params.seriesIndex];
        if (series && typeof series === 'object' && typeof series.link === 'string' && series.link !== '') {
          link = series.link;
        }
      }

      if (typeof link === 'string' && link !== '') {
        if (linkTarget === '_blank') {
          var win = window.open(link, '_blank', 'noopener,noreferrer');
          if (win) {
            win.opener = null;
          }
          return;
        }

        window.location.href = link;
      }
    });

    window.addEventListener('resize', function () {
      chart.resize();
    });
  }

  function initAll(scope) {
    var root = scope || document;
    if (root.matches && root.matches('[data-echarts-options]')) {
      initChartElement(root);
    }
    var nodes = root.querySelectorAll('[data-echarts-options]');
    for (var i = 0; i < nodes.length; i += 1) {
      initChartElement(nodes[i]);
    }
  }

  function registerMutationObserver() {
    if (typeof MutationObserver === 'undefined') {
      return;
    }

    var observer = new MutationObserver(function (mutations) {
      for (var i = 0; i < mutations.length; i += 1) {
        var mutation = mutations[i];
        if (!mutation.addedNodes || mutation.addedNodes.length === 0) {
          continue;
        }

        for (var j = 0; j < mutation.addedNodes.length; j += 1) {
          var node = mutation.addedNodes[j];
          if (!node || node.nodeType !== 1) {
            continue;
          }
          initAll(node);
        }
      }
    });

    observer.observe(document.body, {
      childList: true,
      subtree: true
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initAll(document);
    registerMutationObserver();
  });

  document.addEventListener('rex:ready', function (event) {
    var root = event && event.detail && event.detail[0] ? event.detail[0] : document;
    initAll(root);
  });
})();
