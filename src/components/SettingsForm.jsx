import FieldCard from './FieldCard';
import { DATA_FIELDS } from '../App';

const GROUP_META = {
    identity: { title: 'Identità', icon: '🏢', description: 'Nome, dominio e anno di creazione del sito' },
    contact: { title: 'Contatti', icon: '📞', description: 'Email, telefono, cellulare e WhatsApp' },
    address: { title: 'Indirizzo', icon: '📍', description: 'Indirizzo fisico e mappa' },
    legal: { title: 'Dati Legali', icon: '⚖️', description: 'P.IVA, REA, CIN e capitale sociale' },
};

const GROUPS = ['identity', 'contact', 'address', 'legal'];

export default function SettingsForm({ lang, settings, onChange }) {
    return (
        <div className="dr-be-settings-form">
            {/* Info accordion — dynamic copyright */}
            <div className="dr-be-info-card">
                <div className="dr-be-info-icon">💡</div>
                <div className="dr-be-info-content">
                    <strong>Copyright Dinamico</strong>
                    <p>
                        Usa lo shortcode <code>[dynamic_year]</code> nel footer per il copyright
                        automatico multilingua. Imposta l'anno di creazione qui sotto.
                    </p>
                </div>
            </div>

            {GROUPS.map((groupKey) => {
                const group = GROUP_META[groupKey];
                const fields = DATA_FIELDS.filter((f) => f.group === groupKey);

                return (
                    <section key={groupKey} className="dr-be-section">
                        <div className="dr-be-section-header">
                            <span className="dr-be-section-icon">{group.icon}</span>
                            <div>
                                <h2 className="dr-be-section-title">{group.title}</h2>
                                <p className="dr-be-section-desc">{group.description}</p>
                            </div>
                        </div>

                        <div className="dr-be-fields-grid">
                            {fields.map((field) => (
                                <FieldCard
                                    key={field.key}
                                    label={field.label}
                                    type={field.type}
                                    value={settings[field.key] || ''}
                                    onChange={(val) => onChange(lang, field.key, val)}
                                    placeholder={field.placeholder}
                                    description={field.description}
                                    auto={field.auto}
                                    min={field.min}
                                    max={field.max}
                                />
                            ))}
                        </div>
                    </section>
                );
            })}
        </div>
    );
}
