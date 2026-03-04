import { NAV_SECTIONS } from '../App';
import Sidebar from './Sidebar';
import Header from './Header';
import SettingsForm from './SettingsForm';
import SocialForm from './SocialForm';
import FormMessages from './FormMessages';
import EmailTemplateGenerator from './EmailTemplateGenerator';
import LanguageManager from './LanguageManager';
import SaveButton from './SaveButton';

export default function Layout({
    settings,
    activeLanguages,
    supportedLanguages,
    currentLang,
    setCurrentLang,
    currentSection,
    setCurrentSection,
    loading,
    saving,
    hasDirtyFields,
    onFieldChange,
    onSave,
    onToggleLanguage,
    toggling,
    addToast,
}) {
    if (loading) {
        return (
            <div className="dr-be-app">
                <div className="dr-be-loading">
                    <div className="dr-be-loading-spinner" />
                    <p>Caricamento configurazione...</p>
                </div>
            </div>
        );
    }

    const langSettings = settings[currentLang] || {};
    const showLangSelector = currentSection !== 'languages' && currentSection !== 'email';

    return (
        <div className="dr-be-app">
            <Sidebar
                sections={NAV_SECTIONS}
                current={currentSection}
                onChange={setCurrentSection}
            />

            <div className="dr-be-main">
                <Header
                    currentSection={currentSection}
                    activeLanguages={activeLanguages}
                    supportedLanguages={supportedLanguages}
                    currentLang={currentLang}
                    setCurrentLang={setCurrentLang}
                    showLangSelector={showLangSelector}
                />

                <div className="dr-be-content">
                    {currentSection === 'settings' && (
                        <SettingsForm
                            lang={currentLang}
                            settings={langSettings}
                            onChange={onFieldChange}
                        />
                    )}

                    {currentSection === 'social' && (
                        <SocialForm
                            lang={currentLang}
                            settings={langSettings}
                            onChange={onFieldChange}
                        />
                    )}

                    {currentSection === 'forms' && (
                        <FormMessages
                            lang={currentLang}
                            settings={langSettings}
                            onChange={onFieldChange}
                            addToast={addToast}
                        />
                    )}

                    {currentSection === 'email' && (
                        <EmailTemplateGenerator
                            activeLanguages={activeLanguages}
                            supportedLanguages={supportedLanguages}
                            addToast={addToast}
                        />
                    )}

                    {currentSection === 'languages' && (
                        <LanguageManager
                            activeLanguages={activeLanguages}
                            supportedLanguages={supportedLanguages}
                            onToggle={onToggleLanguage}
                            toggling={toggling}
                        />
                    )}
                </div>

                {hasDirtyFields && currentSection !== 'languages' && currentSection !== 'email' && (
                    <SaveButton saving={saving} onClick={onSave} />
                )}
            </div>
        </div>
    );
}
