$jsDir = "c:\xampp\htdocs\VitaHome\public\js"
if (-not (Test-Path $jsDir)) {
    New-Item -ItemType Directory -Path $jsDir | Out-Null
}

$config_js = @"
/** Config Central **/
const Config = {
    BASE_URL: window.location.origin,
    CSRF_TOKEN: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
    APP_VERSION: '1.0.0',
    DEBUG: false,
    CURRENT_USER: window.APP_USER || null,
    CURRENT_ROLE: window.APP_ROLE || null
};
"@

$storage_js = @"
/** Storage Central **/
const Storage = {
    set: function(key, value, ttlSeconds = null) {
        const item = {
            value: value,
            timestamp: new Date().getTime(),
            ttl: ttlSeconds ? ttlSeconds * 1000 : null
        };
        localStorage.setItem(key, JSON.stringify(item));
    },
    get: function(key) {
        const itemStr = localStorage.getItem(key);
        if (!itemStr) return null;
        try {
            const item = JSON.parse(itemStr);
            if (item.ttl && new Date().getTime() > item.timestamp + item.ttl) {
                localStorage.removeItem(key);
                return null;
            }
            return item.value;
        } catch(e) {
            return null;
        }
    },
    remove: function(key) {
        localStorage.removeItem(key);
    },
    clear: function() {
        localStorage.clear();
    }
};
"@

$eventbus_js = @"
/** EventBus **/
const EventBus = {
    listeners: {},
    on: function(event, callback) {
        if (!this.listeners[event]) this.listeners[event] = [];
        this.listeners[event].push(callback);
    },
    off: function(event, callback) {
        if (!this.listeners[event]) return;
        this.listeners[event] = this.listeners[event].filter(cb => cb !== callback);
    },
    emit: function(event, data) {
        if (!this.listeners[event]) return;
        this.listeners[event].forEach(cb => cb(data));
    }
};
"@

$api_js = @"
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
                throw new Error(result.message || 'Error en la petición al servidor');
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
"@

$toast_js = @"
/** Toast Messages **/
const Toast = {
    show: function(type, message) {
        const container = document.getElementById('toast-container');
        if (!container) return;
        const toast = document.createElement('div');
        toast.className = `toast toast-${type} show`;
        toast.innerText = message;
        toast.style.margin = '10px';
        toast.style.padding = '15px';
        toast.style.borderRadius = '5px';
        toast.style.color = '#fff';
        toast.style.background = type === 'error' ? '#ef4444' : type === 'success' ? '#10b981' : type === 'warning' ? '#f59e0b' : '#3b82f6';
        
        container.appendChild(toast);
        setTimeout(() => {
            toast.remove();
        }, 5000);
    },
    success: function(msg) { this.show('success', msg); },
    error: function(msg) { this.show('error', msg); },
    info: function(msg) { this.show('info', msg); },
    warning: function(msg) { this.show('warning', msg); }
};
"@

$modal_js = @"
/** Modal System **/
const Modal = {
    open: function(modalId) {
        const modal = document.getElementById(modalId);
        if(modal) {
            modal.style.display = 'block';
            modal.setAttribute('aria-hidden', 'false');
        }
    },
    close: function(modalId) {
        const modal = document.getElementById(modalId);
        if(modal) {
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
        }
    }
};
document.addEventListener('click', function(e) {
    if(e.target.matches('[data-dismiss="modal"]')) {
        const modal = e.target.closest('.modal');
        if(modal) Modal.close(modal.id);
    }
});
"@

$utils_js = @"
/** Utils **/
const Utils = {
    showLoading: function() {
        const overlay = document.createElement('div');
        overlay.id = 'global-loading';
        overlay.style.position = 'fixed';
        overlay.style.top = 0; overlay.style.left = 0;
        overlay.style.width = '100vw'; overlay.style.height = '100vh';
        overlay.style.backgroundColor = 'rgba(0,0,0,0.5)';
        overlay.style.zIndex = 9999;
        overlay.style.display = 'flex';
        overlay.style.justifyContent = 'center';
        overlay.style.alignItems = 'center';
        overlay.innerHTML = '<span style="color:white;font-size:20px;">Cargando...</span>';
        document.body.appendChild(overlay);
    },
    hideLoading: function() {
        const overlay = document.getElementById('global-loading');
        if(overlay) overlay.remove();
    }
};
"@

$validation_js = @"
/** Validation **/
const Validation = {
    validateForm: function(formElement) {
        let isValid = true;
        formElement.querySelectorAll('[required]').forEach(input => {
            if(!input.value.trim()) {
                isValid = false;
                input.style.borderColor = 'red';
            } else {
                input.style.borderColor = '';
            }
        });
        return isValid;
    }
};
"@

$forms_js = @"
/** Forms (AJAX Interceptor) **/
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-ajax="true"]').forEach(form => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            // Prevent double submission
            const btn = form.querySelector('button[type="submit"]');
            if(btn && btn.disabled) return;
            
            if(!Validation.validateForm(form)) {
                Toast.error('Por favor complete los campos requeridos');
                return;
            }
            
            if(btn) btn.disabled = true;
            Utils.showLoading();
            
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());
            const action = form.getAttribute('action');
            const method = form.getAttribute('method') || 'POST';
            
            try {
                const res = await API.request(action, method, data);
                if(res.success !== false) {
                    Toast.success(res.message || 'Operación exitosa');
                    EventBus.emit('form:success', { formId: form.id, result: res });
                    if(form.dataset.reset === "true") form.reset();
                    if(form.dataset.redirect) window.location.href = form.dataset.redirect;
                } else {
                    Toast.error(res.message || 'Error en la operación');
                }
            } catch(err) {
                Toast.error(err.message);
            } finally {
                Utils.hideLoading();
                if(btn) btn.disabled = false;
            }
        });
    });
});
"@

$history_js = @"
/** History Offline Sync **/
const ClinicalHistory = {
    init: function() {
        const form = document.getElementById('form-hc');
        if(!form) return;
        
        const citaId = form.dataset.citaId;
        const draftKey = 'hc_draft_' + citaId;
        
        // Auto-load draft
        const draft = Storage.get(draftKey);
        if(draft) {
            Object.keys(draft).forEach(key => {
                const input = form.querySelector(`[name=`${key}`]`);
                if(input) input.value = draft[key];
            });
            Toast.info('Borrador local cargado.');
        }

        // Auto-save draft on input
        form.addEventListener('input', () => {
            const formData = new FormData(form);
            Storage.set(draftKey, Object.fromEntries(formData.entries()));
        });

        // Offline detection
        window.addEventListener('online', () => {
            const pending = Storage.get(draftKey);
            if(pending) {
                // Request confirmation before sync
                const confirmSync = confirm("Has recuperado la conexión. ¿Deseas sincronizar los datos pendientes de la Historia Clínica?");
                if(confirmSync) {
                    API.post(form.action, pending).then(res => {
                        Toast.success('Historia clínica sincronizada con éxito');
                        Storage.remove(draftKey);
                    }).catch(e => {
                        Toast.error('Fallo al sincronizar: ' + e.message);
                    });
                }
            }
        });
        
        window.addEventListener('offline', () => {
            Toast.warning('Estás sin conexión. Los datos se guardarán localmente.');
        });
        
        // Submit handler
        form.addEventListener('submit', async (e) => {
            if(!navigator.onLine) {
                e.preventDefault();
                Toast.warning('Estás offline. La historia está guardada en este dispositivo.');
                return;
            }
            // Standard form submission continues if not data-ajax
            Storage.remove(draftKey);
        });
    }
};
document.addEventListener('DOMContentLoaded', ClinicalHistory.init);
"@

$app_js = @"
/** Main App Entry **/
document.addEventListener('DOMContentLoaded', () => {
    console.log('VitaHome Frontend 1.0 Initialized');
});
"@

$notifications_js = @"
/** Notifications System **/
const Notifications = {
    init: function() { }
};
"@

$dashboard_js = @"
/** Dashboard Module **/
const Dashboard = {
    init: function() { }
};
"@

$patient_js = @"
/** Patient Module **/
const Patient = {
    init: function() { }
};
"@

$professional_js = @"
/** Professional Module **/
const Professional = {
    init: function() { }
};
"@

$coordinator_js = @"
/** Coordinator Module **/
const Coordinator = {
    init: function() { }
};
"@

$checkout_js = @"
/** Checkout Module **/
const Checkout = {
    init: function() { }
};
"@

$survey_js = @"
/** Survey Module **/
const Survey = {
    init: function() { }
};
"@

Set-Content -Path "$jsDir\config.js" -Value $config_js -Encoding UTF8
Set-Content -Path "$jsDir\storage.js" -Value $storage_js -Encoding UTF8
Set-Content -Path "$jsDir\eventbus.js" -Value $eventbus_js -Encoding UTF8
Set-Content -Path "$jsDir\api.js" -Value $api_js -Encoding UTF8
Set-Content -Path "$jsDir\toast.js" -Value $toast_js -Encoding UTF8
Set-Content -Path "$jsDir\modal.js" -Value $modal_js -Encoding UTF8
Set-Content -Path "$jsDir\utils.js" -Value $utils_js -Encoding UTF8
Set-Content -Path "$jsDir\validation.js" -Value $validation_js -Encoding UTF8
Set-Content -Path "$jsDir\forms.js" -Value $forms_js -Encoding UTF8
Set-Content -Path "$jsDir\history.js" -Value $history_js -Encoding UTF8
Set-Content -Path "$jsDir\app.js" -Value $app_js -Encoding UTF8
Set-Content -Path "$jsDir\notifications.js" -Value $notifications_js -Encoding UTF8
Set-Content -Path "$jsDir\dashboard.js" -Value $dashboard_js -Encoding UTF8
Set-Content -Path "$jsDir\patient.js" -Value $patient_js -Encoding UTF8
Set-Content -Path "$jsDir\professional.js" -Value $professional_js -Encoding UTF8
Set-Content -Path "$jsDir\coordinator.js" -Value $coordinator_js -Encoding UTF8
Set-Content -Path "$jsDir\checkout.js" -Value $checkout_js -Encoding UTF8
Set-Content -Path "$jsDir\survey.js" -Value $survey_js -Encoding UTF8
