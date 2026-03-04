import { useState, useEffect, useCallback } from '@wordpress/element';
import useSettings from './hooks/useSettings';
import useLanguages from './hooks/useLanguages';
import useToast from './hooks/useToast';
import Layout from './components/Layout';
import Toast from './components/Toast';

/**
 * Field definitions — mirrors PHP CBE_Data_Multilang_Admin
 */
export const DATA_FIELDS = [
    { key: 'nome_sito', label: 'Nome Sito', type: 'text', placeholder: 'Es: La Mia Azienda', group: 'identity', description: '' },
    { key: 'anno_creazione', label: 'Anno di Creazione', type: 'number', placeholder: 'Es: 2025', group: 'identity', description: 'Usato nello shortcode [dynamic_year] per il copyright', min: 1990, max: new Date().getFullYear() },
    { key: 'dominio', label: 'Dominio', type: 'text', placeholder: 'Es: https://www.example.com', group: 'identity', description: 'URL completo del sito (incluso https://)' },
    { key: 'email', label: 'Email', type: 'email', placeholder: 'Es: info@example.com', group: 'contact', description: 'Il link email includerà automaticamente il subject personalizzato' },
    { key: 'link_email', label: 'Link Email', type: 'url', placeholder: 'Generato automaticamente', group: 'contact', auto: true },
    { key: 'email_subject', label: 'Oggetto Email', type: 'text', placeholder: 'Nuova richiesta di contatto', group: 'contact', description: 'Oggetto predefinito per il link mailto' },
    { key: 'telefono', label: 'Telefono', type: 'text', placeholder: 'Es: 123 456 7890', group: 'contact', description: 'Il numero verrà automaticamente formattato con +39' },
    { key: 'link_telefono', label: 'Link Telefono', type: 'url', placeholder: 'Generato automaticamente', group: 'contact', auto: true },
    { key: 'cellulare', label: 'Cellulare', type: 'text', placeholder: 'Es: 123 456 7890', group: 'contact', description: '' },
    { key: 'link_cellulare', label: 'Link Cellulare', type: 'url', placeholder: 'Generato automaticamente', group: 'contact', auto: true },
    { key: 'whatsapp', label: 'WhatsApp', type: 'text', placeholder: 'Es: 123 456 7890', group: 'contact', description: 'Il link WhatsApp verrà generato automaticamente' },
    { key: 'link_whatsapp', label: 'Link WhatsApp', type: 'url', placeholder: 'Generato automaticamente', group: 'contact', auto: true },
    { key: 'indirizzo', label: 'Indirizzo', type: 'text', placeholder: '', group: 'address', description: '' },
    { key: 'link_indirizzo', label: 'Link Indirizzo', type: 'url', placeholder: '', group: 'address', description: '' },
    { key: 'iframe_mappa', label: 'Iframe Mappa', type: 'textarea', placeholder: 'Inserisci il codice iframe della mappa...', group: 'address', description: '' },
    { key: 'piva', label: 'P.IVA', type: 'text', placeholder: 'Es: 12345678901', group: 'legal', description: 'Partita IVA o Codice Fiscale dell\'azienda' },
    { key: 'rea', label: 'REA', type: 'text', placeholder: 'Es: MI-1234567', group: 'legal', description: 'Numero REA (Repertorio Economico Amministrativo)' },
    { key: 'cin', label: 'CIN', type: 'text', placeholder: 'Es: IT12345678901234567890', group: 'legal', description: 'Codice CIN per strutture ricettive' },
    { key: 'capitale_sociale', label: 'Capitale Sociale', type: 'text', placeholder: 'Es: € 10.000,00 i.v.', group: 'legal', description: '' },
    { key: 'privacy_policy_link', label: 'Link Privacy Policy', type: 'text', placeholder: '/privacy-policy/', group: 'legal', description: '' },
];

export const SOCIAL_NETWORKS = [
    { key: 'facebook', name: 'Facebook', icon: 'facebook', baseUrl: 'https://facebook.com/' },
    { key: 'instagram', name: 'Instagram', icon: 'instagram', baseUrl: 'https://instagram.com/' },
    { key: 'linkedin', name: 'LinkedIn', icon: 'linkedin', baseUrl: 'https://linkedin.com/company/' },
    { key: 'twitter', name: 'Twitter/X', icon: 'twitter', baseUrl: 'https://twitter.com/' },
    { key: 'pinterest', name: 'Pinterest', icon: 'pinterest', baseUrl: 'https://pinterest.com/' },
];

export const FORM_FIELDS = [
    { key: 'form_success_message', label: 'Messaggio di Successo' },
    { key: 'form_error_message', label: 'Errore del Form' },
    { key: 'form_server_error', label: 'Errore del Server' },
    { key: 'form_invalid', label: 'Form Invalido' },
    { key: 'form_privacy_message', label: 'Accettazione Privacy' },
];

/**
 * Auto-link generation utilities (mirrors admin.js logic)
 */
export function generateAutoLinks(langSettings) {
    const updated = { ...langSettings };

    // Email -> mailto link
    const email = langSettings.email || '';
    const subject = langSettings.email_subject || '';
    const dominio = langSettings.dominio || '';
    if (email) {
        const fullSubject = (subject + ' ' + dominio).trim();
        updated.link_email = 'mailto:' + email + '?subject=' + encodeURIComponent(fullSubject);
    }

    // Phone -> tel link
    const telefono = langSettings.telefono || '';
    if (telefono) {
        let clean = telefono.replace(/[^0-9+]/g, '');
        if (!clean.startsWith('+')) clean = '+39' + clean.replace(/^39/, '');
        updated.link_telefono = 'tel:' + clean;
    }

    // Cellulare -> tel link
    const cellulare = langSettings.cellulare || '';
    if (cellulare) {
        let clean = cellulare.replace(/[^0-9+]/g, '');
        if (!clean.startsWith('+')) clean = '+39' + clean.replace(/^39/, '');
        updated.link_cellulare = 'tel:' + clean;
    }

    // WhatsApp -> wa.me link
    const whatsapp = langSettings.whatsapp || '';
    if (whatsapp) {
        let clean = whatsapp.replace(/[^0-9+]/g, '');
        if (!clean.startsWith('+')) clean = '+39' + clean.replace(/^39/, '');
        let waUrl = 'https://wa.me/' + clean;
        if (dominio) {
            const domainName = dominio.replace(/^https?:\/\/(www\.)?/i, '').replace(/\/.*$/, '');
            waUrl += '?text=' + encodeURIComponent('richiesta inviata da www.' + domainName);
        }
        updated.link_whatsapp = waUrl;
    }

    return updated;
}

/**
 * Sections for sidebar navigation
 */
export const NAV_SECTIONS = [
    { id: 'settings', label: 'Impostazioni', icon: 'settings' },
    { id: 'social', label: 'Social', icon: 'share' },
    { id: 'forms', label: 'Form', icon: 'form' },
    { id: 'email', label: 'Email Template', icon: 'email' },
    { id: 'languages', label: 'Lingue', icon: 'language' },
];

export default function App() {
    const {
        settings,
        activeLanguages,
        supportedLanguages,
        loading,
        saving,
        error,
        hasDirtyFields,
        updateField,
        saveAll,
        refetch,
    } = useSettings();

    const { toasts, addToast, removeToast } = useToast();

    const [currentLang, setCurrentLang] = useState('it');
    const [currentSection, setCurrentSection] = useState('settings');

    // Update languages callback
    const handleLanguagesChanged = useCallback(
        (newActive) => {
            refetch();
            addToast('Lingua aggiornata con successo', 'success');
        },
        [refetch, addToast]
    );

    const { toggling, toggle } = useLanguages(activeLanguages, handleLanguagesChanged);

    // Handle auto-link generation when relevant fields change
    const handleFieldChange = useCallback(
        (lang, key, value) => {
            updateField(lang, key, value);

            // Auto-generate links when source fields change
            const autoTriggers = ['email', 'email_subject', 'dominio', 'telefono', 'cellulare', 'whatsapp'];
            if (autoTriggers.includes(key)) {
                // Build temporary settings with the new value to compute links
                const temp = { ...(settings[lang] || {}), [key]: value };
                const computed = generateAutoLinks(temp);

                const linkMap = {
                    email: 'link_email',
                    email_subject: 'link_email',
                    dominio: 'link_email',
                    telefono: 'link_telefono',
                    cellulare: 'link_cellulare',
                    whatsapp: 'link_whatsapp',
                };

                // Also regenerate all auto links affected by dominio change
                if (key === 'dominio') {
                    if (temp.email) updateField(lang, 'link_email', computed.link_email || '');
                    if (temp.whatsapp) updateField(lang, 'link_whatsapp', computed.link_whatsapp || '');
                } else {
                    const linkKey = linkMap[key];
                    if (linkKey && computed[linkKey]) {
                        updateField(lang, linkKey, computed[linkKey]);
                    }
                }
            }
        },
        [settings, updateField]
    );

    // Save handler
    const handleSave = useCallback(async () => {
        try {
            const res = await saveAll();
            addToast('Configurazione salvata con successo!', 'success');
        } catch (err) {
            addToast(err.message || 'Errore durante il salvataggio', 'error');
        }
    }, [saveAll, addToast]);

    // Keyboard shortcut: Cmd/Ctrl+S
    useEffect(() => {
        const handler = (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key === 's') {
                e.preventDefault();
                if (hasDirtyFields && !saving) handleSave();
            }
        };
        window.addEventListener('keydown', handler);
        return () => window.removeEventListener('keydown', handler);
    }, [handleSave, hasDirtyFields, saving]);

    return (
        <>
            <Layout
                settings={settings}
                activeLanguages={activeLanguages}
                supportedLanguages={supportedLanguages}
                currentLang={currentLang}
                setCurrentLang={setCurrentLang}
                currentSection={currentSection}
                setCurrentSection={setCurrentSection}
                loading={loading}
                saving={saving}
                hasDirtyFields={hasDirtyFields}
                onFieldChange={handleFieldChange}
                onSave={handleSave}
                onToggleLanguage={toggle}
                toggling={toggling}
                addToast={addToast}
            />
            <Toast toasts={toasts} onRemove={removeToast} />
        </>
    );
}
