/* ProPeople — tema grafik Chart.js: font, warna, tooltip, dan animasi seragam; ikut tema terang/gelap. */
(function () {
  'use strict';
  if (typeof Chart === 'undefined') return;
  var cs = getComputedStyle(document.documentElement);
  function v(name, fb) { var x = cs.getPropertyValue(name).trim(); return x || fb; }
  var navy = v('--pp-navy', '#0F2A4A'), blue = v('--pp-blue', '#1E4FA3'), accent = v('--pp-accent', '#E46A1F');
  var dark = document.documentElement.getAttribute('data-theme') === 'dark';

  window.PP_CHART = {
    surface: v('--pp-surface', '#fff'),
    palette: dark
      ? ['#6F9BE6', '#F08A4B', '#4FB3A6', '#E5B94E', '#9B8AE6', '#E86F8C', '#7CC4F0', '#8FD18A', '#C7A07A', '#A3AEC2']
      : [navy, blue, accent, '#2F855A', '#C9962B', '#6B5BB5', '#2B8CA8', '#B54A6A', '#7A8699', '#8A5A2B'],
    up: '#2F855A', down: '#C53030'
  };

  var d = Chart.defaults;
  d.font.family = v('--pp-sans', 'system-ui, sans-serif');
  d.font.size = 12;
  d.color = v('--pp-muted', '#5B6577');
  d.borderColor = v('--pp-line', '#E3E7EE');
  d.maintainAspectRatio = false;
  d.animation = { duration: 700, easing: 'easeOutQuart' };
  d.plugins.legend.labels.usePointStyle = true;
  d.plugins.legend.labels.boxWidth = 8;
  d.plugins.legend.labels.boxHeight = 8;
  d.plugins.tooltip.backgroundColor = navy;
  d.plugins.tooltip.titleColor = '#fff';
  d.plugins.tooltip.bodyColor = '#E9EEF6';
  d.plugins.tooltip.padding = 10;
  d.plugins.tooltip.cornerRadius = 8;
  d.plugins.tooltip.boxPadding = 4;
  d.plugins.tooltip.displayColors = true;
  d.elements.bar.borderRadius = 4;
  d.elements.line.tension = 0.3;
  d.elements.line.borderWidth = 2;
  d.elements.point.radius = 2;
  d.elements.point.hoverRadius = 5;
  d.elements.arc.borderWidth = 2;
  d.elements.arc.borderColor = window.PP_CHART.surface;
  if (d.scale && d.scale.grid) { d.scale.grid.color = v('--pp-line', '#E3E7EE'); d.scale.grid.drawTicks = false; }
})();
