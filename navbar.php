<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Calcular cantidad total de productos en el carrito
$contador_carrito = 0;
if (isset($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $item) {
        $contador_carrito += $item['cantidad'];
    }
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <!-- Logo y nombre de la marca -->
    <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
      <img src="img/logog.png" alt="Geekerath Logo" width="40" height="40" class="me-2">
      <span>Geekerath</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link" href="catalogo.php">Catálogo</a>
        </li>
        <li class="nav-item">
          <a class="nav-link position-relative" href="carrito.php">
            🛒 Carrito
            <?php if ($contador_carrito > 0): ?>
              <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success carrito-badge">
                <?php echo $contador_carrito; ?>
              </span>
            <?php endif; ?>
          </a>
        </li>
      </ul>

      <ul class="navbar-nav ms-auto">
        <?php if (isset($_SESSION['id_usuario'])): ?>
          <li class="nav-item">
            <span class="navbar-text text-white me-3">
              👋 Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?>
            </span>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
              Mi Cuenta
            </a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="perfil.php">Mi Perfil</a></li>
              <li><a class="dropdown-item" href="pedidos.php">Mis Pedidos</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="logout.php">Cerrar Sesión</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item me-2">
            <a href="login.php" class="btn btn-outline-light btn-sm">Iniciar sesión</a>
          </li>
          <li class="nav-item">
            <a href="register.php" class="btn btn-success btn-sm">Registrarse</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>