/*
 * Dashboard charts (Chart.js). Loads the data from the JSON API, shows skeletons while it
 * loads, follows the light/dark theme, and skips animation when reduced motion is preferred.
 */
(function () {
  "use strict";

  var root = document.getElementById("dashboard-charts");
  if (!root) return;

  var charts = [];

  function css(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  }

  function palette() {
    return {
      accent: css("--accent") || "#e60000",
      accentSoft: css("--accent-soft") || "rgba(230,0,0,.14)",
      text: css("--text") || "#fff",
      muted: css("--text-muted") || "#b3b3b3",
      grid: css("--border") || "rgba(255,255,255,.14)",
      surface: css("--surface") || "#1a1a1a",
      success: css("--success") || "#22c55e",
      warning: css("--warning") || "#f59e0b",
    };
  }

  function baseOptions(p) {
    var reduce = window.GF && GF.reduceMotion;
    return {
      responsive: true,
      maintainAspectRatio: false,
      animation: reduce ? false : { duration: 900, easing: "easeOutQuart" },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: p.surface,
          titleColor: p.text,
          bodyColor: p.text,
          borderColor: p.grid,
          borderWidth: 1,
          padding: 10,
          cornerRadius: 10,
          displayColors: false,
        },
      },
      scales: {
        x: { grid: { display: false }, ticks: { color: p.muted }, border: { color: p.grid } },
        y: { beginAtZero: true, grid: { color: p.grid }, ticks: { color: p.muted, precision: 0 }, border: { display: false } },
      },
    };
  }

  function show(canvasId) {
    var canvas = document.getElementById(canvasId);
    if (!canvas) return null;
    var skeleton = canvas.parentElement.querySelector(".skeleton");
    if (skeleton) skeleton.remove();
    canvas.hidden = false;
    return canvas;
  }

  function empty(canvasId, text) {
    var canvas = show(canvasId);
    if (!canvas) return;
    var note = document.createElement("div");
    note.className = "chart-empty";
    note.textContent = text;
    canvas.replaceWith(note);
  }

  function allZero(values) {
    return values.every(function (v) { return Number(v) === 0; });
  }

  function money(v) {
    return "$" + Number(v).toLocaleString("en-US", { maximumFractionDigits: 0 });
  }

  function draw(data) {
    var p = palette();
    var c = data.charts || {};
    var revenue = c.revenue || c.earnings;

    if (revenue) {
      var canvas = show("chart-revenue");
      if (canvas) {
        var ctx = canvas.getContext("2d");
        var grad = ctx.createLinearGradient(0, 0, 0, canvas.parentElement.clientHeight || 220);
        grad.addColorStop(0, p.accentSoft);
        grad.addColorStop(1, "rgba(0,0,0,0)");
        var opts = baseOptions(p);
        opts.scales.y.ticks.callback = money;
        opts.plugins.tooltip.callbacks = { label: function (item) { return money(item.parsed.y); } };
        charts.push(new Chart(ctx, {
          type: "line",
          data: {
            labels: revenue.labels,
            datasets: [{
              data: revenue.values,
              borderColor: p.accent,
              backgroundColor: grad,
              fill: true,
              tension: 0.35,
              borderWidth: 2.5,
              pointRadius: 3,
              pointHoverRadius: 6,
              pointBackgroundColor: p.accent,
            }],
          },
          options: opts,
        }));
      }
    }

    if (c.weekdays) {
      if (allZero(c.weekdays.values)) {
        empty("chart-weekdays", "No enrollments yet.");
      } else {
        var bars = show("chart-weekdays");
        if (bars) {
          charts.push(new Chart(bars, {
            type: "bar",
            data: {
              labels: c.weekdays.labels,
              datasets: [{ data: c.weekdays.values, backgroundColor: p.accent, borderRadius: 8, maxBarThickness: 34 }],
            },
            options: baseOptions(p),
          }));
        }
      }
    }

    if (c.membership) {
      if (allZero(c.membership.values)) {
        empty("chart-membership", "No memberships yet.");
      } else {
        var dn = show("chart-membership");
        if (dn) {
          var o = baseOptions(p);
          delete o.scales;
          o.cutout = "68%";
          o.plugins.legend = { display: true, position: "bottom", labels: { color: p.muted, boxWidth: 10, usePointStyle: true } };
          charts.push(new Chart(dn, {
            type: "doughnut",
            data: {
              labels: c.membership.labels,
              datasets: [{
                data: c.membership.values,
                backgroundColor: [p.success, "#3b82f6", p.warning, p.accent],
                borderColor: p.surface,
                borderWidth: 3,
              }],
            },
            options: o,
          }));
        }
      }
    }
  }

  // Re-colour charts when the theme changes.
  window.addEventListener("gf:themechange", function () {
    var p = palette();
    charts.forEach(function (chart) {
      var o = chart.options;
      if (o.scales && o.scales.x) {
        o.scales.x.ticks.color = p.muted;
        o.scales.x.border.color = p.grid;
        o.scales.y.ticks.color = p.muted;
        o.scales.y.grid.color = p.grid;
      }
      if (o.plugins.legend && o.plugins.legend.labels) o.plugins.legend.labels.color = p.muted;
      o.plugins.tooltip.backgroundColor = p.surface;
      o.plugins.tooltip.titleColor = p.text;
      o.plugins.tooltip.bodyColor = p.text;
      o.plugins.tooltip.borderColor = p.grid;
      chart.data.datasets.forEach(function (ds) {
        if (chart.config.type === "doughnut") ds.borderColor = p.surface;
        else if (chart.config.type === "bar") ds.backgroundColor = p.accent;
        else { ds.borderColor = p.accent; ds.pointBackgroundColor = p.accent; }
      });
      chart.update("none");
    });
  });

  function start() {
    if (typeof Chart === "undefined") {
      root.querySelectorAll(".chart-box").forEach(function (box) {
        box.innerHTML = '<div class="chart-empty">Charts could not be loaded (offline?).</div>';
      });
      return;
    }
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    fetch(root.getAttribute("data-dashboard-api"), { credentials: "same-origin", headers: { Accept: "application/json" } })
      .then(function (r) { return r.json(); })
      .then(function (body) {
        if (!body.ok) throw new Error(body.error && body.error.message);
        draw(body.data);
      })
      .catch(function () {
        root.querySelectorAll(".chart-box").forEach(function (box) {
          box.innerHTML = '<div class="chart-empty">Could not load chart data.</div>';
        });
        if (window.GF && GF.toast) GF.toast("Could not load the dashboard charts.", "error");
      });
  }

  // Chart.js is loaded with defer before this file, so it is ready by DOMContentLoaded.
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start);
  else start();
})();
