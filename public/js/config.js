/** Config Central **/
const Config = {
    BASE_URL: window.location.origin,
    CSRF_TOKEN: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
    APP_VERSION: '1.0.0',
    DEBUG: false,
    CURRENT_USER: window.APP_USER || null,
    CURRENT_ROLE: window.APP_ROLE || null
};
