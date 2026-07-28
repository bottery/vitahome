/** Fetch API Wrapper **/
const API = {
    request: async function(endpoint, method = 'GET', data = null) {
        const url = Config.BASE_URL + (endpoint.startsWith('/') ? endpoint : '/' + endpoint);
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': Config.CSRF_TOKEN,
            'X-Requested-With': 'XMLHttpRequest'
        };
        const options = {
            method: method,
            headers: headers
        };
        if (data && (method === 'POST' || method === 'PUT' || method === 'PATCH')) {
            options.body = JSON.stringify(data);
        }
        
        try {
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 15000); // 15s timeout
            options.signal = controller.signal;
            
            const response = await fetch(url, options);
            clearTimeout(timeoutId);
            
            let result;
            try {
                result = await response.json();
            } catch(e) {
                result = { success: response.ok, text: await response.text() };
            }
            
            if (!response.ok) {
                throw new Error(result.message || 'Error en la peticiÃ³n al servidor');
            }
            return result;
        } catch (error) {
            EventBus.emit('api:error', error);
            throw error;
        }
    },
    get: function(endpoint) { return this.request(endpoint, 'GET'); },
    post: function(endpoint, data) { return this.request(endpoint, 'POST', data); },
    put: function(endpoint, data) { return this.request(endpoint, 'PUT', data); },
    delete: function(endpoint) { return this.request(endpoint, 'DELETE'); }
};
