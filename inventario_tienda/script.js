document.addEventListener('DOMContentLoaded', () => {
    const productsPerPage = 10;
    let currentPage = 0;
    let totalProducts = 0;
    let currentSearchTerm = '';
    let isLoggedIn = false;
    let currentStoreId = null;

    // Elementos de la interfaz
    const tableBody = document.querySelector('#inventory-table tbody');
    const addProductForm = document.querySelector('#add-product-form');
    const filterForm = document.querySelector('#filter-form');
    const transactionsLog = document.querySelector('#transactions-log');
    const prevPageBtn = document.querySelector('#prev-page-btn');
    const nextPageBtn = document.querySelector('#next-page-btn');
    const pageInfo = document.querySelector('#page-info');
    const storeSelector = document.querySelector('#store-selector');
    const searchInput = document.querySelector('#product-search');
    const searchBtn = document.querySelector('#search-btn');
    const logoutBtn = document.querySelector('#logout-btn');

    // Elementos del login
    const loginContainer = document.querySelector('#login-container');
    const mainContainer = document.querySelector('#main-container');
    const loginForm = document.querySelector('#login-form');
    const loginMessage = document.querySelector('#login-message');

    // Función para mostrar la interfaz principal del inventario
    function showMainInterface() {
        loginContainer.classList.add('hidden');
        mainContainer.classList.remove('hidden');
        loadStores();
    }
    
    // Función para cerrar sesión
    function logout() {
        isLoggedIn = false;
        location.reload();
    }
    
    // Event listener para el botón de cerrar sesión
    logoutBtn.addEventListener('click', logout);

    // Manejador del formulario de login
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value;

        const response = await fetch('api.php/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, password })
        });
        const result = await response.json();

        if (result.success) {
            isLoggedIn = true;
            showMainInterface();
        } else {
            loginMessage.textContent = result.message;
        }
    });

    // Función para obtener y renderizar las sedes
    async function loadStores() {
        const response = await fetch('api.php/sedes');
        const stores = await response.json();
        
        storeSelector.innerHTML = stores.map(store => `<option value="${store.id}">${store.nombre}</option>`).join('');

        if (stores.length > 0) {
            currentStoreId = stores[0].id;
            renderTable();
        }
    }
    
    // Event listener para cambiar de sede
    storeSelector.addEventListener('change', (e) => {
        currentStoreId = e.target.value;
        currentPage = 0;
        currentSearchTerm = '';
        searchInput.value = '';
        renderTable();
    });

    // Función que formatea el stock en docenas y piezas
    function formatStock(stock) {
        const docenas = Math.floor(stock / 12);
        const piezas = stock % 12;
        let formattedString = '';

        if (docenas > 0) {
            formattedString += `${docenas} docena${docenas > 1 ? 's' : ''}`;
        }
        if (docenas > 0 && piezas > 0) {
            formattedString += ' y ';
        }
        if (piezas > 0) {
            formattedString += `${piezas} pieza${piezas > 1 ? 's' : ''}`;
        }
        if (stock === 0) {
            return '0 piezas';
        }
        return formattedString;
    }

    // Función para renderizar la tabla de inventario
    async function renderTable() {
        if (!isLoggedIn || !currentStoreId) return;
        const response = await fetch(`api.php/productos?limit=${productsPerPage}&offset=${currentPage * productsPerPage}&search=${currentSearchTerm}&sede_id=${currentStoreId}`);
        const data = await response.json();
        const products = data.productos;
        totalProducts = data.total;

        tableBody.innerHTML = '';
        products.forEach(product => {
            const row = tableBody.insertRow();
            row.innerHTML = `
                <td>${product.referencia}</td>
                <td>${product.descripcion}</td>
                <td>$${parseFloat(product.precio).toFixed(2)}</td>
                <td id="stock-${product.id}">${product.stock}</td>
                <td>${formatStock(product.stock)}</td>
                <td class="actions-cell">
                    <button class="btn-update-stock" onclick="updateStock(${product.id}, 'entrada')">Entrada</button>
                    <button class="btn-update-stock" onclick="updateStock(${product.id}, 'salida')">Salida</button>
                    <button class="btn-delete" onclick="deleteProduct(${product.id})">Eliminar</button>
                </td>
            `;
        });
        updatePageInfo();
    }

    // Función para actualizar el stock y registrar la transacción
    window.updateStock = async (id, type) => {
        if (!isLoggedIn || !currentStoreId) return;
        const quantity = prompt(`Ingresa la cantidad para ${type === 'entrada' ? 'entrada' : 'salida'}:`);
        if (quantity === null || isNaN(quantity) || parseInt(quantity) <= 0) {
            alert('Cantidad inválida.');
            return;
        }

        const data = { producto_id: id, tipo: type, cantidad: parseInt(quantity), sede_id: currentStoreId };
        const response = await fetch('api.php/transacciones', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.success) {
            alert(`Stock actualizado con éxito.`);
            renderTable();
        } else {
            alert(`Error: ${result.error}`);
        }
    };

    // Función para eliminar un producto
    window.deleteProduct = async (id) => {
        if (!isLoggedIn || !currentStoreId) return;
        if (confirm(`¿Estás seguro de que quieres eliminar este producto?`)) {
            const response = await fetch(`api.php/productos/${id}?sede_id=${currentStoreId}`, { method: 'DELETE' });
            const result = await response.json();
            if (result.success) {
                alert(`Producto eliminado.`);
                renderTable();
            } else {
                alert(`Error: ${result.error}`);
            }
        }
    };

    // Agregar nuevo producto
    addProductForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!isLoggedIn || !currentStoreId) return;
        const data = {
            referencia: document.getElementById('product-ref').value,
            descripcion: document.getElementById('product-desc').value,
            precio: parseFloat(document.getElementById('product-price').value),
            stock: parseInt(document.getElementById('product-stock').value),
            sede_id: currentStoreId
        };

        const response = await fetch('api.php/productos', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.success) {
            alert('Producto agregado con éxito!');
            addProductForm.reset();
            renderTable();
        } else {
            alert(`Error: ${result.error}`);
        }
    });

    // Paginación
    prevPageBtn.addEventListener('click', () => {
        if (!isLoggedIn || !currentStoreId) return;
        if (currentPage > 0) {
            currentPage--;
            renderTable();
        }
    });

    nextPageBtn.addEventListener('click', () => {
        if (!isLoggedIn || !currentStoreId) return;
        const maxPage = Math.ceil(totalProducts / productsPerPage);
        if (currentPage < maxPage - 1) {
            currentPage++;
            renderTable();
        }
    });

    function updatePageInfo() {
        const maxPage = Math.ceil(totalProducts / productsPerPage);
        pageInfo.textContent = `Página ${currentPage + 1} de ${maxPage}`;
        prevPageBtn.disabled = currentPage === 0;
        nextPageBtn.disabled = currentPage >= maxPage - 1;
    }

    // Funcionalidad de búsqueda
    function performSearch() {
        if (!isLoggedIn || !currentStoreId) return;
        currentSearchTerm = searchInput.value;
        currentPage = 0;
        renderTable();
    }

    searchBtn.addEventListener('click', performSearch);
    searchInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            performSearch();
        }
    });
    
    // Funcionalidad del filtro de transacciones
    filterForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!isLoggedIn || !currentStoreId) return;
        const productRef = document.getElementById('product-ref-filter').value.trim();
        const transactionType = document.getElementById('transaction-type').value;
        transactionsLog.innerHTML = '';

        if (!productRef) {
            transactionsLog.innerHTML = '<p>Por favor, ingresa una referencia de producto.</p>';
            return;
        }

        const response = await fetch(`api.php/transacciones?referencia=${productRef}&tipo=${transactionType}&sede_id=${currentStoreId}`);
        const filteredTransactions = await response.json();
        
        if (filteredTransactions.error) {
            transactionsLog.innerHTML = `<p>${filteredTransactions.error}</p>`;
            return;
        }

        if (Array.isArray(filteredTransactions) && filteredTransactions.length > 0) {
            const productDesc = filteredTransactions[0]?.descripcion;
            let logHtml = `<h3>Historial de ${productDesc}</h3>`;
            logHtml += '<ul>';
            filteredTransactions.forEach(t => {
                const typeText = t.tipo === 'entrada' ? 'Entrada' : 'Salida';
                const typeClass = t.tipo === 'entrada' ? 'transaction-in' : 'transaction-out';
                logHtml += `<li class="${typeClass}"><strong>${typeText}:</strong> ${t.cantidad} unidades (${t.fecha})</li>`;
            });
            logHtml += '</ul>';
            transactionsLog.innerHTML = logHtml;
        } else {
            transactionsLog.innerHTML = '<p>No hay transacciones registradas para este producto y filtro.</p>';
        }
    });
});