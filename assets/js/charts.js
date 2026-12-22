/* Draws every <canvas data-chart='{"type":..,"data":..,"options":..}'> with Chart.js, in the current light or dark theme.
   window.seyalCharts.draw(element) draws charts added later (Ask Seyal answers). */
(function () {
  'use strict';
  if (!window.Chart) return;
  var rtl = document.documentElement.dir === 'rtl';
  var charts = [];

  function themeColors() {
    var css = getComputedStyle(document.documentElement);
    return { text: css.getPropertyValue('--sy-muted').trim() || '#667085', grid: css.getPropertyValue('--sy-border').trim() || '#e8eaee', surface: css.getPropertyValue('--sy-surface').trim() || '#fff' };
  }
  function applyDefaults() {
    var c = themeColors();
    Chart.defaults.color = c.text;
    Chart.defaults.borderColor = c.grid;
    Chart.defaults.elements.arc.borderColor = c.surface;
  }

  Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
  Chart.defaults.font.size = 12;
  Chart.defaults.plugins.legend.rtl = rtl;
  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  Chart.defaults.plugins.legend.labels.boxWidth = 8;
  Chart.defaults.plugins.tooltip.rtl = rtl;
  Chart.defaults.plugins.tooltip.backgroundColor = '#111827';
  Chart.defaults.plugins.tooltip.padding = 10;
  Chart.defaults.plugins.tooltip.cornerRadius = 8;
  Chart.defaults.elements.bar.borderRadius = 6;
  Chart.defaults.elements.bar.borderSkipped = false;
  Chart.defaults.elements.line.borderWidth = 2.5;
  Chart.defaults.elements.point.radius = 3;
  Chart.defaults.maintainAspectRatio = false;
  applyDefaults();

  // Draw the charts inside root (the page, or new content such as an Ask Seyal answer) that are not drawn yet.
  function draw(root) {
  (root || document).querySelectorAll('canvas[data-chart]').forEach(function (cv) {
    if (Chart.getChart(cv)) return;
    var cfg;
    try { cfg = JSON.parse(cv.getAttribute('data-chart')); } catch (e) { return; }
    cfg.options = cfg.options || {};
    cfg.options.responsive = true;
    if (cfg.type === 'bar' || cfg.type === 'line') {
      cfg.options.scales = cfg.options.scales || {};
      cfg.options.scales.x = cfg.options.scales.x || {};
      cfg.options.scales.y = cfg.options.scales.y || {};
    }
    if (cfg.options.scales) {
      Object.keys(cfg.options.scales).forEach(function (k) {
        var s = cfg.options.scales[k];
        if (rtl && k.indexOf('x') === 0) s.reverse = true;
        if (k.indexOf('x') === 0) { s.grid = Object.assign({ display: false }, s.grid || {}); }
        s.border = Object.assign({ display: false }, s.border || {});
      });
      if (cfg.type === 'bar') cfg.data.datasets.forEach(function (d) { if (d.maxBarThickness === undefined) d.maxBarThickness = 28; });
    }
    charts.push(new Chart(cv, cfg));
  });
  }
  draw(document);
  window.seyalCharts = { draw: draw };

  // Redraw in the new colours when the person switches between light and dark.
  document.addEventListener('seyal:theme', function () {
    applyDefaults();
    var c = themeColors();
    charts = charts.filter(function (ch) { return ch.canvas && ch.canvas.isConnected; });
    charts.forEach(function (ch) {
      Object.keys(ch.options.scales || {}).forEach(function (k) {
        var s = ch.options.scales[k];
        if (s.ticks) s.ticks.color = c.text;
        if (s.grid) s.grid.color = c.grid;
      });
      if (ch.options.plugins && ch.options.plugins.legend && ch.options.plugins.legend.labels) ch.options.plugins.legend.labels.color = c.text;
      (ch.data.datasets || []).forEach(function (d) { if (ch.config.type === 'doughnut' || ch.config.type === 'pie') d.borderColor = c.surface; });
      ch.update('none');
    });
  });
})();
