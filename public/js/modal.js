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
