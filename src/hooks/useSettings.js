import { useState, useEffect, useCallback, useRef } from '@wordpress/element';
import api from '../api';

/**
 * Hardcoded language list — used as fallback if the API response
 * does not include supported_languages (e.g. on first load error).
 */
const FALLBACK_LANGUAGES = [
    { code: 'it', name: 'Italiano', flag: '\u{1F1EE}\u{1F1F9}' },
    { code: 'en', name: 'Inglese',  flag: '\u{1F1EC}\u{1F1E7}' },
    { code: 'es', name: 'Spagnolo', flag: '\u{1F1EA}\u{1F1F8}' },
    { code: 'fr', name: 'Francese', flag: '\u{1F1EB}\u{1F1F7}' },
    { code: 'de', name: 'Tedesco',  flag: '\u{1F1E9}\u{1F1EA}' },
];

/**
 * Custom hook — manages all settings state, loading, saving
 */
export default function useSettings() {
    const [settings, setSettings] = useState({});
    const [activeLanguages, setActiveLanguages] = useState(['it']);
    const [supportedLanguages, setSupportedLanguages] = useState(FALLBACK_LANGUAGES);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState(null);
    const [dirty, setDirty] = useState({});
    const dirtyRef = useRef({});

    // Keep ref in sync with state
    useEffect(() => {
        dirtyRef.current = dirty;
    }, [dirty]);

    // Load settings from API
    const fetchSettings = useCallback(async () => {
        setLoading(true);
        setError(null);
        try {
            const res = await api.getSettings();
            setSettings(res.settings || {});
            setActiveLanguages(res.active_languages || ['it']);
            setSupportedLanguages(
                res.supported_languages && res.supported_languages.length
                    ? res.supported_languages
                    : FALLBACK_LANGUAGES
            );
            setDirty({});
        } catch (err) {
            console.error('[DR Business Entry] Failed to load settings:', err);
            // Still use fallback languages so pills are visible
            setSupportedLanguages(FALLBACK_LANGUAGES);
            setError(err.message || 'Errore nel caricamento');
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        fetchSettings();
    }, [fetchSettings]);

    // Update a single field value (local state + mark dirty)
    const updateField = useCallback((lang, key, value) => {
        setSettings((prev) => ({
            ...prev,
            [lang]: { ...prev[lang], [key]: value },
        }));
        setDirty((prev) => ({
            ...prev,
            [lang]: { ...(prev[lang] || {}), [key]: true },
        }));
    }, []);

    // Save dirty fields for a specific language
    const saveLanguage = useCallback(
        async (lang) => {
            const currentDirty = dirtyRef.current[lang];
            if (!currentDirty || Object.keys(currentDirty).length === 0) {
                return { success: true, updated: 0 };
            }

            const langSettings = settings[lang] || {};
            const fields = {};
            for (const key of Object.keys(currentDirty)) {
                fields[key] = langSettings[key] ?? '';
            }

            setSaving(true);
            try {
                const res = await api.saveSettings(lang, fields);
                // Clear dirty flags for this language
                setDirty((prev) => {
                    const next = { ...prev };
                    delete next[lang];
                    return next;
                });
                return res;
            } catch (err) {
                throw err;
            } finally {
                setSaving(false);
            }
        },
        [settings]
    );

    // Save all dirty languages
    const saveAll = useCallback(async () => {
        const currentDirty = dirtyRef.current;
        const langs = Object.keys(currentDirty).filter(
            (l) => Object.keys(currentDirty[l] || {}).length > 0
        );

        if (langs.length === 0) {
            return { success: true, updated: 0 };
        }

        setSaving(true);
        setError(null);
        let totalUpdated = 0;

        try {
            for (const lang of langs) {
                const langSettings = settings[lang] || {};
                const fields = {};
                for (const key of Object.keys(currentDirty[lang])) {
                    fields[key] = langSettings[key] ?? '';
                }
                const res = await api.saveSettings(lang, fields);
                totalUpdated += res.updated || 0;
            }
            setDirty({});
            return { success: true, updated: totalUpdated };
        } catch (err) {
            setError(err.message || 'Errore durante il salvataggio');
            throw err;
        } finally {
            setSaving(false);
        }
    }, [settings]);

    const hasDirtyFields = Object.keys(dirty).some(
        (l) => Object.keys(dirty[l] || {}).length > 0
    );

    return {
        settings,
        activeLanguages,
        supportedLanguages,
        loading,
        saving,
        error,
        hasDirtyFields,
        updateField,
        saveLanguage,
        saveAll,
        refetch: fetchSettings,
    };
}
