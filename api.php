<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'db_config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

function generateUID() {
    return bin2hex(random_bytes(32));
}

function validateUID($pdo, $uid) {
    $stmt = $pdo->prepare("SELECT id, uid, name, role, market_id FROM users WHERE uid = ?");
    $stmt->execute([$uid]);
    return $stmt->fetch();
}


if ($action === 'register') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $marketName = $_POST['marketName'] ?? '';

    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        echo json_encode(["ok" => false, "error" => "Missing required fields"]);
        exit;
    }

    if (!in_array($role, ['farmer', 'market'])) {
        echo json_encode(["ok" => false, "error" => "Invalid role"]);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $uid = generateUID();
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (uid, name, email, password_hash, role, phone) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$uid, $name, $email, $password_hash, $role, $phone]);

        $market_id = null;
        if ($role === 'market') {
            $market_uid = generateUID();
            $marketName = !empty($marketName) ? $marketName : $name . "'s Market";
            $stmt = $pdo->prepare("INSERT INTO markets (market_uid, name, owner_uid, contact) VALUES (?, ?, ?, ?)");
            $stmt->execute([$market_uid, $marketName, $uid, $phone]);
            $market_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("UPDATE users SET market_id = ? WHERE uid = ?");
            $stmt->execute([$market_id, $uid]);
        }

        $pdo->commit();
        echo json_encode([
            "ok" => true,
            "data" => [
                "uid" => $uid,
                "name" => $name,
                "role" => $role,
                "marketId" => $market_id
            ]
        ]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            echo json_encode(["ok" => false, "error" => "Email already exists"]);
        } else {
            echo json_encode(["ok" => false, "error" => "Registration failed: " . $e->getMessage()]);
        }
    }
    exit;
}


if ($action === 'login') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(["ok" => false, "error" => "Email and password required"]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT uid, name, role, market_id, password_hash FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            echo json_encode(["ok" => false, "error" => "Invalid credentials"]);
            exit;
        }

        echo json_encode([
            "ok" => true,
            "data" => [
                "uid" => $user['uid'],
                "name" => $user['name'],
                "role" => $user['role'],
                "marketId" => $user['market_id']
            ]
        ]);
    } catch (PDOException $e) {
        echo json_encode(["ok" => false, "error" => "Login failed: " . $e->getMessage()]);
    }
    exit;
}

if ($action === 'getMarkets') {
    try {
        $stmt = $pdo->query("
            SELECT m.id, m.market_uid, m.name, m.contact, m.lat, m.lng,
                   GROUP_CONCAT(
                       CONCAT(c.crop_name, '|', c.price, '|', IFNULL(c.vehicle, ''), '|', c.quantity)
                       SEPARATOR ';;'
                   ) as crops_data
            FROM markets m
            LEFT JOIN crops c ON m.id = c.market_id
            GROUP BY m.id
            ORDER BY m.name
        ");
        $markets = $stmt->fetchAll();

        $result = [];
        foreach ($markets as $market) {
            $crops = [];
            if (!empty($market['crops_data'])) {
                foreach (explode(';;', $market['crops_data']) as $cropStr) {
                    if (!empty($cropStr)) {
                        list($name, $price, $vehicle, $quantity) = explode('|', $cropStr);
                        $crops[] = [
                            'name' => $name,
                            'price' => (int)$price,
                            'vehicle' => $vehicle,
                            'quantity' => (int)$quantity
                        ];
                    }
                }
            }
            $result[] = [
                'id' => (int)$market['id'],
                'market_uid' => $market['market_uid'],
                'name' => $market['name'],
                'contact' => $market['contact'],
                'lat' => $market['lat'] ? (float)$market['lat'] : null,
                'lng' => $market['lng'] ? (float)$market['lng'] : null,
                'crops' => $crops
            ];
        }

        echo json_encode(["ok" => true, "data" => $result]);
    } catch (PDOException $e) {
        echo json_encode(["ok" => false, "error" => "Failed to fetch markets: " . $e->getMessage()]);
    }
    exit;
}

if ($action === 'getMarket') {
    $uid = $_GET['uid'] ?? $_POST['uid'] ?? '';
    $user = validateUID($pdo, $uid);

    if (!$user || $user['role'] !== 'market') {
        echo json_encode(["ok" => false, "error" => "Unauthorized"]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM markets WHERE id = ?");
        $stmt->execute([$user['market_id']]);
        $market = $stmt->fetch();

        $stmt = $pdo->prepare("SELECT * FROM crops WHERE market_id = ? ORDER BY crop_name");
        $stmt->execute([$user['market_id']]);
        $crops = $stmt->fetchAll();

        echo json_encode([
            "ok" => true,
            "data" => [
                "market" => $market,
                "crops" => $crops
            ]
        ]);
    } catch (PDOException $e) {
        echo json_encode(["ok" => false, "error" => "Failed to fetch market: " . $e->getMessage()]);
    }
    exit;
}


if ($action === 'upsertCrop') {
    $uid = $_POST['uid'] ?? '';
    $user = validateUID($pdo, $uid);

    if (!$user || $user['role'] !== 'market') {
        echo json_encode(["ok" => false, "error" => "Unauthorized"]);
        exit;
    }

    $crop_name = $_POST['crop_name'] ?? '';
    $price = $_POST['price'] ?? 0;
    $vehicle = $_POST['vehicle'] ?? '';
    $quantity = $_POST['quantity'] ?? 0;
    $crop_id = $_POST['crop_id'] ?? null;

    if (empty($crop_name) || $price <= 0) {
        echo json_encode(["ok" => false, "error" => "Crop name and valid price required"]);
        exit;
    }

    try {
        $updated_at = time() * 1000;
        if ($crop_id) {
            $stmt = $pdo->prepare("UPDATE crops SET crop_name = ?, price = ?, vehicle = ?, quantity = ?, updated_at = ? WHERE id = ? AND market_id = ?");
            $stmt->execute([$crop_name, $price, $vehicle, $quantity, $updated_at, $crop_id, $user['market_id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO crops (market_id, crop_name, price, vehicle, quantity, updated_at) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user['market_id'], $crop_name, $price, $vehicle, $quantity, $updated_at]);
        }

        echo json_encode(["ok" => true, "data" => ["id" => $crop_id ?: $pdo->lastInsertId()]]);
    } catch (PDOException $e) {
        echo json_encode(["ok" => false, "error" => "Failed to save crop: " . $e->getMessage()]);
    }
    exit;
}


if ($action === 'createOrder') {
    $uid = $_POST['uid'] ?? '';
    $user = validateUID($pdo, $uid);

    if (!$user || $user['role'] !== 'farmer') {
        echo json_encode(["ok" => false, "error" => "Unauthorized"]);
        exit;
    }

    $buyer_market_id = $_POST['market_id'] ?? 0;
    $crop = $_POST['crop'] ?? '';
    $quantity = $_POST['quantity'] ?? 0;
    $requested_price = $_POST['requested_price'] ?? 0;
    $farmer_lat = $_POST['farmer_lat'] ?? null;
    $farmer_lng = $_POST['farmer_lng'] ?? null;

    if (empty($crop) || $quantity <= 0 || $requested_price <= 0) {
        echo json_encode(["ok" => false, "error" => "Invalid order data"]);
        exit;
    }

    try {
        $order_uid = generateUID();
        $timestamp = time() * 1000;
        $stmt = $pdo->prepare("INSERT INTO orders (order_uid, farmer_uid, farmer_name, buyer_market_id, crop, quantity, requested_price, farmer_lat, farmer_lng, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$order_uid, $uid, $user['name'], $buyer_market_id, $crop, $quantity, $requested_price, $farmer_lat, $farmer_lng, $timestamp]);

        echo json_encode(["ok" => true, "data" => ["order_uid" => $order_uid]]);
    } catch (PDOException $e) {
        echo json_encode(["ok" => false, "error" => "Failed to create order: " . $e->getMessage()]);
    }
    exit;
}


if ($action === 'getOrders') {
    $uid = $_GET['uid'] ?? $_POST['uid'] ?? '';
    $user = validateUID($pdo, $uid);

    if (!$user) {
        echo json_encode(["ok" => false, "error" => "Unauthorized"]);
        exit;
    }

    try {
        if ($user['role'] === 'farmer') {
            $stmt = $pdo->prepare("
                SELECT o.*, m.name as market_name 
                FROM orders o
                JOIN markets m ON o.buyer_market_id = m.id
                WHERE o.farmer_uid = ?
                ORDER BY o.timestamp DESC
            ");
            $stmt->execute([$uid]);
        } else {
            $stmt = $pdo->prepare("
                SELECT o.*, m.name as market_name 
                FROM orders o
                JOIN markets m ON o.buyer_market_id = m.id
                WHERE o.buyer_market_id = ?
                ORDER BY o.timestamp DESC
            ");
            $stmt->execute([$user['market_id']]);
        }

        $orders = $stmt->fetchAll();
        echo json_encode(["ok" => true, "data" => $orders]);
    } catch (PDOException $e) {
        echo json_encode(["ok" => false, "error" => "Failed to fetch orders: " . $e->getMessage()]);
    }
    exit;
}


if ($action === 'updateOrderStatus') {
    $uid = $_POST['uid'] ?? '';
    $user = validateUID($pdo, $uid);

    if (!$user || $user['role'] !== 'market') {
        echo json_encode(["ok" => false, "error" => "Unauthorized"]);
        exit;
    }

    $order_uid = $_POST['order_uid'] ?? '';
    $status = $_POST['status'] ?? '';

    if (empty($order_uid) || !in_array($status, ['accepted', 'rejected'])) {
        echo json_encode(["ok" => false, "error" => "Invalid status update"]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_uid = ? AND buyer_market_id = ?");
        $stmt->execute([$status, $order_uid, $user['market_id']]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(["ok" => true]);
        } else {
            echo json_encode(["ok" => false, "error" => "Order not found or unauthorized"]);
        }
    } catch (PDOException $e) {
        echo json_encode(["ok" => false, "error" => "Failed to update order: " . $e->getMessage()]);
    }
    exit;
}


if ($action === 'pushLocation') {
    $uid = $_POST['uid'] ?? '';
    $user = validateUID($pdo, $uid);

    if (!$user || $user['role'] !== 'market') {
        echo json_encode(["ok" => false, "error" => "Unauthorized"]);
        exit;
    }

    $order_uid = $_POST['order_uid'] ?? '';
    $lat = $_POST['lat'] ?? 0;
    $lng = $_POST['lng'] ?? 0;

    if (empty($order_uid) || $lat == 0 || $lng == 0) {
        echo json_encode(["ok" => false, "error" => "Invalid location data"]);
        exit;
    }

    try {
        $updated_at = time() * 1000;
        // Check if location exists
        $checkStmt = $pdo->prepare("SELECT id FROM locations WHERE order_uid = ?");
        $checkStmt->execute([$order_uid]);
        $exists = $checkStmt->fetch();
        
        if ($exists) {
            $stmt = $pdo->prepare("UPDATE locations SET lat = ?, lng = ?, updated_at = ? WHERE order_uid = ?");
            $stmt->execute([$lat, $lng, $updated_at, $order_uid]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO locations (order_uid, lat, lng, updated_at) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_uid, $lat, $lng, $updated_at]);
        }

        echo json_encode(["ok" => true]);
    } catch (PDOException $e) {
        echo json_encode(["ok" => false, "error" => "Failed to save location: " . $e->getMessage()]);
    }
    exit;
}


if ($action === 'getLocation') {
    $order_uid = $_GET['order_uid'] ?? '';

    if (empty($order_uid)) {
        echo json_encode(["ok" => false, "error" => "Order UID required"]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM locations WHERE order_uid = ? ORDER BY updated_at DESC LIMIT 1");
        $stmt->execute([$order_uid]);
        $location = $stmt->fetch();

        if ($location) {
            echo json_encode([
                "ok" => true,
                "data" => [
                    "lat" => (float)$location['lat'],
                    "lng" => (float)$location['lng'],
                    "updated_at" => (int)$location['updated_at']
                ]
            ]);
        } else {
            echo json_encode(["ok" => true, "data" => null]);
        }
    } catch (PDOException $e) {
        echo json_encode(["ok" => false, "error" => "Failed to fetch location: " . $e->getMessage()]);
    }
    exit;
}


if ($action === 'deleteCrop') {
    $uid = $_POST['uid'] ?? '';
    $user = validateUID($pdo, $uid);

    if (!$user || $user['role'] !== 'market') {
        echo json_encode(["ok" => false, "error" => "Unauthorized"]);
        exit;
    }

    $crop_id = $_POST['crop_id'] ?? 0;

    try {
        $stmt = $pdo->prepare("DELETE FROM crops WHERE id = ? AND market_id = ?");
        $stmt->execute([$crop_id, $user['market_id']]);

        echo json_encode(["ok" => true]);
    } catch (PDOException $e) {
        echo json_encode(["ok" => false, "error" => "Failed to delete crop: " . $e->getMessage()]);
    }
    exit;
}

echo json_encode(["ok" => false, "error" => "Invalid action"]);
?>

