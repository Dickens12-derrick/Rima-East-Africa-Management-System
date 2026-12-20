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
    mobileBtn?.setAttribute("aria-expanded", "true");
    document.body.classList.add("sidebar-open");
  };
  const closeMobile = () => {
    sidebar?.classList.remove("open");
    overlay?.classList.remove("show");
    mobileBtn?.setAttribute("aria-expanded", "false");
    document.body.classList.remove("sidebar-open");
  };
  mobileBtn?.addEventListener("click", openMobile);
  mobileClose?.addEventListener("click", closeMobile);
  overlay?.addEventListener("click", closeMobile);
  window.addEventListener("resize", () => {
    if (window.innerWidth >= 992) closeMobile();
  });
  // Close drawer when a nav link is clicked on mobile
  sidebar?.querySelectorAll("a.sidebar-link").forEach((a) => {
    a.addEventListener("click", () => { if (window.innerWidth < 992) closeMobile(); });
  });

  // Sidebar: desktop collapse (persisted)
  const desktopBtn = document.getElementById("desktopCollapseBtn");
  const applyCollapsed = (collapsed) => {
    document.body.classList.toggle("sidebar-collapsed", collapsed);
    desktopBtn?.setAttribute("aria-pressed", collapsed ? "true" : "false");
    desktopBtn?.setAttribute("aria-label", collapsed ? "Expand sidebar" : "Collapse sidebar");
    const icon = desktopBtn?.querySelector("i");
    if (icon) icon.className = collapsed ? "fa-solid fa-angles-right" : "fa-solid fa-table-columns";
  };
  const saved = localStorage.getItem("rima_sidebar_collapsed") === "1";
  if (window.innerWidth >= 992) applyCollapsed(saved);
  desktopBtn?.addEventListener("click", () => {
    const next = !document.body.classList.contains("sidebar-collapsed");
    localStorage.setItem("rima_sidebar_collapsed", next ? "1" : "0");
    applyCollapsed(next);
  });

  // Clickable table rows
  document.querySelectorAll("tr[data-href]").forEach((row) => {
    row.addEventListener("click", (e) => {
      if (e.target.closest("a, button, input, select, textarea, label, form")) return;
      window.location.href = row.dataset.href;
    });
  });

  // Dashboard charts (Chart.js)
  const chartDefaults = () => {
    if (typeof Chart === "undefined") return;
    Chart.defaults.font.family = "Inter, system-ui, -apple-system, sans-serif";
    Chart.defaults.color = "#64748b";
    Chart.defaults.scale.grid.color = "rgba(148,163,184,0.12)";
  };
  chartDefaults();

  const revenueCanvas = document.getElementById("revenueChart");
  if (revenueCanvas && typeof Chart !== "undefined") {
    const labels = JSON.parse(revenueCanvas.dataset.labels || "[]");
    const values = JSON.parse(revenueCanvas.dataset.values || "[]");
    new Chart(revenueCanvas, {
      type: "bar",
      data: {
        labels,
        datasets: [{
          label: "Revenue (UGX)",
          data: values,
          backgroundColor: "rgba(79, 93, 255, 0.82)",
          hoverBackgroundColor: "rgba(79, 93, 255, 1)",
          borderRadius: 8,
          borderSkipped: false,
          maxBarThickness: 44
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: "#0f172a",
            padding: 10,
            cornerRadius: 8,
            callbacks: {
              label: (ctx) => " UGX " + Number(ctx.parsed.y || 0).toLocaleString()
            }
          }
        },
        scales: {
          x: { grid: { display: false }, border: { display: false } },
          y: {
            border: { display: false },
            ticks: {
              callback: (v) => {
                const n = Number(v);
                if (n >= 1000000) return (n / 1000000).toFixed(1) + "M";
                if (n >= 1000) return (n / 1000).toFixed(0) + "K";
                return n;
              }
            }
          }
        }
      }
    });
  }

  const makeDonut = (id, palette) => {
    const canvas = document.getElementById(id);
    if (!canvas || typeof Chart === "undefined") return;
    const labels = JSON.parse(canvas.dataset.labels || "[]");
    const values = JSON.parse(canvas.dataset.values || "[]");
    new Chart(canvas, {
      type: "doughnut",
      data: {
        labels,
        datasets: [{
          data: values,
          backgroundColor: labels.map((_, i) => palette[i % palette.length]),
          borderWidth: 0,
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
            labels: { usePointStyle: true, pointStyle: "circle", padding: 14, boxWidth: 8, boxHeight: 8 }
          }
        }
      }
    });
  };
  const palette = ["#f59e0b","#4f5dff","#06b6d4","#10b981","#22c55e","#94a3b8","#f43f5e","#8b5cf6"];
  makeDonut("orderStatusChart", ["#f59e0b","#4f5dff","#06b6d4","#10b981","#22c55e","#94a3b8","#f43f5e","#8b5cf6"]);
  makeDonut("deliveryStatusChart", ["#f59e0b","#4f5dff","#10b981"]);
  makeDonut("categoryChart", ["#4f5dff","#10b981","#f59e0b","#06b6d4","#f43f5e","#8b5cf6","#0ea5e9","#94a3b8"]);
  makeDonut("purchaseStatusChart", ["#4f5dff","#06b6d4","#10b981","#94a3b8"]);
});
