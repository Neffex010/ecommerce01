<?php 
session_start(); 

// Control de cache
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
header("Pragma: no-cache");

include("db.php"); 

// Obtener productos de la base de datos (sin la condición activo)
$sql = "SELECT * FROM productos";
$stmt = $pdo->query($sql);
$productos = $stmt->fetchAll();

$pageTitle = "Catálogo de Productos";
include("includes/header.php");

// Limpiar cache si se solicita
if (isset($_GET['clear_cache']) && $_GET['clear_cache'] == 'true') {
    echo '<div class="alert alert-info alert-dismissible fade show mb-0 text-center" role="alert">
            🔄 Cache de imágenes limpiado correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
}
?> 

<div class="container py-5"> 
    <h2 class="text-center mb-4">🎮 Catálogo de productos</h2> 
    
    <!-- Controles de cache -->
    <div class="row mb-3">
        <div class="col-12 text-end">
            <small class="text-muted">
                ¿Problemas con las imágenes? 
                <a href="catalogo.php?clear_cache=true" class="text-primary">Limpiar cache</a>
            </small>
        </div>
    </div>
    
    <!-- Filtros y búsqueda -->
    <div class="row mb-4">
        <div class="col-md-6">
            <input type="text" class="form-control" placeholder="🔍 Buscar productos..." id="buscador">
        </div>
        <div class="col-md-3">
            <select class="form-select" id="filtro-categoria">
                <option value="">Todas las categorías</option>
                <option value="funko">Funko Pop</option>
                <option value="lego">Lego</option>
                <option value="figura">Figuras</option>
                <option value="comic">Cómics</option>
                <option value="videojuegos">Videojuegos</option>
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select" id="filtro-precio">
                <option value="">Ordenar por precio</option>
                <option value="asc">Menor a mayor</option>
                <option value="desc">Mayor a menor</option>
            </select>
        </div>
    </div>

    <div class="row" id="productos-container"> 
        <?php if (empty($productos)): ?> 
            <div class="col-12">
                <div class="alert alert-warning text-center">
                    <h5>No hay productos disponibles</h5>
                    <p>Próximamente añadiremos nuevos productos.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($productos as $producto): ?> 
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
                        $img = 'https://images.unsplash.com/photo-1566576912321-d58ddd7a6088?auto=format&fit=crop&w=500&q=80' . $cache_buster;
                    }
                } else {
                    $img = 'https://images.unsplash.com/photo-1566576912321-d58ddd7a6088?auto=format&fit=crop&w=500&q=80' . $cache_buster;
                }
                
                $categoria_class = '';
                $categoria = isset($producto['categoria']) ? strtolower($producto['categoria']) : 'general';
                switch($categoria) {
                    case 'funko': $categoria_class = 'bg-warning'; break;
                    case 'lego': $categoria_class = 'bg-danger'; break;
                    case 'figura': $categoria_class = 'bg-info'; break;
                    case 'comic': $categoria_class = 'bg-success'; break;
                    case 'videojuegos': $categoria_class = 'bg-primary'; break;
                    default: $categoria_class = 'bg-secondary';
                }
                
                // Verificar stock
                $stock_disponible = isset($producto['stock']) && $producto['stock'] > 0;
                $stock_texto = $stock_disponible ? "Stock: " . $producto['stock'] : "Sin Stock";
                $stock_class = $stock_disponible ? 'text-success' : 'text-danger';
                ?>
                <div class="col-md-4 mb-4 producto-item" 
                     data-categoria="<?php echo $categoria; ?>"
                     data-precio="<?php echo $producto['precio']; ?>"
                     data-nombre="<?php echo htmlspecialchars(strtolower($producto['nombre'])); ?>"
                     data-stock="<?php echo $stock_disponible ? 'si' : 'no'; ?>">
                    <div class="card shadow-sm product-preview h-100"> 
                        <div class="position-relative">
                            <img src="<?php echo htmlspecialchars($img); ?>"  
                                 class="card-img-top"  
                                 alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                                 style="height: 230px; object-fit: cover;"
                                 onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1566576912321-d58ddd7a6088?auto=format&fit=crop&w=500&q=80<?php echo $cache_buster; ?>'"
                                 loading="lazy"> 
                            <?php if (!$stock_disponible): ?>
                                <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-50 d-flex align-items-center justify-content-center">
                                    <span class="badge bg-danger fs-6">AGOTADO</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column"> 
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title text-light"><?php echo htmlspecialchars($producto['nombre']); ?></h5>
                                <span class="badge <?php echo $categoria_class; ?>"><?php echo htmlspecialchars(ucfirst($categoria)); ?></span>
                            </div>
                            <p class="card-text text-light flex-grow-1"><?php echo htmlspecialchars($producto['descripcion']); ?></p>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h4 class="text-primary">$<?php echo number_format($producto['precio'], 2); ?></h4> 
                                    <small class="<?php echo $stock_class; ?>">
                                        <i class="fas fa-box"></i> <?php echo $stock_texto; ?>
                                    </small>
                                </div>
                                <div class="d-grid gap-2">
                                    <?php if ($stock_disponible): ?>
                                        <a href="carrito.php?add=<?php echo $producto['id']; ?>&cache_refresh=<?php echo time(); ?>" class="btn btn-success">
                                            🛒 Agregar al carrito
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-secondary" disabled>
                                            ❌ Sin Stock
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-outline-primary btn-sm ver-detalle" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#productoModal"
                                            data-id="<?php echo $producto['id']; ?>"
                                            data-nombre="<?php echo htmlspecialchars($producto['nombre']); ?>"
                                            data-descripcion="<?php echo htmlspecialchars($producto['descripcion']); ?>"
                                            data-precio="$<?php echo number_format($producto['precio'], 2); ?>"
                                            data-imagen="<?php echo htmlspecialchars($img); ?>"
                                            data-categoria="<?php echo htmlspecialchars($categoria); ?>"
                                            data-stock="<?php echo $stock_texto; ?>"
                                            data-stock-disponible="<?php echo $stock_disponible ? 'true' : 'false'; ?>">
                                        👁️ Ver detalles
                                    </button>
                                </div>
                            </div>
                        </div> 
                    </div> 
                </div> 
            <?php endforeach; ?> 
        <?php endif; ?>
    </div> 
</div> 

<!-- Modal para detalles del producto -->
<div class="modal fade" id="productoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalProductoNombre"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <img id="modalProductoImagen" src="" class="img-fluid rounded" alt="" 
                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1566576912321-d58ddd7a6088?auto=format&fit=crop&w=500&q=80&v=<?php echo time(); ?>'">
                    </div>
                    <div class="col-md-6">
                        <p id="modalProductoDescripcion" class="lead"></p>
                        <div class="mb-3">
                            <strong>Categoría:</strong> 
                            <span id="modalProductoCategoria" class="badge"></span>
                        </div>
                        <div class="mb-3">
                            <strong>Stock:</strong> 
                            <span id="modalProductoStock" class="badge"></span>
                        </div>
                        <h4 id="modalProductoPrecio" class="text-primary mb-4"></h4>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <a href="#" class="btn btn-success" id="modalProductoAgregar">
                    🛒 Agregar al carrito
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// Filtrado y búsqueda en tiempo real
document.addEventListener('DOMContentLoaded', function() {
    const buscador = document.getElementById('buscador');
    const filtroCategoria = document.getElementById('filtro-categoria');
    const filtroPrecio = document.getElementById('filtro-precio');
    const productos = document.querySelectorAll('.producto-item');

    function filtrarProductos() {
        const textoBusqueda = buscador.value.toLowerCase();
        const categoriaSeleccionada = filtroCategoria.value;
        const ordenPrecio = filtroPrecio.value;

        let productosFiltrados = Array.from(productos).filter(producto => {
            const nombre = producto.dataset.nombre;
            const categoria = producto.dataset.categoria;
            const coincideTexto = nombre.includes(textoBusqueda);
            const coincideCategoria = !categoriaSeleccionada || categoria === categoriaSeleccionada;
            
            return coincideTexto && coincideCategoria;
        });

        // Ordenar por precio si es necesario
        if (ordenPrecio) {
            productosFiltrados.sort((a, b) => {
                const precioA = parseFloat(a.dataset.precio);
                const precioB = parseFloat(b.dataset.precio);
                return ordenPrecio === 'asc' ? precioA - precioB : precioB - precioA;
            });
        }

        // Mostrar/ocultar productos
        productos.forEach(producto => producto.style.display = 'none');
        productosFiltrados.forEach(producto => producto.style.display = 'block');

        // Mostrar mensaje si no hay resultados
        const container = document.getElementById('productos-container');
        if (productosFiltrados.length === 0) {
            if (!document.getElementById('sin-resultados')) {
                const mensaje = document.createElement('div');
                mensaje.id = 'sin-resultados';
                mensaje.className = 'col-12';
                mensaje.innerHTML = `
                    <div class="alert alert-info text-center">
                        <h5>No se encontraron productos</h5>
                        <p>Intenta con otros términos de búsqueda o categorías.</p>
                    </div>
                `;
                container.appendChild(mensaje);
            }
        } else {
            const mensaje = document.getElementById('sin-resultados');
            if (mensaje) mensaje.remove();
        }
    }

    buscador.addEventListener('input', filtrarProductos);
    filtroCategoria.addEventListener('change', filtrarProductos);
    filtroPrecio.addEventListener('change', filtrarProductos);

    // Modal de detalles del producto
    const verDetalleButtons = document.querySelectorAll('.ver-detalle');
    verDetalleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            const nombre = this.dataset.nombre;
            const descripcion = this.dataset.descripcion;
            const precio = this.dataset.precio;
            const imagen = this.dataset.imagen;
            const categoria = this.dataset.categoria;
            const stock = this.dataset.stock;
            const stockDisponible = this.dataset.stockDisponible === 'true';

            document.getElementById('modalProductoNombre').textContent = nombre;
            document.getElementById('modalProductoDescripcion').textContent = descripcion;
            document.getElementById('modalProductoPrecio').textContent = precio;
            document.getElementById('modalProductoImagen').src = imagen;
            document.getElementById('modalProductoCategoria').textContent = categoria;
            document.getElementById('modalProductoStock').textContent = stock;
            
            // Asignar clase de color según categoría
            let badgeClass = 'bg-secondary';
            switch(categoria) {
                case 'funko': badgeClass = 'bg-warning'; break;
                case 'lego': badgeClass = 'bg-danger'; break;
                case 'figura': badgeClass = 'bg-info'; break;
                case 'comic': badgeClass = 'bg-success'; break;
                case 'videojuegos': badgeClass = 'bg-primary'; break;
            }
            document.getElementById('modalProductoCategoria').className = `badge ${badgeClass}`;
            
            // Color para stock
            const stockBadgeClass = stockDisponible ? 'bg-success' : 'bg-danger';
            document.getElementById('modalProductoStock').className = `badge ${stockBadgeClass}`;
            
            // Configurar botón de agregar al carrito
            const agregarBtn = document.getElementById('modalProductoAgregar');
            if (stockDisponible) {
                agregarBtn.href = `carrito.php?add=${id}&cache_refresh=${Date.now()}`;
                agregarBtn.className = 'btn btn-success';
                agregarBtn.innerHTML = '🛒 Agregar al carrito';
                agregarBtn.disabled = false;
            } else {
                agregarBtn.href = '#';
                agregarBtn.className = 'btn btn-secondary';
                agregarBtn.innerHTML = '❌ Sin Stock';
                agregarBtn.disabled = true;
            }
        });
    });

    // Limpiar cache del lado del cliente
    const cacheLinks = document.querySelectorAll('a[href*="clear_cache"]');
    cacheLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (caches) {
                caches.keys().then(function(names) {
                    names.forEach(function(name) {
                        caches.delete(name);
                    });
                });
            }
            // Limpiar localStorage y sessionStorage
            localStorage.removeItem('imageCache');
            sessionStorage.removeItem('imageCache');
        });
    });

    // Precargar imágenes importantes
    function preloadImportantImages() {
        const importantImages = document.querySelectorAll('.card-img-top, .modal-img');
        importantImages.forEach(img => {
            const src = img.src;
            if (src && !src.includes('data:')) {
                const link = document.createElement('link');
                link.rel = 'preload';
                link.as = 'image';
                link.href = src;
                document.head.appendChild(link);
            }
        });
    }

    // Precargar imágenes después de que la página cargue
    window.addEventListener('load', preloadImportantImages);
});

// Forzar recarga de imágenes al abrir el modal
document.getElementById('productoModal').addEventListener('show.bs.modal', function () {
    const img = document.getElementById('modalProductoImagen');
    if (img && img.src) {
        // Agregar timestamp para evitar cache
        const newSrc = img.src.split('?')[0] + '?v=' + Date.now();
        img.src = newSrc;
    }
});
</script>

<style>
/* Estilos para mejorar la visualización de imágenes */
.card-img-top {
    transition: transform 0.3s ease;
}

.card:hover .card-img-top {
    transform: scale(1.05);
}

.product-preview {
    transition: all 0.3s ease;
    border: 1px solid #333;
}

.product-preview:hover {
    border-color: #007bff;
    box-shadow: 0 0.5rem 1rem rgba(0, 123, 255, 0.15) !important;
}

/* Mejorar la legibilidad del texto sobre fondos oscuros */
.card-body {
    background: linear-gradient(135deg, #2c3e50, #34495e);
}

/* Estilos para badges de categoría */
.badge {
    font-size: 0.75em;
}
</style>

<?php include("includes/footer.php"); ?>