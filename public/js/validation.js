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
