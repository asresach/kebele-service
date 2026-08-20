<?php
/**
 * Form Validator Class
 * Centralized validation logic for E-Kebele forms
 * Handles: Age, Phone, Email, File uploads, Required fields
 */

class FormValidator {
    
    /**
     * Validate Age (minimum 18 years)
     */
    public static function validateAge($dateOfBirth) {
        if (empty($dateOfBirth)) {
            return ['valid' => true, 'message' => ''];
        }

        try {
            $dobDate = new DateTime($dateOfBirth);
            $today = new DateTime('today');
            $age = $today->diff($dobDate)->y;
            
            if ($age < 18) {
                return [
                    'valid' => false,
                    'message' => 'እድሜዎ ከ18 ዓመት በታች ስለሆነ መታወቂያ መውሰድ አይችሉም! (Age must be 18 or older)'
                ];
            }
            return ['valid' => true, 'message' => ''];
        } catch (Exception $e) {
            return [
                'valid' => false,
                'message' => 'የተሳሳተ የትውልድ ቀን አስገብተዋል። (Invalid date format)'
            ];
        }
    }

    /**
     * Validate Ethiopian Phone Number (09/07, 10 digits)
     */
    public static function validatePhoneNumber($phone) {
        if (empty($phone)) {
            return ['valid' => true, 'message' => ''];
        }

        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        if (!preg_match('/^(09|07)\d{8}$/', $phone)) {
            return [
                'valid' => false,
                'message' => 'ስልክ ቁጥር ከ09 ወይም 07 መጀመር እና 10 ዕንቁላል ብዛት ሊኖረው ይገባል! (Format: 0911223344)'
            ];
        }
        return ['valid' => true, 'message' => ''];
    }

    /**
     * Validate Email Format
     */
    public static function validateEmail($email) {
        if (empty($email)) {
            return ['valid' => true, 'message' => ''];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'valid' => false,
                'message' => ' EmailክA አድራሻ ትክክል አይደለም! (Invalid email format)'
            ];
        }
        return ['valid' => true, 'message' => ''];
    }

    /**
     * Validate Image File Upload
     */
    public static function validateImageFile($fileArray, $maxSizeMB = 5) {
        if (!isset($fileArray) || $fileArray['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => true, 'message' => ''];
        }

        $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
        $max_size = $maxSizeMB * 1024 * 1024;

        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $fileArray['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowed_mimes)) {
            return [
                'valid' => false,
                'message' => 'ጸዋይ ምስል (JPG, PNG, WEBP ብቻ) (Only JPG, PNG, WEBP allowed)'
            ];
        }

        // Check file size
        if ($fileArray['size'] > $max_size) {
            return [
                'valid' => false,
                'message' => "ፋይል ከ{$maxSizeMB}MB በላይ ሆነ አይደል! (File must be less than {$maxSizeMB}MB)"
            ];
        }

        return ['valid' => true, 'message' => ''];
    }

    /**
     * Validate Document File Upload (PDF, JPG, PNG)
     */
    public static function validateDocumentFile($fileArray, $maxSizeMB = 10) {
        if (!isset($fileArray) || $fileArray['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => true, 'message' => ''];
        }

        $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        $max_size = $maxSizeMB * 1024 * 1024;

        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $fileArray['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowed_mimes)) {
            return [
                'valid' => false,
                'message' => 'ሰነዱ ከPDF, JPG, PNG ዓይነት ብቻ ሊሆን ይችላል! (Only PDF, JPG, PNG allowed)'
            ];
        }

        // Check file size
        if ($fileArray['size'] > $max_size) {
            return [
                'valid' => false,
                'message' => "ሰነዱ ከ{$maxSizeMB}MB በላይ ሆነ አይደል! (File must be less than {$maxSizeMB}MB)"
            ];
        }

        return ['valid' => true, 'message' => ''];
    }

    /**
     * Upload File Safely
     */
    public static function uploadFile($fileArray, $uploadDir, $prefix = '') {
        if (!isset($fileArray) || $fileArray['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'filename' => '', 'message' => 'ፋይል በመመረጥ ላይ ስህተት ተከስተ! (File selection error)'];
        }

        // Create upload directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                return ['success' => false, 'filename' => '', 'message' => 'ስሌት ፈንድ መፍጠር አልተቻለም! (Failed to create upload directory)'];
            }
        }

        $originalName = basename($fileArray['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $newFileName = $prefix . time() . '_' . md5($originalName . bin2hex(random_bytes(8))) . '.' . $extension;
        $targetFile = $uploadDir . '/' . $newFileName;

        if (!move_uploaded_file($fileArray['tmp_name'], $targetFile)) {
            return ['success' => false, 'filename' => '', 'message' => 'ፋይል በአገልግሉ ላይ ወደ መለወጥ አልተቻለም! (Failed to upload file)'];
        }

        return ['success' => true, 'filename' => $uploadDir . '/' . $newFileName, 'message' => ''];
    }

    /**
     * Check for Duplicate Application
     */
    public static function checkDuplicate($conn, $phone, $firstName, $middleName, $lastName, $excludeId = null) {
        if (empty($phone) || empty($firstName)) {
            return ['isDuplicate' => false, 'message' => ''];
        }

        $query = 'SELECT id FROM id_applications WHERE phone = ? OR (LOWER(TRIM(first_name)) = LOWER(?) AND LOWER(TRIM(middle_name)) = LOWER(?) AND LOWER(TRIM(last_name)) = LOWER(?))';
        
        if ($excludeId) {
            $query .= ' AND id != ?';
        }
        
        $query .= ' LIMIT 1';

        $stmt = $conn->prepare($query);
        if (!$stmt) {
            return ['isDuplicate' => false, 'message' => ''];
        }

        if ($excludeId) {
            $stmt->bind_param('ssssi', $phone, $firstName, $middleName, $lastName, $excludeId);
        } else {
            $stmt->bind_param('ssss', $phone, $firstName, $middleName, $lastName);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        if ($result && $result->num_rows > 0) {
            return [
                'isDuplicate' => true,
                'message' => 'በዚህ ስልክ ቁጥር ወይም በዚህ ሙሉ ስም ቀደም ሲል የተመዘገበ ማመልከቻ አለ! (Duplicate application exists)'
            ];
        }

        return ['isDuplicate' => false, 'message' => ''];
    }

    /**
     * Validate All Required Fields
     */
    public static function validateRequiredFields($fieldsArray) {
        $errors = [];
        
        foreach ($fieldsArray as $fieldName => $fieldValue) {
            if (empty(trim((string)$fieldValue))) {
                $errors[] = "{$fieldName} አስፈላጊ ነው! ({$fieldName} is required)";
            }
        }

        return $errors;
    }
}
?>
