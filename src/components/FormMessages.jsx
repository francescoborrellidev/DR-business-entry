import { useState } from '@wordpress/element';
import { FORM_FIELDS } from '../App';
import api from '../api';

export default function FormMessages({ lang, settings, onChange, addToast }) {
    const [encodingLoading, setEncodingLoading] = useState(false);

    const handleUpdateEncoding = async () => {
        setEncodingLoading(true);
        try {
            const res = await api.updateEncoding();
            addToast(`${res.message}`, 'success');
        } catch (err) {
            addToast(err.message || 'Errore aggiornamento encoding', 'error');
        } finally {
            setEncodingLoading(false);
        }
    };

    return (
        <div className="dr-be-form-messages">
            {/* Info card - encoding */}
            <div className="dr-be-info-card">
                <div className="dr-be-info-icon">🔧</div>
                <div className="dr-be-info-content">
                    <strong>Encoding HTML</strong>
                    <p>
                        I caratteri speciali (à, è, ì, ò, ù) vengono automaticamente convertiti
                        in entità HTML per garantire compatibilità con Elementor.
                    </p>
                    <button
                        className="dr-be-btn dr-be-btn--secondary"
                        onClick={handleUpdateEncoding}
                        disabled={encodingLoading}
                    >
                        {encodingLoading ? (
                            <span className="dr-be-btn-spinner" />
                        ) : (
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                <polyline points="23 4 23 10 17 10"/>
                                <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                            </svg>
                        )}
                        {encodingLoading ? 'Aggiornamento...' : 'Aggiorna Encoding'}
                    </button>
                </div>
            </div>

            {/* Info card - shortcodes */}
            <div className="dr-be-info-card">
                <div className="dr-be-info-icon">📝</div>
                <div className="dr-be-info-content">
                    <strong>Shortcode per Form Elementor</strong>
                    <p>
                        Usa questi shortcode nei campi di testo dei form Elementor:
                    </p>
                    <div className="dr-be-shortcode-list">
                        <div className="dr-be-shortcode-item">
                            <code>[cbe_privacy_text]</code>
                            <span>Testo accettazione privacy</span>
                        </div>
                        <div className="dr-be-shortcode-item">
                            <code>[cbe_form_message type="success"]</code>
                            <span>Messaggio di successo</span>
                        </div>
                        <div className="dr-be-shortcode-item">
                            <code>[cbe_form_message type="error"]</code>
                            <span>Messaggio di errore</span>
                        </div>
                    </div>
                </div>
            </div>

            {/* Form fields */}
            <div className="dr-be-form-fields">
                {FORM_FIELDS.map((field) => {
                    const value = settings[field.key] || '';
                    const isPrivacy = field.key === 'form_privacy_message';

                    return (
                        <div key={field.key} className="dr-be-form-field-card">
                            <label className="dr-be-field-label">{field.label}</label>
                            <textarea
                                className="dr-be-field-input dr-be-field-textarea"
                                value={value}
                                onChange={(e) => onChange(lang, field.key, e.target.value)}
                                rows={isPrivacy ? 4 : 2}
                            />
                            <p className="dr-be-field-desc">
                                {isPrivacy
                                    ? 'Testo per l\'accettazione privacy/cookies. Include link alla privacy policy. I caratteri speciali verranno convertiti in entità HTML.'
                                    : 'Messaggio mostrato nel form Elementor. I caratteri speciali verranno convertiti automaticamente.'}
                            </p>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
