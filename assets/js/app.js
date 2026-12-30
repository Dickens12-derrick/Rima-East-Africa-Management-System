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
  const themeColors = () => {
    const dark = document.documentElement.dataset.theme === "dark";
    return {
      text: dark ? "#cbd5e1" : "#64748b",
      grid: dark ? "rgba(148,163,184,0.18)" : "rgba(100,116,139,0.16)",
      tooltip: dark ? "#f1f5f9" : "#1e293b",
      tooltipText: dark ? "#0f172a" : "#f8fafc"
    };
  };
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
          dataset.borderColor = document.documentElement.dataset.theme === "dark" ? "#1e293b" : "#f8fafc";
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
          backgroundColor: dataset.fillColor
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
      borderColor: "#6366f1",
      fillColor: "rgba(99,102,241,0.14)"
    }], (value) => `UGX ${value.toLocaleString()}`);
  }
  const orderVolumeCanvas = document.getElementById("orderVolumeChart");
  if (orderVolumeCanvas) {
    createLineChart("orderVolumeChart", [{
      label: "Orders",
      data: readData(orderVolumeCanvas, "values"),
      borderColor: "#06b6d4",
      fillColor: "rgba(6,182,212,0.14)"
    }]);
  }
  const movementCanvas = document.getElementById("stockMovementChart");
  if (movementCanvas) {
    createLineChart("stockMovementChart", [
      { label: "Received", data: readData(movementCanvas, "received"), borderColor: "#10b981", fillColor: "rgba(16,185,129,0.12)" },
      { label: "Dispatched", data: readData(movementCanvas, "dispatched"), borderColor: "#f59e0b", fillColor: "rgba(245,158,11,0.12)" }
    ]);
  }

  const palette = ["#f59e0b", "#6366f1", "#06b6d4", "#10b981", "#22c55e", "#94a3b8", "#f43f5e", "#8b5cf6"];
  const makeDonut = (id, colors = palette) => {
    const canvas = document.getElementById(id);
    if (!canvas) return;
    const theme = themeColors();
    const chart = new Chart(canvas, {
      type: "doughnut",
      data: {
        labels: readData(canvas, "labels"),
        datasets: [{
          data: readData(canvas, "values"),
          backgroundColor: readData(canvas, "labels").map((_, index) => colors[index % colors.length]),
          borderColor: document.documentElement.dataset.theme === "dark" ? "#1e293b" : "#f8fafc",
          borderWidth: 2,
          hoverOffset: 4,
          spacing: 2,
          borderRadius: 4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: "72%",
        plugins: {
          legend: {
            position: "bottom",
            labels: { color: theme.text, usePointStyle: true, pointStyle: "circle", padding: 14, boxWidth: 8, boxHeight: 8 }
          },
          tooltip: { backgroundColor: theme.tooltip, titleColor: theme.tooltipText, bodyColor: theme.tooltipText }
        }
      }
    });
    charts.push(chart);
  };
  const categoryCanvas = document.getElementById("categoryChart");
  if (categoryCanvas) {
    const chart = new Chart(categoryCanvas, {
      type: "bar",
      data: {
        labels: readData(categoryCanvas, "labels"),
        datasets: [{ label: "Units in stock", data: readData(categoryCanvas, "values"), backgroundColor: "rgba(99,102,241,0.82)", hoverBackgroundColor: "#6366f1", borderRadius: 7, borderSkipped: false, maxBarThickness: 44 }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { backgroundColor: themeColors().tooltip, titleColor: themeColors().tooltipText, bodyColor: themeColors().tooltipText } },
        scales: { x: { grid: { display: false }, border: { display: false } }, y: { beginAtZero: true, border: { display: false } } }
      }
    });
    charts.push(chart);
  }
  makeDonut("orderStatusChart", palette);
  makeDonut("deliveryStatusChart", ["#f59e0b", "#6366f1", "#10b981"]);
  makeDonut("purchaseStatusChart", ["#6366f1", "#06b6d4", "#10b981", "#94a3b8"]);
  syncChartTheme();
});
