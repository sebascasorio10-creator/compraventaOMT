<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    if (!entorno_local()) {
        redirigir_con_error('La verificación de correo aún está habilitada solo para pruebas en localhost. Configura SMTP antes de habilitar registros públicos.', 'registro_vendedor.php');
    }
    $nombreCompleto = preg_replace('/\s+/', ' ', trim($_POST['nombre_completo'] ?? ''));
    $partes = explode(' ', $nombreCompleto, 2);
    $nombres = $partes[0] ?? '';
    $apellidos = $partes[1] ?? '';
    $documento = trim($_POST['documento'] ?? '');
    $correo = strtolower(trim($_POST['correo'] ?? ''));
    $celular = trim($_POST['celular'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmacion = $_POST['confirmacion'] ?? '';
    $pais = trim($_POST['pais'] ?? 'Colombia');
    $departamento = trim($_POST['departamento'] ?? '');
    $ciudad = trim($_POST['ciudad'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $tienda = trim($_POST['nombre_tienda'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $categoria = filter_var($_POST['categoria'] ?? null, FILTER_VALIDATE_INT);

    if ($nombres === '' || $documento === '' || $correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || $celular === '' || $tienda === '' || $ciudad === '' || !$categoria) {
        redirigir_con_error('Completa los campos obligatorios con información válida.', 'registro_vendedor.php');
    }
    if (strlen($password) < 8 || $password !== $confirmacion) {
        redirigir_con_error('La contraseña debe tener mínimo 8 caracteres y coincidir con la confirmación.', 'registro_vendedor.php');
    }
    if (empty($_POST['acepta_terminos'])) {
        redirigir_con_error('Debes aceptar los términos y condiciones.', 'registro_vendedor.php');
    }

    try {
        $pdo->beginTransaction();
        $rol = $pdo->query("SELECT id_rol FROM roles WHERE LOWER(TRIM(nombre)) = 'vendedor' LIMIT 1")->fetchColumn();
        if (!$rol) {
            throw new RuntimeException('No existe el rol vendedor en la tabla roles. Ejecuta la verificación SQL indicada en la documentación del proyecto.');
        }
        $usuario = $pdo->prepare("INSERT INTO usuarios (id_rol, nombres, apellidos, tipo_documento, numero_documento, correo, celular, password_hash, correo_verificado) VALUES (?, ?, ?, 'CC', ?, ?, ?, ?, 0)");
        $usuario->execute([$rol, $nombres, $apellidos, $documento, $correo, $celular, password_hash($password, PASSWORD_DEFAULT)]);
        $idVendedor = (int)$pdo->lastInsertId();

        $tiendaStmt = $pdo->prepare('INSERT INTO tiendas (id_vendedor, id_categoria_principal, nombre_tienda, descripcion, pais, departamento, ciudad, direccion) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $tiendaStmt->execute([$idVendedor, $categoria, $tienda, $descripcion, $pais, $departamento, $ciudad, $direccion]);
        $codigo = crear_codigo_verificacion($pdo, $idVendedor);
        $pdo->commit();

        unset($_SESSION['usuario']);
        session_regenerate_id(true);
        $_SESSION['pending_verification_user_id'] = $idVendedor;
        $_SESSION['pending_verification_email'] = $correo;
        $_SESSION['verification_test_code'] = $codigo;
        header('Location: verificar_correo.php');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            redirigir_con_error('El correo o documento ya está registrado.', 'registro_vendedor.php');
        }
        error_log($e->getMessage());
        redirigir_con_error('No se pudo crear la cuenta. Verifica los datos e inténtalo nuevamente.', 'registro_vendedor.php');
    }
}
$categorias = $pdo->query('SELECT id_categoria, nombre FROM categorias WHERE activa = 1 ORDER BY nombre')->fetchAll();
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registro de vendedor | CompraVenta OMT</title>
<link rel="icon" type="image/png" href="img/logo-profesor.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/registro_vendedor.css">
<link rel="stylesheet" href="css/navbar-transparente.css">
</head><body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark fixed-top shadow-sm omt-transparent-navbar">
<div class="container">
<a class="navbar-brand d-flex align-items-center gap-2" href="index.php" aria-label="CompraVenta OMT - Inicio"><img src="img/logo-profesor.png" alt="Logo CompraVenta OMT" class="logo-navbar"><span class="omt-brand-name">Compra<span>Venta</span> OMT</span></a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuVendedor" aria-controls="menuVendedor" aria-expanded="false" aria-label="Abrir menú"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse" id="menuVendedor">
<ul class="navbar-nav mx-auto mb-2 mb-lg-0 py-2">
<li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
<li class="nav-item"><a class="nav-link" href="index.php#productos">Productos</a></li>
<li class="nav-item"><a class="nav-link" href="index.php#descuentos">Descuentos</a></li>
</ul>
<div class="d-flex gap-2">
<a href="elegir_registro.php" class="btn omt-nav-auth-btn fw-semibold">Atrás</a>
<a href="login.php" class="btn omt-nav-auth-btn fw-semibold">Ya tengo cuenta</a>
</div>
</div>
</div>
</nav>
<main class="container py-5" style="padding-top: 120px !important;"><div class="row justify-content-center"><div class="col-lg-8"><div class="card shadow border-0 rounded-4"><div class="card-body p-5">
<h2 class="text-center mb-4">Registro de vendedor</h2>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="POST" action="registro_vendedor.php">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<h5 class="text-warning mb-3">Datos personales</h5><div class="row">
<div class="col-md-6 mb-3"><label class="form-label" for="nombre_completo">Nombre completo *</label><input id="nombre_completo" name="nombre_completo" class="form-control" maxlength="160" required></div>
<div class="col-md-6 mb-3"><label class="form-label" for="documento">Documento (CC) *</label><input id="documento" name="documento" class="form-control" maxlength="30" required></div>
<div class="col-md-6 mb-3"><label class="form-label" for="correo">Correo *</label><input id="correo" name="correo" type="email" class="form-control" maxlength="150" required></div>
<div class="col-md-6 mb-3"><label class="form-label" for="celular">Celular *</label><input id="celular" name="celular" type="tel" class="form-control" maxlength="25" required></div>
<div class="col-md-6 mb-3"><label class="form-label" for="password">Contraseña *</label><input id="password" name="password" type="password" class="form-control" minlength="8" required></div>
<div class="col-md-6 mb-3"><label class="form-label" for="confirmacion">Confirmar contraseña *</label><input id="confirmacion" name="confirmacion" type="password" class="form-control" minlength="8" required></div>
</div><hr><h5 class="text-warning mb-3">Dirección</h5><div class="row">
<div class="col-md-4 mb-3"><label class="form-label" for="pais">País</label><input id="pais" name="pais" class="form-control" value="Colombia"></div>
<div class="col-md-4 mb-3"><label class="form-label" for="departamento">Departamento</label><input id="departamento" name="departamento" class="form-control"></div>
<div class="col-md-4 mb-3"><label class="form-label" for="ciudad">Ciudad *</label><input id="ciudad" name="ciudad" class="form-control" required></div>
<div class="col-12 mb-3"><label class="form-label" for="direccion">Dirección</label><input id="direccion" name="direccion" class="form-control"></div>
</div><hr><h5 class="text-warning mb-3">Información de la tienda</h5>
<div class="mb-3"><label class="form-label" for="nombre_tienda">Nombre de la tienda *</label><input id="nombre_tienda" name="nombre_tienda" class="form-control" maxlength="120" required></div>
<div class="mb-3"><label class="form-label" for="categoria">Categoría principal *</label><select id="categoria" name="categoria" class="form-select" required><option value="">Selecciona una categoría</option><?php foreach ($categorias as $cat): ?><option value="<?= (int)$cat['id_categoria'] ?>"><?= e($cat['nombre']) ?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label" for="descripcion">Descripción</label><textarea id="descripcion" name="descripcion" class="form-control" rows="3"></textarea></div>
<div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="acepta_terminos" name="acepta_terminos" value="1" required><label class="form-check-label" for="acepta_terminos">Acepto los términos y condiciones.</label></div>
<button class="btn btn-warning w-100" type="submit">Crear cuenta de vendedor</button></form>
<div class="text-center mt-4">¿Ya tienes cuenta? <a href="login.php" class="text-warning fw-bold">Inicia sesión</a></div>
</div></div></div></div></main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
