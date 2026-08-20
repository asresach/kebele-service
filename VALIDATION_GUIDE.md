# E-Kebele Form Validation System

## Overview

This system implements **two-tier validation** (Client-side + Server-side) to ensure that **invalid forms never reach the backend** before the Kebele Officer can review them.

### Key Benefits:
- ✅ **Instant feedback** to users on the front-end (JavaScript validation)
- ✅ **Security** with server-side validation (PHP validation)
- ✅ **Prevents bad data** from entering the database
- ✅ **Reduces officer workload** by preventing invalid applications from reaching the dashboard
- ✅ **Bilingual** (Amharic + English) error messages

---

## Validation Rules

### 1. **Age Validation**
- **Rule:** Must be 18 years or older
- **Error Message:** "እድሜዎ ከ18 ዓመት በታች ስለሆነ መታወቂያ መውሰድ አይችሉም! (Age must be 18+)"
- **Trigger:** Automatic on date change or form submission

### 2. **Phone Number Validation**
- **Rule:** Ethiopian format only (09 or 07, followed by 8 digits = 10 digits total)
- **Valid Examples:** 0911223344, 0912345678, 0733445566
- **Invalid Examples:** 251911223344, 9011223344 (no leading 0)
- **Error Message:** "ስልክ ቁጥር ከ09 ወይም 07 መጀመር እና 10 ዕንቁላል ብዛት ሊኖረው ይገባል!"
- **Trigger:** Automatic on blur (when leaving field)

### 3. **Email Validation**
- **Rule:** Valid email format (optional field)
- **Error Message:** "EmailክA አድራሳ ትክክል አይደለም! (Invalid email)"
- **Trigger:** Automatic on blur (when leaving field)

### 4. **Photo File Validation**
- **Allowed Types:** JPG, PNG, WEBP
- **Max Size:** 5MB
- **Error Messages:**
  - "ጸዋይ ምስል (JPG, PNG, WEBP ብቻ)"
  - "ፋይል ከ5MB በላይ ሆነ አይደል! (File > 5MB)"
- **Trigger:** Automatic on file selection

### 5. **Document File Validation**
- **Allowed Types:** PDF, JPG, PNG, WEBP
- **Max Size:** 10MB
- **Error Messages:**
  - "ሰነዱ ከPDF, JPG, PNG ዓይነት ብቻ ሊሆን ይችላል!"
  - "ሰነዱ ከ10MB በላይ ሆነ አይደል!"
- **Trigger:** Automatic on file selection

### 6. **Required Fields**
- First Name, Middle Name, Last Name
- Gender
- Date of Birth
- Phone Number
- Region, Zone, Woreda, Kebele
- **Error:** "Please fill all required fields"

### 7. **Duplicate Check**
- Check if phone number or full name already exists
- Prevents duplicate applications
- Server-side only

---

## Implementation Guide

### Step 1: Include the Validation Script in Your Form

Add this line at the bottom of your HTML form (before closing `</body>`):

```html
<script src="js/form-validation.js"></script>
```

### Step 2: Add Form ID and Field IDs

Your form must have:
- An `id` attribute on the `<form>` tag (e.g., `id="idApplicationForm"`)
- An `id` attribute on each input field that matches the validation script (see Field IDs below)

```html
<form id="idApplicationForm" method="POST" enctype="multipart/form-data">
    <!-- Form fields go here -->
</form>
```

### Step 3: Add Error Display Divs

For each validated field, add an error message div:

```html
<input type="date" id="dob" name="dob" required>
<div id="ageError" class="text-danger small mt-1"></div>

<input type="tel" id="phone" name="phone" required>
<div id="phoneError" class="text-danger small mt-1"></div>

<input type="email" id="email" name="email">
<!-- Email errors appear here if present -->

<input type="file" id="photo" name="photo">
<div id="photoError" class="text-danger small mt-1"></div>

<input type="file" id="birth_cert" name="birth_cert">
<div id="birth_certError" class="text-danger small mt-1"></div>

<input type="file" id="residence_proof" name="residence_proof">
<div id="residence_proofError" class="text-danger small mt-1"></div>
```

### Required Field IDs

These field IDs must match exactly in your HTML:

| Field | ID | Type | Required |
|-------|----|----|----------|
| Date of Birth | `dob` or `date_of_birth` | date | Yes |
| Phone | `phone` or `phone_number` | tel | Yes |
| Photo | `photo` or `passport_photo` | file | No |
| Birth Certificate | `birth_cert` or `birth_certificate` | file | No |
| Email | `email` | email | No |
| First Name | `first_name` | text | Yes |
| Middle Name | `middle_name` | text | Yes |
| Last Name | `last_name` | text | Yes |
| Gender | `gender` | select | Yes |
| Region | `region` | text | Yes |
| Zone | `zone` | text | Yes |
| Woreda | `woreda` | text | Yes |
| Kebele | `kebele` | text | Yes |

---

## Server-Side Validation Using FormValidator Class

### Import the Class

```php
<?php
require_once 'FormValidator.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Get POST data
    $firstName = trim($_POST['first_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    
    // Validate Age
    $ageCheck = FormValidator::validateAge($dob);
    if (!$ageCheck['valid']) {
        $errors[] = $ageCheck['message'];
    }
    
    // Validate Phone
    $phoneCheck = FormValidator::validatePhoneNumber($phone);
    if (!$phoneCheck['valid']) {
        $errors[] = $phoneCheck['message'];
    }
    
    // Validate Email
    $email = trim($_POST['email'] ?? '');
    $emailCheck = FormValidator::validateEmail($email);
    if (!$emailCheck['valid']) {
        $errors[] = $emailCheck['message'];
    }
    
    // Validate Photo
    $photoCheck = FormValidator::validateImageFile($_FILES['photo'] ?? [], 5);
    if (!$photoCheck['valid']) {
        $errors[] = $photoCheck['message'];
    }
    
    // Validate Documents
    $birthCertCheck = FormValidator::validateDocumentFile($_FILES['birth_cert'] ?? [], 10);
    if (!$birthCertCheck['valid']) {
        $errors[] = $birthCertCheck['message'];
    }
    
    // Check for Duplicates
    $duplicateCheck = FormValidator::checkDuplicate($conn, $phone, $firstName, $middleName, $lastName);
    if ($duplicateCheck['isDuplicate']) {
        $errors[] = $duplicateCheck['message'];
    }
    
    // If there are errors, stop processing
    if (!empty($errors)) {
        $_SESSION['error_msg'] = implode(' | ', $errors);
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // If all validations pass, upload files and insert into database
    $uploadResult = FormValidator::uploadFile($_FILES['photo'], 'uploads/', 'photo_');
    if ($uploadResult['success']) {
        // Continue with database insertion
    }
}
?>
```

---

## Usage Examples

### Example 1: Simple ID Application Form

```php
<?php
require_once 'FormValidator.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate age
    $ageValidation = FormValidator::validateAge($_POST['dob'] ?? '');
    if (!$ageValidation['valid']) {
        $errors[] = $ageValidation['message'];
    }
    
    // Validate phone
    $phoneValidation = FormValidator::validatePhoneNumber($_POST['phone'] ?? '');
    if (!$phoneValidation['valid']) {
        $errors[] = $phoneValidation['message'];
    }
    
    if (empty($errors)) {
        // Proceed with application processing
        echo "✅ Application accepted!";
    } else {
        foreach ($errors as $error) {
            echo "❌ " . $error . "<br>";
        }
    }
}
?>
```

### Example 2: Vital Events Form

```php
<?php
require_once 'FormValidator.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate date is not in future
    $eventDate = $_POST['event_date'] ?? '';
    if ($eventDate && strtotime($eventDate) > time()) {
        $errors[] = "Event date cannot be in the future!";
    }
    
    // Validate phone
    $phoneValidation = FormValidator::validatePhoneNumber($_POST['phone'] ?? '');
    if (!$phoneValidation['valid']) {
        $errors[] = $phoneValidation['message'];
    }
    
    // Validate documents
    $documentValidation = FormValidator::validateDocumentFile($_FILES['supporting_doc'] ?? []);
    if (!$documentValidation['valid']) {
        $errors[] = $documentValidation['message'];
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    } else {
        // Process application
    }
}
?>
```

---

## CSS Styling

Add these styles to your CSS file for validation feedback:

```css
.form-control.is-invalid {
    border-color: #dc3545;
}

.form-control.is-invalid:focus {
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
    border-color: #dc3545;
}

.text-danger {
    color: #dc3545;
}

.text-success {
    color: #28a745;
}

#ageError, #phoneError, #photoError, #birth_certError, #residence_proofError {
    font-size: 12px;
    margin-top: 4px;
    display: block;
}
```

---

## Real-Time Validation Events

The validation script triggers automatically on these events:

| Field | Event | Action |
|-------|-------|--------|
| Date of Birth | `change` | Validates age |
| Phone | `blur` | Validates format |
| Email | `blur` | Validates format |
| Photo | `change` | Validates file type and size |
| Documents | `change` | Validates file type and size |
| Form | `submit` | Validates all fields + prevents submission if invalid |

---

## Flowchart: Form Validation Flow

```
User Fills Form
    ↓
User Leaves Field
    ↓
Client-Side Validation
    ├─ Valid? → Show ✅ Green Check
    └─ Invalid? → Show ❌ Error Message
    ↓
User Clicks Submit
    ↓
Client-Side Form Validation Runs
    ├─ All Valid? → Send to Backend
    └─ Invalid? → Prevent Submission + Show Alert
    ↓
Backend (PHP) Validation
    ├─ All Valid? → Insert to Database
    └─ Invalid? → Redirect + Show Error
    ↓
Database Insertion
    ↓
Success Message + Application Number
```

---

## Testing Checklist

- [ ] Date of birth field validates age (must be 18+)
- [ ] Phone number validates format (09/07, 10 digits)
- [ ] Email validates format (if provided)
- [ ] Photo file validates type (JPG, PNG, WEBP only)
- [ ] Photo file validates size (max 5MB)
- [ ] Documents validate type (PDF, JPG, PNG, WEBP)
- [ ] Documents validate size (max 10MB)
- [ ] Form cannot be submitted if age < 18
- [ ] Form cannot be submitted if phone format is wrong
- [ ] Form cannot be submitted with empty required fields
- [ ] Backend rejects duplicate phone numbers
- [ ] Backend rejects duplicate full names
- [ ] Success message shows application number
- [ ] Error messages are bilingual (Amharic + English)

---

## File Structure

```
project/
├── apply_id.php                    (Updated with validation)
├── FormValidator.php               (New - Server-side validator)
├── js/
│   └── form-validation.js          (New - Client-side validator)
├── database/
│   └── connection.php              (Existing)
└── uploads/                        (File uploads)
```

---

## Security Notes

✅ **What This System Does:**
- Validates input on both client and server
- Checks file MIME types and sizes
- Prevents invalid data from reaching the database
- Sanitizes file uploads with random names

⚠️ **What It Doesn't Do (Add if needed):**
- SQL Injection prevention (use prepared statements)
- XSS prevention (use htmlspecialchars() on output)
- CSRF protection (add CSRF tokens)
- Rate limiting (prevent form spam)

---

## Common Issues & Fixes

### Issue: Form accepts invalid phone numbers
**Fix:** Ensure phone input has `id="phone"` and the validation script is loaded.

### Issue: Age validation not working
**Fix:** Ensure date input has `id="dob"` and `id="ageError"` div exists below it.

### Issue: File upload fails silently
**Fix:** Check that `uploads/` directory exists and is writable (chmod 755).

### Issue: Validation messages don't appear
**Fix:** Ensure error divs have the correct IDs matching the field IDs.

---

## Support

For issues or questions about the validation system, check:
1. Browser console (F12) for JavaScript errors
2. PHP error logs for backend errors
3. Validation field IDs match the script expectations
4. CSS classes are loaded (is-invalid, text-danger)

