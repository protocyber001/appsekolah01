/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Api.js — Fetch Wrapper untuk HTTP Request
 * ═══════════════════════════════════════════════════════════════════════════
 * SATU-SATUNYA cara untuk melakukan HTTP request di aplikasi ini.
 * Module lain WAJIB pakai Api.get(), Api.post(), dll — JANGAN fetch() langsung.
 * ═══════════════════════════════════════════════════════════════════════════
 */

const Api = {
    /**
     * HTTP GET request
     * 
     * @param {string} endpoint - URL endpoint (relatif dari BASE_URL)
     * @param {object} params - Query parameters
     * @returns {Promise<object>} Response data
     */
    async get(endpoint, params = {}) {
        const url = new URL(endpoint, App.BASE_URL);
        
        // Tambahkan query parameters
        Object.keys(params).forEach(key => {
            url.searchParams.append(key, params[key]);
        });
        
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });
        
        return this._handleResponse(response);
    },
    
    /**
     * HTTP POST request dengan JSON body
     * 
     * @param {string} endpoint - URL endpoint
     * @param {object} data - Data yang akan dikirim
     * @returns {Promise<object>} Response data
     */
    async post(endpoint, data = {}) {
        const url = new URL(endpoint, App.BASE_URL);
        
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': App.CSRF_TOKEN
            },
            credentials: 'same-origin',
            body: JSON.stringify(data)
        });
        
        return this._handleResponse(response);
    },
    
    /**
     * HTTP POST dengan FormData (untuk upload file)
     * 
     * @param {string} endpoint - URL endpoint
     * @param {FormData} formData - FormData object
     * @returns {Promise<object>} Response data
     */
    async postForm(endpoint, formData) {
        const url = new URL(endpoint, App.BASE_URL);
        
        // JANGAN set Content-Type, biarkan browser set boundary otomatis
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': App.CSRF_TOKEN
            },
            credentials: 'same-origin',
            body: formData
        });
        
        return this._handleResponse(response);
    },
    
    /**
     * HTTP PUT request
     * 
     * @param {string} endpoint - URL endpoint
     * @param {object} data - Data yang akan dikirim
     * @returns {Promise<object>} Response data
     */
    async put(endpoint, data = {}) {
        const url = new URL(endpoint, App.BASE_URL);
        
        const response = await fetch(url, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': App.CSRF_TOKEN
            },
            credentials: 'same-origin',
            body: JSON.stringify(data)
        });
        
        return this._handleResponse(response);
    },
    
    /**
     * HTTP DELETE request
     * 
     * @param {string} endpoint - URL endpoint
     * @returns {Promise<object>} Response data
     */
    async delete(endpoint) {
        const url = new URL(endpoint, App.BASE_URL);
        
        const response = await fetch(url, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': App.CSRF_TOKEN
            },
            credentials: 'same-origin'
        });
        
        return this._handleResponse(response);
    },
    
    /**
     * Handle response dari server
     * 
     * @private
     * @param {Response} response - Fetch response object
     * @returns {Promise<object>} Parsed JSON data
     */
    async _handleResponse(response) {
        console.log('API Response Status:', response.status, response.statusText);
        
        // 401 Unauthorized - redirect ke login
        if (response.status === 401) {
            UI.toast('Sesi Anda telah berakhir. Silakan login kembali.', 'error');
            const expiredPath = document.querySelector('meta[name="session-expired-url"]')?.content || '/login';
            setTimeout(() => {
                window.location.href = App.BASE_URL + expiredPath;
            }, 1500);
            throw new Error('Unauthorized');
        }
        
        // 403 Forbidden - tidak punya akses
        if (response.status === 403) {
            UI.toast('Anda tidak memiliki akses ke resource ini.', 'error');
            throw new Error('Forbidden');
        }
        
        // Parse JSON response with better error handling
        let data = {};
        try {
            const text = await response.text();
            console.log('Response Content-Type:', response.headers.get('content-type'));
            console.log('Response body (first 1000 chars):', text.substring(0, 1000));
            
            if (text.trim().startsWith('<')) {
                console.error('🚨 Server returned HTML instead of JSON!');
                console.error('🚨 This usually means PHP error/warning is being output');
                console.error('🚨 Full response body:', text);
                
                // Try to extract PHP error message from HTML
                let errorMsg = 'Server error - returned HTML instead of JSON';
                const match = text.match(/<b>([^<]+)<\/b>/);
                if (match) {
                    errorMsg += ': ' + match[1];
                }
                
                data = { 
                    success: false, 
                    message: errorMsg,
                    _rawResponseBody: text
                };
            } else if (text) {
                data = JSON.parse(text);
            }
        } catch (e) {
            console.error('Failed to parse JSON response:', e);
            // Jika gagal parse, kembalikan object dengan success: false
            data = { 
                success: false, 
                message: 'Response dari server tidak valid',
                _rawError: e.message 
            };
        }
        
        // 422 Validation Error - return tanpa throw, biar caller handle
        if (response.status === 422) {
            console.log('422 Validation Error, returning data:', data);
            return data;
        }

        // 409 Conflict (benturan jadwal, dll) - return tanpa error log
        if (response.status === 409) {
            console.log('409 Conflict, returning data:', data);
            return data;
        }
        
        // Error lainnya (4xx, 5xx)
        if (!response.ok) {
            console.error('API Error:', response.status, data);
            
            const message = data.message || `Server error (${response.status})`;
            
            // Toast hanya untuk 5xx server errors
            if (response.status >= 500) {
                UI.toast('Terjadi kesalahan server. Silakan coba lagi.', 'error');
            }
            
            // Return data instead of throw, agar caller bisa handle
            return data;
        }
        
        console.log('API Success response:', data);
        return data;
    }
};

// Export ke window
window.Api = Api;
