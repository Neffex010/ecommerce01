<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Geekerath - Tienda Geek Online'; ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="img/favicon.ico">
    
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- CSS GLOBAL -->
    <link href="css/header.css?v=<?php echo time(); ?>" rel="stylesheet">
    
    <!-- CSS específico por página -->
    <?php
    $currentPage = pathinfo($_SERVER['PHP_SELF'], PATHINFO_FILENAME);
    $cssFile = 'css/' . ($currentPage === 'index' ? 'index' : $currentPage) . '.css';
    
    if (file_exists($cssFile)) {
        echo '<link href="' . $cssFile . '?v=' . time() . '" rel="stylesheet">';
    }
    ?>
    
    <!-- CSS del Footer -->
    <link href="css/footer.css?v=<?php echo time(); ?>" rel="stylesheet">
</head>
<body>
    <?php include("navbar.php"); ?>
    <main class="container-main">