const SECTION_TITLES = {
    settings: 'Impostazioni',
    social: 'Social Networks',
    forms: 'Messaggi Form',
    email: 'Email Template Generator',
    languages: 'Gestione Lingue',
};

const SECTION_DESCRIPTIONS = {
    settings: 'Gestisci le informazioni aziendali per ogni lingua',
    social: 'Configura i profili social per ogni lingua',
    forms: 'Configura i messaggi del form Elementor',
    email: 'Genera template HTML professionali per le email',
    languages: 'Attiva o disattiva le lingue supportate',
};

export default function Header({
    currentSection,
    activeLanguages,
    supportedLanguages,
    currentLang,
    setCurrentLang,
    showLangSelector,
}) {
    return (
        <header className="dr-be-header">
            <div className="dr-be-header-info">
                <h1 className="dr-be-header-title">
                    {SECTION_TITLES[currentSection] || 'DR Business Entry'}
                </h1>
                <p className="dr-be-header-description">
                    {SECTION_DESCRIPTIONS[currentSection] || ''}
                </p>
            </div>

            {showLangSelector && supportedLanguages.length > 0 && (
                <div className="dr-be-lang-pills">
                    {supportedLanguages.map((lang) => {
                        const isActive = activeLanguages.includes(lang.code);
                        return (
                            <button
                                key={lang.code}
                                className={`dr-be-lang-pill ${currentLang === lang.code ? 'active' : ''} ${!isActive ? 'inactive' : ''}`}
                                onClick={() => setCurrentLang(lang.code)}
                                title={!isActive ? `${lang.name} — lingua non attiva` : lang.name}
                            >
                                <span className="dr-be-lang-flag">{lang.flag}</span>
                                <span className="dr-be-lang-name">{lang.name}</span>
                            </button>
                        );
                    })}
                </div>
            )}
        </header>
    );
}
