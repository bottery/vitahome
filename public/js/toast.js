/** Toast Messages **/
const Toast = {
    show: function(type, message) {
        const container = document.getElementById('toast-container');
        if (!container) return;
        const toast = document.createElement('div');
        toast.className = 	oast toast- show;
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
