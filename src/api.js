/**
 * API layer — wraps @wordpress/api-fetch for DR Business Entry Data REST endpoints
 *
 * Uses the full restUrl provided by wp_localize_script to avoid
 * relying on @wordpress/api-fetch's root URL middleware, which
 * can be misconfigured by other plugins or permalink settings.
 */
import apiFetch from '@wordpress/api-fetch';

// Configure nonce for REST API authentication
const nonce = window.drBeDataReact?.nonce;
if (nonce) {
    apiFetch.use(apiFetch.createNonceMiddleware(nonce));
}

// Use full REST URL from wp_localize_script (e.g. https://example.com/wp-json/dr-business-entry/v1)
const BASE_URL = window.drBeDataReact?.restUrl?.replace(/\/$/, '') || '';

/**
 * Wrapper that uses `url` instead of `path` so the root-URL middleware is bypassed.
 * Falls back to `path` if restUrl was not provided.
 */
function request(endpoint, opts = {}) {
    const options = BASE_URL
        ? { url: `${BASE_URL}${endpoint}`, ...opts }
        : { path: `/dr-business-entry/v1${endpoint}`, ...opts };
    return apiFetch(options);
}

const api = {
    /** GET all settings for all languages */
    getSettings: () => request('/settings'),

    /** POST save settings for a single language */
    saveSettings: (lang, fields) =>
        request('/settings', { method: 'POST', data: { lang, fields } }),

    /** GET languages (active + supported) */
    getLanguages: () => request('/languages'),

    /** POST toggle language on/off */
    toggleLanguage: (langCode, active) =>
        request('/languages', { method: 'POST', data: { lang_code: langCode, active } }),

    /** POST re-encode form messages */
    updateEncoding: () => request('/encoding', { method: 'POST' }),

    /** GET scan Elementor forms */
    scanForms: () => request('/email-templates/forms'),

    /** GET fields for a specific form */
    getFormFields: (postId, formId) =>
        request(`/email-templates/fields?post_id=${postId}&form_id=${formId}`),

    /** POST generate email template */
    generateTemplate: (params) =>
        request('/email-templates/generate', { method: 'POST', data: params }),
};

export default api;
