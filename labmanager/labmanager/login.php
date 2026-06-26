<?php
session_start();
require_once 'db_connect.php';

$eroare = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email  = trim($_POST['email'] ?? '');
    $parola = $_POST['parola'] ?? '';

    $q = $cn->prepare("SELECT * FROM utilizatori WHERE email=? AND activ=1");
    $q->bind_param("s", $email);
    $q->execute();
    $rez = $q->get_result();

    if ($rez->num_rows === 1) {
        $u = $rez->fetch_assoc();
        if (hash('sha256', $parola) === $u['parola']) {
            $_SESSION['u'] = $u;
            header('Location: index.php');
            exit;
        } else {
            $eroare = 'Parolă incorectă.';
        }
    } else {
        $eroare = 'Utilizator inexistent sau inactiv.';
    }
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autentificare - LabManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f0f4f8;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .login-wrapper {
            width: 100%;
            max-width: 420px;
        }
        .login-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
            padding: 40px 36px;
        }
        .login-logo {
            text-align: center;
            margin-bottom: 28px;
        }
        .login-logo .logo-icon {
            width: 56px;
            height: 56px;
            background: #0d6efd;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
        }
        .login-logo .logo-icon svg {
            width: 30px;
            height: 30px;
            fill: white;
        }
        .login-logo h1 {
            font-size: 22px;
            font-weight: 700;
            color: #1a2535;
            margin: 0;
        }
        .login-logo p {
            font-size: 13px;
            color: #6c757d;
            margin: 4px 0 0;
        }
        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #495057;
        }
        .form-control {
            border-radius: 8px;
            border: 1px solid #dee2e6;
            padding: 10px 14px;
            font-size: 14px;
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 3px rgba(13,110,253,0.12);
        }
        .btn-login {
            background: #0d6efd;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 11px;
            font-size: 15px;
            font-weight: 600;
            width: 100%;
            margin-top: 8px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-login:hover {
            background: #0b5ed7;
        }
        .alert-error {
            background: #fff1f0;
            border: 1px solid #ffc9c9;
            color: #c0392b;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13px;
            margin-top: 14px;
        }
        .login-footer {
            text-align: center;
            margin-top: 24px;
            font-size: 12px;
            color: #adb5bd;
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="login-card">
        <div class="login-logo">
            <div class="logo-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M9 2v7.5L5 17a3 3 0 0 0 2.7 4.3h8.6A3 3 0 0 0 19 17l-4-7.5V2H9zm0 0h6"/>
                </svg>
            </div>
            <h1>LabManager</h1>
            <p>Sistem de Gestiune Laborator</p>
        </div>

        <form method="post" novalidate>
            <div class="mb-3">
                <label class="form-label">Email utilizator</label>
                <input type="email"
                       name="email"
                       class="form-control"
                       placeholder="email@laborator.ro"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label">Parolă</label>
                <input type="password"
                       name="parola"
                       class="form-control"
                       placeholder="••••••••"
                       required>
            </div>

            <button type="submit" class="btn-login">Autentificare</button>
        </form>

        <?php if ($eroare): ?>
            <div class="alert-error"><?= htmlspecialchars($eroare) ?></div>
        <?php endif; ?>

        <div class="login-footer">
            © <?= date('Y') ?> Laborator de Analize Alimentare
        </div>
    </div>
</div>

</body>
</html>
