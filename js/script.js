document.addEventListener('DOMContentLoaded', () => {
    const modeToggle = document.getElementById('mode-toggle');
    if (modeToggle) {
        const savedMode = localStorage.getItem('site-mode');
        if (savedMode === 'dark') {
            document.body.classList.add('dark-mode');
            modeToggle.textContent = '☀ Light Mode';
        }

        modeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            modeToggle.textContent = isDark ? '☀ Light Mode' : '🌙 Dark Mode';
            localStorage.setItem('site-mode', isDark ? 'dark' : 'light');
        });
    }

    const backToTop = document.getElementById('back-to-top');
    if (backToTop) {
        window.addEventListener('scroll', () => {
            backToTop.style.display = window.scrollY > 400 ? 'block' : 'none';
        });

        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    const applyForm = document.getElementById('apply-form');
    const submitButton = document.getElementById('submit-button');
    const formMessages = document.getElementById('form-messages');
    const spinner = document.getElementById('form-spinner');
    const photoInput = document.getElementById('photo');
    const photoPreview = document.getElementById('photo-preview');
    const statNumbers = document.querySelectorAll('.stat-number');

    const animateStats = () => {
        statNumbers.forEach((element) => {
            const parsedTarget = Number.parseInt(element.dataset.target, 10);
            const target = Number.isFinite(parsedTarget) && parsedTarget >= 0 ? parsedTarget : 0;

            if (target <= 0) {
                element.textContent = '0';
                return;
            }

            const duration = 1800;
            const stepTime = Math.max(Math.floor(duration / Math.max(target, 1)), 20);
            let current = 0;
            const increment = Math.max(1, Math.ceil(target / Math.max(duration / stepTime, 1)));
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target;
                    clearInterval(timer);
                    return;
                }
                element.textContent = current;
            }, stepTime);
        });
    };

    const statsSection = document.querySelector('.stats');
    if (statsSection) {
        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateStats();
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });
        observer.observe(statsSection);
    }

    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', () => {
            const file = photoInput.files[0];
            if (!file) {
                photoPreview.hidden = true;
                photoPreview.src = '';
                return;
            }
            const allowed = ['image/jpeg','image/png','application/pdf','image/jpg'];
            const maxBytes = 2 * 1024 * 1024; // 2MB
            const fileType = file.type;
            if (!allowed.includes(fileType)) {
                const formMessages = document.getElementById('form-messages');
                const errorEl = document.createElement('div');
                errorEl.className = 'message error';
                errorEl.textContent = '❌ File type not allowed. Use JPG, PNG or PDF.';
                formMessages.appendChild(errorEl);
                photoInput.value = '';
                photoPreview.hidden = true;
                return;
            }

            if (file.size > maxBytes) {
                const formMessages = document.getElementById('form-messages');
                const errorEl = document.createElement('div');
                errorEl.className = 'message error';
                errorEl.textContent = '❌ File is too large. Maximum 2MB.';
                formMessages.appendChild(errorEl);
                photoInput.value = '';
                photoPreview.hidden = true;
                return;
            }

            if (fileType === 'application/pdf') {
                // show a simple inline SVG placeholder for PDFs
                const svg = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='120' height='120'><rect width='100%25' height='100%25' fill='%23f3f4f6'/><text x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' font-size='18' fill='%23004080'>PDF</text></svg>";
                photoPreview.hidden = false;
                photoPreview.src = svg;
                return;
            }

            const reader = new FileReader();
            reader.onload = () => {
                photoPreview.src = reader.result;
                photoPreview.hidden = false;
            };
            reader.readAsDataURL(file);
        });
    }

    if (applyForm) {
        applyForm.addEventListener('submit', (event) => {
            formMessages.innerHTML = '';

            const phone = document.getElementById('phone');
            const email = document.getElementById('email');
            const emergencyPhone = document.getElementById('emergency_phone');
            const requiredFields = applyForm.querySelectorAll('[required]');
            let valid = true;
            let errorMessage = '';

            requiredFields.forEach((field) => {
                if (!field.value.trim()) {
                    valid = false;
                }
            });

            const phoneRegex = /^[0-9]{10,13}$/;
            if (phone && !phoneRegex.test(phone.value.trim())) {
                valid = false;
                errorMessage = '❌ Phone number must be 10–13 digits.';
            }

            if (emergencyPhone && !phoneRegex.test(emergencyPhone.value.trim())) {
                valid = false;
                errorMessage = '❌ Emergency phone number must be 10–13 digits.';
            }

            if (email && !email.validity.valid) {
                valid = false;
                errorMessage = '❌ Please enter a valid email address.';
            }

            if (!valid) {
                const errorEl = document.createElement('div');
                errorEl.className = 'message error';
                errorEl.textContent = errorMessage || '❌ Please complete all required fields.';
                formMessages.appendChild(errorEl);
                return;
            }

            submitButton.disabled = true;
            spinner.hidden = false;

            // Let the browser continue with normal PHP form submission.
        });
    }

    // Ensure content isn't hidden behind the sticky header
    const adjustBodyForHeader = () => {
        const header = document.querySelector('header');
        if (!header) return;
        const h = header.offsetHeight;
        document.body.style.paddingTop = h + 'px';
    };

    adjustBodyForHeader();
    window.addEventListener('resize', adjustBodyForHeader);
});
