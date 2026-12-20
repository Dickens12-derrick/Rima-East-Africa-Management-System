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
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Login | RIMA</title>
        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet"
        >
        <link
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
            rel="stylesheet"
        >
        <link href="assets/css/style.css" rel="stylesheet">
    </head>
    <body class="login-page">
        <main class="login-card">
            <div class="login-mark mb-3">
                <i class="fa-solid fa-hospital"></i>
            </div>
            <h3 class="fw-bold">RIMA Management</h3>
            <p class="muted">Integrated Order &amp; Inventory System</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <label class="form-label" for="email">Email address</label>
                <input
                    class="form-control mb-3"
                    id="email"
                    type="email"
                    name="email"
                    required
                    autofocus
                >

                <label class="form-label" for="password">Password</label>
                <input
                    class="form-control mb-4"
                    id="password"
                    type="password"
                    name="password"
                    required
                >

                <button class="btn btn-primary w-100 py-2" type="submit">
                    Sign in
                    <i class="fa-solid fa-arrow-right ms-1"></i>
                </button>
            </form>

        </main>
    </body>
</html>
