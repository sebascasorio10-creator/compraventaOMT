<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    if (!entorno_local()) {
        redirigir_con_error('La verificación de correo aún está habilitada solo para pruebas en localhost. Configura SMTP antes de habilitar registros públicos.', 'registro_comprador.php');
    }
    $nombres = trim($_POST['nombres'] ?? '');
    $apellidos = trim($_POST['apellidos'] ?? '');
    $correo = strtolower(trim($_POST['correo'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmacion = $_POST['confirmacion'] ?? '';

    if ($nombres === '' || $apellidos === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        redirigir_con_error('Completa todos los campos con información válida.', 'registro_comprador.php');
    }
    if (strlen($password) < 8 || $password !== $confirmacion) {
        redirigir_con_error('La contraseña debe tener mínimo 8 caracteres y coincidir con la confirmación.', 'registro_comprador.php');
    }

    try {
        $pdo->beginTransaction();
        $rol = $pdo->query("SELECT id_rol FROM roles WHERE LOWER(TRIM(nombre)) = 'comprador' LIMIT 1")->fetchColumn();
        if (!$rol) {
            throw new RuntimeException('No existe el rol comprador en la tabla roles.');
        }
        $stmt = $pdo->prepare('INSERT INTO usuarios (id_rol, nombres, apellidos, correo, password_hash, correo_verificado) VALUES (?, ?, ?, ?, ?, 0)');
        $stmt->execute([(int)$rol, $nombres, $apellidos, $correo, password_hash($password, PASSWORD_DEFAULT)]);
        $idComprador = (int)$pdo->lastInsertId();
        $codigo = crear_codigo_verificacion($pdo, $idComprador);
        $pdo->commit();

        unset($_SESSION['usuario']);
        session_regenerate_id(true);
        $_SESSION['pending_verification_user_id'] = $idComprador;
        $_SESSION['pending_verification_email'] = $correo;
        $_SESSION['verification_test_code'] = $codigo;
        header('Location: verificar_correo.php');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            redirigir_con_error('Ese correo ya está registrado.', 'registro_comprador.php');
        }
        error_log($e->getMessage());
        redirigir_con_error('No se pudo crear la cuenta. Inténtalo nuevamente.', 'registro_comprador.php');
    }
}
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="es"><head>
<link rel="icon" type="image/png" href="img/logo-profesor.png">

<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registro de comprador | CompraVenta</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/registro_comprador.css">
<link rel="stylesheet" href="css/navbar-transparente.css">
</head><body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark fixed-top shadow-sm omt-transparent-navbar">
<div class="container">
<a class="navbar-brand d-flex align-items-center gap-2" href="index.php" aria-label="CompraVenta OMT - Inicio"><img src="img/logo-profesor.png" alt="Logo CompraVenta OMT" class="logo-navbar"><span class="omt-brand-name">Compra<span>Venta</span> OMT</span></a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuRegistro" aria-controls="menuRegistro" aria-expanded="false" aria-label="Abrir menú"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse" id="menuRegistro">
<ul class="navbar-nav mx-auto mb-2 mb-lg-0 py-2">
<li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
<li class="nav-item"><a class="nav-link" href="index.php#productos">Productos</a></li>
<li class="nav-item"><a class="nav-link" href="index.php#descuentos">Descuentos</a></li>
</ul>
<div class="d-flex gap-2">
<a href="login.php" class="btn omt-nav-auth-btn fw-semibold">Ya tengo cuenta</a>
<a href="elegir_registro.php" class="btn omt-nav-auth-btn fw-semibold">Atrás</a>
</div>
</div>
</div>
</nav>
<main class="container py-5" style="padding-top: 120px !important;"><div class="row justify-content-center"><div class="col-lg-6"><div class="card shadow border-0 rounded-4"><div class="card-body p-5">
<h2 class="text-center mb-4">Crear cuenta de comprador</h2>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="POST" action="registro_comprador.php">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="mb-3"><label for="nombres" class="form-label">Nombre</label><input id="nombres" name="nombres" type="text" class="form-control" maxlength="80" autocomplete="given-name" required></div>
<div class="mb-3"><label for="apellidos" class="form-label">Apellido</label><input id="apellidos" name="apellidos" type="text" class="form-control" maxlength="80" autocomplete="family-name" required></div>
<div class="mb-3"><label for="correo" class="form-label">Correo electrónico</label><input id="correo" name="correo" type="email" class="form-control" maxlength="150" autocomplete="email" required></div>
<div class="mb-3"><label for="password" class="form-label">Contraseña</label><input id="password" name="password" type="password" class="form-control" minlength="8" autocomplete="new-password" required></div>
<div class="mb-4"><label for="confirmacion" class="form-label">Confirmar contraseña</label><input id="confirmacion" name="confirmacion" type="password" class="form-control" minlength="8" autocomplete="new-password" required></div>
<button class="btn btn-warning w-100" type="submit">Crear cuenta</button></form>
<div class="text-center mt-4">¿Ya tienes cuenta? <a href="login.php" class="text-warning fw-bold">Inicia sesión</a></div>
</div></div></div></div></main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
