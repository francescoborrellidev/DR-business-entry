<?php

if (!defined('ABSPATH')) {
    exit;
}

class DR_BE_Multilang_Admin {
    private $options_group = 'dr_be_multilang_options';
    private $options_page = 'dr-business-entry-multilang';
    private $email_generator = null;
    private $pdr_instance = null;

    // Definizione delle lingue supportate
    private $languages = [
        'it' => ['name' => 'Italiano', 'flag' => '🇮🇹'],
        'en' => ['name' => 'Inglese', 'flag' => '🇬🇧'],
        'es' => ['name' => 'Spagnolo', 'flag' => '🇪🇸'],
        'fr' => ['name' => 'Francese', 'flag' => '🇫🇷'],
        'de' => ['name' => 'Tedesco', 'flag' => '🇩🇪']
    ];

    // Definizione dei campi dati
    private $data_fields = [
        'nome_sito' => 'Nome Sito',
        'anno_creazione' => 'Anno di Creazione Sito',
        'dominio' => 'Dominio',
        'indirizzo' => 'Indirizzo',
        'link_indirizzo' => 'Link Indirizzo',
        'iframe_mappa' => 'Iframe Mappa',
        'email' => 'Email',
        'link_email' => 'Link Email',
        'telefono' => 'Telefono',
        'link_telefono' => 'Link Telefono',
        'cellulare' => 'Cellulare',
        'link_cellulare' => 'Link Cellulare',
        'whatsapp' => 'WhatsApp',
        'link_whatsapp' => 'Link WhatsApp',
        'piva' => 'P.IVA',
        'rea' => 'REA',
        'cin' => 'CIN',
        'capitale_sociale' => 'Capitale Sociale',
        'privacy_policy_link' => 'Link Privacy Policy'
    ];

    // Definizione dei campi form Elementor
    private $form_fields = [
        'form_success_message' => 'Messaggio inviato con successo',
        'form_error_message' => 'Errore del form',
        'form_server_error' => 'Errore del Server',
        'form_invalid' => 'Form Invalido',
        'form_privacy_message' => 'Accettazione Privacy'
    ];

    // Definizione dei social networks
    private $social_networks = [
        'facebook' => ['name' => 'Facebook', 'icon' => 'fab fa-facebook', 'base_url' => 'https://facebook.com/'],
        'instagram' => ['name' => 'Instagram', 'icon' => 'fab fa-instagram', 'base_url' => 'https://instagram.com/'],
        'linkedin' => ['name' => 'LinkedIn', 'icon' => 'fab fa-linkedin', 'base_url' => 'https://linkedin.com/company/'],
        'twitter' => ['name' => 'Twitter/X', 'icon' => 'fab fa-x-twitter', 'base_url' => 'https://twitter.com/'],
        'pinterest' => ['name' => 'Pinterest', 'icon' => 'fab fa-pinterest', 'base_url' => 'https://pinterest.com/'],
    ];

    public function __construct() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        // Priority 20: after core has added the registered settings to the list.
        add_filter('allowed_options', [$this, 'keep_unsubmitted_options'], 20);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);
        add_action('wp_ajax_toggle_language', [$this, 'ajax_toggle_language']);
        add_action('admin_notices', [$this, 'admin_notices']);
        add_action('wp_ajax_dr_be_update_encoding', [$this, 'ajax_update_encoding']);

        // Registra gli shortcode per i form
        add_action('init', [$this, 'register_form_shortcodes']);

        // Inizializza il generatore di template email
        $this->init_email_template_generator();

        // Inizializza Polylang Domain Redirect
        $this->init_polylang_domain_redirect();
    }

    /**
     * Inizializza il generatore di template email
     */
    private function init_email_template_generator() {
        $generator_file = DR_BE_PATH . 'includes/admin/class-dr-be-email-template-generator.php';
        if (file_exists($generator_file)) {
            require_once $generator_file;
            $this->email_generator = new DR_BE_Email_Template_Generator($this);
        }
    }

    /**
     * Inizializza Polylang Domain Redirect
     */
    private function init_polylang_domain_redirect() {
        $pdr_file = DR_BE_PATH . 'includes/admin/class-dr-be-polylang-domain-redirect.php';
        if (file_exists($pdr_file)) {
            require_once $pdr_file;
            $this->pdr_instance = new DR_BE_Polylang_Domain_Redirect();
            add_action('admin_enqueue_scripts', [$this->pdr_instance, 'enqueue_assets']);
            add_action('admin_notices', [$this->pdr_instance, 'maybe_show_polylang_notice']);
        }
    }

    public function add_admin_menu() {
        // Menu principale
        add_menu_page(
            __('DR Business Entry', 'dr-business-entry'),
            __('DR Business Entry', 'dr-business-entry'),
            'manage_options',
            $this->options_page,
            [$this, 'render_settings_page'],
            'dashicons-admin-site-alt3',
            30
        );

        // Submenu: Impostazioni (stesso della pagina principale)
        add_submenu_page(
            $this->options_page,
            __('Impostazioni', 'dr-business-entry'),
            __('Impostazioni', 'dr-business-entry'),
            'manage_options',
            $this->options_page,
            [$this, 'render_settings_page']
        );

        // Submenu: Genera Template Email
        add_submenu_page(
            $this->options_page,
            __('Genera Template Email', 'dr-business-entry'),
            __('Genera Template Email', 'dr-business-entry'),
            'manage_options',
            'dr-be-email-template-generator',
            [$this, 'render_email_template_page']
        );

        // Submenu: Domain Redirect
        add_submenu_page(
            $this->options_page,
            __('Domain Redirect', 'dr-business-entry'),
            __('Domain Redirect', 'dr-business-entry'),
            'manage_options',
            'dr-be-polylang-domain-redirect',
            [$this, 'render_domain_redirect_page']
        );
    }

    public function enqueue_admin_scripts($hook) {
        // Verifica che siamo nella pagina corretta (principale, email template generator o domain redirect)
        if (strpos($hook, $this->options_page) === false && strpos($hook, 'dr-be-email-template-generator') === false && strpos($hook, 'dr-be-polylang-domain-redirect') === false) {
            return;
        }

        // Enqueue Font Awesome
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css',
            [],
            '6.5.1'
        );

        // Enqueue admin CSS
        wp_enqueue_style(
            'dr-business-entry-admin',
            DR_BE_URL . 'assets/css/admin.css',
            ['font-awesome'],
            DR_BE_VERSION
        );

        // Enqueue admin JS
        wp_enqueue_script(
            'dr-business-entry-admin',
            DR_BE_URL . 'assets/js/admin.js',
            ['jquery'],
            DR_BE_VERSION,
            true
        );

        // Localize script per AJAX
        wp_localize_script('dr-business-entry-admin', 'drBeData', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dr_be_nonce'),
            'strings' => [
                'saving' => __('Salvataggio in corso...', 'dr-business-entry'),
                'saved' => __('Configurazione salvata!', 'dr-business-entry'),
                'error' => __('Errore durante il salvataggio', 'dr-business-entry')
            ]
        ]);
    }

    public function register_settings() {
        // Registra le lingue attive
        register_setting(
            $this->options_group,
            'dr_be_active_languages',
            [
                'type' => 'array',
                'default' => ['it'],
                'sanitize_callback' => [$this, 'sanitize_active_languages']
            ]
        );

        // Registra tutti i campi per ogni lingua
        foreach ($this->languages as $lang_code => $lang_data) {
            foreach ($this->data_fields as $field_key => $field_title) {
                register_setting(
                    $this->options_group,
                    "udet_{$lang_code}_{$field_key}",
                    [
                        'type' => 'string',
                        'sanitize_callback' => [$this, 'sanitize_field_value']
                    ]
                );
            }

            // Registra i social per ogni lingua
            foreach ($this->social_networks as $social_key => $social_data) {
                register_setting(
                    $this->options_group,
                    "udet_{$lang_code}_social_{$social_key}",
                    [
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_text_field'
                    ]
                );
            }

            // Registra i campi form Elementor per ogni lingua
            foreach ($this->form_fields as $field_key => $field_title) {
                register_setting(
                    $this->options_group,
                    "udet_{$lang_code}_{$field_key}",
                    [
                        'type' => 'string',
                        'default' => $this->get_default_form_message($lang_code, $field_key),
                        'sanitize_callback' => [$this, 'sanitize_form_field']
                    ]
                );
            }

            // Registra email subject per ogni lingua (per generazione automatica link)
            register_setting(
                $this->options_group,
                "udet_{$lang_code}_email_subject",
                [
                    'type' => 'string',
                    'default' => $this->get_default_email_subject($lang_code),
                    'sanitize_callback' => 'sanitize_text_field'
                ]
            );
        }
    }

    /**
     * options.php saves every registered option, writing null for the ones missing
     * from the form: without this, the data of inactive languages is erased.
     */
    public function keep_unsubmitted_options($allowed) {
        if (($_POST['option_page'] ?? '') === $this->options_group && isset($allowed[$this->options_group])) {
            $allowed[$this->options_group] = array_filter($allowed[$this->options_group], function ($name) {
                return isset($_POST[$name]);
            });
        }

        return $allowed;
    }

    public function sanitize_field_value($value) {
        if (empty($value)) {
            return '';
        }

        // Per textarea (iframe_mappa) mantieni HTML
        if (strpos($value, '<iframe') !== false) {
            return wp_kses($value, [
                'iframe' => [
                    'src' => true,
                    'width' => true,
                    'height' => true,
                    'frameborder' => true,
                    'allowfullscreen' => true,
                    'style' => true,
                    'class' => true
                ]
            ]);
        }

        // sanitize_text_field() strips %XX sequences, which breaks encoded links.
        if (preg_match('#^\s*(https?://|mailto:|tel:)#i', $value)) {
            return esc_url_raw(trim($value));
        }

        return sanitize_text_field($value);
    }

    public function sanitize_active_languages($languages) {
        // Handle both array and comma-separated string formats
        if (is_string($languages)) {
            $languages = explode(',', $languages);
        }

        if (!is_array($languages)) {
            return ['it'];
        }

        // Clean and validate languages
        $languages = array_map('trim', $languages);
        $valid_languages = array_keys($this->languages);
        $sanitized = array_filter($languages, function($lang) use ($valid_languages) {
            return in_array($lang, $valid_languages);
        });

        // Assicurati che l'italiano sia sempre presente
        if (!in_array('it', $sanitized)) {
            $sanitized[] = 'it';
        }

        // Initialize missing email subjects for newly activated languages
        $this->initialize_missing_email_subjects($sanitized);

        return array_values($sanitized);
    }

    /**
     * Initialize missing email subjects for activated languages
     */
    private function initialize_missing_email_subjects($active_languages) {
        foreach ($active_languages as $lang_code) {
            $email_subject_key = "udet_{$lang_code}_email_subject";
            $current_subject = get_option($email_subject_key, '');

            // If email subject is empty, initialize with default
            if (empty($current_subject)) {
                $default_subject = $this->get_default_email_subject($lang_code);
                update_option($email_subject_key, $default_subject);
                error_log("DR Business Entry: Initialized email subject for {$lang_code}: {$default_subject}");
            }
        }
    }

    public function admin_notices() {
        // Mostra notice dopo il salvataggio
        if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
            echo '<div class="notice notice-success is-dismissible"><p>' .
                 __('Configurazione DR Business Entry salvata con successo!', 'dr-business-entry') .
                 '</p></div>';
        }
    }

    public function ajax_toggle_language() {
        check_ajax_referer('dr_be_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }

        $lang_code = sanitize_text_field($_POST['lang_code'] ?? '');
        $active = ($_POST['active'] ?? 'false') === 'true';

        if (empty($lang_code) || !isset($this->languages[$lang_code])) {
            wp_send_json_error('Lingua non valida');
        }

        $active_languages = get_option('dr_be_active_languages', ['it']);

        if ($active && !in_array($lang_code, $active_languages)) {
            $active_languages[] = $lang_code;
        } elseif (!$active && in_array($lang_code, $active_languages)) {
            $active_languages = array_diff($active_languages, [$lang_code]);
        }

        // Assicurati che almeno l'italiano rimanga attivo
        if (empty($active_languages) || !in_array('it', $active_languages)) {
            $active_languages[] = 'it';
        }

        update_option('dr_be_active_languages', array_values($active_languages));

        wp_send_json_success([
            'active_languages' => array_values($active_languages),
            'message' => __('Lingua aggiornata con successo', 'dr-business-entry')
        ]);
    }

    public function ajax_update_encoding() {
        check_ajax_referer('dr_be_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }

        $updated_count = $this->update_form_messages_encoding();

        wp_send_json_success([
            'message' => sprintf('Aggiornati %d messaggi con il nuovo encoding HTML', $updated_count),
            'count' => $updated_count
        ]);
    }

    /**
     * Aggiorna l'encoding dei messaggi del form esistenti
     */
    private function update_form_messages_encoding() {
        $languages = ['it', 'en', 'es', 'fr', 'de'];
        $form_fields = ['form_success_message', 'form_error_message', 'form_server_error', 'form_invalid', 'form_privacy_message'];
        $updated_count = 0;

        $special_chars = [
            'à' => '&agrave;', 'á' => '&aacute;', 'è' => '&egrave;', 'é' => '&eacute;',
            'ì' => '&igrave;', 'í' => '&iacute;', 'ò' => '&ograve;', 'ó' => '&oacute;',
            'ù' => '&ugrave;', 'ú' => '&uacute;', 'ç' => '&ccedil;', 'ñ' => '&ntilde;',
            'ü' => '&uuml;', 'ä' => '&auml;', 'ö' => '&ouml;', 'ß' => '&szlig;',
            'À' => '&Agrave;', 'Á' => '&Aacute;', 'È' => '&Egrave;', 'É' => '&Eacute;',
            'Ì' => '&Igrave;', 'Í' => '&Iacute;', 'Ò' => '&Ograve;', 'Ó' => '&Oacute;',
            'Ù' => '&Ugrave;', 'Ú' => '&Uacute;', 'Ç' => '&Ccedil;', 'Ñ' => '&Ntilde;',
            'Ü' => '&Uuml;', 'Ä' => '&Auml;', 'Ö' => '&Ouml;'
        ];

        foreach ($languages as $lang_code) {
            foreach ($form_fields as $field_key) {
                $option_name = "udet_{$lang_code}_{$field_key}";
                $current_value = get_option($option_name, '');

                if (!empty($current_value)) {
                    // Controlla se il valore contiene già entità HTML
                    if (strpos($current_value, '&') === false) {
                        // Converti solo se non contiene già entità
                        $updated_value = str_replace(array_keys($special_chars), array_values($special_chars), $current_value);

                        if ($updated_value !== $current_value) {
                            update_option($option_name, $updated_value);
                            $updated_count++;
                        }
                    }
                }
            }
        }

        return $updated_count;
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Non hai i permessi sufficienti per accedere a questa pagina.'));
        }

        // Force initialization of missing email subjects on every page load
        $this->ensure_all_email_subjects_initialized();

        $active_languages = get_option('dr_be_active_languages', ['it']);

        // Assicurati che ci sia almeno l'italiano
        if (empty($active_languages) || !in_array('it', $active_languages)) {
            $active_languages = ['it'];
            update_option('dr_be_active_languages', $active_languages);
        }
        ?>

        <div class="wrap dr-business-entry-admin-wrap">
            <div class="dr-business-entry-header">
                <span class="dr-business-entry-eyebrow"><?php _e('Business data control panel', 'dr-business-entry'); ?></span>
                <h1 class="dr-business-entry-title">
                    <span class="dr-business-entry-monogram" aria-hidden="true">DR</span>
                    <?php _e('Business Entry', 'dr-business-entry'); ?>
                </h1>
                <p class="dr-business-entry-subtitle">
                    <?php _e('Un unico spazio per dati aziendali, lingue e integrazioni Elementor.', 'dr-business-entry'); ?>
                </p>
                <a class="dr-business-entry-author" href="https://www.francescoborrelli.dev" target="_blank" rel="noopener noreferrer">
                    <?php _e('Sviluppato da Francesco Borrelli', 'dr-business-entry'); ?> <span aria-hidden="true">&nearr;</span>
                </a>
            </div>

            <!-- Specchietto informativo per lo shortcode -->
            <div class="dr-be-accordion">
                <div class="accordion-header" data-target="copyright-info">
                    <h3><i class="fas fa-info-circle"></i> 📝 Importante: Copyright Dinamico</h3>
                    <i class="fas fa-chevron-down accordion-icon"></i>
                </div>
                <div class="accordion-content" id="copyright-info">
                    <p><strong>Ricorda:</strong> Nel footer del tuo sito inserisci lo shortcode <code>[dynamic_year]</code> per visualizzare la data dinamica con il copyright che si traduce automaticamente in tutte le lingue supportate.</p>
                    <p><strong>Output esempio:</strong> Nome Sito - Copyright © 2024 - 2025 - Tutti i diritti riservati. Siti Internet by Francesco Borrelli</p>
                    <p><em>Imposta l'anno di creazione nel campo qui sotto per personalizzare il copyright.</em></p>
                </div>
            </div>

            <!-- Info box per encoding HTML -->
            <div class="dr-be-accordion">
                <div class="accordion-header" data-target="encoding-info">
                    <h3><i class="fas fa-code"></i> 🔧 Encoding HTML per Caratteri Speciali</h3>
                    <i class="fas fa-chevron-down accordion-icon"></i>
                </div>
                <div class="accordion-content" id="encoding-info">
                    <p><strong>Novità:</strong> I caratteri speciali (à, è, ì, ò, ù, ecc.) vengono ora automaticamente convertiti in entità HTML per garantire la corretta visualizzazione in Elementor.</p>
                    <p><strong>Cosa significa?</strong> I messaggi del form saranno sempre visualizzati correttamente, senza errori di encoding nei browser.</p>
                    <button type="button" id="update-encoding-btn" class="button button-secondary">
                        <i class="fas fa-sync-alt"></i> Aggiorna Encoding Messaggi Esistenti
                    </button>
                    <span id="encoding-status" style="margin-left: 10px; font-weight: bold;"></span>
                </div>
            </div>

            <!-- Info box per gli shortcode -->
            <div class="dr-be-accordion">
                <div class="accordion-header" data-target="shortcode-info">
                    <h3><i class="fas fa-brackets-curly"></i> 📝 Shortcode per Form Elementor</h3>
                    <i class="fas fa-chevron-down accordion-icon"></i>
                </div>
                <div class="accordion-content" id="shortcode-info">
                    <p><strong>Problema risolto:</strong> I campi di testo nei form di Elementor non supportano i Dynamic Tags. Ora puoi usare questi shortcode!</p>

                    <div style="margin: 15px 0;">
                        <h4 style="margin: 10px 0 5px 0; color: #10b981;">🔒 Per l'accettazione Privacy/GDPR:</h4>
                        <code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; color: #1e40af;">[dr_be_privacy_text]</code>
                        <p style="margin: 5px 0; font-size: 13px; color: #64748b;">Usa questo shortcode nel campo di testo dell'accettazione privacy nei form di Elementor</p>
                    </div>

                    <div style="margin: 15px 0;">
                        <h4 style="margin: 10px 0 5px 0; color: #10b981;">💬 Per i messaggi del form:</h4>
                        <code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; color: #1e40af;">[dr_be_form_message type="success"]</code><br>
                        <code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; color: #1e40af;">[dr_be_form_message type="error"]</code><br>
                        <code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; color: #1e40af;">[dr_be_form_message type="server_error"]</code><br>
                        <code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; color: #1e40af;">[dr_be_form_message type="invalid"]</code>
                    </div>

                    <div style="margin: 15px 0;">
                        <h4 style="margin: 10px 0 5px 0; color: #10b981;">🌐 Con lingua specifica:</h4>
                        <code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; color: #1e40af;">[dr_be_privacy_text lang="en"]</code><br>
                        <code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; color: #1e40af;">[dr_be_form_message type="success" lang="fr"]</code>
                        <p style="margin: 5px 0; font-size: 13px; color: #64748b;">Gli shortcode rilevano automaticamente la lingua corrente (Polylang/WPML)</p>
                    </div>

                    <div style="background: #fef3c7; border: 1px solid #f59e0b; border-radius: 6px; padding: 10px; margin-top: 15px;">
                        <p style="margin: 0; font-size: 13px;"><strong>💡 Come usare:</strong> Copia e incolla questi shortcode nei campi di testo dei tuoi form di Elementor al posto dei Dynamic Tags non supportati.</p>
                    </div>
                </div>
            </div>

            <div class="dr-business-entry-content">
                <!-- Language Toggle Section -->
                <div class="dr-be-language-section">
                    <div class="section-header">
                        <h2><i class="fas fa-language"></i> <?php _e('Lingue Attive', 'dr-business-entry'); ?></h2>
                        <p><?php _e('Seleziona le lingue che vuoi utilizzare per il tuo sito', 'dr-business-entry'); ?></p>
                    </div>

                    <div class="language-toggle-grid">
                        <?php foreach ($this->languages as $lang_code => $lang_data): ?>
                            <div class="language-card" data-lang="<?php echo esc_attr($lang_code); ?>">
                                <input type="checkbox"
                                       id="lang_<?php echo esc_attr($lang_code); ?>"
                                       value="<?php echo esc_attr($lang_code); ?>"
                                       <?php checked(in_array($lang_code, $active_languages)); ?>
                                       <?php disabled($lang_code === 'it'); ?>
                                       class="language-checkbox">
                                <label for="lang_<?php echo esc_attr($lang_code); ?>" class="language-label">
                                    <div class="language-info">
                                        <span class="language-flag"><?php echo $lang_data['flag']; ?></span>
                                        <span class="language-name"><?php echo esc_html($lang_data['name']); ?></span>
                                    </div>
                                    <?php if ($lang_code === 'it'): ?>
                                        <span class="language-badge"><?php _e('Predefinito', 'dr-business-entry'); ?></span>
                                    <?php endif; ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Tabs Section -->
                <div class="dr-be-tabs-section">
                    <div class="tabs-nav">
                        <?php foreach ($active_languages as $index => $lang_code): ?>
                            <?php if (isset($this->languages[$lang_code])): ?>
                                <button class="tab-button <?php echo $index === 0 ? 'active' : ''; ?>"
                                        data-tab="<?php echo esc_attr($lang_code); ?>">
                                    <span class="tab-flag"><?php echo $this->languages[$lang_code]['flag']; ?></span>
                                    <span class="tab-name"><?php echo esc_html($this->languages[$lang_code]['name']); ?></span>
                                </button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <form method="post" action="options.php" class="dr-business-entry-form">
                        <?php
                        settings_fields($this->options_group);
                        wp_nonce_field('dr_be_save', 'dr_be_nonce_field');

                        // IMPORTANT: Include active languages in form to preserve them
                        echo '<input type="hidden" name="dr_be_active_languages" value="' . esc_attr(implode(',', $active_languages)) . '">';
                        ?>

                        <!-- Tab Content -->
                        <?php foreach ($active_languages as $index => $lang_code): ?>
                            <?php if (isset($this->languages[$lang_code])): ?>
                                <div class="tab-content <?php echo $index === 0 ? 'active' : ''; ?>"
                                     id="tab-<?php echo esc_attr($lang_code); ?>">

                                    <div class="form-section">
                                        <div class="section-header">
                                            <h3><i class="fas fa-info-circle"></i> <?php _e('Informazioni Generali', 'dr-business-entry'); ?></h3>
                                        </div>
                                        <div class="form-grid">
                                            <?php $this->render_data_fields($lang_code); ?>
                                        </div>
                                    </div>

                                    <div class="form-section">
                                        <div class="section-header">
                                            <h3><i class="fas fa-share-alt"></i> <?php _e('Social Networks', 'dr-business-entry'); ?></h3>
                                        </div>
                                        <div class="form-grid">
                                            <?php $this->render_social_fields($lang_code); ?>
                                        </div>
                                    </div>

                                    <div class="form-section">
                                        <div class="section-header">
                                            <h3><i class="fas fa-list-ul"></i> <?php _e('Impostazioni Form', 'dr-business-entry'); ?></h3>
                                        </div>
                                        <div class="form-grid">
                                            <?php $this->render_form_settings($lang_code); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <div class="submit-section">
                            <button type="submit" class="dr-be-save-button">
                                <i class="fas fa-save"></i>
                                <?php _e('Salva Configurazione', 'dr-business-entry'); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_data_fields($lang_code) {
        foreach ($this->data_fields as $field_key => $field_title) {
            $option_name = "udet_{$lang_code}_{$field_key}";
            $value = get_option($option_name, '');

            $field_type = 'text';
            $field_class = 'form-field';

            if ($field_key === 'iframe_mappa') {
                $field_type = 'textarea';
                $field_class .= ' textarea-field';
            } elseif (strpos($field_key, 'link_') === 0) {
                $field_type = 'url';
                $field_class .= ' url-field';
            } elseif ($field_key === 'email') {
                $field_type = 'email';
                $field_class .= ' email-field';
            } elseif ($field_key === 'anno_creazione') {
                $field_type = 'number';
                $field_class .= ' year-field important-field';
            }

            echo '<div class="' . esc_attr($field_class) . '">';
            printf('<label for="%s" class="field-label">%s</label>',
                   esc_attr($option_name),
                   esc_html($field_title));

            if ($field_type === 'textarea') {
                printf(
                    '<textarea id="%s" name="%s" rows="4" class="field-input" placeholder="%s">%s</textarea>',
                    esc_attr($option_name),
                    esc_attr($option_name),
                    esc_attr__('Inserisci il codice iframe della mappa...', 'dr-business-entry'),
                    esc_textarea($value)
                );
            } else {
                $placeholder = '';
                switch ($field_key) {
                    case 'nome_sito':
                        $placeholder = __('Es: La Mia Azienda', 'dr-business-entry');
                        break;
                    case 'dominio':
                        $placeholder = __('Es: https://www.example.com', 'dr-business-entry');
                        break;
                    case 'anno_creazione':
                        $placeholder = __('Es: 2025', 'dr-business-entry');
                        break;
                    case 'email':
                        $placeholder = __('Es: info@example.com', 'dr-business-entry');
                        break;
                    case 'telefono':
                    case 'cellulare':
                        $placeholder = __('Es: 123 456 7890', 'dr-business-entry');
                        break;
                    case 'whatsapp':
                        $placeholder = __('Es: 123 456 7890', 'dr-business-entry');
                        break;
                    case 'piva':
                        $placeholder = __('Es: 12345678901', 'dr-business-entry');
                        break;
                    case 'rea':
                        $placeholder = __('Es: MI-1234567', 'dr-business-entry');
                        break;
                    case 'cin':
                        $placeholder = __('Es: IT12345678901234567890', 'dr-business-entry');
                        break;
                    case 'capitale_sociale':
                        $placeholder = __('Es: € 10.000,00 i.v.', 'dr-business-entry');
                        break;
                }

                // Attributi speciali per il campo anno
                $extra_attrs = '';
                if ($field_key === 'anno_creazione') {
                    $current_year = date('Y');
                    $extra_attrs = ' min="1990" max="' . $current_year . '"';
                }

                printf(
                    '<input type="%s" id="%s" name="%s" value="%s" class="field-input" placeholder="%s"%s>',
                    esc_attr($field_type),
                    esc_attr($option_name),
                    esc_attr($option_name),
                    esc_attr($value),
                    esc_attr($placeholder),
                    $extra_attrs
                );
            }

            // Aggiungi descrizioni specifiche
            $description = '';
            switch ($field_key) {
                case 'telefono':
                case 'cellulare':
                    $description = __('Il numero verrà automaticamente formattato con +39', 'dr-business-entry');
                    break;
                case 'whatsapp':
                    $description = __('Il link WhatsApp verrà generato automaticamente', 'dr-business-entry');
                    break;
                case 'email':
                    $description = __('Il link email includerà automaticamente il subject personalizzato', 'dr-business-entry');
                    break;
                case 'dominio':
                    $description = __('Inserisci solo il dominio (es: sito.com o www.sito.com)', 'dr-business-entry');
                    break;
                case 'anno_creazione':
                    $description = __('Anno di creazione del sito. Usato nello shortcode [dynamic_year] per il copyright', 'dr-business-entry');
                    break;
                case 'piva':
                    $description = __('Partita IVA o Codice Fiscale dell\'azienda', 'dr-business-entry');
                    break;
                case 'rea':
                    $description = __('Numero REA (Repertorio Economico Amministrativo)', 'dr-business-entry');
                    break;
                case 'cin':
                    $description = __('Codice CIN per strutture ricettive (Codice Identificativo Nazionale)', 'dr-business-entry');
                    break;
                case 'capitale_sociale':
                    $description = __('Capitale sociale dell\'azienda (es: € 10.000,00 i.v.)', 'dr-business-entry');
                    break;
            }

            if (!empty($description)) {
                printf('<p class="field-description">%s</p>', esc_html($description));
            }

            echo '</div>';
        }
    }

    private function render_social_fields($lang_code) {
        foreach ($this->social_networks as $social_key => $social_data) {
            $option_name = "udet_{$lang_code}_social_{$social_key}";
            $value = get_option($option_name, '');

            echo '<div class="form-field social-field">';
            printf(
                '<label for="%s" class="field-label social-label">
                    <i class="%s"></i> %s
                </label>',
                esc_attr($option_name),
                esc_attr($social_data['icon']),
                esc_html($social_data['name'])
            );
            printf(
                '<input type="text" id="%s" name="%s" value="%s" class="field-input" placeholder="%s">',
                esc_attr($option_name),
                esc_attr($option_name),
                esc_attr($value),
                esc_attr__('username o URL completo', 'dr-business-entry')
            );
            printf(
                '<p class="field-description">Inserisci solo lo <strong>username</strong> (es: "mioprofilo") oppure l\'<strong>URL completo</strong> (es: "%smioprofilo")</p>',
                esc_html($social_data['base_url'])
            );
            echo '</div>';
        }
    }

    private function render_form_settings($lang_code) {
        // Aggiungi un campo nascosto per l'email subject (usato solo per auto-generazione link)
        $email_subject_option = "udet_{$lang_code}_email_subject";
        $email_subject_value = get_option($email_subject_option, $this->get_default_email_subject($lang_code));
        echo '<input type="hidden" name="' . esc_attr($email_subject_option) . '" value="' . esc_attr($email_subject_value) . '">';

        foreach ($this->form_fields as $field_key => $field_title) {
            $option_name = "udet_{$lang_code}_{$field_key}";
            $default_message = $this->get_default_form_message($lang_code, $field_key);
            $value = get_option($option_name, $default_message);

            // Decodifica le entità HTML per la visualizzazione nell'admin
            $display_value = html_entity_decode($value, ENT_QUOTES, 'UTF-8');

            echo '<div class="form-field">';
            printf('<label for="%s" class="field-label">%s</label>',
                   esc_attr($option_name),
                   esc_html($field_title));
            printf(
                '<textarea id="%s" name="%s" rows="2" class="field-input" placeholder="%s">%s</textarea>',
                esc_attr($option_name),
                esc_attr($option_name),
                esc_attr(html_entity_decode($default_message, ENT_QUOTES, 'UTF-8')),
                esc_textarea($display_value)
            );

            // Descrizione specifica per il campo privacy
            if ($field_key === 'form_privacy_message') {
                echo '<p class="field-description">' .
                     __('Testo per l\'accettazione privacy/cookies nel form. Include già il link "privacy-policy" modificabile. I caratteri speciali verranno automaticamente convertiti in entità HTML.', 'dr-business-entry') .
                     '</p>';
            } else {
                echo '<p class="field-description">' .
                     __('Messaggio che verrà mostrato nel form di Elementor. I caratteri speciali verranno automaticamente convertiti in entità HTML.', 'dr-business-entry') .
                     '</p>';
            }
            echo '</div>';
        }
    }

    // Metodi getter per altre classi
    public function get_languages() {
        return $this->languages;
    }

    public function get_data_fields() {
        return $this->data_fields;
    }

    public function get_social_networks() {
        return $this->social_networks;
    }

    public function get_form_fields() {
        return $this->form_fields;
    }

    private function get_default_form_message($lang_code, $field_key) {
        // Get privacy policy link for the current language
        $privacy_link = $this->get_default_privacy_link($lang_code);

        $messages = [
            'it' => [
                'form_success_message' => 'La tua richiesta &egrave; stata inviata con successo.',
                'form_error_message' => 'La tua richiesta non &egrave; andata a buon fine a causa di un errore.',
                'form_server_error' => 'La tua richiesta non &egrave; andata a buon fine a causa di un errore del server.',
                'form_invalid' => 'La tua richiesta non &egrave; andata a buon fine perch&eacute; il modulo non &egrave; valido.',
                'form_privacy_message' => 'Dichiaro di avere letto e compreso l\'informativa sulla <a href="' . $privacy_link . '" target="_blank">Privacy</a> ai sensi degli artt. 13 e 14 del Regolamento UE 2016/679 *'
            ],
            'en' => [
                'form_success_message' => 'Your request has been sent successfully.',
                'form_error_message' => 'Your request failed due to an error.',
                'form_server_error' => 'Your request failed due to a server error.',
                'form_invalid' => 'Your request failed because the form is invalid.',
                'form_privacy_message' => 'I declare that I have read and understood the <a href="' . $privacy_link . '" target="_blank">Privacy Policy</a> in accordance with articles 13 and 14 of EU Regulation 2016/679 *'
            ],
            'es' => [
                'form_success_message' => 'Tu solicitud ha sido enviada con &eacute;xito.',
                'form_error_message' => 'Tu solicitud no se pudo completar debido a un error.',
                'form_server_error' => 'Tu solicitud no se pudo completar debido a un error del servidor.',
                'form_invalid' => 'Tu solicitud no se pudo completar porque el formulario no es v&aacute;lido.',
                'form_privacy_message' => 'Declaro haber le&iacute;do y comprendido la <a href="' . $privacy_link . '" target="_blank">Pol&iacute;tica de Privacidad</a> de conformidad con los art&iacute;culos 13 y 14 del Reglamento UE 2016/679 *'
            ],
            'fr' => [
                'form_success_message' => 'Votre demande a &eacute;t&eacute; envoy&eacute;e avec succ&egrave;s.',
                'form_error_message' => 'Votre demande n\'a pas pu &ecirc;tre trait&eacute;e en raison d\'une erreur.',
                'form_server_error' => 'Votre demande n\'a pas pu &ecirc;tre trait&eacute;e en raison d\'une erreur serveur.',
                'form_invalid' => 'Votre demande n\'a pas pu &ecirc;tre trait&eacute;e car le formulaire n\'est pas valide.',
                'form_privacy_message' => 'Je d&eacute;clare avoir lu et compris la <a href="' . $privacy_link . '" target="_blank">Politique de Confidentialit&eacute;</a> conform&eacute;ment aux articles 13 et 14 du R&egrave;glement UE 2016/679 *'
            ],
            'de' => [
                'form_success_message' => 'Ihre Anfrage wurde erfolgreich gesendet.',
                'form_error_message' => 'Ihre Anfrage konnte aufgrund eines Fehlers nicht verarbeitet werden.',
                'form_server_error' => 'Ihre Anfrage konnte aufgrund eines Serverfehlers nicht verarbeitet werden.',
                'form_invalid' => 'Ihre Anfrage konnte nicht verarbeitet werden, da das Formular ung&uuml;ltig ist.',
                'form_privacy_message' => 'Ich erkl&auml;re, die <a href="' . $privacy_link . '" target="_blank">Datenschutzerkl&auml;rung</a> gem&auml;&szlig; den Artikeln 13 und 14 der EU-Verordnung 2016/679 gelesen und verstanden zu haben *'
            ]
        ];

        return $messages[$lang_code][$field_key] ?? $messages['it'][$field_key] ?? '';
    }

    /**
     * Get default privacy policy link for each language
     */
    private function get_default_privacy_link($lang_code) {
        $default_links = [
            'it' => '/privacy-policy/',
            'en' => '/en/privacy-policy/',
            'es' => '/es/politica-de-privacidad/',
            'fr' => '/fr/politique-de-confidentialite/',
            'de' => '/de/datenschutzerklaerung/'
        ];

        return $default_links[$lang_code] ?? $default_links['it'];
    }

    private function get_default_email_subject($lang_code) {
        $subjects = [
            'it' => 'Nuova richiesta di contatto',
            'en' => 'New contact request',
            'es' => 'Nueva solicitud de contacto',
            'fr' => 'Nouvelle demande de contact',
            'de' => 'Neue Kontaktanfrage'
        ];

        return $subjects[$lang_code] ?? $subjects['it'] ?? '';
    }

    /**
     * Sanitize callback specifico per i campi del form che preserva le entità HTML
     */
    public function sanitize_form_field($input) {
        // Converti i caratteri speciali in entità HTML per preservare l'encoding
        $input = $this->convert_special_chars_to_entities($input);

        // Permetti tag HTML di base per i link (solo per il campo privacy)
        $allowed_html = [
            'a' => [
                'href' => true,
                'target' => true,
                'rel' => true
            ]
        ];

        return wp_kses($input, $allowed_html);
    }

    /**
     * Converte i caratteri speciali in entità HTML
     */
    private function convert_special_chars_to_entities($text) {
        $special_chars = [
            'à' => '&agrave;',
            'á' => '&aacute;',
            'è' => '&egrave;',
            'é' => '&eacute;',
            'ì' => '&igrave;',
            'í' => '&iacute;',
            'ò' => '&ograve;',
            'ó' => '&oacute;',
            'ù' => '&ugrave;',
            'ú' => '&uacute;',
            'ç' => '&ccedil;',
            'ñ' => '&ntilde;',
            'ü' => '&uuml;',
            'ä' => '&auml;',
            'ö' => '&ouml;',
            'ß' => '&szlig;',
            'À' => '&Agrave;',
            'Á' => '&Aacute;',
            'È' => '&Egrave;',
            'É' => '&Eacute;',
            'Ì' => '&Igrave;',
            'Í' => '&Iacute;',
            'Ò' => '&Ograve;',
            'Ó' => '&Oacute;',
            'Ù' => '&Ugrave;',
            'Ú' => '&Uacute;',
            'Ç' => '&Ccedil;',
            'Ñ' => '&Ntilde;',
            'Ü' => '&Uuml;',
            'Ä' => '&Auml;',
            'Ö' => '&Ouml;'
        ];

        return str_replace(array_keys($special_chars), array_values($special_chars), $text);
    }

    /**
     * Registra gli shortcode per i messaggi del form
     */
    public function register_form_shortcodes() {
        add_shortcode('dr_be_privacy_text', [$this, 'shortcode_privacy_text']);
        add_shortcode('dr_be_form_message', [$this, 'shortcode_form_message']);
        add_shortcode('dr_be_gdpr_text', [$this, 'shortcode_privacy_text']); // Alias per retrocompatibilità
    }

    /**
     * Shortcode per il testo dell'accettazione privacy
     * Uso: [dr_be_privacy_text] o [dr_be_privacy_text lang="en"]
     */
    public function shortcode_privacy_text($atts = []) {
        $atts = shortcode_atts([
            'lang' => $this->get_current_language(),
            'fallback' => 'it'
        ], $atts, 'dr_be_privacy_text');

        $lang_code = sanitize_text_field($atts['lang']);
        $fallback_lang = sanitize_text_field($atts['fallback']);

        // Verifica che la lingua sia supportata
        if (!isset($this->languages[$lang_code])) {
            $lang_code = $fallback_lang;
        }

        // Verifica che la lingua sia attiva
        $active_languages = get_option('dr_be_active_languages', ['it']);
        if (!in_array($lang_code, $active_languages)) {
            $lang_code = $fallback_lang;
        }

        // Get privacy policy link from database or use default
        $privacy_link_key = "udet_{$lang_code}_privacy_policy_link";
        $privacy_link = get_option($privacy_link_key, '');

        if (empty($privacy_link)) {
            $privacy_link = $this->get_default_privacy_link($lang_code);
        }

        $option_key = "udet_{$lang_code}_form_privacy_message";
        $privacy_text = get_option($option_key, '');

        if (empty($privacy_text)) {
            // Generate default message with current privacy link
            $privacy_text = $this->generate_privacy_message_with_link($lang_code, $privacy_link);
        } else {
            // Update existing message with current privacy link if needed
            $privacy_text = $this->update_privacy_link_in_message($privacy_text, $privacy_link);
        }

        // Decodifica le entità HTML per la visualizzazione finale
        $decoded_text = html_entity_decode($privacy_text, ENT_QUOTES, 'UTF-8');

        // Permetti i tag HTML di base per i link
        return wp_kses($decoded_text, [
            'a' => [
                'href' => true,
                'target' => true,
                'rel' => true,
                'class' => true
            ]
        ]);
    }

    /**
     * Generate privacy message with specific link
     */
    private function generate_privacy_message_with_link($lang_code, $privacy_link) {
        $messages = [
            'it' => 'Dichiaro di avere letto e compreso l\'informativa sulla <a href="' . esc_url($privacy_link) . '" target="_blank">Privacy</a> ai sensi degli artt. 13 e 14 del Regolamento UE 2016/679 *',
            'en' => 'I declare that I have read and understood the <a href="' . esc_url($privacy_link) . '" target="_blank">Privacy Policy</a> in accordance with articles 13 and 14 of EU Regulation 2016/679 *',
            'es' => 'Declaro haber le&iacute;do y comprendido la <a href="' . esc_url($privacy_link) . '" target="_blank">Pol&iacute;tica de Privacidad</a> de conformidad con los art&iacute;culos 13 y 14 del Reglamento UE 2016/679 *',
            'fr' => 'Je d&eacute;clare avoir lu et compris la <a href="' . esc_url($privacy_link) . '" target="_blank">Politique de Confidentialit&eacute;</a> conform&eacute;ment aux articles 13 et 14 du R&egrave;glement UE 2016/679 *',
            'de' => 'Ich erkl&auml;re, die <a href="' . esc_url($privacy_link) . '" target="_blank">Datenschutzerkl&auml;rung</a> gem&auml;&szlig; den Artikeln 13 und 14 der EU-Verordnung 2016/679 gelesen und verstanden zu haben *'
        ];

        return $messages[$lang_code] ?? $messages['it'];
    }

    /**
     * Update privacy link in existing message
     */
    private function update_privacy_link_in_message($message, $new_link) {
        // Pattern to match href attribute in anchor tags
        $pattern = '/(<a[^>]+href=")([^"]+)("[^>]*>)/i';
        $replacement = '${1}' . esc_url($new_link) . '${3}';

        return preg_replace($pattern, $replacement, $message);
    }

    /**
     * Shortcode per i messaggi del form generici
     * Uso: [dr_be_form_message type="success"] o [dr_be_form_message type="error" lang="en"]
     */
    public function shortcode_form_message($atts = []) {
        $atts = shortcode_atts([
            'type' => 'success',
            'lang' => $this->get_current_language(),
            'fallback' => 'it'
        ], $atts, 'dr_be_form_message');

        $message_type = sanitize_text_field($atts['type']);
        $lang_code = sanitize_text_field($atts['lang']);
        $fallback_lang = sanitize_text_field($atts['fallback']);

        // Mappa i tipi di messaggio
        $type_mapping = [
            'success' => 'form_success_message',
            'error' => 'form_error_message',
            'server_error' => 'form_server_error',
            'invalid' => 'form_invalid'
        ];

        if (!isset($type_mapping[$message_type])) {
            $message_type = 'success';
        }

        $field_key = $type_mapping[$message_type];

        // Verifica che la lingua sia supportata
        if (!isset($this->languages[$lang_code])) {
            $lang_code = $fallback_lang;
        }

        // Verifica che la lingua sia attiva
        $active_languages = get_option('dr_be_active_languages', ['it']);
        if (!in_array($lang_code, $active_languages)) {
            $lang_code = $fallback_lang;
        }

        $option_key = "udet_{$lang_code}_{$field_key}";
        $message_text = get_option($option_key, '');

        if (empty($message_text)) {
            // Fallback al messaggio di default
            $message_text = $this->get_default_form_message($lang_code, $field_key);
        }

        // Decodifica le entità HTML per la visualizzazione finale
        return esc_html(html_entity_decode($message_text, ENT_QUOTES, 'UTF-8'));
    }

    /**
     * Rileva la lingua corrente dal contesto (Polylang, WPML, ecc.)
     */
    private function get_current_language() {
        // Supporto per Polylang
        if (function_exists('pll_current_language')) {
            $current_lang = pll_current_language();
            if (!empty($current_lang)) {
                return $current_lang;
            }
        }

        // Supporto per WPML
        if (defined('ICL_LANGUAGE_CODE') && !empty(ICL_LANGUAGE_CODE)) {
            return ICL_LANGUAGE_CODE;
        }

        // Fallback all'italiano
        return 'it';
    }

    /**
     * Force initialization of missing email subjects on admin page load
     */
    private function ensure_all_email_subjects_initialized() {
        $active_languages = get_option('dr_be_active_languages', ['it']);
        $this->initialize_missing_email_subjects($active_languages);
    }

    /**
     * Renderizza la pagina dedicata al Generatore Template Email
     */
    public function render_email_template_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        ?>
        <div class="wrap dr-be-admin-wrap">
            <div class="dr-be-admin-header">
                <div class="header-content">
                    <h1><i class="fas fa-envelope-open-text"></i> <?php _e('Genera Template Email', 'dr-business-entry'); ?></h1>
                    <p class="header-description">
                        <?php _e('Genera template HTML professionali per le email dei form Elementor', 'dr-business-entry'); ?>
                    </p>
                </div>
                <div class="header-badge">
                    <span class="version-badge">v<?php echo DR_BE_VERSION; ?></span>
                </div>
            </div>

            <div class="dr-business-entry-content">
                <div class="dr-be-email-generator-wrapper" style="background: var(--dr-be-bg); padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <?php
                    if ($this->email_generator) {
                        $this->email_generator->render_generator_section();
                    } else {
                        echo '<div style="background: #fef2f2; border: 1px solid #fecaca; padding: 20px; border-radius: 8px;">';
                        echo '<p style="color: #dc2626; margin: 0;"><i class="fas fa-exclamation-triangle"></i> ';
                        echo __('Errore: Generatore email non inizializzato correttamente.', 'dr-business-entry');
                        echo '</p></div>';
                    }
                    ?>
                </div>

                <!-- Info box aggiuntivo -->
                <div style="margin-top: 25px; background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 8px; padding: 20px;">
                    <h3 style="margin: 0 0 15px 0; color: #0369a1; font-size: 16px;">
                        <i class="fas fa-info-circle"></i> <?php _e('Suggerimenti', 'dr-business-entry'); ?>
                    </h3>
                    <ul style="margin: 0; padding-left: 20px; color: #0c4a6e;">
                        <li style="margin-bottom: 8px;"><?php _e('I template generati utilizzano i dati aziendali configurati nella pagina principale di DR Business Entry.', 'dr-business-entry'); ?></li>
                        <li style="margin-bottom: 8px;"><?php _e('Il template ADMIN è pensato per chi gestisce il sito e riceve le richieste.', 'dr-business-entry'); ?></li>
                        <li style="margin-bottom: 8px;"><?php _e('Il template CLIENTE è la copia di conferma che riceve chi compila il form.', 'dr-business-entry'); ?></li>
                        <li style="margin-bottom: 0;"><?php _e('Assicurati di impostare "Tipo contenuto" su "HTML" nelle impostazioni email di Elementor.', 'dr-business-entry'); ?></li>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Rendering della pagina Domain Redirect
     */
    public function render_domain_redirect_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( $this->pdr_instance ) {
            $this->pdr_instance->render_page();
        } else {
            echo '<div class="wrap"><div class="notice notice-error"><p>';
            echo esc_html__( 'Errore: modulo Domain Redirect non inizializzato correttamente.', 'dr-business-entry' );
            echo '</p></div></div>';
        }
    }
}
