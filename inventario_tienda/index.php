<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario de Tienda de Ropa</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

    <div id="login-container" class="login-container">
        <form id="login-form" class="login-form">
            <h2>Acceso al Inventario</h2>
            <input type="text" id="username" placeholder="Usuario" required>
            <input type="password" id="password" placeholder="Contraseña" required>
            <button type="submit" class="btn-login">Iniciar Sesión</button>
            <div id="login-message" class="login-message"></div>
        </form>
    </div>

    <div id="main-container" class="main-container hidden">
        <header>
            <img src="LOGO-NUALA-COLORES-021-2.png" alt="Logo de la Tienda de Ropa" class="logo">
            <div class="header-controls">
                <div class="store-selector-container">
                    <label for="store-selector">Sede Actual:</label>
                    <select id="store-selector">
                        </select>
                </div>
                <button id="logout-btn" class="btn-logout">Cerrar Sesión</button>
            </div>
        </header>

        <main class="container">
            <h1>Inventario de Productos</h1>

            <section class="form-section">
                <h2>Agregar Nuevo Producto</h2>
                <form id="add-product-form">
                    <input type="text" id="product-ref" placeholder="Referencia" required>
                    <input type="text" id="product-desc" placeholder="Descripción" required>
                    <input type="number" id="product-price" placeholder="Precio" step="0.01" required>
                    <input type="number" id="product-stock" placeholder="Stock inicial" required>
                    <button type="submit" class="btn-add">Agregar Producto</button>
                </form>
            </section>

            <section class="table-section">
                <h2>Lista de Productos</h2>
                <div class="search-container">
                    <input type="text" id="product-search" placeholder="Buscar por referencia o descripción...">
                    <button id="search-btn" class="btn-search">Buscar</button>
                </div>
                <table id="inventory-table">
                    <thead>
                        <tr>
                            <th>Referencia</th>
                            <th>Descripción</th>
                            <th>Precio</th>
                            <th>Stock (Unidades)</th>
                            <th>Control (Docenas)</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        </tbody>
                </table>
            </section>

            <div class="pagination-controls">
                <button id="prev-page-btn" class="btn-nav">Anterior</button>
                <span id="page-info">Página 1</span>
                <button id="next-page-btn" class="btn-nav">Siguiente</button>
            </div>

            <section class="filter-section">
                <h2>Filtrar Entradas y Salidas</h2>
                <form id="filter-form">
                    <input type="text" id="product-ref-filter" placeholder="Ingresa la referencia del producto" required>
                    <select id="transaction-type">
                        <option value="all">Todas</option>
                        <option value="entrada">Entradas</option>
                        <option value="salida">Salidas</option>
                    </select>
                    <button type="submit" class="btn-filter">Mostrar</button>
                </form>
                <div id="transactions-log" class="transactions-log"></div>
            </section>
        </main>
    </div>

    <script src="script.js"></script>
</body>
</html>