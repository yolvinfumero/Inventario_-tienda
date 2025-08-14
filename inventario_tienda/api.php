<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Configuración de la base de datos
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "tienda_inventario";

// Conexión
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die(json_encode(['error' => "Conexión fallida: " . $conn->connect_error]));
}

$method = $_SERVER['REQUEST_METHOD'];
$request_uri = explode('/', trim($_SERVER['PATH_INFO'], '/'));

// Manejar las peticiones
switch ($method) {
    case 'GET':
        if ($request_uri[0] == 'productos') {
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
            $search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
            $sede_id = isset($_GET['sede_id']) ? intval($_GET['sede_id']) : 0;

            $where_clause = " WHERE sede_id = $sede_id";
            if (!empty($search)) {
                $where_clause .= " AND (referencia LIKE '%$search%' OR descripcion LIKE '%$search%')";
            }
            
            $sql = "SELECT id, referencia, descripcion, precio, stock, sede_id FROM productos" . $where_clause . " LIMIT $limit OFFSET $offset";
            $result = $conn->query($sql);

            $productos = [];
            while ($row = $result->fetch_assoc()) {
                $productos[] = $row;
            }
            $total = $conn->query("SELECT COUNT(*) AS total FROM productos" . $where_clause)->fetch_assoc()['total'];
            echo json_encode(['productos' => $productos, 'total' => $total]);

        } elseif ($request_uri[0] == 'transacciones') {
            $referencia = $_GET['referencia'] ?? null;
            $tipo = $_GET['tipo'] ?? 'all';
            $sede_id = isset($_GET['sede_id']) ? intval($_GET['sede_id']) : 0;
            
            if ($referencia === null) {
                echo json_encode(['error' => 'Referencia del producto no proporcionada.']);
                break;
            }

            // Primero, buscamos el producto por referencia y sede_id
            $sql_id = "SELECT id, descripcion FROM productos WHERE referencia = '$referencia' AND sede_id = $sede_id";
            $result_id = $conn->query($sql_id);
            $producto = $result_id->fetch_assoc();

            if (!$producto) {
                echo json_encode(['error' => 'Producto no encontrado en esta sede.']);
                break;
            }

            $producto_id = $producto['id'];
            
            $sql = "SELECT t.tipo, t.cantidad, t.fecha FROM transacciones t WHERE t.producto_id = $producto_id";
            if ($tipo != 'all') {
                $sql .= " AND t.tipo = '$tipo'";
            }
            $sql .= " AND t.sede_id = $sede_id ORDER BY t.fecha DESC";
            
            $result = $conn->query($sql);
            $transacciones = [];
            while ($row = $result->fetch_assoc()) {
                $row['descripcion'] = $producto['descripcion'];
                $transacciones[] = $row;
            }
            echo json_encode($transacciones);
        } elseif ($request_uri[0] == 'sedes') {
            // Este endpoint ahora devuelve el ID de la sede
            $sql = "SELECT id, nombre FROM sedes";
            $result = $conn->query($sql);
            $sedes = [];
            while ($row = $result->fetch_assoc()) {
                $sedes[] = ['id' => $row['id'], 'nombre' => $row['nombre']];
            }
            echo json_encode($sedes);
        }
        break;

    case 'POST':
        if ($request_uri[0] == 'login') {
            $data = json_decode(file_get_contents('php://input'), true);
            $username = $data['username'] ?? '';
            $password = $data['password'] ?? '';
            
            $sql = "SELECT contrasena FROM administradores WHERE usuario = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $hashed_password = $row['contrasena'];
                
                if (password_verify($password, $hashed_password)) {
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Usuario o contraseña incorrectos.']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Usuario o contraseña incorrectos.']);
            }
            $stmt->close();
            
        } elseif ($request_uri[0] == 'productos') {
            $data = json_decode(file_get_contents('php://input'), true);
            $referencia = $conn->real_escape_string($data['referencia']);
            $descripcion = $conn->real_escape_string($data['descripcion']);
            $precio = $conn->real_escape_string($data['precio']);
            $stock = $conn->real_escape_string($data['stock']);
            $sede_id = intval($data['sede_id']);

            $sql = "INSERT INTO productos (referencia, descripcion, precio, stock, sede_id) VALUES ('$referencia', '$descripcion', $precio, $stock, $sede_id)";
            if ($conn->query($sql) === TRUE) {
                echo json_encode(['success' => true, 'id' => $conn->insert_id]);
            } else {
                echo json_encode(['error' => "Error: " . $sql . "<br>" . $conn->error]);
            }
        } elseif ($request_uri[0] == 'transacciones') {
            $data = json_decode(file_get_contents('php://input'), true);
            $producto_id = intval($data['producto_id']);
            $tipo = $data['tipo'];
            $cantidad = intval($data['cantidad']);
            $sede_id = intval($data['sede_id']);

            $sql_update = "";
            if ($tipo == 'entrada') {
                $sql_update = "UPDATE productos SET stock = stock + $cantidad WHERE id = $producto_id AND sede_id = $sede_id";
            } elseif ($tipo == 'salida') {
                $sql_update = "UPDATE productos SET stock = stock - $cantidad WHERE id = $producto_id AND sede_id = $sede_id";
            }
            
            if ($conn->query($sql_update) === TRUE) {
                $sql_insert = "INSERT INTO transacciones (producto_id, tipo, cantidad, sede_id) VALUES ($producto_id, '$tipo', $cantidad, $sede_id)";
                if ($conn->query($sql_insert) === TRUE) {
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['error' => "Error al registrar la transacción: " . $conn->error]);
                }
            } else {
                 echo json_encode(['error' => "Error al actualizar el stock: " . $conn->error]);
            }
        }
        break;

    case 'DELETE':
        if ($request_uri[0] == 'productos' && isset($request_uri[1])) {
            $id = intval($request_uri[1]);
            $sede_id = isset($_GET['sede_id']) ? intval($_GET['sede_id']) : 0;
            $sql = "DELETE FROM productos WHERE id = $id AND sede_id = $sede_id";
            if ($conn->query($sql) === TRUE) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => "Error al eliminar el producto: " . $conn->error]);
            }
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}

$conn->close();
?>