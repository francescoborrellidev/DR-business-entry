export default function FieldCard({ label, type = 'text', value, onChange, placeholder, description, auto, disabled, children, min, max }) {
    const handleChange = (e) => {
        if (onChange) onChange(e.target.value);
    };

    return (
        <div className={`dr-be-field ${auto ? 'dr-be-field--auto' : ''} ${disabled ? 'dr-be-field--disabled' : ''}`}>
            <label className="dr-be-field-label">{label}</label>

            {type === 'textarea' ? (
                <textarea
                    className="dr-be-field-input dr-be-field-textarea"
                    value={value || ''}
                    onChange={handleChange}
                    placeholder={placeholder}
                    disabled={disabled || auto}
                    rows={4}
                />
            ) : children ? (
                children
            ) : (
                <input
                    type={type}
                    className="dr-be-field-input"
                    value={value || ''}
                    onChange={handleChange}
                    placeholder={placeholder}
                    disabled={disabled || auto}
                    min={min}
                    max={max}
                />
            )}

            {description && <p className="dr-be-field-desc">{description}</p>}
            {auto && <span className="dr-be-field-auto-badge">Generato automaticamente</span>}
        </div>
    );
}
