<?php
class FileUpload {
    
    public static function validateFile($file, $type = 'image') {
        $errors = [];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload error: ' . $file['error'];
            return $errors;
        }        
        if ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = 'File size exceeds maximum limit of ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB';
        }       
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if ($type === 'image') {
            if (!in_array($mime_type, ALLOWED_IMAGE_TYPES)) {
                $errors[] = 'Invalid file type. Allowed types: JPG, PNG, GIF, WEBP';
            }
            
            $image_info = getimagesize($file['tmp_name']);
            if (!$image_info) {
                $errors[] = 'File is not a valid image';
            }
        }  
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($extension, $allowed_extensions)) {
            $errors[] = 'Invalid file extension. Allowed: ' . implode(', ', $allowed_extensions);
        }    
        if (preg_match('/\.(php|phtml|php3|php4|php5|php7|phps|shtml|js|exe|dll)/i', $file['name'])) {
            $errors[] = 'Potentially dangerous file extension detected';
        }
        
        return $errors;
    }
    
    public static function uploadProfilePhoto($file, $user_id) {
        $target_dir = UPLOAD_PATH . 'profile_photos/';
        
        // Create directory if it doesn't exist
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        // Add .htaccess protection
        $htaccess_path = $target_dir . '.htaccess';
        if (!file_exists($htaccess_path)) {
            file_put_contents($htaccess_path, 
                "Deny from all\n" .
                "RemoveHandler .php .php3 .php4 .php5 .php7 .phtml\n" .
                "<FilesMatch \"\\.(php|php3|php4|php5|php7|phtml|shtml)$\">\n" .
                "    Order Deny,Allow\n" .
                "    Deny from all\n" .
                "</FilesMatch>\n"
            );
        }
        
        // Generate secure filename
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'profile_' . $user_id . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $target_path = $target_dir . $filename;
        
        // Compress image if needed
        self::compressImage($file['tmp_name'], $target_path, 80);
        
        return '/uploads/profile_photos/' . $filename;
    }
    
    public static function uploadProductImage($file, $product_id) {
        $target_dir = UPLOAD_PATH . 'product_images/';
        
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        $htaccess_path = $target_dir . '.htaccess';
        if (!file_exists($htaccess_path)) {
            file_put_contents($htaccess_path, 
                "Deny from all\n" .
                "RemoveHandler .php .php3 .php4 .php5 .php7 .phtml\n" .
                "<FilesMatch \"\\.(php|php3|php4|php5|php7|phtml|shtml)$\">\n" .
                "    Order Deny,Allow\n" .
                "    Deny from all\n" .
                "</FilesMatch>\n"
            );
        }
        
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'product_' . $product_id . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $target_path = $target_dir . $filename;
        
        self::compressImage($file['tmp_name'], $target_path, 80);
        
        return '/uploads/product_images/' . $filename;
    }
    
    private static function compressImage($source, $destination, $quality) {
        $info = getimagesize($source);
        
        if ($info['mime'] == 'image/jpeg') {
            $image = imagecreatefromjpeg($source);
        } elseif ($info['mime'] == 'image/gif') {
            $image = imagecreatefromgif($source);
        } elseif ($info['mime'] == 'image/png') {
            $image = imagecreatefrompng($source);
        } elseif ($info['mime'] == 'image/webp') {
            $image = imagecreatefromwebp($source);
        } else {
            return false;
        }
        if (!function_exists('imagecreatefromjpeg')) {
        return copy($source, $destination);
    }
        
        // Resize if too large
        $max_width = 1200;
        $max_height = 1200;
        
        list($width, $height) = $info;
        
        if ($width > $max_width || $height > $max_height) {
            $ratio = $width / $height;
            
            if ($ratio > 1) {
                $new_width = $max_width;
                $new_height = $max_width / $ratio;
            } else {
                $new_height = $max_height;
                $new_width = $max_height * $ratio;
            }
            
            $resized = imagecreatetruecolor($new_width, $new_height);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
            $image = $resized;
        }
        
        // Save image
        if ($info['mime'] == 'image/jpeg') {
            imagejpeg($image, $destination, $quality);
        } elseif ($info['mime'] == 'image/gif') {
            imagegif($image, $destination);
        } elseif ($info['mime'] == 'image/png') {
            imagepng($image, $destination, 9);
        } elseif ($info['mime'] == 'image/webp') {
            imagewebp($image, $destination, $quality);
        }
        
        imagedestroy($image);
        return true;
    }
    
    public static function deleteFile($filepath) {
        $full_path = ROOT_PATH . $filepath;
        if (file_exists($full_path) && is_file($full_path)) {
            return unlink($full_path);
        }
        return false;
    }
}