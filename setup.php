<?php
require_once "config/config.php";
require_once "includes/functions.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "RIMA Administrator");
    $email = trim($_POST["email"] ?? "admin@rima.local");
    $password = $_POST["password"] ?? "";

    if (strlen($password) < 10) {
        $message = "Password must contain at least 10 characters.";
    } else {
        $statement = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $statement->execute([$email]);

        if ($statement->fetch()) {
            $message = "That email already exists. You can sign in.";
        } else {
            $statement = $pdo->prepare(
                "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)",
            );
            $statement->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                "admin",
            ]);
            $message =
                "Administrator created. Delete setup.php now, then sign in.";
        }
    }
}
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>RIMA Setup</title>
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
        <main class="login-card">
            <a class="login-brand mb-4" href="setup.php">
                <span class="login-mark"><i class="fa-solid fa-hospital"></i></span>
                <span>
                    <span class="login-brand-name">RIMA</span>
                    <span class="login-brand-sub">East Africa Management</span>
                </span>
            </a>
            <h3>RIMA System Setup</h3>
            <p class="muted">Create the first administrator account.</p>

            <?php if ($message): ?>
                <div class="alert alert-info"><?= e($message) ?></div>
            <?php endif; ?>

            <form method="post">
                <label class="form-label" for="name">Administrator name</label>
                <input
                    class="form-control mb-3"
                    id="name"
                    name="name"
                    required
                >

                <label class="form-label" for="email">Email</label>
                <input
                    class="form-control mb-3"
                    id="email"
                    type="email"
                    name="email"
                    required
                >

                <label class="form-label" for="password">
                    Password (minimum 10 characters)
                </label>
                <input
                    class="form-control mb-3"
                    id="password"
                    type="password"
                    name="password"
                    minlength="10"
                    required
                >

                <button class="btn btn-primary w-100" type="submit">
                    Create administrator
                </button>
            </form>

        </main>
        <script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/assets/js/app.js") ?: "2" ?>"></script>
    </body>
</html>
