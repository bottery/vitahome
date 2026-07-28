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
