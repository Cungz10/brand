// Security utilities for frontend
const Security = {
    // CSRF token management
    getCSRFToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content;
    },

    // Secure API calls with error handling
    async fetchAPI(url, options = {}) {
        try {
            const defaultHeaders = {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': this.getCSRFToken()
            };

            const response = await fetch(url, {
                ...options,
                headers: {
                    ...defaultHeaders,
                    ...options.headers
                },
                credentials: 'same-origin'
            });

            // Check if response is empty
            const text = await response.text();
            if (!text) {
                throw new Error('Server returned empty response');
            }

            // Try to parse JSON
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Invalid JSON:', text);
                throw new Error('Server returned invalid JSON');
            }

            if (!response.ok) {
                // Session expired
                if (response.status === 401) {
                    this.handleSessionExpired();
                    return;
                }

                // Rate limit exceeded
                if (response.status === 429) {
                    this.handleRateLimit(data);
                    return;
                }

                throw new Error(data.message || 'Network response was not ok');
            }

            return data;
        } catch (error) {
            this.handleError(error);
            throw error;
        }
    },

    // Session management
    handleSessionExpired() {
        alert('Sesi kamu sudah habis. Login lagi yuk!');
        localStorage.removeItem('ComeTooSee_user');
        window.location.href = '/login.html';
    },

    // Rate limiting feedback
    handleRateLimit(data) {
        const waitTime = data.waitTime || 'beberapa menit';
        alert(`Terlalu banyak request nih. Coba lagi dalam ${waitTime} ya!`);
    },

    // Error handling
    handleError(error) {
        console.error('API Error:', error);
        if (error.message.includes('Network')) {
            alert('Koneksi bermasalah nih. Cek internet kamu ya!');
        } else {
            alert(error.message || 'Oops! Ada yang salah. Coba lagi ya!');
        }
    },

    // Input validation
    validateInput(input, rules = {}) {
        const errors = {};
        
        if (rules.required && !input.trim()) {
            errors.required = 'Field ini wajib diisi';
        }

        if (rules.email && !this.isValidEmail(input)) {
            errors.email = 'Email tidak valid';
        }

        if (rules.minLength && input.length < rules.minLength) {
            errors.minLength = `Minimal ${rules.minLength} karakter`;
        }

        if (rules.maxLength && input.length > rules.maxLength) {
            errors.maxLength = `Maksimal ${rules.maxLength} karakter`;
        }

        return Object.keys(errors).length ? errors : null;
    },

    isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    },

    // XSS Prevention
    escapeHTML(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    },

    // Secure storage
    secureStorage: {
        set(key, value, expires = 86400000) { // Default 24h
            const item = {
                value,
                expires: Date.now() + expires
            };
            localStorage.setItem(key, JSON.stringify(item));
        },

        get(key) {
            const item = localStorage.getItem(key);
            if (!item) return null;

            const parsed = JSON.parse(item);
            if (Date.now() > parsed.expires) {
                localStorage.removeItem(key);
                return null;
            }
            return parsed.value;
        },

        remove(key) {
            localStorage.removeItem(key);
        }
    }
};
