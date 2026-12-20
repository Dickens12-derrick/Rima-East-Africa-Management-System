<?php
$user = current_user();
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);
$currentPage = $_GET["page"] ?? "dashboard";
// Small live counters for the shared shell (independent of page queries/routes).
$shellLowStock = 0;
$shellOpenOrders = 0;
$shellPendingDeliveries = 0;
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $shellLowStock = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE quantity<=reorder_level")->fetchColumn();
        $shellOpenOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status NOT IN ('Delivered','Cancelled')")->fetchColumn();
        $shellPendingDeliveries = (int) $pdo->query("SELECT COUNT(*) FROM deliveries WHERE status IN ('Pending','Dispatched')")->fetchColumn();
    }
} catch (Throwable $e) {
    // Keep the shell renderable if a counter query fails.
}
$navItems = [
    ["dashboard", "Dashboard", "fa-gauge-high", "Workspace"],
    ["products", "Products & Stock", "fa-boxes-stacked", "Operations"],
    ["customers", "Customers", "fa-hospital-user", "Operations"],
    ["suppliers", "Suppliers", "fa-truck-field", "Operations"],
    ["orders", "Customer Orders", "fa-cart-shopping", "Operations"],
    ["purchases", "Purchase Orders", "fa-file-invoice", "Operations"],
    ["deliveries", "Deliveries", "fa-truck-fast", "Operations"],
    ["reports", "Reports", "fa-chart-column", "Administration"],
];
if (has_role(["admin"])) {
    $navItems[] = ["users", "User Accounts", "fa-users-gear", "Administration"];
    $navItems[] = ["audit", "Audit Trail", "fa-clipboard-list", "Administration"];
}
function nav_active(string $page, string $current): string {
    return $page === $current ? " active" : "";
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? APP_NAME) ?> | <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= $currentPage === "dashboard" ? "dashboard-body" : "" ?>">
    <div class="app-shell">
        <aside class="sidebar" id="appSidebar" aria-label="Main sidebar">
            <div class="sidebar-brand">
                <a class="brand-link" href="index.php">
                    <span class="brand-mark"><i class="fa-solid fa-hospital"></i></span>
                    <span class="brand-text">
                        <span class="brand-name">RIMA</span>
                        <span class="brand-sub">Management</span>
                    </span>
                </a>
                <button class="icon-btn sidebar-close-mobile" id="sidebarCloseMobile" type="button" aria-label="Close menu">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section-label">Workspace</div>
                <a class="sidebar-link<?= nav_active('dashboard', $currentPage) ?>" href="index.php">
                    <span class="nav-icon"><i class="fa-solid fa-gauge-high"></i></span>
                    <span class="nav-label">Dashboard</span>
                </a>

                <div class="nav-section-label">Operations</div>
                <a class="sidebar-link<?= nav_active('products', $currentPage) ?>" href="index.php?page=products">
                    <span class="nav-icon"><i class="fa-solid fa-boxes-stacked"></i></span>
                    <span class="nav-label">Products &amp; Stock</span><?php if ($shellLowStock > 0): ?><span class="nav-badge rose"><?= $shellLowStock ?></span><?php endif; ?>
                </a>
                <a class="sidebar-link<?= nav_active('customers', $currentPage) ?>" href="index.php?page=customers">
                    <span class="nav-icon"><i class="fa-solid fa-hospital-user"></i></span>
                    <span class="nav-label">Customers</span>
                </a>
                <a class="sidebar-link<?= nav_active('suppliers', $currentPage) ?>" href="index.php?page=suppliers">
                    <span class="nav-icon"><i class="fa-solid fa-truck-field"></i></span>
                    <span class="nav-label">Suppliers</span>
                </a>
                <a class="sidebar-link<?= nav_active('orders', $currentPage) ?>" href="index.php?page=orders">
                    <span class="nav-icon"><i class="fa-solid fa-cart-shopping"></i></span>
                    <span class="nav-label">Customer Orders</span><?php if ($shellOpenOrders > 0): ?><span class="nav-badge amber"><?= $shellOpenOrders ?></span><?php endif; ?>
                </a>
                <a class="sidebar-link<?= nav_active('purchases', $currentPage) ?>" href="index.php?page=purchases">
                    <span class="nav-icon"><i class="fa-solid fa-file-invoice"></i></span>
                    <span class="nav-label">Purchase Orders</span>
                </a>
                <a class="sidebar-link<?= nav_active('deliveries', $currentPage) ?>" href="index.php?page=deliveries">
                    <span class="nav-icon"><i class="fa-solid fa-truck-fast"></i></span>
                    <span class="nav-label">Deliveries</span><?php if ($shellPendingDeliveries > 0): ?><span class="nav-badge indigo"><?= $shellPendingDeliveries ?></span><?php endif; ?>
                </a>

                <div class="nav-section-label">Administration</div>
                <a class="sidebar-link<?= nav_active('reports', $currentPage) ?>" href="index.php?page=reports">
                    <span class="nav-icon"><i class="fa-solid fa-chart-column"></i></span>
                    <span class="nav-label">Reports</span>
                </a>
                <?php if (has_role(["admin"])): ?>
                    <a class="sidebar-link<?= nav_active('users', $currentPage) ?>" href="index.php?page=users">
                        <span class="nav-icon"><i class="fa-solid fa-users-gear"></i></span>
                        <span class="nav-label">User Accounts</span>
                    </a>
                    <a class="sidebar-link<?= nav_active('audit', $currentPage) ?>" href="index.php?page=audit">
                        <span class="nav-icon"><i class="fa-solid fa-clipboard-list"></i></span>
                        <span class="nav-label">Audit Trail</span>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-note">
                    <div class="sidebar-note-icon"><i class="fa-solid fa-shield-halved"></i></div>
                    <div>
                        <div class="sidebar-note-title">Secure workspace</div>
                        <div class="sidebar-note-text">Authorized staff access only</div>
                    </div>
                </div>
            </div>
        </aside>

        <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

        <div class="app-main">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="icon-btn mobile-menu-btn" id="mobileMenuBtn" type="button" aria-label="Open menu" aria-controls="appSidebar" aria-expanded="false">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <button class="icon-btn desktop-collapse-btn" id="desktopCollapseBtn" type="button" aria-label="Collapse sidebar" aria-pressed="false">
                        <i class="fa-solid fa-table-columns"></i>
                    </button>
                    <div class="topbar-context">
                        <div class="topbar-eyebrow">RIMA East Africa Limited</div>
                        <div class="topbar-title"><?= e($pageTitle ?? 'Dashboard') ?></div>
                    </div>
                </div>
                <div class="topbar-right">
                    <div class="shell-alerts dropdown">
                        <button class="icon-btn dropdown-toggle no-caret" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Operations alerts">
                            <i class="fa-regular fa-bell"></i>
                            <?php if (($shellLowStock + $shellOpenOrders + $shellPendingDeliveries) > 0): ?><span class="alert-dot"></span><?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shell-alert-menu">
                            <div class="shell-alert-head">Operations alerts</div>
                            <a class="shell-alert-item" href="index.php?page=products"><span class="shell-alert-icon rose"><i class="fa-solid fa-triangle-exclamation"></i></span><span><strong><?= $shellLowStock ?></strong> low-stock items</span></a>
                            <a class="shell-alert-item" href="index.php?page=orders"><span class="shell-alert-icon amber"><i class="fa-solid fa-cart-shopping"></i></span><span><strong><?= $shellOpenOrders ?></strong> open orders</span></a>
                            <a class="shell-alert-item" href="index.php?page=deliveries"><span class="shell-alert-icon indigo"><i class="fa-solid fa-truck-fast"></i></span><span><strong><?= $shellPendingDeliveries ?></strong> pending deliveries</span></a>
                        </div>
                    </div>
                    <div class="topbar-date d-none d-md-flex">
                        <i class="fa-regular fa-calendar"></i>
                        <span><?= date('d M Y') ?></span>
                    </div>
                    <div class="user-chip">
                        <div class="user-avatar"><?= e(strtoupper(substr((string)($user['full_name'] ?? 'U'), 0, 1))) ?></div>
                        <div class="user-meta">
                            <div class="user-name"><?= e($user["full_name"] ?? "") ?></div>
                            <div class="user-role"><?= e(ucfirst($user["role"] ?? "")) ?></div>
                        </div>
                    </div>
                    <a class="btn btn-sm btn-outline-light topbar-logout" href="logout.php" title="Logout">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span class="d-none d-sm-inline">Logout</span>
                    </a>
                </div>
            </header>

            <main class="page-content">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash["type"]) ?> alert-dismissible fade show app-alert" role="alert">
                        <div class="alert-icon">
                            <?php if (($flash["type"] ?? '') === 'success'): ?><i class="fa-solid fa-circle-check"></i>
                            <?php elseif (($flash["type"] ?? '') === 'danger'): ?><i class="fa-solid fa-circle-exclamation"></i>
                            <?php else: ?><i class="fa-solid fa-circle-info"></i><?php endif; ?>
                        </div>
                        <div class="alert-body"><?= e($flash["message"]) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
