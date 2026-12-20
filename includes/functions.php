<?php
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function current_user(): ?array
{
    return $_SESSION["user"] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        header("Location: login.php");
        exit();
    }
}

function has_role(array $roles): bool
{
    return current_user() && in_array(current_user()["role"], $roles, true);
}

function can_access_page(string $page): bool
{
    $role = current_user()["role"] ?? "";
    $pageRoles = [
        "dashboard" => ["admin", "manager", "sales", "procurement", "storekeeper", "logistics"],
        "products" => ["admin", "manager", "storekeeper"],
        "customers" => ["admin", "manager", "sales"],
        "suppliers" => ["admin", "manager", "procurement"],
        "orders" => ["admin", "manager", "sales", "logistics"],
        "purchases" => ["admin", "manager", "procurement", "storekeeper"],
        "deliveries" => ["admin", "manager", "logistics"],
        "reports" => ["admin", "manager"],
        "users" => ["admin"],
        "audit" => ["admin"],
    ];

    return in_array($role, $pageRoles[$page] ?? [], true);
}

function require_role(array $roles): void
{
    require_login();

    if (!has_role($roles)) {
        http_response_code(403);
        exit("You do not have permission to access this section.");
    }
}

function require_page_access(string $page): void
{
    require_login();

    if (!can_access_page($page)) {
        http_response_code(403);
        exit("You do not have permission to access this section.");
    }
}

function csrf_token(): string
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf"];
}

function verify_csrf(): void
{
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $token = $_POST["csrf"] ?? "";

        if (!hash_equals(csrf_token(), $token)) {
            http_response_code(419);
            exit("Invalid form token. Refresh and try again.");
        }
    }
}

function flash(string $message, string $type = "success"): void
{
    $_SESSION["flash"] = [
        "message" => $message,
        "type" => $type,
    ];
}

function redirect(string $url = "index.php"): never
{
    header("Location: " . $url);
    exit();
}

function audit(PDO $pdo, string $action, string $details = ""): void
{
    if (!current_user()) {
        return;
    }

    $statement = $pdo->prepare(
        "INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)",
    );
    $statement->execute([
        current_user()["id"],
        $action,
        $details,
        $_SERVER["REMOTE_ADDR"] ?? "",
    ]);
}

function money($amount): string
{
    return "UGX " . number_format((float) $amount, 0);
}

function setting(PDO $pdo, string $key, string $default = ""): string
{
    $statement = $pdo->prepare(
        "SELECT setting_value FROM settings WHERE setting_key = ?",
    );
    $statement->execute([$key]);
    $value = $statement->fetchColumn();

    return $value === false ? $default : (string) $value;
}
