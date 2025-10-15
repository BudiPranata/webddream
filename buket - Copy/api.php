<?php
session_start();
header('Content-Type: application/json');
include 'db_connect.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Akses ditolak. Sesi Anda mungkin telah berakhir.']);
        exit();
    }
}

switch ($action) {
    // PUBLIC ACTIONS
    case 'get_public_data':
        $data = [];
        $data['products'] = $conn->query("
            SELECT p.*, c.name as category_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            WHERE p.stock > 0 ORDER BY p.id DESC
        ")->fetch_all(MYSQLI_ASSOC);
        foreach ($data['products'] as $i => $product) {
            $data['products'][$i]['details'] = json_decode($product['details']);
        }
        $data['categories'] = $conn->query("SELECT DISTINCT c.name FROM categories c JOIN products p ON c.id = p.category_id WHERE p.stock > 0 ORDER BY c.name ASC")->fetch_all(MYSQLI_ASSOC);
        $data['about_us'] = $conn->query("SELECT * FROM about_us WHERE id = 1")->fetch_assoc();
        $data['contact_info'] = $conn->query("SELECT * FROM contact_info WHERE id = 1")->fetch_assoc();
        echo json_encode(['status' => 'success', 'data' => $data]);
        break;

    // AUTH ACTIONS
    case 'login':
        // (Logic tidak berubah, tetap sama)
        $username = $conn->real_escape_string($input['username']);
        $password = $input['password'];
        $result = $conn->query("SELECT * FROM users WHERE username = '$username'");
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                echo json_encode(['status' => 'success', 'username' => $user['username']]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Password salah.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Username tidak ditemukan.']);
        }
        break;
    case 'logout':
        session_destroy();
        echo json_encode(['status' => 'success']);
        break;
    case 'check_session':
        if (isset($_SESSION['user_id'])) {
            echo json_encode(['status' => 'success', 'loggedIn' => true, 'username' => $_SESSION['username']]);
        } else {
            echo json_encode(['status' => 'success', 'loggedIn' => false]);
        }
        break;
    case 'update_credentials':
        require_login();
        // (Logic tidak berubah, tetap sama)
        $new_username = $conn->real_escape_string($input['username']);
        $new_password = $input['password'];
        $user_id = $_SESSION['user_id'];
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
            $stmt->bind_param("ssi", $new_username, $hashed_password, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt->bind_param("si", $new_username, $user_id);
        }
        if ($stmt->execute()) {
            $_SESSION['username'] = $new_username;
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Username mungkin sudah ada.']);
        }
        break;

    // ADMIN ACTIONS
    case 'get_all_data_admin':
        require_login();
        $data = [];
        $data['products'] = $conn->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetch_all(MYSQLI_ASSOC);
        foreach ($data['products'] as $i => $product) {
            $data['products'][$i]['details'] = json_decode($product['details']);
        }
        $data['categories'] = $conn->query("SELECT * FROM categories ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);
        $data['about_us'] = $conn->query("SELECT * FROM about_us WHERE id = 1")->fetch_assoc();
        $data['contact_info'] = $conn->query("SELECT * FROM contact_info WHERE id = 1")->fetch_assoc();
        echo json_encode(['status' => 'success', 'data' => $data]);
        break;
    case 'save_product':
        require_login();
        $id = $input['id'];
        $details = json_encode($input['details']);
        if (empty($id)) {
            $stmt = $conn->prepare("INSERT INTO products (name, category_id, description, price, stock, imageUrl, details) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sisdiss", $input['name'], $input['category_id'], $input['description'], $input['price'], $input['stock'], $input['imageUrl'], $details);
        } else {
            $stmt = $conn->prepare("UPDATE products SET name=?, category_id=?, description=?, price=?, stock=?, imageUrl=?, details=? WHERE id=?");
            $stmt->bind_param("sisdissi", $input['name'], $input['category_id'], $input['description'], $input['price'], $input['stock'], $input['imageUrl'], $details, $id);
        }
        if ($stmt->execute()) { echo json_encode(['status' => 'success']); } else { echo json_encode(['status' => 'error', 'message' => $stmt->error]); }
        break;
    case 'delete_product':
        require_login();
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $input['id']);
        if ($stmt->execute()) { echo json_encode(['status' => 'success']); } else { echo json_encode(['status' => 'error', 'message' => $stmt->error]); }
        break;
    case 'add_category':
        require_login();
        $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->bind_param("s", $input['name']);
        if ($stmt->execute()) { echo json_encode(['status' => 'success']); } else { echo json_encode(['status' => 'error', 'message' => 'Kategori mungkin sudah ada.']); }
        break;
    case 'delete_category':
        require_login();
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $input['id']);
        if ($stmt->execute()) { echo json_encode(['status' => 'success']); } else { echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus. Pastikan kategori tidak digunakan oleh produk apapun.']); }
        break;
    case 'save_about':
        require_login();
        $stmt = $conn->prepare("UPDATE about_us SET title=?, text=?, ownerName=?, imageUrl=? WHERE id=1");
        $stmt->bind_param("ssss", $input['title'], $input['text'], $input['ownerName'], $input['imageUrl']);
        if ($stmt->execute()) { echo json_encode(['status' => 'success']); } else { echo json_encode(['status' => 'error', 'message' => $stmt->error]); }
        break;
    case 'save_contact':
        require_login();
        $stmt = $conn->prepare("UPDATE contact_info SET address=?, addressLink=?, phone=?, social=?, socialLink=? WHERE id=1");
        $stmt->bind_param("sssss", $input['address'], $input['addressLink'], $input['phone'], $input['social'], $input['socialLink']);
        if ($stmt->execute()) { echo json_encode(['status' => 'success']); } else { echo json_encode(['status' => 'error', 'message' => $stmt->error]); }
        break;

    default:
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Aksi tidak valid.']);
        break;
}
$conn->close();
?>