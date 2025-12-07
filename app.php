<?php
session_start();

/* ---------------------------------------------------------
   CONFIGURACIÓ BD
--------------------------------------------------------- */
$host = "localhost";
$user = "root";
$pass = "";
$db = "exerciciphp";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

/* ---------------------------------------------------------
   CONTROL DE RUTAS
--------------------------------------------------------- */
$page = isset($_GET["page"]) ? $_GET["page"] : "login";

/* ---------------------------------------------------------
   FUNCIÓ PER PROTEGIR PÁGINAS
--------------------------------------------------------- */
function require_login() {
    if (!isset($_SESSION["user"])) {
        header("Location: app.php?page=login");
        exit();
    }
}

/* ---------------------------------------------------------
   LOGIN
--------------------------------------------------------- */
if ($page === "login") {

    $error = "";

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $username = $_POST["username"];
        $contrasenya = $_POST["contrasenya"];

        $stmt = $GLOBALS['conn']->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($contrasenya, $user["contrasenya"])) {
            $_SESSION["user"] = $user["username"];
            header("Location: app.php?page=products");
            exit();
        } else {
            $error = "Credenciales incorrectas";
        }
    }

    ?>
    <div style="display: flex; flex-direction: column; align-items:center; justify-content: center;">
        <h2>Login</h2>
    <form method="POST">
        <input type="text" name="username" placeholder="Usuario" required><br><br>
        <input type="password" name="contrasenya" placeholder="Contraseña" required><br><br>
        <button type="submit">Entrar</button>
    </form>
    <p>¿No tienes cuenta? <a href="app.php?page=signup">Regístrate</a></p>

    <?php if ($error): ?>
        <p style="color:red"><?= $error ?></p>
    </div>
    <?php endif;

    exit();
}

/* ---------------------------------------------------------
   SIGN UP
--------------------------------------------------------- */
if ($page === "signup") {

    $error = "";
    $success = "";

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $username = trim($_POST["username"]);
        $contrasenya = trim($_POST["contrasenya"]);
        $contrasenya2 = trim($_POST["contrasenya2"]);

        // Validar contraseñas iguales
        if ($contrasenya !== $contrasenya2) {
            $error = "Las contraseñas no coinciden";
        } else {
            // Verificar si el usuario ya existe
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = "El nombre de usuario ya existe";
            } else {
                // Insertar nuevo usuario con hash
                $hash = password_hash($contrasenya, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, contrasenya) VALUES (?, ?)");
                $stmt->bind_param("ss", $username, $hash);
                if ($stmt->execute()) {
                    $success = "Usuario registrado correctamente. <a href='app.php?page=login'>Inicia sesión</a>";
                } else {
                    $error = "Error al registrar usuario";
                }
            }
        }
    }

    ?>
    <div style="display: flex; flex-direction: column; align-items:center; justify-content: center;">
        <h2>Registro de usuario</h2>
    <form method="POST">
        <input type="text" name="username" placeholder="Usuario" required><br><br>
        <input type="password" name="contrasenya" placeholder="Contraseña" required><br><br>
        <input type="password" name="contrasenya2" placeholder="Repetir contraseña" required><br><br>
        <button type="submit">Registrar</button>
    </form>

    <?php if ($error): ?>
        <p style="color:red"><?= $error ?></p>
    <?php endif; ?>
    <?php if ($success): ?>
        <p style="color:green"><?= $success ?></p>
    </div>
    
    <?php endif;

    exit();
}

/* ---------------------------------------------------------
   LOGOUT
--------------------------------------------------------- */
if ($page === "logout") {
    session_destroy();
    header("Location: app.php?page=login");
    exit();
}

/* ---------------------------------------------------------
   LLISTAT DE PRODUCTES
--------------------------------------------------------- */
if ($page === "products") {
    require_login();

    // Eliminar producte
    if (isset($_GET["delete"])) {
        $id = intval($_GET["delete"]);
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }

    $products = $conn->query("SELECT * FROM products");

    ?>
    <div style="display: flex; flex-direction: column; align-items:center; justify-content: center;">
        <h2>Listado de productos</h2>

    <a href="app.php?page=new_product">Añadir producto</a> |
    <a href="app.php?page=logout">Cerrar sesión</a>
    <br><br>

    <table border="1" cellpadding="5">
        <tr>
            <th>Nombre</th>
            <th>Descripción</th>
            <th>Acciones</th>
        </tr>

        <?php while ($p = $products->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($p["name"]) ?></td>
            <td><?= htmlspecialchars($p["description"]) ?></td>
            <td>
                <a href="app.php?page=products&delete=<?= $p["id"] ?>"
                   onclick="return confirm('¿Eliminar producto?')">Eliminar</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>

    <?php
    exit();
}

/* ---------------------------------------------------------
   AFEGIR PRODUCTE
--------------------------------------------------------- */
if ($page === "new_product") {
    require_login();

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $name = $_POST["name"];
        $desc = $_POST["description"];

        $stmt = $conn->prepare("INSERT INTO products (name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $desc);
        $stmt->execute();

        header("Location: app.php?page=products");
        exit();
    }

    ?>
    <div style="display: flex; flex-direction: column; align-items:center; justify-content: center;">
        <h2>Añadir nuevo producto</h2>

    <form method="POST">
        <input type="text" name="name" placeholder="Nombre" required><br><br>
        <textarea name="description" placeholder="Descripción"></textarea><br><br>
        <button type="submit">Guardar</button>
    </form>
    </div>

    <?php
    exit();
}

/* ---------------------------------------------------------
   SI LA PÁGINA NO EXISTEIX
--------------------------------------------------------- */
echo "Página no encontrada.";
?>
