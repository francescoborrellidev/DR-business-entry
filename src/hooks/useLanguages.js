import { useState, useCallback } from '@wordpress/element';
import api from '../api';

/**
 * Custom hook — manages language toggle state
 */
export default function useLanguages(activeLanguages, onToggle) {
    const [toggling, setToggling] = useState(null);

    const toggle = useCallback(
        async (langCode, active) => {
            if (langCode === 'it' && !active) return; // Can't disable Italian
            setToggling(langCode);
            try {
                const res = await api.toggleLanguage(langCode, active);
                if (onToggle) onToggle(res.active_languages);
                return res;
            } finally {
                setToggling(null);
            }
        },
        [onToggle]
    );

    return { toggling, toggle };
}
