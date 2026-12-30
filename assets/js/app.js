document.addEventListener("DOMContentLoaded", () => {
  // Confirm actions
  document.querySelectorAll("[data-confirm]").forEach((element) => {
    element.addEventListener("click", (event) => {
      if (!confirm(element.dataset.confirm || "Are you sure?")) {
        event.preventDefault();
      }
    });
  });

  // Auto-submit selects
  document.querySelectorAll(".auto-submit").forEach((element) => {
    element.addEventListener("change", () => element.form.submit());
  });

  // Table search (existing + enhanced)
  document.querySelectorAll("[data-table-search]").forEach((input) => {
    const panel = input.closest(".panel, .card, .page-content") || document;
    const table = panel.querySelector("table.searchable, table.table");
    if (!table) return;
    input.addEventListener("input", () => {
      const q = input.value.toLowerCase().trim();
      table.querySelectorAll("tbody tr").forEach((row) => {
        const text = row.textContent.toLowerCase();
        row.style.display = !q || text.includes(q) ? "" : "none";
      });
    });
  });

  // Sidebar: mobile drawer
  const sidebar = document.getElementById("appSidebar");
  const overlay = document.getElementById("sidebarOverlay");
  const mobileBtn = document.getElementById("mobileMenuBtn");
  const mobileClose = document.getElementById("sidebarCloseMobile");
  const openMobile = () => {
    sidebar?.classList.add("open");
    overlay?.classList.add("show");
    overlay?.setAttribute("aria-hidden", "false");
    mobileBtn?.setAttribute("aria-expanded", "true");
    document.body.classList.add("sidebar-open");
  };
  const closeMobile = () => {
    sidebar?.classList.remove("open");
    overlay?.classList.remove("show");
    overlay?.setAttribute("aria-hidden", "true");
    mobileBtn?.setAttribute("aria-expanded", "false");
    document.body.classList.remove("sidebar-open");
  };
  mobileBtn?.addEventListener("click", () => {
    if (sidebar?.classList.contains("open")) closeMobile();
    else openMobile();
  });
  mobileClose?.addEventListener("click", closeMobile);
  overlay?.addEventListener("click", closeMobile);
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && sidebar?.classList.contains("open")) {
      closeMobile();
      mobileBtn?.focus();
    }
  });
  window.addEventListener("resize", () => {
    if (window.innerWidth >= 992) closeMobile();
  });
  // Close drawer when a nav link is clicked on mobile
  sidebar?.querySelectorAll("a.sidebar-link").forEach((a) => {
    a.addEventListener("click", () => { if (window.innerWidth < 992) closeMobile(); });
  });

  // Sidebar: desktop collapse (persisted)
  const desktopBtn = document.getElementById("desktopCollapseBtn");
  const resizeCharts = () => {
    charts.forEach((chart) => {
      try { chart.resize(); } catch (_) {}
    });
  };
  const applyCollapsed = (collapsed) => {
    document.body.classList.toggle("sidebar-collapsed", collapsed);
    desktopBtn?.setAttribute("aria-pressed", collapsed ? "true" : "false");
    desktopBtn?.setAttribute("aria-label", collapsed ? "Expand sidebar" : "Collapse sidebar");
    const icon = desktopBtn?.querySelector("i");
    if (icon) icon.className = collapsed ? "fa-solid fa-angles-right" : "fa-solid fa-table-columns";
    setTimeout(resizeCharts, 220);
  };
  let saved = false;
  try {
    saved = localStorage.getItem("rima_sidebar_collapsed") === "1";
  } catch (_) {
    // Keep the sidebar expanded when storage is unavailable.
  }
  if (window.innerWidth >= 992) applyCollapsed(saved);
  desktopBtn?.addEventListener("click", () => {
    const next = !document.body.classList.contains("sidebar-collapsed");
    try {
      localStorage.setItem("rima_sidebar_collapsed", next ? "1" : "0");
    } catch (_) {
      // The control still works for the current page when storage is unavailable.
    }
    applyCollapsed(next);
  });

  // Clickable table rows
  document.querySelectorAll("tr[data-href]").forEach((row) => {
    row.addEventListener("click", (e) => {
      if (e.target.closest("a, button, input, select, textarea, label, form")) return;
      window.location.href = row.dataset.href;
    });
  });

  const themeToggle = document.getElementById("themeToggle");
  const charts = [];
  const cssVar = (name) => (getComputedStyle(document.documentElement).getPropertyValue(name) || "").trim();
  // RIMA brand palette: Indigo #4A43B2 / Emerald #26D05C (lifted in dark mode).
  const themeColors = () => {
    const dark = document.documentElement.dataset.theme === "dark";
    const brand = cssVar("--brand") || (dark ? "#6A63D9" : "#4A43B2");
    const emerald = cssVar("--emerald") || (dark ? "#2EDB66" : "#26D05C");
    return {
      dark,
      brand,
      emerald,
      brandFill: dark ? "rgba(106, 99, 217, 0.15)" : "rgba(74, 67, 178, 0.15)",
      emeraldFill: dark ? "rgba(46, 219, 102, 0.15)" : "rgba(38, 208, 92, 0.15)",
      brandBar: dark ? "rgba(106, 99, 217, 0.82)" : "rgba(74, 67, 178, 0.82)",
      brandSoft: dark ? "rgba(106, 99, 217, 0.45)" : "rgba(74, 67, 178, 0.40)",
      emeraldSoft: dark ? "rgba(46, 219, 102, 0.45)" : "rgba(38, 208, 92, 0.40)",
      amber: cssVar("--amber") || (dark ? "#FBBF24" : "#D97706"),
      rose: cssVar("--rose") || (dark ? "#FB7185" : "#E11D48"),
      cyan: cssVar("--cyan") || (dark ? "#22D3EE" : "#0891B2"),
      neutral: "#94A3B8",
      text: cssVar("--ink-muted") || (dark ? "#CBD5E1" : "#6B7280"),
      grid: dark ? "rgba(51, 65, 85, 0.7)" : "rgba(226, 229, 236, 0.9)",
      tooltip: cssVar("--ink") || (dark ? "#F1F5F9" : "#1E2430"),
      tooltipText: dark ? "#0F172A" : "#FFFFFF",
      surface: cssVar("--surface") || (dark ? "#1E293B" : "#FFFFFF")
    };
  };
  const seriesColor = (colors, key) => {
    const map = {
      brand: colors.brand,
      brandFill: colors.brandFill,
      brandBar: colors.brandBar,
      brandSoft: colors.brandSoft,
      emerald: colors.emerald,
      emeraldFill: colors.emeraldFill,
      emeraldSoft: colors.emeraldSoft,
      amber: colors.amber,
      rose: colors.rose,
      cyan: colors.cyan,
      neutral: colors.neutral
    };
    return map[key] || colors.brand;
  };
  const statusSeriesKey = (label) => {
    const text = String(label || "").toLowerCase();
    if (text.includes("deliver") || text.includes("dispatch") || text.includes("received") || text.includes("fulfilled")) return "emerald";
    if (text.includes("pending") || text.includes("low") || text.includes("cancel") || text.includes("warning")) return text.includes("cancel") ? "neutral" : "amber";
    if (text.includes("partial")) return "cyan";
    if (text.includes("approv") || text.includes("ordered") || text.includes("ready") || text.includes("open")) return "brand";
    return "brand";
  };
  const fallbackPalette = ["brand", "emerald", "brandSoft", "emeraldSoft", "amber", "cyan", "rose", "neutral"];
  const syncChartTheme = () => {
    if (typeof Chart === "undefined") return;
    const colors = themeColors();
    Chart.defaults.color = colors.text;
    Chart.defaults.borderColor = colors.grid;
    Chart.defaults.scale.grid.color = colors.grid;
    Chart.defaults.plugins.legend.labels.color = colors.text;
    charts.forEach((chart) => {
      chart.options.color = colors.text;
      if (chart.config.type === "doughnut") {
        chart.data.datasets.forEach((dataset) => {
          dataset.borderColor = colors.surface;
          if (Array.isArray(dataset._paletteKeys)) {
            dataset.backgroundColor = dataset._paletteKeys.map((key) => seriesColor(colors, key));
          }
        });
      } else {
        chart.data.datasets.forEach((dataset) => {
          if (dataset._borderKey) dataset.borderColor = seriesColor(colors, dataset._borderKey);
          if (dataset._fillKey) dataset.backgroundColor = seriesColor(colors, dataset._fillKey);
          if (dataset._hoverKey) dataset.hoverBackgroundColor = seriesColor(colors, dataset._hoverKey);
        });
      }
      if (chart.options.scales) {
        Object.values(chart.options.scales).forEach((scale) => {
          scale.ticks = { ...scale.ticks, color: colors.text };
          scale.grid = { ...scale.grid, color: colors.grid };
        });
      }
      if (chart.options.plugins?.legend?.labels) {
        chart.options.plugins.legend.labels.color = colors.text;
      }
      if (chart.options.plugins?.tooltip) {
        chart.options.plugins.tooltip.backgroundColor = colors.tooltip;
        chart.options.plugins.tooltip.titleColor = colors.tooltipText;
        chart.options.plugins.tooltip.bodyColor = colors.tooltipText;
      }
      chart.update("none");
    });
  };
  const applyTheme = (theme, save = true) => {
    const selected = theme === "dark" ? "dark" : "light";
    document.documentElement.dataset.theme = selected;
    if (save) {
      try {
        localStorage.setItem("rima_theme", selected);
      } catch (_) {
        // The current page still uses the selected theme when storage is unavailable.
      }
    }
    const dark = selected === "dark";
    themeToggle?.setAttribute("aria-label", dark ? "Switch to light mode" : "Switch to dark mode");
    themeToggle?.setAttribute("title", dark ? "Switch to light mode" : "Switch to dark mode");
    const icon = themeToggle?.querySelector("i");
    if (icon) icon.className = dark ? "fa-solid fa-sun" : "fa-solid fa-moon";
    syncChartTheme();
  };
  applyTheme(document.documentElement.dataset.theme, false);
  themeToggle?.addEventListener("click", () => {
    applyTheme(document.documentElement.dataset.theme === "dark" ? "light" : "dark");
  });

  if (typeof Chart === "undefined") return;
  Chart.defaults.font.family = "Inter, system-ui, -apple-system, sans-serif";

  const readData = (canvas, key) => JSON.parse(canvas.dataset[key] || "[]");
  const createLineChart = (id, datasets, valueFormatter = (value) => value.toLocaleString()) => {
    const canvas = document.getElementById(id);
    if (!canvas) return;
    const colors = themeColors();
    const chart = new Chart(canvas, {
      type: "line",
      data: {
        labels: readData(canvas, "labels"),
        datasets: datasets.map((dataset) => ({
          ...dataset,
          fill: true,
          tension: 0.35,
          pointRadius: 3,
          pointHoverRadius: 5,
          borderWidth: 2,
          _borderKey: dataset.borderKey,
          _fillKey: dataset.fillKey,
          borderColor: seriesColor(colors, dataset.borderKey),
          backgroundColor: seriesColor(colors, dataset.fillKey)
        }))
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { intersect: false, mode: "index" },
        plugins: {
          legend: { display: datasets.length > 1, position: "bottom" },
          tooltip: {
            backgroundColor: colors.tooltip,
            titleColor: colors.tooltipText,
            bodyColor: colors.tooltipText,
            padding: 10,
            cornerRadius: 8,
            callbacks: { label: (context) => ` ${context.dataset.label}: ${valueFormatter(Number(context.parsed.y || 0))}` }
          }
        },
        scales: {
          x: { grid: { display: false }, border: { display: false } },
          y: { beginAtZero: true, border: { display: false } }
        }
      }
    });
    charts.push(chart);
  };
  const revenueCanvas = document.getElementById("revenueChart");
  if (revenueCanvas) {
    createLineChart("revenueChart", [{
      label: "Revenue (UGX)",
      data: readData(revenueCanvas, "values"),
      borderKey: "brand",
      fillKey: "brandFill"
    }], (value) => `UGX ${value.toLocaleString()}`);
  }
  const orderVolumeCanvas = document.getElementById("orderVolumeChart");
  if (orderVolumeCanvas) {
    createLineChart("orderVolumeChart", [{
      label: "Orders",
      data: readData(orderVolumeCanvas, "values"),
      borderKey: "emerald",
      fillKey: "emeraldFill"
    }]);
  }
  const movementCanvas = document.getElementById("stockMovementChart");
  if (movementCanvas) {
    createLineChart("stockMovementChart", [
      { label: "Received", data: readData(movementCanvas, "received"), borderKey: "emerald", fillKey: "emeraldFill" },
      { label: "Dispatched", data: readData(movementCanvas, "dispatched"), borderKey: "brand", fillKey: "brandFill" }
    ]);
  }

  const makeDonut = (id, keys = fallbackPalette, semantic = false) => {
    const canvas = document.getElementById(id);
    if (!canvas) return;
    const colors = themeColors();
    const labels = readData(canvas, "labels");
    const paletteKeys = labels.map((label, index) =>
      semantic ? statusSeriesKey(label) : keys[index % keys.length]
    );
    const chart = new Chart(canvas, {
      type: "doughnut",
      data: {
        labels,
        datasets: [{
          data: readData(canvas, "values"),
          backgroundColor: paletteKeys.map((key) => seriesColor(colors, key)),
          borderColor: colors.surface,
          borderWidth: 2,
          hoverOffset: 4,
          spacing: 2,
          borderRadius: 4,
          _paletteKeys: paletteKeys
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: "72%",
        plugins: {
          legend: {
            position: "bottom",
            labels: { color: colors.text, usePointStyle: true, pointStyle: "circle", padding: 14, boxWidth: 8, boxHeight: 8 }
          },
          tooltip: { backgroundColor: colors.tooltip, titleColor: colors.tooltipText, bodyColor: colors.tooltipText }
        }
      }
    });
    charts.push(chart);
  };
  const categoryCanvas = document.getElementById("categoryChart");
  if (categoryCanvas) {
    const colors = themeColors();
    const chart = new Chart(categoryCanvas, {
      type: "bar",
      data: {
        labels: readData(categoryCanvas, "labels"),
        datasets: [{
          label: "Units in stock",
          data: readData(categoryCanvas, "values"),
          backgroundColor: colors.brandBar,
          hoverBackgroundColor: colors.brand,
          borderRadius: 7,
          borderSkipped: false,
          maxBarThickness: 44,
          _fillKey: "brandBar",
          _hoverKey: "brand"
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { backgroundColor: colors.tooltip, titleColor: colors.tooltipText, bodyColor: colors.tooltipText } },
        scales: { x: { grid: { display: false }, border: { display: false } }, y: { beginAtZero: true, border: { display: false } } }
      }
    });
    charts.push(chart);
  }
  makeDonut("orderStatusChart", fallbackPalette, true);
  makeDonut("deliveryStatusChart", ["amber", "emerald", "emeraldSoft"], true);
  makeDonut("purchaseStatusChart", ["brand", "brandSoft", "emerald", "neutral"], true);
  syncChartTheme();
});
