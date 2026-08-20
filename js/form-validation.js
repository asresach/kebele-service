/**
 * Form Validation System for E-Kebele
 * Validates ID Application, Vital Events, and other forms
 * Prevents invalid submissions from reaching the backend
 */

// ==================== Age Validation ====================
function validateAge(dateOfBirthId) {
    const dobInput = document.getElementById(dateOfBirthId);
    const ageErrorDiv = document.getElementById('ageError');
    
    if (!dobInput) return true;
    
    const dob = dobInput.value;
    if (!dob) {
        if (ageErrorDiv) ageErrorDiv.innerHTML = '';
        return true;
    }

    const dobDate = new Date(dob);
    const today = new Date();
    let age = today.getFullYear() - dobDate.getFullYear();
    const monthDiff = today.getMonth() - dobDate.getMonth();
    
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dobDate.getDate())) {
        age--;
    }

    if (age < 18) {
        if (ageErrorDiv) {
            ageErrorDiv.innerHTML = '❌ እድሜዎ ከ18 ዓመት በታች ስለሆነ መታወቂያ መውሰድ አይችሉም! (Age must be 18+)';
        }
        return false;
    } else {
        if (ageErrorDiv) ageErrorDiv.innerHTML = '✅ (Age valid)';
        return true;
    }
}

// ==================== Phone Number Validation ====================
function validatePhone(phoneInputId) {
    const phoneInput = document.getElementById(phoneInputId);
    const phoneErrorDiv = document.getElementById('phoneError');
    
    if (!phoneInput) return true;
    
    const phone = phoneInput.value.trim();
    if (!phone) {
        if (phoneErrorDiv) phoneErrorDiv.innerHTML = '';
        return true;
    }

    // Ethiopian phone: Must start with 09 or 07, be exactly 10 digits
    const phoneRegex = /^(09|07)\d{8}$/;
    
    if (!phoneRegex.test(phone)) {
        if (phoneErrorDiv) {
            phoneErrorDiv.innerHTML = '❌ ስልክ ቁጥር ከ 09 ወይም 07 መጀመር እና 10 ዕንቁላል ብዛት ሊኖረው ይገባል! (Format: 0911223344)';
        }
        return false;
    } else {
        if (phoneErrorDiv) phoneErrorDiv.innerHTML = '✅ (Phone valid)';
        return true;
    }
}

// ==================== Photo File Validation ====================
function validatePhotoFile(fileInputId) {
    const fileInput = document.getElementById(fileInputId);
    const photoErrorDiv = document.getElementById('photoError');
    
    if (!fileInput) return true;
    
    const file = fileInput.files[0];
    if (!file) {
        if (photoErrorDiv) photoErrorDiv.innerHTML = '';
        return true;
    }

    // Allowed image types
    const allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
    const maxFileSize = 5 * 1024 * 1024; // 5MB

    if (!allowedMimes.includes(file.type)) {
        if (photoErrorDiv) {
            photoErrorDiv.innerHTML = '❌ ጸዋይ ምስል የሚኖር ፋይሉ (JPG, PNG, WEBP ብቻ) (Only JPG, PNG, WEBP allowed)';
        }
        return false;
    }

    if (file.size > maxFileSize) {
        if (photoErrorDiv) {
            photoErrorDiv.innerHTML = '❌ ፋይል ከ5MB በላይ ሆነ አይደል! (File size must be less than 5MB)';
        }
        return false;
    }

    if (photoErrorDiv) photoErrorDiv.innerHTML = '✅ (Photo valid)';
    return true;
}

// ==================== Document File Validation ====================
function validateDocumentFile(fileInputId) {
    const fileInput = document.getElementById(fileInputId);
    const errorDiv = document.getElementById(fileInputId + 'Error');
    
    if (!fileInput) return true;
    
    const file = fileInput.files[0];
    if (!file) {
        if (errorDiv) errorDiv.innerHTML = '';
        return true;
    }

    // Allowed document types
    const allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf', 'image/jpg'];
    const maxFileSize = 10 * 1024 * 1024; // 10MB

    if (!allowedMimes.includes(file.type)) {
        if (errorDiv) {
            errorDiv.innerHTML = '❌ ተቀባይነት ያለው ፋይል (PDF, JPG, PNG, WEBP ብቻ) (Only PDF, JPG, PNG, WEBP)';
        }
        return false;
    }

    if (file.size > maxFileSize) {
        if (errorDiv) {
            errorDiv.innerHTML = '❌ ፋይል ከ10MB በላይ ሆነ አይደል! (File size must be less than 10MB)';
        }
        return false;
    }

    if (errorDiv) errorDiv.innerHTML = '✅';
    return true;
}

// ==================== Text Field Validation ====================
function validateTextField(fieldId, fieldName) {
    const field = document.getElementById(fieldId);
    if (!field) return true;

    const value = field.value.trim();
    if (!value) {
        field.classList.add('is-invalid');
        return false;
    }

    field.classList.remove('is-invalid');
    return true;
}

// ==================== Email Validation ====================
function validateEmail(emailInputId) {
    const emailInput = document.getElementById(emailInputId);
    if (!emailInput) return true;

    const email = emailInput.value.trim();
    if (!email) return true; // Email is optional

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        emailInput.classList.add('is-invalid');
        return false;
    }

    emailInput.classList.remove('is-invalid');
    return true;
}

// ==================== Complete Form Validation ====================
function validateApplicationForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;

    let isValid = true;

    // Validate age
    if (document.getElementById('dob') || document.getElementById('date_of_birth')) {
        const dobId = document.getElementById('dob') ? 'dob' : 'date_of_birth';
        if (!validateAge(dobId)) isValid = false;
    }

    // Validate phone
    if (document.getElementById('phone') || document.getElementById('phone_number')) {
        const phoneId = document.getElementById('phone') ? 'phone' : 'phone_number';
        if (!validatePhone(phoneId)) isValid = false;
    }

    // Validate photo
    if (document.getElementById('photo') || document.getElementById('passport_photo')) {
        const photoId = document.getElementById('photo') ? 'photo' : 'passport_photo';
        if (!validatePhotoFile(photoId)) isValid = false;
    }

    // Validate email if present
    if (document.getElementById('email')) {
        if (!validateEmail('email')) isValid = false;
    }

    // Validate required text fields
    const requiredFields = ['first_name', 'middle_name', 'last_name', 'gender', 'region', 'zone', 'woreda', 'kebele'];
    requiredFields.forEach(fieldId => {
        if (document.getElementById(fieldId)) {
            if (!validateTextField(fieldId, fieldId)) isValid = false;
        }
    });

    return isValid;
}

// ==================== Real-time Validation on Input ====================
document.addEventListener('DOMContentLoaded', function() {
    // Date of Birth validation
    const dobInput = document.getElementById('dob') || document.getElementById('date_of_birth');
    if (dobInput) {
        dobInput.addEventListener('change', function() {
            validateAge(this.id);
        });
    }

    // Phone validation
    const phoneInput = document.getElementById('phone') || document.getElementById('phone_number');
    if (phoneInput) {
        phoneInput.addEventListener('blur', function() {
            validatePhone(this.id);
        });
    }

    // Photo file validation
    const photoInput = document.getElementById('photo') || document.getElementById('passport_photo');
    if (photoInput) {
        photoInput.addEventListener('change', function() {
            validatePhotoFile(this.id);
        });
    }

    // Document file validation
    ['birth_cert', 'birth_certificate', 'residence_proof'].forEach(id => {
        const input = document.getElementById(id);
        if (input) {
            input.addEventListener('change', function() {
                validateDocumentFile(this.id);
            });
        }
    });

    // Email validation
    const emailInput = document.getElementById('email');
    if (emailInput) {
        emailInput.addEventListener('blur', function() {
            validateEmail(this.id);
        });
    }

    // Form submission validation
    const forms = ['idApplicationForm', 'vitalEventForm', 'idApplicationForm'];
    forms.forEach(formId => {
        const form = document.getElementById(formId);
        if (form) {
            form.addEventListener('submit', function(e) {
                if (!validateApplicationForm(formId)) {
                    e.preventDefault();
                    alert('❌ እባክዎ ሁሉንም ስህተቶች ይጠግኑ! (Please fix all errors before submitting)');
                }
            });
        }
    });
});
