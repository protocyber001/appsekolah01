/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Utils.js — Utility Functions
 * ═══════════════════════════════════════════════════════════════════════════
 * Helper functions untuk format, string manipulation, dll
 * ═══════════════════════════════════════════════════════════════════════════
 */

const Utils = {
    /**
     * Format tanggal ke format Indonesia
     * 
     * @param {string|Date} dateStr - Tanggal (string atau Date object)
     * @param {string} locale - Locale (default: 'id-ID')
     * @returns {string} Formatted date
     */
    formatDate(dateStr, locale = 'id-ID') {
        if (!dateStr) return '-';
        
        try {
            const date = new Date(dateStr);
            return date.toLocaleDateString(locale, {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        } catch (e) {
            return dateStr;
        }
    },
    
    /**
     * Format tanggal dan waktu
     * 
     * @param {string|Date} dateStr - Tanggal
     * @returns {string} Formatted datetime
     */
    formatDateTime(dateStr) {
        if (!dateStr) return '-';
        
        try {
            const date = new Date(dateStr);
            return date.toLocaleString('id-ID', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        } catch (e) {
            return dateStr;
        }
    },
    
    /**
     * Format angka ke mata uang Rupiah
     * 
     * @param {number} number - Angka
     * @returns {string} Formatted currency
     */
    formatCurrency(number) {
        if (number == null || isNaN(number)) return 'Rp 0';
        
        return 'Rp ' + Number(number).toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
    },
    
    /**
     * Format angka dengan pemisah ribuan
     * 
     * @param {number} number - Angka
     * @returns {string} Formatted number
     */
    formatNumber(number) {
        if (number == null || isNaN(number)) return '0';
        return Number(number).toLocaleString('id-ID');
    },
    
    /**
     * Debounce function (untuk search input, dll)
     * 
     * @param {Function} fn - Function yang akan di-debounce
     * @param {number} delay - Delay dalam ms (default: 300)
     * @returns {Function} Debounced function
     */
    debounce(fn, delay = 300) {
        let timeoutId;
        return function (...args) {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => fn.apply(this, args), delay);
        };
    },
    
    /**
     * Truncate string dengan ellipsis
     * 
     * @param {string} str - String yang akan dipotong
     * @param {number} maxLen - Panjang maksimal
     * @returns {string} Truncated string
     */
    truncate(str, maxLen) {
        if (!str || str.length <= maxLen) return str;
        return str.substring(0, maxLen) + '...';
    },
    
    /**
     * Capitalize first letter
     * 
     * @param {string} str - String
     * @returns {string} Capitalized string
     */
    capitalize(str) {
        if (!str) return '';
        return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
    },
    
    /**
     * Convert string ke slug (URL-friendly)
     * 
     * @param {string} str - String
     * @returns {string} Slug
     */
    slugify(str) {
        if (!str) return '';
        return str
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    },
    
    /**
     * Get URL query parameter
     * 
     * @param {string} key - Parameter key
     * @returns {string|null} Parameter value
     */
    getQueryParam(key) {
        const params = new URLSearchParams(window.location.search);
        return params.get(key);
    },
    
    /**
     * Set URL query parameter tanpa reload
     * 
     * @param {string} key - Parameter key
     * @param {string} value - Parameter value
     */
    setQueryParam(key, value) {
        const url = new URL(window.location);
        url.searchParams.set(key, value);
        window.history.pushState({}, '', url);
    },
    
    /**
     * Escape HTML untuk prevent XSS
     * 
     * @param {string} str - String yang akan di-escape
     * @returns {string} Escaped string
     */
    escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    },
    
    /**
     * Copy text ke clipboard
     * 
     * @param {string} text - Text yang akan dicopy
     * @returns {Promise<void>}
     */
    async copyToClipboard(text) {
        try {
            await navigator.clipboard.writeText(text);
            UI.toast('success', 'Berhasil disalin ke clipboard');
        } catch (err) {
            // Fallback untuk browser lama
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            UI.toast('success', 'Berhasil disalin ke clipboard');
        }
    },
    
    /**
     * Generate random ID
     * 
     * @param {number} length - Panjang ID (default: 8)
     * @returns {string} Random ID
     */
    randomId(length = 8) {
        const chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        let result = '';
        for (let i = 0; i < length; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return result;
    },
    
    /**
     * Validate email format
     * 
     * @param {string} email - Email address
     * @returns {boolean} True jika valid
     */
    isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    },
    
    /**
     * Parse file size ke human readable
     * 
     * @param {number} bytes - File size dalam bytes
     * @returns {string} Human readable size
     */
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }
};

// Export ke window
window.Utils = Utils;
