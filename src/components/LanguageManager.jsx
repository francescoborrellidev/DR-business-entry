export default function LanguageManager({ activeLanguages, supportedLanguages, onToggle, toggling }) {
    return (
        <div className="dr-be-lang-manager">
            <div className="dr-be-info-card">
                <div className="dr-be-info-icon">🌐</div>
                <div className="dr-be-info-content">
                    <strong>Lingue</strong>
                    <p>
                        Attiva le lingue per cui desideri configurare i dati aziendali.
                        L'italiano è sempre attivo come lingua predefinita.
                    </p>
                </div>
            </div>

            <div className="dr-be-lang-grid">
                {supportedLanguages.map((lang) => {
                    const isActive = activeLanguages.includes(lang.code);
                    const isItalian = lang.code === 'it';
                    const isToggling = toggling === lang.code;

                    return (
                        <div
                            key={lang.code}
                            className={`dr-be-lang-card ${isActive ? 'active' : ''} ${isItalian ? 'default' : ''}`}
                        >
                            <div className="dr-be-lang-card-header">
                                <span className="dr-be-lang-card-flag">{lang.flag}</span>
                                <span className="dr-be-lang-card-name">{lang.name}</span>
                                {isItalian && <span className="dr-be-lang-badge">Predefinita</span>}
                            </div>

                            <div className="dr-be-lang-card-footer">
                                <span className={`dr-be-lang-status ${isActive ? 'on' : 'off'}`}>
                                    {isActive ? 'Attiva' : 'Disattivata'}
                                </span>
                                <button
                                    className={`dr-be-toggle ${isActive ? 'on' : 'off'}`}
                                    onClick={() => onToggle(lang.code, !isActive)}
                                    disabled={isItalian || isToggling}
                                    aria-label={`Toggle ${lang.name}`}
                                >
                                    <span className="dr-be-toggle-thumb">
                                        {isToggling && <span className="dr-be-btn-spinner" />}
                                    </span>
                                </button>
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
