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
                    Toast.success(res.message || 'OperaciÃ³n exitosa');
                    EventBus.emit('form:success', { formId: form.id, result: res });
                    if(form.dataset.reset === "true") form.reset();
                    if(form.dataset.redirect) window.location.href = form.dataset.redirect;
                } else {
                    Toast.error(res.message || 'Error en la operaciÃ³n');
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
