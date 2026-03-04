export default function SaveButton({ saving, onClick }) {
    return (
        <div className="dr-be-save-bar">
            <div className="dr-be-save-bar-inner">
                <span className="dr-be-save-bar-hint">Hai modifiche non salvate</span>
                <button
                    className="dr-be-btn dr-be-btn--save"
                    onClick={onClick}
                    disabled={saving}
                >
                    {saving ? (
                        <>
                            <span className="dr-be-btn-spinner" />
                            Salvataggio...
                        </>
                    ) : (
                        <>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            Salva Configurazione
                        </>
                    )}
                </button>
            </div>
        </div>
    );
}
