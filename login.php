<?php
require_once "config/config.php";
require_once "includes/functions.php";

if (current_user()) {
    redirect();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $statement = $pdo->prepare(
        "SELECT * FROM users WHERE email = ? AND active = 1",
    );
    $statement->execute([$email]);
    $user = $statement->fetch();

    if ($user && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        unset($user["password"]);
        $_SESSION["user"] = $user;

        audit($pdo, "LOGIN", "Successful login");
        redirect();
    }

    $error = "Invalid email or password.";
}
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login | RIMA</title>
        <script>
            (() => {
                try {
                    const theme = localStorage.getItem("rima_theme");
                    document.documentElement.dataset.theme = theme === "dark" ? "dark" : "light";
                } catch (_) {
                    document.documentElement.dataset.theme = "light";
                }
            })();
        </script>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet"
        >
        <link
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
            rel="stylesheet"
        >
        <link href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/assets/css/style.css") ?: "2" ?>" rel="stylesheet">
    </head>
    <body class="login-page">
        <div class="login-topbar">
            <button class="icon-btn theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark mode" title="Switch to dark mode">
                <i class="fa-solid fa-moon" aria-hidden="true"></i>
            </button>
        </div>
        <main class="login-shell">
            <section class="login-brand-panel" aria-label="RIMA Management System">
                <a class="login-brand" href="login.php">
                    <span class="login-mark"><i class="fa-solid fa-hospital"></i></span>
                    <span>
                        <span class="login-brand-name">RIMA</span>
                        <span class="login-brand-sub">East Africa Management</span>
                    </span>
                </a>
                <div class="login-intro">
                    <span class="login-eyebrow"><i class="fa-solid fa-shield-halved"></i> Secure staff workspace</span>
                    <h1>One workspace for your daily operations.</h1>
                    <p>Manage orders, inventory and fulfilment with the information your role needs.</p>
                </div>
                <div class="login-brand-foot">
                    <span class="login-brand-dot"></span>
                    Integrated Order &amp; Inventory Management
                </div>
            </section>

            <section class="login-form-panel">
                <div class="login-form-heading">
                    <span class="login-form-kicker">Welcome back</span>
                    <h2>Sign in to RIMA</h2>
                    <p>Use your work account to continue to the management system.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2"></i><?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="login-form">
                    <div class="mb-3">
                        <label class="form-label" for="email">Email address</label>
                        <div class="login-input-wrap">
                            <span class="login-input-icon"><i class="fa-regular fa-envelope"></i></span>
                            <input
                                class="form-control"
                                id="email"
                                type="email"
                                name="email"
                                autocomplete="username"
                                placeholder="name@company.com"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="password">Password</label>
                        <div class="login-input-wrap">
                            <span class="login-input-icon"><i class="fa-solid fa-lock"></i></span>
                            <input
                                class="form-control"
                                id="password"
                                type="password"
                                name="password"
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                required
                            >
                        </div>
                    </div>

                    <button class="btn btn-primary w-100 login-submit" type="submit">
                        Sign in
                        <i class="fa-solid fa-arrow-right ms-1"></i>
                    </button>
                </form>

                <div class="login-security-note">
                    <i class="fa-solid fa-lock"></i>
                    <span>Authorized RIMA staff only</span>
                </div>
            </section>
        </main>
        <footer class="login-footer">
            <span>© <?= date("Y") ?> RIMA East Africa Limited</span>
            <span>Kampala, Uganda</span>
        </footer>
        <script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/assets/js/app.js") ?: "2" ?>"></script>
    </body>
</html>
