import { useState, useCallback } from '@wordpress/element';
import api from '../api';

export default function EmailTemplateGenerator({ activeLanguages, supportedLanguages, addToast }) {
    const [step, setStep] = useState(1);
    const [scanning, setScanning] = useState(false);
    const [forms, setForms] = useState([]);
    const [selectedForm, setSelectedForm] = useState(null);
    const [generating, setGenerating] = useState(false);
    const [generatedHtml, setGeneratedHtml] = useState('');
    const [templateType, setTemplateType] = useState('admin');
    const [langCode, setLangCode] = useState('it');
    const [colors, setColors] = useState({
        primary: '#3b82f6',
        header_bg: '#ffffff',
        footer_bg: '#111827',
        footer_text: '#ffffff',
    });
    const [logoUrl, setLogoUrl] = useState('');

    // Step 1: Scan forms
    const handleScan = useCallback(async () => {
        setScanning(true);
        try {
            const res = await api.scanForms();
            setForms(res.forms || []);
            if (res.forms.length > 0) {
                setStep(2);
                addToast(`Trovati ${res.count} form`, 'success');
            } else {
                addToast('Nessun form Elementor trovato', 'error');
            }
        } catch (err) {
            addToast(err.message || 'Errore scansione form', 'error');
        } finally {
            setScanning(false);
        }
    }, [addToast]);

    // Step 2: Select form
    const handleSelectForm = (form) => {
        setSelectedForm(form);
        setStep(3);
    };

    // Step 3: Generate
    const handleGenerate = useCallback(async () => {
        if (!selectedForm) return;
        setGenerating(true);
        try {
            const res = await api.generateTemplate({
                fields: selectedForm.fields,
                template_type: templateType,
                lang_code: langCode,
                form_name: selectedForm.form_name,
                logo_url: logoUrl,
                color_primary: colors.primary,
                color_header_bg: colors.header_bg,
                color_footer_bg: colors.footer_bg,
                color_footer_text: colors.footer_text,
            });
            setGeneratedHtml(res.html);
            setStep(4);
            addToast('Template generato con successo!', 'success');
        } catch (err) {
            addToast(err.message || 'Errore generazione template', 'error');
        } finally {
            setGenerating(false);
        }
    }, [selectedForm, templateType, langCode, logoUrl, colors, addToast]);

    // Copy to clipboard
    const handleCopy = async () => {
        try {
            await navigator.clipboard.writeText(generatedHtml);
            addToast('Template copiato negli appunti!', 'success');
        } catch {
            // Fallback
            const textarea = document.createElement('textarea');
            textarea.value = generatedHtml;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            addToast('Template copiato negli appunti!', 'success');
        }
    };

    return (
        <div className="dr-be-email-gen">
            {/* Steps indicator */}
            <div className="dr-be-steps">
                {[
                    { num: 1, label: 'Scansiona' },
                    { num: 2, label: 'Seleziona' },
                    { num: 3, label: 'Personalizza' },
                    { num: 4, label: 'Risultato' },
                ].map((s) => (
                    <div
                        key={s.num}
                        className={`dr-be-step ${step >= s.num ? 'active' : ''} ${step === s.num ? 'current' : ''}`}
                    >
                        <div className="dr-be-step-num">{s.num}</div>
                        <span className="dr-be-step-label">{s.label}</span>
                    </div>
                ))}
            </div>

            {/* Step 1: Scan */}
            {step === 1 && (
                <div className="dr-be-step-content">
                    <div className="dr-be-email-intro">
                        <h3>Scansiona Form Elementor</h3>
                        <p>
                            Scansiona il tuo sito per trovare tutti i form creati con Elementor.
                            Assicurati di avere almeno un form pubblicato.
                        </p>
                        <button
                            className="dr-be-btn dr-be-btn--primary dr-be-btn--lg"
                            onClick={handleScan}
                            disabled={scanning}
                        >
                            {scanning ? (
                                <>
                                    <span className="dr-be-btn-spinner" />
                                    Scansione in corso...
                                </>
                            ) : (
                                <>
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                        <circle cx="11" cy="11" r="8"/>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                    </svg>
                                    Scansiona Form
                                </>
                            )}
                        </button>
                    </div>
                </div>
            )}

            {/* Step 2: Select form */}
            {step === 2 && (
                <div className="dr-be-step-content">
                    <h3>Seleziona un Form</h3>
                    <p>Scegli il form per cui generare il template email.</p>
                    <div className="dr-be-form-list">
                        {forms.map((form, idx) => (
                            <button
                                key={idx}
                                className={`dr-be-form-item ${selectedForm === form ? 'selected' : ''}`}
                                onClick={() => handleSelectForm(form)}
                            >
                                <div className="dr-be-form-item-info">
                                    <strong>{form.form_name}</strong>
                                    <span>{form.post_title} ({form.post_type})</span>
                                </div>
                                <span className="dr-be-form-item-fields">
                                    {form.fields.length} campi
                                </span>
                            </button>
                        ))}
                    </div>
                    <button className="dr-be-btn dr-be-btn--ghost" onClick={() => setStep(1)}>
                        ← Torna indietro
                    </button>
                </div>
            )}

            {/* Step 3: Customize */}
            {step === 3 && selectedForm && (
                <div className="dr-be-step-content">
                    <h3>Personalizza Template</h3>
                    <p>Configura le opzioni del template per <strong>{selectedForm.form_name}</strong>.</p>

                    <div className="dr-be-customize-grid">
                        {/* Template type */}
                        <div className="dr-be-customize-section">
                            <label className="dr-be-field-label">Tipo Template</label>
                            <div className="dr-be-type-toggle">
                                <button
                                    className={`dr-be-type-btn ${templateType === 'admin' ? 'active' : ''}`}
                                    onClick={() => setTemplateType('admin')}
                                >
                                    <strong>Admin</strong>
                                    <span>Per chi riceve</span>
                                </button>
                                <button
                                    className={`dr-be-type-btn ${templateType === 'client' ? 'active' : ''}`}
                                    onClick={() => setTemplateType('client')}
                                >
                                    <strong>Cliente</strong>
                                    <span>Conferma invio</span>
                                </button>
                            </div>
                        </div>

                        {/* Language */}
                        <div className="dr-be-customize-section">
                            <label className="dr-be-field-label">Lingua</label>
                            <select
                                className="dr-be-field-input dr-be-field-select"
                                value={langCode}
                                onChange={(e) => setLangCode(e.target.value)}
                            >
                                {activeLanguages.map((code) => {
                                    const l = supportedLanguages.find((s) => s.code === code);
                                    return (
                                        <option key={code} value={code}>
                                            {l ? `${l.flag} ${l.name}` : code}
                                        </option>
                                    );
                                })}
                            </select>
                        </div>

                        {/* Logo URL */}
                        <div className="dr-be-customize-section">
                            <label className="dr-be-field-label">URL Logo (opzionale)</label>
                            <input
                                type="url"
                                className="dr-be-field-input"
                                value={logoUrl}
                                onChange={(e) => setLogoUrl(e.target.value)}
                                placeholder="https://example.com/logo.png"
                            />
                        </div>

                        {/* Colors */}
                        <div className="dr-be-customize-section">
                            <label className="dr-be-field-label">Colori</label>
                            <div className="dr-be-color-grid">
                                {[
                                    { key: 'primary', label: 'Primario' },
                                    { key: 'header_bg', label: 'Header BG' },
                                    { key: 'footer_bg', label: 'Footer BG' },
                                    { key: 'footer_text', label: 'Footer Testo' },
                                ].map((c) => (
                                    <div key={c.key} className="dr-be-color-picker">
                                        <input
                                            type="color"
                                            value={colors[c.key]}
                                            onChange={(e) =>
                                                setColors((prev) => ({ ...prev, [c.key]: e.target.value }))
                                            }
                                        />
                                        <span>{c.label}</span>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* Fields preview */}
                        <div className="dr-be-customize-section dr-be-customize-section--full">
                            <label className="dr-be-field-label">
                                Campi del form ({selectedForm.fields.length})
                            </label>
                            <div className="dr-be-fields-preview">
                                {selectedForm.fields.map((f, i) => (
                                    <div key={i} className="dr-be-field-preview-item">
                                        <span className="dr-be-field-preview-label">
                                            {f.field_label || f.custom_id}
                                        </span>
                                        <span className="dr-be-field-preview-type">{f.field_type}</span>
                                        {f.required === 'true' && (
                                            <span className="dr-be-field-preview-req">*</span>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>

                    <div className="dr-be-step-actions">
                        <button className="dr-be-btn dr-be-btn--ghost" onClick={() => setStep(2)}>
                            ← Indietro
                        </button>
                        <button
                            className="dr-be-btn dr-be-btn--primary dr-be-btn--lg"
                            onClick={handleGenerate}
                            disabled={generating}
                        >
                            {generating ? (
                                <>
                                    <span className="dr-be-btn-spinner" />
                                    Generazione...
                                </>
                            ) : (
                                'Genera Template'
                            )}
                        </button>
                    </div>
                </div>
            )}

            {/* Step 4: Result */}
            {step === 4 && (
                <div className="dr-be-step-content">
                    <h3>Template Generato</h3>
                    <p>Il tuo template HTML è pronto. Copialo e incollalo nella configurazione email di Elementor.</p>

                    <div className="dr-be-template-result">
                        <div className="dr-be-template-actions">
                            <button
                                className="dr-be-btn dr-be-btn--primary"
                                onClick={handleCopy}
                            >
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                                </svg>
                                Copia HTML
                            </button>
                            <button
                                className="dr-be-btn dr-be-btn--secondary"
                                onClick={() => { setStep(3); setGeneratedHtml(''); }}
                            >
                                Modifica Opzioni
                            </button>
                            <button
                                className="dr-be-btn dr-be-btn--ghost"
                                onClick={() => { setStep(1); setSelectedForm(null); setGeneratedHtml(''); setForms([]); }}
                            >
                                Ricomincia
                            </button>
                        </div>
                        <div className="dr-be-template-code">
                            <pre><code>{generatedHtml}</code></pre>
                        </div>
                    </div>

                    <div className="dr-be-info-card" style={{ marginTop: '24px' }}>
                        <div className="dr-be-info-icon">💡</div>
                        <div className="dr-be-info-content">
                            <strong>Come usare il template</strong>
                            <p>
                                In Elementor: Form → Azioni dopo l'invio → Email. Imposta "Tipo contenuto"
                                su <strong>HTML</strong>, poi incolla il template nell'area "Messaggio".
                            </p>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
