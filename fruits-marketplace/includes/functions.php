<?php
// Utility functions
function redirect($url) {
    header("Location: $url");
    exit();
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

function formatPrice($price) {
    return '$' . number_format($price, 2);
}

function getCartCount($user_id) {
    $stmt = db_prepare("
        SELECT SUM(ci.quantity) as count 
        FROM cart_items ci 
        JOIN cart c ON ci.cart_id = c.id 
        WHERE c.buyer_id = ?
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    return $result['count'] ?? 0;
}

function validateImageUpload($file) {
    $errors = [];
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = 'File size exceeds maximum limit of 5MB';
    }
    
    // Check file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, ALLOWED_IMAGE_TYPES)) {
        $errors[] = 'Invalid file type. Allowed types: JPG, PNG, GIF, WEBP';
    }
    
    // Check for PHP files disguised as images
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($extension, $allowed_extensions)) {
        $errors[] = 'Invalid file extension';
    }
    
    return $errors;
}

function secureUploadFile($file, $target_dir) {
    // Create directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    // Generate secure filename
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $target_path = $target_dir . $filename;
    
    // Add .htaccess to prevent execution
    $htaccess_path = $target_dir . '.htaccess';
    if (!file_exists($htaccess_path)) {
        file_put_contents($htaccess_path, "Deny from all\nRemoveHandler .php .php3 .php4 .php5 .php7 .phtml\n");
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return $filename;
    }
    
    return false;
}

function encryptData($data) {
    if ($data === null || $data === '') {
        return null;
    }

    // AES-256-CBC needs a 16-byte IV
    $iv = random_bytes(16);

    // RAW_DATA makes ciphertext binary (not base64)
    $ciphertextRaw = openssl_encrypt(
        (string)$data,
        'AES-256-CBC',
        ENCRYPTION_KEY,
        OPENSSL_RAW_DATA,
        $iv
    );

    if ($ciphertextRaw === false) {
        return null;
    }

    // Store iv + ciphertext together (base64)
    return base64_encode($iv . $ciphertextRaw);
}

function decryptData($data) {
    if ($data === null || $data === '') {
        return null;
    }

    $decoded = base64_decode((string)$data, true);
    if ($decoded === false || strlen($decoded) < 17) {
        return null;
    }

    $iv = substr($decoded, 0, 16);
    $ciphertextRaw = substr($decoded, 16);

    $plaintext = openssl_decrypt(
        $ciphertextRaw,
        'AES-256-CBC',
        ENCRYPTION_KEY,
        OPENSSL_RAW_DATA,
        $iv
    );

    return ($plaintext === false) ? null : $plaintext;
}