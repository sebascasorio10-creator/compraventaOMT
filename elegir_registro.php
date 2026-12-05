<?php require_once __DIR__ . '/includes/bootstrap.php'; ?>
<!DOCTYPE html><html lang="es"><head>
<link rel="icon" type="image/png" href="img/logo-profesor.png">
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Crear cuenta | CompraVenta</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"><link rel="stylesheet" href="css/elegir.css"><link rel="stylesheet" href="css/navbar-transparente.css"></head><body><nav class="navbar navbar-expand-lg navbar-dark fixed-top shadow-sm omt-transparent-navbar">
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
<a href="index.php" class="btn omt-nav-auth-btn fw-semibold">Atrás</a>
</div>
</div>
</div>
</nav><main class="container" style="padding-top: 120px;"><h1 class="text-center mt-5 mb-5">Crear una cuenta</h1><div class="row justify-content-center"><div class="col-md-5 mb-3"><div class="card shadow p-4 text-center h-100"><i class="bi bi-cart-fill display-1 text-warning"></i><h3 class="mt-3">Comprador</h3><p>Compra productos, guarda favoritos y realiza pedidos.</p><a href="registro_comprador.php" class="btn btn-warning">Crear cuenta</a></div></div><div class="col-md-5 mb-3"><div class="card shadow p-4 text-center h-100"><i class="bi bi-shop display-1 text-warning"></i><h3 class="mt-3">Vendedor</h3><p>Publica productos y administra tu tienda.</p><a href="registro_vendedor.php" class="btn btn-warning">Crear cuenta</a></div></div></div></main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
