export default function Toast({ toasts, onRemove }) {
    if (toasts.length === 0) return null;

    return (
        <div className="dr-be-toast-container">
            {toasts.map((toast) => (
                <div
                    key={toast.id}
                    className={`dr-be-toast dr-be-toast--${toast.type}`}
                    onClick={() => onRemove(toast.id)}
                >
                    <span className="dr-be-toast-icon">
                        {toast.type === 'success' ? (
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        ) : (
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="15" y1="9" x2="9" y2="15"/>
                                <line x1="9" y1="9" x2="15" y2="15"/>
                            </svg>
                        )}
                    </span>
                    <span className="dr-be-toast-msg">{toast.message}</span>
                    <button className="dr-be-toast-close" onClick={() => onRemove(toast.id)}>
                        ×
                    </button>
                </div>
            ))}
        </div>
    );
}
