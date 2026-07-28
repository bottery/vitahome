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
                const input = form.querySelector([name=${key}]);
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
                const confirmSync = confirm("Has recuperado la conexiÃ³n. Â¿Deseas sincronizar los datos pendientes de la Historia ClÃ­nica?");
                if(confirmSync) {
                    API.post(form.action, pending).then(res => {
                        Toast.success('Historia clÃ­nica sincronizada con Ã©xito');
                        Storage.remove(draftKey);
                    }).catch(e => {
                        Toast.error('Fallo al sincronizar: ' + e.message);
                    });
                }
            }
        });
        
        window.addEventListener('offline', () => {
            Toast.warning('EstÃ¡s sin conexiÃ³n. Los datos se guardarÃ¡n localmente.');
        });
        
        // Submit handler
        form.addEventListener('submit', async (e) => {
            if(!navigator.onLine) {
                e.preventDefault();
                Toast.warning('EstÃ¡s offline. La historia estÃ¡ guardada en este dispositivo.');
                return;
            }
            // Standard form submission continues if not data-ajax
            Storage.remove(draftKey);
        });
    }
};
document.addEventListener('DOMContentLoaded', ClinicalHistory.init);
