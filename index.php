<?php
session_start();

// Control de cache
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
header("Pragma: no-cache");

include("db.php");
$pageTitle = "Geekerath - Tienda Geek Online";
include("includes/header.php");

// Obtener productos destacados de la base de datos
try {
    $sql = "SELECT * FROM productos WHERE activo = 1 ORDER BY RAND() LIMIT 3";
    $stmt = $pdo->query($sql);
    $productosDestacados = $stmt->fetchAll();
} catch (PDOException $e) {
    $productosDestacados = [];
    $error = "Error al cargar productos destacados: " . $e->getMessage();
}

// Mostrar mensajes
if (isset($_GET['logout']) && $_GET['logout'] == 1) {
    echo '<div class="alert alert-success alert-dismissible fade show mb-0 text-center" role="alert">
            ✅ Has cerrado sesión correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
}

if (isset($_GET['registro']) && $_GET['registro'] == 'exitoso') {
    echo '<div class="alert alert-success alert-dismissible fade show mb-0 text-center" role="alert">
            ✅ ¡Registro exitoso! Ya puedes iniciar sesión.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
}

if (isset($_GET['login']) && $_GET['login'] == 'exitoso') {
    echo '<div class="alert alert-success alert-dismissible fade show mb-0 text-center" role="alert">
            ✅ ¡Bienvenido de nuevo, ' . (isset($_SESSION['nombre']) ? htmlspecialchars($_SESSION['nombre']) : 'usuario') . '!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
}

// Limpiar cache si se solicita
if (isset($_GET['clear_cache']) && $_GET['clear_cache'] == 'true') {
    echo '<div class="alert alert-info alert-dismissible fade show mb-0 text-center" role="alert">
            🔄 Cache de imágenes limpiado correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
}
?>

<!-- Carrusel principal -->
<div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
  <div class="carousel-inner">

    <div class="carousel-item active" style="background-image: url('https://images.unsplash.com/photo-1606813903067-3c8b1e3080c0?auto=format&fit=crop&w=1600&q=80&v=<?php echo time(); ?>');">
      <div class="carousel-caption">
        <h1 class="hero-title">🦸‍♂️ Bienvenido a Geekerath</h1>
        <p>Tu universo geek con figuras, cómics y coleccionables únicos.</p>
        <a href="catalogo.php" class="btn btn-hero btn-lg">Explorar Catálogo</a>
      </div>
    </div>

    <div class="carousel-item" style="background-image: url('https://images.unsplash.com/photo-1623066720618-83f2a27a5851?auto=format&fit=crop&w=1600&q=80&v=<?php echo time(); ?>');">
      <div class="carousel-caption">
        <h1 class="hero-title">🎮 Vive tu pasión geek</h1>
        <p>Descubre las mejores marcas de Marvel, DC y más.</p>
        <?php if (!isset($_SESSION['id_usuario'])): ?>
          <a href="register.php" class="btn btn-hero btn-lg">Crear Cuenta</a>
        <?php else: ?>
          <a href="catalogo.php" class="btn btn-hero btn-lg">Seguir Comprando</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="carousel-item" style="background-image: url('https://images.unsplash.com/photo-1600694297281-40f8e3b7f88a?auto=format&fit=crop&w=1600&q=80&v=<?php echo time(); ?>');">
      <div class="carousel-caption">
        <h1 class="hero-title">🚀 Colecciona lo que amas</h1>
        <p>Productos originales, envíos rápidos y atención personalizada.</p>
        <?php if (!isset($_SESSION['id_usuario'])): ?>
          <a href="login.php" class="btn btn-hero btn-lg">Iniciar Sesión</a>
        <?php else: ?>
          <a href="perfil.php" class="btn btn-hero btn-lg">Mi Perfil</a>
        <?php endif; ?>
      </div>
    </div>

  </div>
  <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
    <span class="carousel-control-prev-icon"></span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
    <span class="carousel-control-next-icon"></span>
  </button>
</div>

<!-- Productos destacados -->
<section class="productos-destacados py-5">
  <div class="container">
    <h2 class="section-title text-center mb-5">🔥 Productos Destacados</h2>
    
    <!-- Partículas decorativas -->
    <div class="particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>
    
    <?php if (isset($error)): ?>
      <div class="alert alert-danger text-center"><?php echo $error; ?></div>
    <?php elseif (empty($productosDestacados)): ?>
      <div class="alert alert-warning text-center">
        <h5>No hay productos destacados disponibles</h5>
        <p>Próximamente añadiremos nuevos productos.</p>
      </div>
    <?php else: ?>
      <div class="products-grid row g-4">
        <?php foreach ($productosDestacados as $producto): ?>
          <?php 
          // Manejo mejorado de imágenes con control de cache
          $img = '';
          $cache_buster = '?v=' . time(); // Timestamp para evitar cache
          
          if (!empty($producto['imagen'])) {
              if (filter_var($producto['imagen'], FILTER_VALIDATE_URL)) {
                  $img = $producto['imagen'] . $cache_buster;
              } else if (file_exists($producto['imagen'])) {
                  $img = $producto['imagen'] . $cache_buster;
              } else if (file_exists('img/productos/' . $producto['imagen'])) {
                  $img = 'img/productos/' . $producto['imagen'] . $cache_buster;
              } else if (file_exists('../img/productos/' . $producto['imagen'])) {
                  $img = '../img/productos/' . $producto['imagen'] . $cache_buster;
              } else {
                  $img = 'img/productos/default.jpg' . $cache_buster;
              }
          } else {
              $img = 'img/productos/default.jpg' . $cache_buster;
          }
          
          $categoria_class = '';
          $categoria = isset($producto['categoria']) ? strtolower($producto['categoria']) : 'general';
          switch($categoria) {
              case 'funko': $categoria_class = 'categoria-funko'; break;
              case 'lego': $categoria_class = 'categoria-lego'; break;
              case 'figura': $categoria_class = 'categoria-figura'; break;
              case 'comic': $categoria_class = 'categoria-comic'; break;
              case 'videojuegos': $categoria_class = 'categoria-videojuegos'; break;
              default: $categoria_class = 'categoria-general';
          }
          ?>
          <div class="col-lg-4 col-md-6">
            <div class="product-card card h-100">
              <div class="product-image-container">
                <img src="<?php echo htmlspecialchars($img); ?>" 
                     class="product-image card-img-top" 
                     alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                     onerror="this.onerror=null; this.src='img/productos/default.jpg<?php echo $cache_buster; ?>'"
                     loading="lazy">
                <div class="product-image-overlay"></div>
                <span class="category-badge <?php echo $categoria_class; ?>">
                  <?php echo htmlspecialchars(ucfirst($categoria)); ?>
                </span>
              </div>
              
              <div class="product-content card-body d-flex flex-column">
                <h5 class="product-name"><?php echo htmlspecialchars($producto['nombre']); ?></h5>
                <p class="product-description card-text"><?php echo htmlspecialchars($producto['descripcion']); ?></p>
                
                <div class="product-info mt-auto">
                  <div class="d-flex justify-content-between align-items-center w-100">
                    <span class="product-price">$<?php echo number_format($producto['precio'], 2); ?></span>
                    <div class="product-stock">
                      <span class="stock-indicator <?php echo $producto['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>"></span>
                      Stock: <?php echo $producto['stock']; ?>
                    </div>
                  </div>
                </div>
                
                <div class="product-actions mt-3">
                  <?php if ($producto['stock'] > 0): ?>
                    <a href="carrito.php?add=<?php echo $producto['id']; ?>" class="btn btn-add-cart">
                      🛒 Agregar al carrito
                    </a>
                  <?php else: ?>
                    <button class="btn btn-outline-secondary" disabled>Sin Stock</button>
                  <?php endif; ?>
                  <a href="catalogo.php?categoria=<?php echo urlencode($categoria); ?>" class="btn btn-view-more">Ver más</a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    
    <div class="btn-view-all-container mt-4">
      <a href="catalogo.php?cache_refresh=<?php echo time(); ?>" class="btn btn-view-all">
        Explorar Catálogo Completo
      </a>
      <small class="d-block mt-2 text-muted">
        ¿Problemas con las imágenes? 
        <a href="index.php?clear_cache=true" class="text-primary">Limpiar cache</a>
      </small>
    </div>
  </div>
</section>

<!-- Características -->
<section class="caracteristicas py-5">
  <div class="container">
    <div class="row text-center g-4">
      <div class="col-md-4">
        <div class="feature-item">
          <div class="feature-icon">🚚</div>
          <h4 class="feature-title">Envío Gratis</h4>
          <p class="feature-description">En compras mayores a $50.000</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="feature-item">
          <div class="feature-icon">🔒</div>
          <h4 class="feature-title">Pago Seguro</h4>
          <p class="feature-description">Transacciones 100% protegidas</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="feature-item">
          <div class="feature-icon">⭐</div>
          <h4 class="feature-title">Productos Originales</h4>
          <p class="feature-description">Garantía de autenticidad</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Estadísticas -->
<section class="estadisticas py-5">
  <div class="container">
    <div class="row text-center">
      <div class="col-md-3">
        <h3 class="stat-number">
          <?php 
            try {
              $stmt = $pdo->query("SELECT COUNT(*) as total FROM productos WHERE activo = 1");
              $total = $stmt->fetch()['total'];
              echo $total > 0 ? $total : "12+";
            } catch (PDOException $e) {
              echo "12+";
            }
          ?>
        </h3>
        <p class="stat-label">Productos Activos</p>
      </div>
      <div class="col-md-3">
        <h3 class="stat-number">
          <?php 
            try {
              $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios");
              $total = $stmt->fetch()['total'];
              echo $total > 0 ? $total : "50+";
            } catch (PDOException $e) {
              echo "50+";
            }
          ?>
        </h3>
        <p class="stat-label">Clientes Satisfechos</p>
      </div>
      <div class="col-md-3">
        <h3 class="stat-number">24/7</h3>
        <p class="stat-label">Soporte al Cliente</p>
      </div>
      <div class="col-md-3">
        <h3 class="stat-number">100%</h3>
        <p class="stat-label">Productos Originales</p>
      </div>
    </div>
  </div>
</section>

<!-- Llamado a la acción -->
<section class="cta-section text-center py-5">
  <div class="container">
    <h2 class="cta-title mb-3">Únete a la comunidad geek</h2>
    <p class="cta-description lead mb-4">Regístrate y obtén descuentos exclusivos y acceso anticipado a lanzamientos.</p>
    
    <?php if (!isset($_SESSION['id_usuario'])): ?>
      <div class="cta-buttons">
        <a href="register.php" class="btn btn-cta-primary btn-lg me-3">Registrarme Ahora</a>
        <a href="catalogo.php" class="btn btn-cta-secondary btn-lg">Ver Catálogo</a>
      </div>
    <?php else: ?>
      <div class="row justify-content-center">
        <div class="col-md-8">
          <div class="user-welcome alert alert-info">
            <h5 class="welcome-title">👋 ¡Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?>!</h5>
            <p class="welcome-message mb-3">Gracias por ser parte de nuestra comunidad geek. Tenemos <?php 
              try {
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM productos WHERE activo = 1");
                $total = $stmt->fetch()['total'];
                echo $total > 0 ? $total : "muchos";
              } catch (PDOException $e) {
                echo "muchos";
              }
            ?> productos esperando por ti.</p>
            <div class="welcome-actions">
              <a href="catalogo.php" class="btn btn-primary me-2">Seguir Comprando</a>
              <a href="perfil.php" class="btn btn-outline-primary">Mi Perfil</a>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Testimonios -->
<section class="testimonios py-5">
  <div class="container">
    <h2 class="section-title text-center mb-5">💬 Lo que dicen nuestros clientes</h2>
    <div class="row g-4">
      <div class="col-md-4">
        <div class="testimonial-card card h-100">
          <div class="card-body text-center">
            <div class="testimonial-stars mb-3">⭐⭐⭐⭐⭐</div>
            <p class="testimonial-text card-text">"Increíble calidad en las figuras. Llegaron perfectamente embaladas y antes de lo esperado."</p>
            <footer class="testimonial-author blockquote-footer mt-3">María González</footer>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="testimonial-card card h-100">
          <div class="card-body text-center">
            <div class="testimonial-stars mb-3">⭐⭐⭐⭐⭐</div>
            <p class="testimonial-text card-text">"La mejor tienda geek que he encontrado. Atención al cliente excepcional y productos originales."</p>
            <footer class="testimonial-author blockquote-footer mt-3">Carlos Rodríguez</footer>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="testimonial-card card h-100">
          <div class="card-body text-center">
            <div class="testimonial-stars mb-3">⭐⭐⭐⭐⭐</div>
            <p class="testimonial-text card-text">"Colección completa de Marvel adquirida. Excelentes precios y envío rápido. 100% recomendado."</p>
            <footer class="testimonial-author blockquote-footer mt-3">Ana Martínez</footer>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
// Script adicional para limpiar cache del lado del cliente
document.addEventListener('DOMContentLoaded', function() {
    // Limpiar cache de imágenes al hacer clic en enlaces específicos
    const cacheLinks = document.querySelectorAll('a[href*="clear_cache"], a[href*="cache_refresh"]');
    cacheLinks.forEach(link => {
        link.addEventListener('click', function() {
            // Forzar recarga sin cache
            if (caches) {
                caches.keys().then(function(names) {
                    names.forEach(function(name) {
                        caches.delete(name);
                    });
                });
            }
        });
    });
    
    // Preload de imágenes importantes
    const importantImages = document.querySelectorAll('.product-image, .carousel-item');
    importantImages.forEach(img => {
        const src = img.src || img.style.backgroundImage.replace(/url\(['"]?(.*?)['"]?\)/i, '$1');
        if (src) {
            const preloadLink = document.createElement('link');
            preloadLink.rel = 'preload';
            preloadLink.as = 'image';
            preloadLink.href = src;
            document.head.appendChild(preloadLink);
        }
    });
});
</script>

<?php include("includes/footer.php"); ?>