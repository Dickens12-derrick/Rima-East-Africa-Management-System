<?php
require_once "config/config.php";
require_once "includes/functions.php";
require_login();
$page = $_GET["page"] ?? "dashboard";
$allowed = [
    "dashboard",
    "products",
    "customers",
    "suppliers",
    "orders",
    "purchases",
    "deliveries",
    "reports",
    "users",
    "audit",
];
if (!in_array($page, $allowed, true)) {
    $page = "dashboard";
}
require_page_access($page);
verify_csrf();

function page_start($title)
{
    global $pageTitle;
    $pageTitle = $title;
    require "includes/header.php";
}
function table_rows(PDO $pdo, string $sql, array $params = []): array
{
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}
function postv($k, $default = "")
{
    return trim((string) ($_POST[$k] ?? $default));
}
function can_edit_master()
{
    return has_role([
        "admin",
        "manager",
        "storekeeper",
        "procurement",
        "sales",
    ]);
}
function status_badge($s)
{
    $map = [
        "Pending" => "status-pending",
        "Approved" => "status-approved",
        "Partially Fulfilled" => "status-partial",
        "Ready for Delivery" => "status-ready",
        "Delivered" => "status-delivered",
        "Cancelled" => "status-cancelled",
        "Ordered" => "status-ordered",
        "Partially Received" => "status-partial",
        "Received" => "status-received",
        "Dispatched" => "status-dispatched",
    ];
    $class = $map[$s] ?? "status-cancelled";
    return '<span class="status-pill ' . $class . '"><span class="status-dot"></span>' . e($s) . '</span>';
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    try {
        if ($action === "save_product") {
            require_role(["admin", "manager", "storekeeper"]);
            $id = (int) ($_POST["id"] ?? 0);
            $data = [
                postv("sku"),
                postv("name"),
                (int) ($_POST["category_id"] ?? 0) ?: null,
                postv("description"),
                postv("unit", "Unit"),
                (float) ($_POST["cost_price"] ?? 0),
                (float) ($_POST["selling_price"] ?? 0),
                (int) ($_POST["reorder_level"] ?? 0),
            ];
            if ($id) {
                $q = $pdo->prepare(
                    "UPDATE products SET sku=?,name=?,category_id=?,description=?,unit=?,cost_price=?,selling_price=?,reorder_level=? WHERE id=?",
                );
                $q->execute([...$data, $id]);
                audit($pdo, "UPDATE PRODUCT", $data[1]);
            } else {
                $q = $pdo->prepare(
                    "INSERT INTO products(sku,name,category_id,description,unit,cost_price,selling_price,reorder_level) VALUES(?,?,?,?,?,?,?,?)",
                );
                $q->execute($data);
                audit($pdo, "CREATE PRODUCT", $data[1]);
            }
            flash("Product saved successfully.");
        } elseif ($action === "save_customer") {
            require_role(["admin", "manager", "sales"]);
            $id = (int) ($_POST["id"] ?? 0);
            $d = [
                postv("name"),
                postv("contact_person"),
                postv("email"),
                postv("phone"),
                postv("address"),
            ];
            if ($id) {
                $q = $pdo->prepare(
                    "UPDATE customers SET name=?,contact_person=?,email=?,phone=?,address=? WHERE id=?",
                );
                $q->execute([...$d, $id]);
            } else {
                $q = $pdo->prepare(
                    "INSERT INTO customers(name,contact_person,email,phone,address) VALUES(?,?,?,?,?)",
                );
                $q->execute($d);
            }
            audit($pdo, "SAVE CUSTOMER", $d[0]);
            flash("Customer saved.");
        } elseif ($action === "save_supplier") {
            require_role(["admin", "manager", "procurement"]);
            $id = (int) ($_POST["id"] ?? 0);
            $d = [
                postv("name"),
                postv("contact_person"),
                postv("email"),
                postv("phone"),
                postv("address"),
            ];
            if ($id) {
                $q = $pdo->prepare(
                    "UPDATE suppliers SET name=?,contact_person=?,email=?,phone=?,address=? WHERE id=?",
                );
                $q->execute([...$d, $id]);
            } else {
                $q = $pdo->prepare(
                    "INSERT INTO suppliers(name,contact_person,email,phone,address) VALUES(?,?,?,?,?)",
                );
                $q->execute($d);
            }
            audit($pdo, "SAVE SUPPLIER", $d[0]);
            flash("Supplier saved.");
        } elseif ($action === "create_order") {
            require_role(["admin", "manager", "sales"]);
            $customer = (int) ($_POST["customer_id"] ?? 0);
            $product = (int) ($_POST["product_id"] ?? 0);
            $qty = (int) ($_POST["quantity"] ?? 0);
            $price = (float) ($_POST["unit_price"] ?? 0);
            if (!$customer || !$product || $qty < 1 || $price < 0) {
                throw new Exception(
                    "Enter a customer, product, valid quantity and price.",
                );
            }
            $pdo->beginTransaction();
            $q = $pdo->prepare(
                "SELECT quantity FROM products WHERE id=? FOR UPDATE",
            );
            $q->execute([$product]);
            $stock = $q->fetchColumn();
            if ($stock === false) {
                throw new Exception("Product not found.");
            }
            $no =
                "RIMA-SO-" .
                date("Ymd") .
                "-" .
                strtoupper(bin2hex(random_bytes(2)));
            $total = $qty * $price;
            $q = $pdo->prepare(
                "INSERT INTO orders(order_no,customer_id,order_date,total,created_by,notes) VALUES(?,?,CURDATE(),?,?,?)",
            );
            $q->execute([
                $no,
                $customer,
                $total,
                current_user()["id"],
                postv("notes"),
            ]);
            $oid = (int) $pdo->lastInsertId();
            $q = $pdo->prepare(
                "INSERT INTO order_items(order_id,product_id,quantity,unit_price,line_total) VALUES(?,?,?,?,?)",
            );
            $q->execute([$oid, $product, $qty, $price, $total]);
            audit($pdo, "CREATE ORDER", $no);
            $pdo->commit();
            flash(
                "Order $no created. Stock is allocated only when dispatched.",
            );
        } elseif ($action === "update_order") {
            require_role(["admin", "manager", "sales", "logistics"]);
            $id = (int) $_POST["id"];
            $status = postv("status");
            $valid = [
                "Pending",
                "Approved",
                "Partially Fulfilled",
                "Ready for Delivery",
                "Delivered",
                "Cancelled",
            ];
            if (!in_array($status, $valid, true)) {
                throw new Exception("Invalid order status.");
            }
            $pdo->prepare("UPDATE orders SET status=? WHERE id=?")->execute([
                $status,
                $id,
            ]);
            audit($pdo, "UPDATE ORDER STATUS", "Order ID $id: $status");
            flash("Order status updated.");
        } elseif ($action === "create_purchase") {
            require_role(["admin", "manager", "procurement"]);
            $supplier = (int) $_POST["supplier_id"];
            $product = (int) $_POST["product_id"];
            $qty = (int) $_POST["quantity"];
            $cost = (float) $_POST["unit_cost"];
            if (!$supplier || !$product || $qty < 1 || $cost < 0) {
                throw new Exception("Complete all purchase fields correctly.");
            }
            $no =
                "RIMA-PO-" .
                date("Ymd") .
                "-" .
                strtoupper(bin2hex(random_bytes(2)));
            $total = $qty * $cost;
            $pdo->beginTransaction();
            $q = $pdo->prepare(
                "INSERT INTO purchase_orders(po_no,supplier_id,po_date,total,notes,created_by) VALUES(?,?,CURDATE(),?,?,?)",
            );
            $q->execute([
                $no,
                $supplier,
                $total,
                postv("notes"),
                current_user()["id"],
            ]);
            $pid = (int) $pdo->lastInsertId();
            $pdo->prepare(
                "INSERT INTO purchase_items(purchase_id,product_id,quantity,unit_cost,line_total) VALUES(?,?,?,?,?)",
            )->execute([$pid, $product, $qty, $cost, $total]);
            audit($pdo, "CREATE PURCHASE ORDER", $no);
            $pdo->commit();
            flash("Purchase order $no recorded.");
        } elseif ($action === "receive_purchase") {
            require_role(["admin", "manager", "storekeeper", "procurement"]);
            $pid = (int) $_POST["purchase_id"];
            $item = (int) $_POST["item_id"];
            $received = (int) $_POST["received"];
            if ($received < 1) {
                throw new Exception("Received quantity must be at least one.");
            }
            $pdo->beginTransaction();
            $q = $pdo->prepare(
                "SELECT pi.*,po.status FROM purchase_items pi JOIN purchase_orders po ON po.id=pi.purchase_id WHERE pi.id=? AND pi.purchase_id=? FOR UPDATE",
            );
            $q->execute([$item, $pid]);
            $it = $q->fetch();
            if (!$it) {
                throw new Exception("Purchase item not found.");
            }
            $remaining = (int) $it["quantity"] - (int) $it["received_quantity"];
            if ($received > $remaining) {
                throw new Exception(
                    "Received quantity exceeds outstanding quantity.",
                );
            }
            $pdo->prepare(
                "UPDATE purchase_items SET received_quantity=received_quantity+? WHERE id=?",
            )->execute([$received, $item]);
            $pdo->prepare(
                "UPDATE products SET quantity=quantity+? WHERE id=?",
            )->execute([$received, $it["product_id"]]);
            $pdo->prepare(
                "INSERT INTO stock_movements (
                    product_id,
                    movement_type,
                    quantity,
                    reference_type,
                    reference_id,
                    notes,
                    user_id
                ) VALUES (?, 'IN', ?, 'PURCHASE', ?, 'Goods received', ?)",
            )->execute([
                $it["product_id"],
                $received,
                $pid,
                current_user()["id"],
            ]);
            $q = $pdo->prepare(
                "SELECT SUM(quantity-received_quantity) FROM purchase_items WHERE purchase_id=?",
            );
            $q->execute([$pid]);
            $out = (int) $q->fetchColumn();
            $pdo->prepare(
                "UPDATE purchase_orders SET status=? WHERE id=?",
            )->execute([$out === 0 ? "Received" : "Partially Received", $pid]);
            audit($pdo, "RECEIVE GOODS", "PO ID $pid, quantity $received");
            $pdo->commit();
            flash("Goods received and inventory updated.");
        } elseif ($action === "create_delivery") {
            require_role(["admin", "manager", "logistics"]);
            $oid = (int) $_POST["order_id"];
            $date = postv("delivery_date") ?: null;
            $recipient = postv("recipient");
            $address = postv("delivery_address");
            $pdo->prepare(
                "INSERT INTO deliveries(order_id,delivery_date,recipient,delivery_address,tracking_reference,notes) VALUES(?,?,?,?,?,?)",
            )->execute([
                $oid,
                $date,
                $recipient,
                $address,
                postv("tracking_reference"),
                postv("notes"),
            ]);
            audit($pdo, "CREATE DELIVERY", "Order ID $oid");
            flash("Delivery record created.");
        } elseif ($action === "update_delivery") {
            require_role(["admin", "manager", "logistics"]);
            $id = (int) $_POST["id"];
            $status = postv("status");
            if (
                !in_array($status, ["Pending", "Dispatched", "Delivered"], true)
            ) {
                throw new Exception("Invalid delivery status.");
            }
            $pdo->beginTransaction();
            $q = $pdo->prepare(
                "SELECT * FROM deliveries WHERE id=? FOR UPDATE",
            );
            $q->execute([$id]);
            $del = $q->fetch();
            if (!$del) {
                throw new Exception("Delivery not found.");
            }
            if ($status === "Dispatched" && $del["status"] === "Pending") {
                $q = $pdo->prepare(
                    "SELECT oi.product_id, oi.quantity, p.quantity AS stock
                    FROM order_items oi
                    JOIN products p ON p.id = oi.product_id
                    WHERE oi.order_id = ?
                    FOR UPDATE",
                );
                $q->execute([$del["order_id"]]);
                $items = $q->fetchAll();
                foreach ($items as $it) {
                    if ($it["stock"] < $it["quantity"]) {
                        throw new Exception(
                            "Insufficient stock to dispatch this order.",
                        );
                    }
                }
                foreach ($items as $it) {
                    $pdo->prepare(
                        "UPDATE products SET quantity=quantity-? WHERE id=?",
                    )->execute([$it["quantity"], $it["product_id"]]);
                    $pdo->prepare(
                        "INSERT INTO stock_movements (
                            product_id,
                            movement_type,
                            quantity,
                            reference_type,
                            reference_id,
                            notes,
                            user_id
                        ) VALUES (?, 'OUT', ?, 'ORDER', ?, 'Order dispatched', ?)",
                    )->execute([
                        $it["product_id"],
                        $it["quantity"],
                        $del["order_id"],
                        current_user()["id"],
                    ]);
                }
            }
            $pdo->prepare("UPDATE deliveries SET status=? WHERE id=?")->execute(
                [$status, $id],
            );
            if ($status === "Delivered") {
                $pdo->prepare(
                    "UPDATE orders SET status='Delivered' WHERE id=?",
                )->execute([$del["order_id"]]);
            } elseif ($status === "Dispatched") {
                $pdo->prepare(
                    "UPDATE orders SET status='Ready for Delivery' WHERE id=?",
                )->execute([$del["order_id"]]);
            }
            audit($pdo, "UPDATE DELIVERY", "Delivery $id: $status");
            $pdo->commit();
            flash("Delivery status updated.");
        } elseif ($action === "create_user") {
            require_role(["admin"]);
            $name = postv("full_name");
            $email = postv("email");
            $pass = $_POST["password"] ?? "";
            $role = postv("role");
            if (strlen($pass) < 10) {
                throw new Exception("Password must be at least 10 characters.");
            }
            if (
                !in_array(
                    $role,
                    [
                        "admin",
                        "manager",
                        "sales",
                        "procurement",
                        "storekeeper",
                        "logistics",
                    ],
                    true,
                )
            ) {
                throw new Exception("Invalid role.");
            }
            $q = $pdo->prepare(
                "INSERT INTO users(full_name,email,password,role) VALUES(?,?,?,?)",
            );
            $q->execute([
                $name,
                $email,
                password_hash($pass, PASSWORD_DEFAULT),
                $role,
            ]);
            audit($pdo, "CREATE USER", $email);
            flash("User account created.");
        } elseif ($action === "adjust_stock") {
            require_role(["admin", "manager", "storekeeper"]);
            $product = (int) $_POST["product_id"];
            $qty = (int) $_POST["quantity"];
            $direction = postv("direction");
            if ($qty < 1 || !in_array($direction, ["IN", "OUT"], true)) {
                throw new Exception("Enter a valid adjustment.");
            }
            $pdo->beginTransaction();
            $q = $pdo->prepare(
                "SELECT quantity FROM products WHERE id=? FOR UPDATE",
            );
            $q->execute([$product]);
            $stock = (int) $q->fetchColumn();
            if ($direction === "OUT" && $stock < $qty) {
                throw new Exception("Adjustment would make stock negative.");
            }
            $delta = $direction === "IN" ? $qty : -$qty;
            $pdo->prepare(
                "UPDATE products SET quantity=quantity+? WHERE id=?",
            )->execute([$delta, $product]);
            $pdo->prepare(
                "INSERT INTO stock_movements(product_id,movement_type,quantity,reference_type,notes,user_id) VALUES(?,'ADJUSTMENT',?,'MANUAL',?,?)",
            )->execute([
                $product,
                $delta,
                "Manual stock adjustment",
                current_user()["id"],
            ]);
            audit($pdo, "STOCK ADJUSTMENT", "Product $product $direction $qty");
            $pdo->commit();
            flash("Stock adjusted.");
        }
        redirect("index.php?page=" . $page);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash($ex->getMessage(), "danger");
        redirect("index.php?page=" . $page);
    }
}

if ($page === "dashboard") {

    page_start("Dashboard");
    $role = current_user()["role"];
    $canSeeSales = has_role(["admin", "manager", "sales"]);
    $canSeeInventory = has_role(["admin", "manager", "storekeeper"]);
    $canSeeProcurement = has_role(["admin", "manager", "procurement"]);
    $canSeeLogistics = has_role(["admin", "manager", "logistics"]);
    $kpis = [];

    if ($canSeeInventory) {
        $products = (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
        $low = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE quantity<=reorder_level")->fetchColumn();
        $outOfStock = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE quantity<=0")->fetchColumn();
        $kpis[] = ["Products", $products, "fa-boxes-stacked", "indigo", "index.php?page=products", "In catalog"];
        $kpis[] = ["Low Stock Items", $low, "fa-triangle-exclamation", "rose", "index.php?page=products", "At or below reorder"];
        if ($role === "storekeeper") {
            $kpis[] = ["Out of Stock", $outOfStock, "fa-circle-exclamation", "amber", "index.php?page=products", "Require replenishment"];
        }
        $lowitems = table_rows(
            $pdo,
            "SELECT * FROM products WHERE quantity<=reorder_level ORDER BY (quantity - reorder_level) ASC, quantity ASC LIMIT 4",
        );
        $categoryRows = table_rows(
            $pdo,
            "SELECT COALESCE(c.name,'Other') name, SUM(p.quantity) stock
            FROM products p LEFT JOIN categories c ON c.id=p.category_id
            GROUP BY COALESCE(c.name,'Other') ORDER BY stock DESC LIMIT 8",
        );
        $categoryLabels = array_column($categoryRows, "name");
        $categoryValues = array_map(fn($r) => (int) $r["stock"], $categoryRows);

        $latestMovement = $pdo->query("SELECT MAX(created_at) FROM stock_movements")->fetchColumn();
        $movementEnd = $latestMovement
            ? new DateTimeImmutable((string) $latestMovement)
            : new DateTimeImmutable();
        $movementStart = $movementEnd->modify("first day of this month")->modify("-5 months");
        $movementEndExclusive = $movementEnd->modify("first day of next month");
        $movementRows = table_rows(
            $pdo,
            "SELECT DATE_FORMAT(created_at, '%Y-%m') ym,
                SUM(CASE WHEN movement_type='IN' AND reference_type='PURCHASE' THEN quantity ELSE 0 END) received,
                SUM(CASE WHEN movement_type='OUT' AND reference_type='ORDER' THEN quantity ELSE 0 END) dispatched
            FROM stock_movements WHERE created_at >= ? AND created_at < ?
            GROUP BY ym ORDER BY ym",
            [$movementStart->format("Y-m-d"), $movementEndExclusive->format("Y-m-d")],
        );
        $movementByMonth = [];
        foreach ($movementRows as $row) {
            $movementByMonth[$row["ym"]] = $row;
        }
        $movementLabels = $receivedValues = $dispatchedValues = [];
        for ($monthOffset = 0; $monthOffset < 6; $monthOffset++) {
            $month = $movementStart->modify("+{$monthOffset} months");
            $monthData = $movementByMonth[$month->format("Y-m")] ?? [];
            $movementLabels[] = $month->format("M");
            $receivedValues[] = (int) ($monthData["received"] ?? 0);
            $dispatchedValues[] = (int) ($monthData["dispatched"] ?? 0);
        }
    }

    if ($canSeeSales) {
        $customers = (int) $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
        $orders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status NOT IN ('Delivered','Cancelled')")->fetchColumn();
        $kpis[] = ["Customers", $customers, "fa-hospital-user", "emerald", "index.php?page=customers", "Active accounts"];
        $kpis[] = ["Open Orders", $orders, "fa-cart-shopping", "amber", "index.php?page=orders", "Need attention"];
        $recent = table_rows(
            $pdo,
            "SELECT o.*,c.name customer FROM orders o JOIN customers c ON c.id=o.customer_id ORDER BY o.id DESC LIMIT 7",
        );
        $latestOrderDate = $pdo->query("SELECT MAX(order_date) FROM orders")->fetchColumn();
        $revenueEnd = $latestOrderDate
            ? new DateTimeImmutable((string) $latestOrderDate)
            : new DateTimeImmutable();
        $revenueStart = $revenueEnd->modify("first day of this month")->modify("-5 months");
        $revenueEndExclusive = $revenueEnd->modify("first day of next month");
        $salesRows = table_rows(
            $pdo,
            "SELECT DATE_FORMAT(order_date, '%Y-%m') ym, SUM(total) total, COUNT(*) order_count
            FROM orders WHERE order_date >= ? AND order_date < ?
            GROUP BY ym ORDER BY ym",
            [$revenueStart->format("Y-m-d"), $revenueEndExclusive->format("Y-m-d")],
        );
        $salesByMonth = [];
        foreach ($salesRows as $row) {
            $salesByMonth[$row["ym"]] = $row;
        }
        $revenueLabels = $revenueValues = $orderVolumeValues = [];
        for ($monthOffset = 0; $monthOffset < 6; $monthOffset++) {
            $month = $revenueStart->modify("+{$monthOffset} months");
            $monthData = $salesByMonth[$month->format("Y-m")] ?? [];
            $revenueLabels[] = $month->format("M");
            $revenueValues[] = (float) ($monthData["total"] ?? 0);
            $orderVolumeValues[] = (int) ($monthData["order_count"] ?? 0);
        }
        $orderStatusRows = table_rows($pdo, "SELECT status, COUNT(*) c FROM orders GROUP BY status ORDER BY c DESC");
        $orderStatusLabels = array_column($orderStatusRows, "status");
        $orderStatusValues = array_map(fn($r) => (int) $r["c"], $orderStatusRows);
    }

    if ($canSeeProcurement) {
        $suppliers = (int) $pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
        $purchaseOrders = (int) $pdo->query("SELECT COUNT(*) FROM purchase_orders")->fetchColumn();
        $kpis[] = ["Suppliers", $suppliers, "fa-truck-field", "cyan", "index.php?page=suppliers", "Registered suppliers"];
        $kpis[] = ["Purchase Orders", $purchaseOrders, "fa-file-invoice", "amber", "index.php?page=purchases", "All purchase orders"];
        $poRows = table_rows($pdo, "SELECT status, COUNT(*) c FROM purchase_orders GROUP BY status ORDER BY c DESC");
        $poLabels = array_column($poRows, "status");
        $poValues = array_map(fn($r) => (int) $r["c"], $poRows);
    }

    if ($canSeeLogistics) {
        $openOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status NOT IN ('Delivered','Cancelled')")->fetchColumn();
        $pendingDeliveries = (int) $pdo->query("SELECT COUNT(*) FROM deliveries WHERE status='Pending'")->fetchColumn();
        $dispatchedDeliveries = (int) $pdo->query("SELECT COUNT(*) FROM deliveries WHERE status='Dispatched'")->fetchColumn();
        if ($role === "logistics") {
            $kpis[] = ["Open Orders", $openOrders, "fa-cart-shopping", "amber", "index.php?page=orders", "Ready for fulfilment"];
        }
        $kpis[] = ["Pending Deliveries", $pendingDeliveries, "fa-truck-fast", "indigo", "index.php?page=deliveries", "Awaiting dispatch"];
        if ($role === "logistics") {
            $kpis[] = ["Dispatched", $dispatchedDeliveries, "fa-route", "emerald", "index.php?page=deliveries", "In transit"];
        }
        $deliveryRows = table_rows($pdo, "SELECT status, COUNT(*) c FROM deliveries GROUP BY status ORDER BY FIELD(status,'Pending','Dispatched','Delivered')");
        $deliveryLabels = array_column($deliveryRows, "status");
        $deliveryValues = array_map(fn($r) => (int) $r["c"], $deliveryRows);
    }

    $dashboardTitle = match ($role) {
        "sales" => "Sales overview",
        "procurement" => "Procurement overview",
        "storekeeper" => "Inventory overview",
        "logistics" => "Logistics overview",
        default => "Operations overview",
    };
    $dashboardSubtitle = match ($role) {
        "sales" => "Customer accounts, order activity and revenue trends.",
        "procurement" => "Supplier activity, purchase orders and stock replenishment.",
        "storekeeper" => "Inventory availability, stock movements and items to replenish.",
        "logistics" => "Open orders and delivery activity across the fulfilment pipeline.",
        default => "A live overview of sales, inventory, procurement and fulfilment.",
    };
    ?>
<div class="dashboard-heading dashboard-section mb-4">
    <div>
        <h2 class="page-title"><?= e($dashboardTitle) ?></h2>
        <div class="page-subtitle"><?= e($dashboardSubtitle) ?></div>
    </div>
    <div class="dashboard-heading-actions">
        <span class="dashboard-date"><i class="fa-regular fa-calendar"></i><?= date("l, d M Y") ?></span>
        <?php if (has_role(["admin", "manager", "sales"])): ?>
            <a class="btn btn-primary" href="index.php?page=orders"><i class="fa-solid fa-plus me-1"></i>New customer order</a>
        <?php elseif (has_role(["procurement"])): ?>
            <a class="btn btn-primary" href="index.php?page=purchases"><i class="fa-solid fa-plus me-1"></i>New purchase order</a>
        <?php elseif (has_role(["storekeeper"])): ?>
            <a class="btn btn-primary" href="index.php?page=products"><i class="fa-solid fa-boxes-stacked me-1"></i>Manage stock</a>
        <?php elseif (has_role(["logistics"])): ?>
            <a class="btn btn-primary" href="index.php?page=deliveries"><i class="fa-solid fa-truck-fast me-1"></i>Track deliveries</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4 dashboard-kpis">
    <?php foreach ($kpis as $k): ?>
    <div class="col-12 col-sm-6 col-xl-3">
        <a class="stat-card-link" href="<?= e($k[4]) ?>">
            <div class="stat-card">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-label"><?= e($k[0]) ?></div>
                        <div class="stat-value"><?= number_format($k[1]) ?></div>
                    </div>
                    <div class="stat-icon <?= e($k[3]) ?>"><i class="fa-solid <?= e($k[2]) ?>"></i></div>
                </div>
                <div class="stat-meta">
                    <span class="stat-meta-text"><?= e($k[5]) ?></span>
                    <span class="stat-meta-link">View all <i class="fa-solid fa-arrow-right"></i></span>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4 dashboard-analytics">
    <?php if ($canSeeSales): ?>
    <div class="col-lg-8">
        <div class="panel h-100">
            <div class="panel-header">
                <div>
                    <h5 class="panel-title">Monthly revenue</h5>
                    <div class="panel-subtitle">Order value (UGX), six months through latest activity</div>
                </div>
                <span class="status-pill status-approved"><span class="status-dot"></span>Live data</span>
            </div>
            <div class="chart-wrapper chart-wrap line">
                <canvas id="revenueChart" data-labels='<?= e(json_encode($revenueLabels)) ?>' data-values='<?= e(json_encode($revenueValues)) ?>'></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="panel h-100">
            <div class="panel-header">
                <div>
                    <h5 class="panel-title">Order volume</h5>
                    <div class="panel-subtitle">Orders placed each month</div>
                </div>
                <a class="btn btn-sm btn-light" href="index.php?page=orders">View orders</a>
            </div>
            <div class="chart-wrapper chart-wrap line">
                <canvas id="orderVolumeChart" data-labels='<?= e(json_encode($revenueLabels)) ?>' data-values='<?= e(json_encode($orderVolumeValues)) ?>'></canvas>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($canSeeInventory): ?>
    <div class="col-lg-7">
        <div class="panel h-100">
            <div class="panel-header"><div><h5 class="panel-title">Inventory stock movements</h5><div class="panel-subtitle">Units received vs. dispatched by month</div></div></div>
            <div class="chart-wrapper chart-wrap line"><canvas id="stockMovementChart" data-labels='<?= e(json_encode($movementLabels)) ?>' data-received='<?= e(json_encode($receivedValues)) ?>' data-dispatched='<?= e(json_encode($dispatchedValues)) ?>'></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel h-100">
            <div class="panel-header"><div><h5 class="panel-title">Stock by category</h5><div class="panel-subtitle">Available units in the catalog</div></div></div>
            <?php if ($categoryRows): ?>
            <div class="chart-wrapper chart-wrap bar"><canvas id="categoryChart" data-labels='<?= e(json_encode($categoryLabels)) ?>' data-values='<?= e(json_encode($categoryValues)) ?>'></canvas></div>
            <?php else: ?><div class="chart-empty"><i class="fa-solid fa-chart-column"></i><span>No products recorded yet.</span></div><?php endif; ?>
        </div>
    </div>
    <div class="col-12">
        <div class="panel">
            <div class="panel-header"><div><h5 class="panel-title">Low stock watch</h5><div class="panel-subtitle"><?= number_format($low) ?> low-stock items · <?= number_format($outOfStock) ?> out of stock</div></div><a class="btn btn-sm btn-light" href="index.php?page=products">View stock</a></div>
            <div class="low-stock-list">
                <?php foreach ($lowitems as $p):
                    $qty = (int) $p["quantity"];
                    $reorder = max(1, (int) $p["reorder_level"]);
                    $pct = min(100, max(0, ($qty / $reorder) * 100));
                    $critical = $qty <= 1;
                    $level = $critical ? "critical" : "warning";
                ?>
                <div class="low-stock-item"><div class="low-stock-main"><div class="low-stock-name"><?= e($p["name"]) ?></div><div class="low-stock-meta"><?= e($p["sku"]) ?> · Reorder at <?= e($reorder) ?></div><div class="low-stock-bar"><div class="low-stock-bar-fill <?= $level ?>" style="width: <?= e($pct) ?>%"></div></div></div><div class="low-stock-side"><div class="stock-count"><span class="stock-count-num <?= $level ?>"><?= e($qty) ?></span><span class="stock-count-label">left</span></div><span class="urgency-badge <?= $critical ? "urgency-critical" : "urgency-warning" ?>"><?= $critical ? "Critical" : "Low" ?></span></div></div>
                <?php endforeach; if (!$lowitems): ?><div class="empty-state"><i class="fa-solid fa-circle-check"></i>No products below reorder level.</div><?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4 dashboard-breakdowns">
    <?php if ($canSeeSales): ?>
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="panel h-100">
            <div class="panel-header"><div><h5 class="panel-title">Order status</h5><div class="panel-subtitle">Current order mix</div></div></div>
            <?php if ($orderStatusRows): ?>
            <div class="chart-wrapper chart-wrap donut"><canvas id="orderStatusChart" data-labels='<?= e(json_encode($orderStatusLabels)) ?>' data-values='<?= e(json_encode($orderStatusValues)) ?>'></canvas></div>
            <?php else: ?><div class="chart-empty"><i class="fa-solid fa-chart-pie"></i><span>No orders to display.</span></div><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($canSeeLogistics): ?>
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="panel h-100">
            <div class="panel-header"><div><h5 class="panel-title">Delivery status</h5><div class="panel-subtitle">Pending, dispatched and delivered records</div></div></div>
            <?php if ($deliveryRows): ?>
            <div class="chart-wrapper chart-wrap donut"><canvas id="deliveryStatusChart" data-labels='<?= e(json_encode($deliveryLabels)) ?>' data-values='<?= e(json_encode($deliveryValues)) ?>'></canvas></div>
            <?php else: ?><div class="chart-empty"><i class="fa-solid fa-chart-pie"></i><span>No delivery records yet.</span></div><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($canSeeProcurement): ?>
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="panel h-100">
            <div class="panel-header"><div><h5 class="panel-title">Purchase order status</h5><div class="panel-subtitle">Procurement pipeline at a glance</div></div></div>
            <?php if ($poRows): ?>
            <div class="chart-wrapper chart-wrap donut"><canvas id="purchaseStatusChart" data-labels='<?= e(json_encode($poLabels)) ?>' data-values='<?= e(json_encode($poValues)) ?>'></canvas></div>
            <?php else: ?><div class="chart-empty"><i class="fa-solid fa-chart-pie"></i><span>No purchase orders yet.</span></div><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if ($canSeeSales): ?>
<div class="panel mb-4 dashboard-orders">
    <div class="panel-header">
        <div>
            <h5 class="panel-title">Recent customer orders</h5>
            <div class="panel-subtitle">Latest orders across healthcare customers</div>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="index.php?page=orders">View all orders</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th class="th-amount">Total</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $r): ?>
                <tr class="row-link" data-href="index.php?page=orders">
                    <td class="order-id"><?= e($r["order_no"]) ?></td>
                    <td class="cell-primary"><?= e($r["customer"]) ?></td>
                    <td class="date-cell"><?= e($r["order_date"]) ?></td>
                    <td class="amount"><?= money($r["total"]) ?></td>
                    <td><?= status_badge($r["status"]) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-light btn-icon" href="index.php?page=orders" title="View order"><i class="fa-solid fa-arrow-up-right-from-square"></i></a></td>
                </tr>
                <?php endforeach; if (!$recent): ?>
                <tr><td colspan="6" class="empty-state"><i class="fa-regular fa-folder-open"></i>No orders recorded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php
 require "includes/footer.php";
 exit();

}

page_start(ucfirst($page));
function page_title($title, $subtitle = "")
{
    echo '<div class="page-heading"><div><h2 class="page-title">' .
        e($title) .
        '</h2><div class="page-subtitle">' .
        e($subtitle) .
        "</div></div></div>";
}
function products_options($pdo)
{
    return table_rows(
        $pdo,
        "SELECT id,name,sku,quantity,selling_price,cost_price FROM products ORDER BY name",
    );
}
if ($page === "products") {

    page_title(
        "Products & Inventory",
        "Register medical equipment, view stock levels and record controlled adjustments.",
    );
    $edit = null;
    if (isset($_GET["edit"])) {
        $q = $pdo->prepare("SELECT * FROM products WHERE id=?");
        $q->execute([(int) $_GET["edit"]]);
        $edit = $q->fetch();
    }
    $cats = table_rows($pdo, "SELECT * FROM categories ORDER BY name");
    $rows = table_rows(
        $pdo,
        "SELECT p.*,c.name category FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.name",
    );
    ?>
<div class="row g-3">
    <div class="col-12 col-xl-4">
        <div class="panel">
            <h5 class="fw-bold mb-3"><?= $edit ? "Edit product" : "Add product" ?></h5>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="save_product">
                <input type="hidden" name="id" value="<?= e($edit["id"] ?? 0) ?>">
                <?php foreach (
                    [
                        "sku" => "Product code / SKU",
                        "name" => "Product name",
                        "description" => "Description",
                        "unit" => "Unit of measure",
                        "cost_price" => "Cost price (UGX)",
                        "selling_price" => "Selling price (UGX)",
                        "reorder_level" => "Reorder level",
                    ]
                    as $k => $label
                ): ?>
                    <label class="form-label" for="product_<?= e($k) ?>"><?= e($label) ?></label>
                    <?php if ($k === "description"): ?>
                        <textarea class="form-control mb-2" id="product_<?= e($k) ?>" name="<?= e($k) ?>"><?= e($edit[$k] ?? "") ?></textarea>
                    <?php else: ?>
                        <input
                            class="form-control mb-2"
                            id="product_<?= e($k) ?>"
                            name="<?= e($k) ?>"
                            <?= in_array($k, ["cost_price", "selling_price", "reorder_level"], true) ? 'type="number" min="0" step="0.01"' : 'type="text"' ?>
                            value="<?= e($edit[$k] ?? ($k === "unit" ? "Unit" : "")) ?>"
                            <?= $k === "sku" || $k === "name" ? "required" : "" ?>
                        >
                    <?php endif; ?>
                <?php endforeach; ?>
                <label class="form-label" for="product_category_id">Category</label>
                <select class="form-select mb-3" id="product_category_id" name="category_id">
                    <option value="">Select category</option>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?= (int) $c["id"] ?>" <?= ($edit["category_id"] ?? "") == $c["id"] ? "selected" : "" ?>><?= e($c["name"]) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary w-100" type="submit">Save product</button>
            </form>
        </div>
        <div class="panel mt-3">
            <h6 class="fw-bold mb-3">Manual stock adjustment</h6>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="adjust_stock">
                <select class="form-select mb-2" name="product_id" required>
                    <option value="">Select product</option>
                    <?php foreach ($rows as $p): ?>
                        <option value="<?= (int) $p["id"] ?>"><?= e($p["name"]) ?> (<?= e($p["quantity"]) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <div class="row g-2">
                    <div class="col-6">
                        <select class="form-select" name="direction">
                            <option value="IN">IN</option>
                            <option value="OUT">OUT</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <input class="form-control" type="number" min="1" name="quantity" placeholder="Qty" required>
                    </div>
                </div>
                <button class="btn btn-outline-primary w-100 mt-2" type="submit">Adjust stock</button>
            </form>
        </div>
    </div>
    <div class="col-12 col-xl-8">
        <div class="panel">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="fw-bold mb-0">Product register</h5>
                <input class="form-control flex-grow-1 flex-sm-grow-0" style="min-width: 180px; max-width: 280px;" placeholder="Search products..." data-table-search>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 searchable">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Reorder</th>
                            <th class="th-amount">Price</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $p): ?>
                            <tr>
                                <td class="order-id"><?= e($p["sku"]) ?></td>
                                <td class="cell-primary"><?= e($p["name"]) ?></td>
                                <td><?= e($p["category"] ?? "—") ?></td>
                                <td><strong><?= e($p["quantity"]) ?></strong></td>
                                <td><?= e($p["reorder_level"]) ?></td>
                                <td class="amount"><?= money($p["selling_price"]) ?></td>
                                <td class="text-end nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="index.php?page=products&amp;edit=<?= (int) $p["id"] ?>">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$rows): ?>
                            <tr><td colspan="7" class="empty-state"><i class="fa-solid fa-boxes-stacked"></i>No products recorded yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php
} elseif ($page === "customers" || $page === "suppliers") {

    $isC = $page === "customers";
    $table = $isC ? "customers" : "suppliers";
    $label = $isC ? "Customer" : "Supplier";
    page_title(
        $label . "s",
        "Maintain institutional customer and supplier contact records.",
    );
    $edit = null;
    if (isset($_GET["edit"])) {
        $q = $pdo->prepare("SELECT * FROM $table WHERE id=?");
        $q->execute([(int) $_GET["edit"]]);
        $edit = $q->fetch();
    }
    $rows = table_rows($pdo, "SELECT * FROM $table ORDER BY name");
    ?>
<div class="row g-3">
    <div class="col-12 col-xl-4">
        <div class="panel">
            <h5 class="fw-bold mb-3"><?= $edit ? "Edit" : "Add" ?> <?= e($label) ?></h5>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="<?= $isC ? "save_customer" : "save_supplier" ?>">
                <input type="hidden" name="id" value="<?= e($edit["id"] ?? 0) ?>">
                <?php foreach (
                    [
                        "name" => "Organization name",
                        "contact_person" => "Contact person",
                        "email" => "Email",
                        "phone" => "Phone",
                        "address" => "Address",
                    ]
                    as $k => $v
                ): ?>
                    <label class="form-label" for="party_<?= e($k) ?>"><?= e($v) ?></label>
                    <?php if ($k === "address"): ?>
                        <textarea class="form-control mb-2" id="party_<?= e($k) ?>" name="<?= e($k) ?>"><?= e($edit[$k] ?? "") ?></textarea>
                    <?php else: ?>
                        <input
                            class="form-control mb-2"
                            id="party_<?= e($k) ?>"
                            name="<?= e($k) ?>"
                            <?= $k === "email" ? 'type="email"' : 'type="text"' ?>
                            value="<?= e($edit[$k] ?? "") ?>"
                            <?= $k === "name" ? "required" : "" ?>
                        >
                    <?php endif; ?>
                <?php endforeach; ?>
                <button class="btn btn-primary w-100 mt-1" type="submit">Save <?= e($label) ?></button>
            </form>
        </div>
    </div>
    <div class="col-12 col-xl-8">
        <div class="panel">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="fw-bold mb-0"><?= e($label) ?> directory</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td class="cell-primary"><?= e($r["name"]) ?></td>
                                <td><?= e($r["contact_person"]) ?></td>
                                <td><?= e($r["email"]) ?></td>
                                <td class="nowrap"><?= e($r["phone"]) ?></td>
                                <td class="text-end nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="index.php?page=<?= e($page) ?>&amp;edit=<?= (int) $r["id"] ?>">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$rows): ?>
                            <tr><td colspan="5" class="empty-state"><i class="fa-regular fa-address-book"></i>No <?= e(strtolower($label)) ?>s recorded yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php
} elseif ($page === "orders") {

    page_title(
        "Customer Orders",
        "Create customer orders and track their fulfilment status.",
    );
    $customers = table_rows($pdo, "SELECT * FROM customers ORDER BY name");
    $products = products_options($pdo);
    $rows = table_rows(
        $pdo,
        "SELECT o.*,c.name customer FROM orders o JOIN customers c ON c.id=o.customer_id ORDER BY o.id DESC",
    );
    ?>
<?php if (has_role(["admin", "manager", "sales"])): ?>
<div class="panel mb-3">
    <h5 class="fw-bold mb-3">Create customer order</h5>
    <form method="post" class="row g-3">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="create_order">
        <div class="col-12 col-sm-6 col-lg-3">
            <label class="form-label" for="order_customer_id">Customer</label>
            <select class="form-select" id="order_customer_id" name="customer_id" required>
                <option value="">Choose</option>
                <?php foreach ($customers as $c): ?>
                    <option value="<?= (int) $c["id"] ?>"><?= e($c["name"]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <label class="form-label" for="order_product_id">Product</label>
            <select class="form-select" id="order_product_id" name="product_id" required>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p["id"] ?>"><?= e($p["name"]) ?> · stock <?= e($p["quantity"]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label" for="order_quantity">Quantity</label>
            <input class="form-control" id="order_quantity" type="number" name="quantity" min="1" required>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label" for="order_unit_price">Unit price (UGX)</label>
            <input class="form-control" id="order_unit_price" type="number" name="unit_price" min="0" step="0.01" required>
        </div>
        <div class="col-12 col-lg-2">
            <label class="form-label" for="order_notes">Notes</label>
            <input class="form-control" id="order_notes" name="notes">
        </div>
        <div class="col-12">
            <button class="btn btn-primary btn-mobile-block" type="submit">Create order</button>
        </div>
    </form>
</div>
<?php endif; ?>
<div class="panel">
    <h5 class="fw-bold mb-3">Order register</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Order no.</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th class="th-amount">Total</th>
                    <th>Status</th>
                    <th>Update status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="order-id"><?= e($r["order_no"]) ?></td>
                        <td class="cell-primary"><?= e($r["customer"]) ?></td>
                        <td class="date-cell nowrap"><?= e($r["order_date"]) ?></td>
                        <td class="amount"><?= money($r["total"]) ?></td>
                        <td class="nowrap"><?= status_badge($r["status"]) ?></td>
                        <td>
                            <form method="post" class="d-flex gap-2 align-items-center" style="min-width: 210px;">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="update_order">
                                <input type="hidden" name="id" value="<?= (int) $r["id"] ?>">
                                <select class="form-select form-select-sm" name="status">
                                    <?php foreach (
                                        [
                                            "Pending",
                                            "Approved",
                                            "Partially Fulfilled",
                                            "Ready for Delivery",
                                            "Delivered",
                                            "Cancelled",
                                        ]
                                        as $st
                                    ): ?>
                                        <option value="<?= e($st) ?>" <?= $r["status"] === $st ? "selected" : "" ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-outline-primary flex-shrink-0" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="6" class="empty-state"><i class="fa-regular fa-folder-open"></i>No orders recorded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
} elseif ($page === "purchases") {

    page_title(
        "Purchase Orders & Receiving",
        "Record supplier purchases and receive goods into inventory.",
    );
    $suppliers = table_rows($pdo, "SELECT * FROM suppliers ORDER BY name");
    $products = products_options($pdo);
    $rows = table_rows(
        $pdo,
        "SELECT po.*,s.name supplier FROM purchase_orders po JOIN suppliers s ON s.id=po.supplier_id ORDER BY po.id DESC",
    );
    ?>
<?php if (has_role(["admin", "manager", "procurement"])): ?>
<div class="panel mb-3">
    <h5 class="fw-bold mb-3">Create purchase order</h5>
    <form method="post" class="row g-3">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="create_purchase">
        <div class="col-12 col-sm-6 col-lg-3">
            <label class="form-label" for="po_supplier_id">Supplier</label>
            <select class="form-select" id="po_supplier_id" name="supplier_id" required>
                <option value="">Choose</option>
                <?php foreach ($suppliers as $s): ?>
                    <option value="<?= (int) $s["id"] ?>"><?= e($s["name"]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <label class="form-label" for="po_product_id">Product</label>
            <select class="form-select" id="po_product_id" name="product_id" required>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p["id"] ?>"><?= e($p["name"]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label" for="po_quantity">Quantity</label>
            <input class="form-control" id="po_quantity" type="number" min="1" name="quantity" required>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label" for="po_unit_cost">Unit cost</label>
            <input class="form-control" id="po_unit_cost" type="number" min="0" step=".01" name="unit_cost" required>
        </div>
        <div class="col-12 col-lg-2">
            <label class="form-label" for="po_notes">Notes</label>
            <input class="form-control" id="po_notes" name="notes">
        </div>
        <div class="col-12">
            <button class="btn btn-primary btn-mobile-block" type="submit">Create purchase order</button>
        </div>
    </form>
</div>
<?php endif; ?>
<div class="panel">
    <h5 class="fw-bold mb-3">Purchase register and goods receiving</h5>
    <?php if (!$rows): ?>
        <div class="empty-state"><i class="fa-solid fa-file-invoice"></i>No purchase orders recorded yet.</div>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <div class="border rounded-3 p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong class="order-id"><?= e($r["po_no"]) ?></strong> · <?= e($r["supplier"]) ?> · <span class="date-cell"><?= e($r["po_date"]) ?></span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?= status_badge($r["status"]) ?>
                    <strong class="amount"><?= money($r["total"]) ?></strong>
                </div>
            </div>
            <?php
            $items = table_rows(
                $pdo,
                "SELECT pi.*,p.name,p.sku FROM purchase_items pi JOIN products p ON p.id=pi.product_id WHERE pi.purchase_id=?",
                [$r["id"]],
            );
            foreach ($items as $it):
                $remaining = (int) $it["quantity"] - (int) $it["received_quantity"];
            ?>
                <div class="row g-2 align-items-center mt-2">
                    <div class="col-12 col-md-5">
                        <?= e($it["name"]) ?> <small class="muted">(<?= e($it["sku"]) ?>)</small>
                    </div>
                    <div class="col-12 col-md-3 small">
                        Ordered: <?= (int) $it["quantity"] ?> · Received: <?= (int) $it["received_quantity"] ?>
                    </div>
                    <div class="col-12 col-md-4">
                        <?php if ($remaining > 0): ?>
                            <form method="post" class="d-flex flex-wrap flex-sm-nowrap gap-2 align-items-center">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="receive_purchase">
                                <input type="hidden" name="purchase_id" value="<?= (int) $r["id"] ?>">
                                <input type="hidden" name="item_id" value="<?= (int) $it["id"] ?>">
                                <input class="form-control form-control-sm" style="min-width: 110px;" type="number" name="received" min="1" max="<?= $remaining ?>" placeholder="Qty received" required>
                                <button class="btn btn-sm btn-outline-primary flex-shrink-0 btn-mobile-block" type="submit">Receive</button>
                            </form>
                        <?php else: ?>
                            <span class="text-success small fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Fully received</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php
} elseif ($page === "deliveries") {

    page_title(
        "Delivery Tracking",
        "Create dispatch records and follow deliveries to healthcare customers.",
    );
    $orders = table_rows(
        $pdo,
        "SELECT o.id, o.order_no, c.name customer
        FROM orders o
        JOIN customers c ON c.id = o.customer_id
        WHERE o.status NOT IN ('Delivered', 'Cancelled')
        ORDER BY o.id DESC",
    );
    $rows = table_rows(
        $pdo,
        "SELECT d.*,o.order_no,c.name customer FROM deliveries d JOIN orders o ON o.id=d.order_id JOIN customers c ON c.id=o.customer_id ORDER BY d.id DESC",
    );
    ?>
<div class="panel mb-3">
    <h5 class="fw-bold mb-3">Create delivery record</h5>
    <form method="post" class="row g-3">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="create_delivery">
        <div class="col-12 col-sm-6 col-lg-3">
            <label class="form-label" for="delivery_order_id">Customer order</label>
            <select class="form-select" id="delivery_order_id" name="order_id" required>
                <option value="">Select order</option>
                <?php foreach ($orders as $o): ?>
                    <option value="<?= (int) $o["id"] ?>"><?= e($o["order_no"] . " · " . $o["customer"]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label" for="delivery_date">Planned date</label>
            <input class="form-control" id="delivery_date" type="date" name="delivery_date">
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label" for="delivery_recipient">Recipient</label>
            <input class="form-control" id="delivery_recipient" name="recipient">
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <label class="form-label" for="delivery_address">Delivery address</label>
            <input class="form-control" id="delivery_address" name="delivery_address">
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label" for="delivery_tracking">Tracking ref.</label>
            <input class="form-control" id="delivery_tracking" name="tracking_reference">
        </div>
        <div class="col-12">
            <label class="form-label" for="delivery_notes">Notes</label>
            <input class="form-control" id="delivery_notes" name="notes">
            <button class="btn btn-primary mt-2 btn-mobile-block" type="submit">Create delivery</button>
        </div>
    </form>
</div>
<div class="panel">
    <h5 class="fw-bold mb-3">Delivery register</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Recipient</th>
                    <th>Tracking</th>
                    <th>Status / Update</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="order-id"><?= e($r["order_no"]) ?></td>
                        <td class="cell-primary"><?= e($r["customer"]) ?></td>
                        <td class="date-cell nowrap"><?= e($r["delivery_date"]) ?></td>
                        <td><?= e($r["recipient"]) ?></td>
                        <td class="nowrap"><?= e($r["tracking_reference"]) ?></td>
                        <td>
                            <form method="post" class="d-flex gap-2 align-items-center" style="min-width: 185px;">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="update_delivery">
                                <input type="hidden" name="id" value="<?= (int) $r["id"] ?>">
                                <select class="form-select form-select-sm" name="status">
                                    <?php foreach (["Pending", "Dispatched", "Delivered"] as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $r["status"] === $st ? "selected" : "" ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-outline-primary flex-shrink-0" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="6" class="empty-state"><i class="fa-solid fa-truck-fast"></i>No delivery records yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
} elseif ($page === "reports") {

    page_title(
        "Management Reports",
        "Operational summaries from the central RIMA database.",
    );
    $stock = table_rows(
        $pdo,
        "SELECT sku,name,quantity,reorder_level,cost_price,selling_price FROM products ORDER BY name",
    );
    $orderSummary = table_rows(
        $pdo,
        "SELECT status,COUNT(*) count,SUM(total) total FROM orders GROUP BY status",
    );
    $movements = table_rows(
        $pdo,
        "SELECT sm.*, p.name product, u.full_name user_name
        FROM stock_movements sm
        JOIN products p ON p.id = sm.product_id
        LEFT JOIN users u ON u.id = sm.user_id
        ORDER BY sm.id DESC
        LIMIT 30",
    );
    ?>
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
        <div class="panel h-100">
            <h5 class="fw-bold mb-3">Orders by status</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Orders</th>
                            <th class="th-amount">Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orderSummary as $s): ?>
                            <tr>
                                <td class="nowrap"><?= status_badge($s["status"]) ?></td>
                                <td><?= (int) $s["count"] ?></td>
                                <td class="amount"><?= money($s["total"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$orderSummary): ?>
                            <tr><td colspan="3" class="empty-state"><i class="fa-solid fa-chart-column"></i>No order summary available yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="panel h-100">
            <h5 class="fw-bold mb-3">Inventory valuation (recorded cost)</h5>
            <?php $value = (float) $pdo
                ->query("SELECT COALESCE(SUM(quantity*cost_price),0) FROM products")
                ->fetchColumn(); ?>
            <div class="fs-2 fw-bold text-primary text-break mb-2"><?= money($value) ?></div>
            <p class="muted">Calculated from product quantities multiplied by recorded unit cost. Confirm costs and quantities before financial use.</p>
            <button class="btn btn-outline-primary btn-mobile-block no-print" type="button" onclick="window.print()">Print report</button>
        </div>
    </div>
</div>
<div class="panel mb-3">
    <h5 class="fw-bold mb-3">Current stock report</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Reorder level</th>
                    <th class="th-amount">Unit cost</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stock as $p): ?>
                    <tr>
                        <td class="order-id"><?= e($p["sku"]) ?></td>
                        <td class="cell-primary"><?= e($p["name"]) ?></td>
                        <td><?= (int) $p["quantity"] ?></td>
                        <td><?= (int) $p["reorder_level"] ?></td>
                        <td class="amount"><?= money($p["cost_price"]) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$stock): ?>
                    <tr><td colspan="5" class="empty-state"><i class="fa-solid fa-boxes-stacked"></i>No products recorded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="panel">
    <h5 class="fw-bold mb-3">Recent stock movement history</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Reference</th>
                    <th>User</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movements as $m): ?>
                    <tr>
                        <td class="date-cell nowrap"><?= e($m["created_at"]) ?></td>
                        <td class="cell-primary"><?= e($m["product"]) ?></td>
                        <td class="nowrap"><?= e($m["movement_type"]) ?></td>
                        <td><?= (int) $m["quantity"] ?></td>
                        <td class="nowrap"><?= e($m["reference_type"]) ?></td>
                        <td><?= e($m["user_name"]) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$movements): ?>
                    <tr><td colspan="6" class="empty-state"><i class="fa-solid fa-arrows-rotate"></i>No stock movements recorded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
} elseif ($page === "users") {

    require_role(["admin"]);
    page_title(
        "User Accounts",
        "Create accounts and assign access according to staff responsibilities.",
    );
    $users = table_rows(
        $pdo,
        "SELECT id,full_name,email,role,active,created_at FROM users ORDER BY id DESC",
    );
    ?>
<div class="row g-3">
    <div class="col-12 col-lg-4">
        <div class="panel">
            <h5 class="fw-bold mb-3">Create user</h5>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="create_user">
                <label class="form-label" for="user_full_name">Full name</label>
                <input class="form-control mb-2" id="user_full_name" name="full_name" required>
                <label class="form-label" for="user_email">Email</label>
                <input class="form-control mb-2" id="user_email" type="email" name="email" required>
                <label class="form-label" for="user_password">Temporary password</label>
                <input class="form-control mb-2" id="user_password" type="password" name="password" minlength="10" required>
                <label class="form-label" for="user_role">Role</label>
                <select class="form-select mb-3" id="user_role" name="role">
                    <?php foreach (["manager", "sales", "procurement", "storekeeper", "logistics", "admin"] as $r): ?>
                        <option value="<?= e($r) ?>"><?= e(ucfirst($r)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary w-100" type="submit">Create account</button>
            </form>
        </div>
    </div>
    <div class="col-12 col-lg-8">
        <div class="panel">
            <h5 class="fw-bold mb-3">System users</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="cell-primary"><?= e($u["full_name"]) ?></td>
                                <td><?= e($u["email"]) ?></td>
                                <td class="nowrap"><?= e(ucfirst($u["role"])) ?></td>
                                <td class="nowrap">
                                    <span class="status-pill <?= $u["active"] ? "status-delivered" : "status-cancelled" ?>">
                                        <span class="status-dot"></span><?= $u["active"] ? "Active" : "Disabled" ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$users): ?>
                            <tr><td colspan="4" class="empty-state"><i class="fa-solid fa-users"></i>No users found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php
} elseif ($page === "audit") {

    require_role(["admin"]);
    page_title(
        "Audit Trail",
        "Review important actions performed by signed-in users.",
    );
    $logs = table_rows(
        $pdo,
        "SELECT a.*,u.full_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 200",
    );
    ?>
<div class="panel">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                    <th>IP address</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td class="date-cell nowrap"><?= e($l["created_at"]) ?></td>
                        <td class="cell-primary"><?= e($l["full_name"] ?? "System user removed") ?></td>
                        <td class="nowrap"><?= e($l["action"]) ?></td>
                        <td class="text-break" style="min-width: 180px;"><?= e($l["details"]) ?></td>
                        <td class="nowrap"><?= e($l["ip_address"]) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$logs): ?>
                    <tr><td colspan="5" class="empty-state"><i class="fa-solid fa-clipboard-list"></i>No audit entries recorded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
}
require "includes/footer.php";
