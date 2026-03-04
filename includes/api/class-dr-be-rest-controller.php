<?php
/**
 * DR Business Entry REST API Controller
 *
 * Provides REST API endpoints for the React admin panel.
 * Replaces legacy admin-ajax handlers with proper REST routes.
 *
 * @package DR_Business_Entry
 * @since 5.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class DR_BE_REST_Controller {

    /**
     * REST namespace
     */
    const NAMESPACE = 'dr-business-entry/v1';

    /**
     * Supported languages with metadata
     */
    private $languages = [
        'it' => ['name' => 'Italiano', 'flag' => '🇮🇹'],
        'en' => ['name' => 'Inglese',  'flag' => '🇬🇧'],
        'es' => ['name' => 'Spagnolo', 'flag' => '🇪🇸'],
        'fr' => ['name' => 'Francese', 'flag' => '🇫🇷'],
        'de' => ['name' => 'Tedesco',  'flag' => '🇩🇪'],
    ];

    /**
     * Data field keys
     */
    private $data_fields = [
        'nome_sito', 'anno_creazione', 'dominio',
        'indirizzo', 'link_indirizzo', 'iframe_mappa',
        'email', 'link_email', 'email_subject',
        'telefono', 'link_telefono',
        'cellulare', 'link_cellulare',
        'whatsapp', 'link_whatsapp',
        'piva', 'rea', 'cin', 'capitale_sociale',
        'privacy_policy_link',
    ];

    /**
     * Social network keys
     */
    private $social_keys = ['facebook', 'instagram', 'linkedin', 'twitter', 'pinterest'];

    /**
     * Form message field keys
     */
    private $form_fields = [
        'form_success_message', 'form_error_message',
        'form_server_error', 'form_invalid', 'form_privacy_message',
    ];

    /**
     * Register REST routes
     */
    public function register_routes() {

        // GET/POST settings
        register_rest_route(self::NAMESPACE, '/settings', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'get_settings'],
                'permission_callback' => [$this, 'check_admin_permission'],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'save_settings'],
                'permission_callback' => [$this, 'check_admin_permission'],
            ],
        ]);

        // GET/POST languages
        register_rest_route(self::NAMESPACE, '/languages', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'get_languages'],
                'permission_callback' => [$this, 'check_admin_permission'],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'toggle_language'],
                'permission_callback' => [$this, 'check_admin_permission'],
            ],
        ]);

        // POST encoding update
        register_rest_route(self::NAMESPACE, '/encoding', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [$this, 'update_encoding'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        // Email template endpoints
        register_rest_route(self::NAMESPACE, '/email-templates/forms', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [$this, 'scan_elementor_forms'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/email-templates/fields', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [$this, 'get_form_fields'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/email-templates/generate', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [$this, 'generate_email_template'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);
    }

    /**
     * Permission callback — requires manage_options
     */
    public function check_admin_permission() {
        return current_user_can('manage_options');
    }

    // ─── SETTINGS ────────────────────────────────────────────────

    /**
     * GET /settings — returns all options for all active languages
     */
    public function get_settings(WP_REST_Request $request) {
        // Buffer output to prevent stray PHP notices from corrupting JSON
        ob_start();

        $active_languages = get_option('dr_be_active_languages', ['it']);
        if (!is_array($active_languages)) {
            $active_languages = ['it'];
        }
        $settings         = [];

        foreach ($this->languages as $lang_code => $lang_meta) {
            $lang_settings = [];

            // Data fields
            foreach ($this->data_fields as $key) {
                $lang_settings[$key] = get_option("udet_{$lang_code}_{$key}", '');
            }

            // Social fields
            foreach ($this->social_keys as $key) {
                $lang_settings["social_{$key}"] = get_option("udet_{$lang_code}_social_{$key}", '');
            }

            // Form fields
            foreach ($this->form_fields as $key) {
                $raw = get_option("udet_{$lang_code}_{$key}", '');
                $lang_settings[$key] = html_entity_decode($raw, ENT_QUOTES, 'UTF-8');
            }

            $settings[$lang_code] = $lang_settings;
        }

        // Discard any stray output (PHP notices, etc.)
        ob_end_clean();

        return rest_ensure_response([
            'settings'            => $settings,
            'active_languages'    => array_values($active_languages),
            'supported_languages' => $this->get_supported_languages_list(),
            'plugin_version'      => defined('DR_BE_VERSION') ? DR_BE_VERSION : '5.0.0',
        ]);
    }

    /**
     * POST /settings — save options for a specific language
     *
     * Expected body: { lang: "it", fields: { nome_sito: "...", ... } }
     */
    public function save_settings(WP_REST_Request $request) {
        $lang   = sanitize_text_field($request->get_param('lang'));
        $fields = $request->get_param('fields');

        if (empty($lang) || !isset($this->languages[$lang])) {
            return new WP_Error('invalid_language', 'Lingua non valida', ['status' => 400]);
        }

        if (!is_array($fields)) {
            return new WP_Error('invalid_fields', 'Campi non validi', ['status' => 400]);
        }

        $updated = 0;

        foreach ($fields as $key => $value) {
            $option_name = null;
            $sanitized   = null;

            // Determine which option key and sanitization to use
            if (in_array($key, $this->data_fields, true)) {
                $option_name = "udet_{$lang}_{$key}";
                $sanitized   = $this->sanitize_field_value($value);
            } elseif (preg_match('/^social_(.+)$/', $key, $m) && in_array($m[1], $this->social_keys, true)) {
                $option_name = "udet_{$lang}_{$key}";
                $sanitized   = sanitize_text_field($value);
            } elseif (in_array($key, $this->form_fields, true)) {
                $option_name = "udet_{$lang}_{$key}";
                $sanitized   = $this->sanitize_form_field($value);
            }

            if ($option_name !== null) {
                update_option($option_name, $sanitized);
                $updated++;
            }
        }

        return rest_ensure_response([
            'success' => true,
            'updated' => $updated,
            'message' => 'Configurazione salvata con successo',
        ]);
    }

    // ─── LANGUAGES ───────────────────────────────────────────────

    /**
     * GET /languages
     */
    public function get_languages(WP_REST_Request $request) {
        $active = get_option('dr_be_active_languages', ['it']);

        return rest_ensure_response([
            'active'    => array_values($active),
            'supported' => $this->get_supported_languages_list(),
        ]);
    }

    /**
     * POST /languages — toggle a language
     *
     * Body: { lang_code: "en", active: true }
     */
    public function toggle_language(WP_REST_Request $request) {
        $lang_code = sanitize_text_field($request->get_param('lang_code'));
        $active    = (bool) $request->get_param('active');

        if (empty($lang_code) || !isset($this->languages[$lang_code])) {
            return new WP_Error('invalid_language', 'Lingua non valida', ['status' => 400]);
        }

        // Italian cannot be deactivated
        if ($lang_code === 'it' && !$active) {
            return new WP_Error('cannot_deactivate_it', 'L\'italiano non può essere disattivato', ['status' => 400]);
        }

        $active_languages = get_option('dr_be_active_languages', ['it']);

        if ($active && !in_array($lang_code, $active_languages)) {
            $active_languages[] = $lang_code;
        } elseif (!$active) {
            $active_languages = array_diff($active_languages, [$lang_code]);
        }

        // Ensure Italian is always present
        if (!in_array('it', $active_languages)) {
            $active_languages[] = 'it';
        }

        $active_languages = array_values($active_languages);
        update_option('dr_be_active_languages', $active_languages);

        // Initialize missing email subjects for newly activated languages
        foreach ($active_languages as $lc) {
            $subj_key = "udet_{$lc}_email_subject";
            if (empty(get_option($subj_key, ''))) {
                $defaults = [
                    'it' => 'Nuova richiesta di contatto',
                    'en' => 'New contact request',
                    'es' => 'Nueva solicitud de contacto',
                    'fr' => 'Nouvelle demande de contact',
                    'de' => 'Neue Kontaktanfrage',
                ];
                update_option($subj_key, $defaults[$lc] ?? $defaults['it']);
            }
        }

        return rest_ensure_response([
            'success'          => true,
            'active_languages' => $active_languages,
            'message'          => 'Lingua aggiornata con successo',
        ]);
    }

    // ─── ENCODING ────────────────────────────────────────────────

    /**
     * POST /encoding — re-encode form messages
     */
    public function update_encoding(WP_REST_Request $request) {
        $special_chars = [
            'à' => '&agrave;', 'á' => '&aacute;', 'è' => '&egrave;', 'é' => '&eacute;',
            'ì' => '&igrave;', 'í' => '&iacute;', 'ò' => '&ograve;', 'ó' => '&oacute;',
            'ù' => '&ugrave;', 'ú' => '&uacute;', 'ç' => '&ccedil;', 'ñ' => '&ntilde;',
            'ü' => '&uuml;',   'ä' => '&auml;',   'ö' => '&ouml;',   'ß' => '&szlig;',
            'À' => '&Agrave;', 'Á' => '&Aacute;', 'È' => '&Egrave;', 'É' => '&Eacute;',
            'Ì' => '&Igrave;', 'Í' => '&Iacute;', 'Ò' => '&Ograve;', 'Ó' => '&Oacute;',
            'Ù' => '&Ugrave;', 'Ú' => '&Uacute;', 'Ç' => '&Ccedil;', 'Ñ' => '&Ntilde;',
            'Ü' => '&Uuml;',   'Ä' => '&Auml;',   'Ö' => '&Ouml;',
        ];

        $languages = array_keys($this->languages);
        $updated   = 0;

        foreach ($languages as $lc) {
            foreach ($this->form_fields as $fk) {
                $opt = "udet_{$lc}_{$fk}";
                $val = get_option($opt, '');
                if (!empty($val) && strpos($val, '&') === false) {
                    $new = str_replace(array_keys($special_chars), array_values($special_chars), $val);
                    if ($new !== $val) {
                        update_option($opt, $new);
                        $updated++;
                    }
                }
            }
        }

        return rest_ensure_response([
            'success' => true,
            'count'   => $updated,
            'message' => sprintf('Aggiornati %d messaggi con il nuovo encoding HTML', $updated),
        ]);
    }

    // ─── EMAIL TEMPLATES ─────────────────────────────────────────

    /**
     * GET /email-templates/forms — scan Elementor forms
     */
    public function scan_elementor_forms(WP_REST_Request $request) {
        global $wpdb;

        // Buffer output to prevent stray PHP notices from corrupting JSON
        ob_start();

        $forms = [];

        try {
            $posts = $wpdb->get_results("
                SELECT p.ID, p.post_title, p.post_type, pm.meta_value
                FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE pm.meta_key = '_elementor_data'
                AND p.post_status = 'publish'
                AND pm.meta_value LIKE '%\"widgetType\":\"form\"%'
            ");

            if (!empty($posts) && is_array($posts)) {
                foreach ($posts as $post) {
                    $data = json_decode($post->meta_value, true);
                    if (is_array($data)) {
                        $this->extract_forms($data, $post, $forms);
                    }
                }
            }
        } catch (\Exception $e) {
            ob_end_clean();
            return new WP_Error('scan_error', $e->getMessage(), ['status' => 500]);
        } catch (\TypeError $e) {
            ob_end_clean();
            return new WP_Error('scan_error', $e->getMessage(), ['status' => 500]);
        }

        // Discard any stray output
        ob_end_clean();

        return rest_ensure_response([
            'forms' => $forms,
            'count' => count($forms),
        ]);
    }

    /**
     * GET /email-templates/fields?post_id=X&form_id=Y
     */
    public function get_form_fields(WP_REST_Request $request) {
        $post_id = absint($request->get_param('post_id'));
        $form_id = sanitize_text_field($request->get_param('form_id'));

        if (!$post_id || empty($form_id)) {
            return new WP_Error('missing_params', 'post_id e form_id richiesti', ['status' => 400]);
        }

        $elementor_data = get_post_meta($post_id, '_elementor_data', true);
        $data           = json_decode($elementor_data, true);

        if (!is_array($data)) {
            return new WP_Error('no_data', 'Dati Elementor non trovati', ['status' => 404]);
        }

        $fields = [];
        $this->find_form_fields($data, $form_id, $fields);

        return rest_ensure_response(['fields' => $fields]);
    }

    /**
     * POST /email-templates/generate
     */
    public function generate_email_template(WP_REST_Request $request) {
        $fields        = $request->get_param('fields');
        $template_type = sanitize_text_field($request->get_param('template_type') ?: 'admin');
        $lang_code     = sanitize_text_field($request->get_param('lang_code') ?: 'it');
        $form_name     = sanitize_text_field($request->get_param('form_name') ?: 'Modulo contatto');
        $logo_url      = esc_url_raw($request->get_param('logo_url') ?: '');
        $color_primary  = sanitize_hex_color($request->get_param('color_primary'))     ?: '#3b82f6';
        $color_header   = sanitize_hex_color($request->get_param('color_header_bg'))   ?: '#ffffff';
        $color_footer   = sanitize_hex_color($request->get_param('color_footer_bg'))   ?: '#111827';
        $color_ft_text  = sanitize_hex_color($request->get_param('color_footer_text')) ?: '#ffffff';

        if (!is_array($fields) || empty($fields)) {
            return new WP_Error('missing_fields', 'Campi del form richiesti', ['status' => 400]);
        }

        // Retrieve the email template generator if available
        $generator_file = DR_BE_PATH . 'includes/admin/class-dr-be-email-template-generator.php';
        if (file_exists($generator_file)) {
            require_once $generator_file;
            $generator = new DR_BE_Email_Template_Generator();

            // Use the existing generator's method via reflection or direct call
            // We'll delegate to the generator's AJAX handler logic
        }

        // Build business data
        $business = $this->get_business_data($lang_code);
        if (empty($logo_url) && !empty($business['logo_url'])) {
            $logo_url = $business['logo_url'];
        }

        // Generate HTML
        $html = $this->build_email_html(
            $template_type, $fields, $business,
            $lang_code, $form_name, $logo_url,
            $color_primary, $color_header, $color_footer, $color_ft_text
        );

        return rest_ensure_response([
            'success'  => true,
            'html'     => $html,
            'type'     => $template_type,
            'lang'     => $lang_code,
        ]);
    }

    // ─── HELPERS ─────────────────────────────────────────────────

    private function get_supported_languages_list() {
        $list = [];
        foreach ($this->languages as $code => $meta) {
            $list[] = [
                'code' => $code,
                'name' => $meta['name'],
                'flag' => $meta['flag'],
            ];
        }
        return $list;
    }

    /**
     * Sanitize a data field value (same logic as DR_BE_Multilang_Admin)
     */
    private function sanitize_field_value($value) {
        if (empty($value)) return '';

        if (strpos($value, '<iframe') !== false) {
            return wp_kses($value, [
                'iframe' => [
                    'src' => true, 'width' => true, 'height' => true,
                    'frameborder' => true, 'allowfullscreen' => true,
                    'style' => true, 'class' => true,
                ],
            ]);
        }

        return sanitize_text_field($value);
    }

    /**
     * Sanitize a form field value (preserves HTML entities for special chars)
     */
    private function sanitize_form_field($value) {
        // Convert special chars to HTML entities
        $special_chars = [
            'à' => '&agrave;', 'á' => '&aacute;', 'è' => '&egrave;', 'é' => '&eacute;',
            'ì' => '&igrave;', 'í' => '&iacute;', 'ò' => '&ograve;', 'ó' => '&oacute;',
            'ù' => '&ugrave;', 'ú' => '&uacute;', 'ç' => '&ccedil;', 'ñ' => '&ntilde;',
            'ü' => '&uuml;',   'ä' => '&auml;',   'ö' => '&ouml;',   'ß' => '&szlig;',
            'À' => '&Agrave;', 'Á' => '&Aacute;', 'È' => '&Egrave;', 'É' => '&Eacute;',
            'Ì' => '&Igrave;', 'Í' => '&Iacute;', 'Ò' => '&Ograve;', 'Ó' => '&Oacute;',
            'Ù' => '&Ugrave;', 'Ú' => '&Uacute;', 'Ç' => '&Ccedil;', 'Ñ' => '&Ntilde;',
            'Ü' => '&Uuml;',   'Ä' => '&Auml;',   'Ö' => '&Ouml;',
        ];
        $value = str_replace(array_keys($special_chars), array_values($special_chars), $value);

        return wp_kses($value, [
            'a' => ['href' => true, 'target' => true, 'rel' => true],
        ]);
    }

    /**
     * Extract forms from Elementor data (recursive)
     */
    private function extract_forms($elements, $post, &$forms) {
        if (!is_array($elements)) return;

        // Field types to skip (non-data fields)
        $skip_types = ['hidden', 'step', 'recaptcha', 'recaptcha_v3', 'honeypot'];

        foreach ($elements as $el) {
            if (isset($el['widgetType']) && $el['widgetType'] === 'form') {
                $fields = [];
                if (!empty($el['settings']['form_fields'])) {
                    foreach ($el['settings']['form_fields'] as $f) {
                        $field_type = $f['field_type'] ?? 'text';

                        // Skip system/hidden fields like the original generator
                        if (in_array($field_type, $skip_types, true)) {
                            continue;
                        }

                        $fields[] = [
                            'custom_id'   => $f['custom_id'] ?? ($f['_id'] ?? ''),
                            'field_label' => $f['field_label'] ?? '',
                            'field_type'  => $field_type,
                            'required'    => !empty($f['required']) ? 'true' : '',
                            'placeholder' => $f['placeholder'] ?? '',
                        ];
                    }
                }

                $forms[] = [
                    'post_id'    => $post->ID,
                    'post_title' => $post->post_title,
                    'post_type'  => $post->post_type,
                    'form_id'    => $el['id'] ?? '',
                    'form_name'  => $el['settings']['form_name'] ?? 'Form senza nome',
                    'fields'     => $fields,
                    'edit_url'   => admin_url('post.php?post=' . $post->ID . '&action=elementor'),
                ];
            }
            if (!empty($el['elements'])) {
                $this->extract_forms($el['elements'], $post, $forms);
            }
        }
    }

    /**
     * Find fields for a specific form by ID (recursive)
     */
    private function find_form_fields($elements, $form_id, &$fields) {
        if (!is_array($elements)) return;
        foreach ($elements as $el) {
            if (isset($el['widgetType']) && $el['widgetType'] === 'form' && ($el['id'] ?? '') === $form_id) {
                if (!empty($el['settings']['form_fields'])) {
                    foreach ($el['settings']['form_fields'] as $f) {
                        $fields[] = [
                            'custom_id'  => $f['custom_id'] ?? '',
                            'field_label' => $f['field_label'] ?? '',
                            'field_type'  => $f['field_type'] ?? 'text',
                            'required'    => $f['required'] ?? '',
                            'placeholder' => $f['placeholder'] ?? '',
                        ];
                    }
                }
                return;
            }
            if (!empty($el['elements'])) {
                $this->find_form_fields($el['elements'], $form_id, $fields);
            }
        }
    }

    /**
     * Get business data for email template
     */
    private function get_business_data($lang) {
        $logo_url = '';
        $custom_logo_id = get_theme_mod('custom_logo');
        if ($custom_logo_id) {
            $logo_url = wp_get_attachment_image_url($custom_logo_id, 'medium') ?: '';
        }

        return [
            'logo_url'    => $logo_url,
            'nome_sito'   => get_option("udet_{$lang}_nome_sito", '') ?: get_bloginfo('name'),
            'dominio'     => get_option("udet_{$lang}_dominio", '')   ?: home_url(),
            'indirizzo'   => get_option("udet_{$lang}_indirizzo", ''),
            'email'       => get_option("udet_{$lang}_email", ''),
            'telefono'    => get_option("udet_{$lang}_telefono", ''),
            'cellulare'   => get_option("udet_{$lang}_cellulare", ''),
            'piva'        => get_option("udet_{$lang}_piva", ''),
            'privacy_policy_link' => get_option("udet_{$lang}_privacy_policy_link", '/privacy-policy/'),
            'social'      => [
                'facebook'  => get_option("udet_{$lang}_social_facebook", ''),
                'instagram' => get_option("udet_{$lang}_social_instagram", ''),
                'linkedin'  => get_option("udet_{$lang}_social_linkedin", ''),
                'twitter'   => get_option("udet_{$lang}_social_twitter", ''),
            ],
        ];
    }

    /**
     * Translations for email templates
     */
    private function t($key, $lang = 'it') {
        $translations = [
            'it' => [
                'new_request_from'   => 'Nuova richiesta dal sito',
                'new_request_title'  => '📩 Nuova richiesta dal form',
                'data_received'      => 'Dati ricevuti:',
                'follow_us'          => 'Seguici:',
                'confirm_request'    => 'Conferma richiesta',
                'thank_you'          => 'Grazie',
                'message_arrived'    => 'il tuo messaggio è arrivato a destinazione.',
                'request_received'   => 'Abbiamo ricevuto la tua richiesta e il nostro team la sta già analizzando.',
                'we_will_contact'    => 'Ti contatteremo al più presto.',
                'your_data_summary'  => 'Riepilogo dei tuoi dati:',
                'what_happens_now'   => 'Cosa succede ora?',
                'next_steps'         => 'Un nostro consulente ti contatterà al più presto per approfondire le tue esigenze.',
                'vat'                => 'P.IVA',
            ],
            'en' => [
                'new_request_from'   => 'New request from website',
                'new_request_title'  => '📩 New request from form',
                'data_received'      => 'Data received:',
                'follow_us'          => 'Follow us:',
                'confirm_request'    => 'Request confirmation',
                'thank_you'          => 'Thank you',
                'message_arrived'    => 'your message has been received.',
                'request_received'   => 'We have received your request and our team is already analyzing it.',
                'we_will_contact'    => 'We will contact you as soon as possible.',
                'your_data_summary'  => 'Summary of your data:',
                'what_happens_now'   => 'What happens now?',
                'next_steps'         => 'One of our consultants will contact you shortly.',
                'vat'                => 'VAT',
            ],
            'es' => [
                'new_request_from'   => 'Nueva solicitud del sitio web',
                'new_request_title'  => '📩 Nueva solicitud del formulario',
                'data_received'      => 'Datos recibidos:',
                'follow_us'          => 'Síguenos:',
                'confirm_request'    => 'Confirmación de solicitud',
                'thank_you'          => 'Gracias',
                'message_arrived'    => 'tu mensaje ha llegado a destino.',
                'request_received'   => 'Hemos recibido tu solicitud y nuestro equipo ya la está analizando.',
                'we_will_contact'    => 'Te contactaremos lo antes posible.',
                'your_data_summary'  => 'Resumen de tus datos:',
                'what_happens_now'   => '¿Qué sucede ahora?',
                'next_steps'         => 'Uno de nuestros consultores se pondrá en contacto contigo pronto.',
                'vat'                => 'NIF',
            ],
            'fr' => [
                'new_request_from'   => 'Nouvelle demande du site',
                'new_request_title'  => '📩 Nouvelle demande du formulaire',
                'data_received'      => 'Données reçues:',
                'follow_us'          => 'Suivez-nous:',
                'confirm_request'    => 'Confirmation de demande',
                'thank_you'          => 'Merci',
                'message_arrived'    => 'votre message est bien arrivé.',
                'request_received'   => 'Nous avons reçu votre demande et notre équipe l\'analyse déjà.',
                'we_will_contact'    => 'Nous vous contacterons dans les plus brefs délais.',
                'your_data_summary'  => 'Récapitulatif de vos données:',
                'what_happens_now'   => 'Que se passe-t-il maintenant?',
                'next_steps'         => 'Un de nos consultants vous contactera prochainement.',
                'vat'                => 'TVA',
            ],
            'de' => [
                'new_request_from'   => 'Neue Anfrage von der Website',
                'new_request_title'  => '📩 Neue Anfrage vom Formular',
                'data_received'      => 'Erhaltene Daten:',
                'follow_us'          => 'Folgen Sie uns:',
                'confirm_request'    => 'Anfragebest&auml;tigung',
                'thank_you'          => 'Vielen Dank',
                'message_arrived'    => 'Ihre Nachricht ist angekommen.',
                'request_received'   => 'Wir haben Ihre Anfrage erhalten und unser Team analysiert sie bereits.',
                'we_will_contact'    => 'Wir werden Sie so schnell wie möglich kontaktieren.',
                'your_data_summary'  => 'Zusammenfassung Ihrer Daten:',
                'what_happens_now'   => 'Was passiert jetzt?',
                'next_steps'         => 'Einer unserer Berater wird Sie in Kürze kontaktieren.',
                'vat'                => 'USt-IdNr.',
            ],
        ];
        return $translations[$lang][$key] ?? $translations['it'][$key] ?? $key;
    }

    /**
     * Build social URL from platform + username/url
     */
    private function build_social_url($platform, $value) {
        if (empty($value)) return '';
        if (strpos($value, 'http') === 0) return $value;

        $bases = [
            'facebook'  => 'https://facebook.com/',
            'instagram' => 'https://instagram.com/',
            'linkedin'  => 'https://linkedin.com/company/',
            'twitter'   => 'https://twitter.com/',
        ];
        return ($bases[$platform] ?? '') . $value;
    }

    /**
     * Get contrast color (black or white) for a hex background
     */
    private function get_contrast_color($hex) {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
        return ($yiq >= 128) ? '#000000' : '#ffffff';
    }

    /**
     * Lighten a hex color by percentage
     */
    private function lighten_color($hex, $percent) {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $r = min(255, $r + round(255 * $percent / 100));
        $g = min(255, $g + round(255 * $percent / 100));
        $b = min(255, $b + round(255 * $percent / 100));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Build complete email HTML template
     */
    private function build_email_html(
        $type, $fields, $business,
        $lang, $form_name, $logo_url,
        $primary, $header_bg, $footer_bg, $footer_text
    ) {
        $primary_light = $this->lighten_color($primary, 40);
        $contrast      = $this->get_contrast_color($header_bg);
        $nome_sito     = esc_html($business['nome_sito']);
        $dominio       = esc_url($business['dominio']);

        // Build fields HTML
        $fields_html = '';
        if ($type === 'admin') {
            $fields_html = '<p>[all-fields]</p>';
        } else {
            foreach ($fields as $f) {
                $label = esc_html($f['field_label'] ?? $f['custom_id'] ?? '');
                $id    = $f['custom_id'] ?? '';
                $fields_html .= '<tr><td style="padding:10px 15px;border-bottom:1px solid #e5e7eb;color:#6b7280;font-weight:600;width:40%">'
                    . $label . '</td><td style="padding:10px 15px;border-bottom:1px solid #e5e7eb;color:#111827">[field id="' . esc_attr($id) . '"]</td></tr>';
            }
            $fields_html = '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">' . $fields_html . '</table>';
        }

        // Build social links HTML
        $social_html = '';
        $social_icons = [
            'facebook'  => 'f',
            'instagram' => 'camera',
            'linkedin'  => 'in',
            'twitter'   => 'X',
        ];
        foreach ($business['social'] as $platform => $val) {
            if (!empty($val)) {
                $url = esc_url($this->build_social_url($platform, $val));
                $label = ucfirst($platform);
                $social_html .= '<a href="' . $url . '" style="display:inline-block;margin:0 6px;color:' . esc_attr($footer_text) . ';text-decoration:none;font-size:13px">' . esc_html($label) . '</a> ';
            }
        }

        // Footer info
        $footer_parts = [];
        if (!empty($business['indirizzo'])) $footer_parts[] = esc_html($business['indirizzo']);
        if (!empty($business['email']))     $footer_parts[] = esc_html($business['email']);
        if (!empty($business['telefono']))  $footer_parts[] = esc_html($business['telefono']);
        if (!empty($business['piva']))      $footer_parts[] = $this->t('vat', $lang) . ': ' . esc_html($business['piva']);
        $footer_info = implode(' | ', $footer_parts);

        // Title based on type
        $title = ($type === 'admin')
            ? $this->t('new_request_title', $lang) . ': ' . esc_html($form_name)
            : $this->t('confirm_request', $lang);

        // Greeting for client
        $client_intro = '';
        if ($type === 'client') {
            // Try to find a name field
            $name_id = '';
            foreach ($fields as $f) {
                $ftype = strtolower($f['field_type'] ?? '');
                $fid   = strtolower($f['custom_id'] ?? '');
                if ($ftype === 'name' || strpos($fid, 'nome') !== false || strpos($fid, 'name') !== false) {
                    $name_id = $f['custom_id'];
                    break;
                }
            }
            $greeting_name = !empty($name_id) ? '[field id="' . esc_attr($name_id) . '"]' : '';
            $client_intro = '<p style="font-size:16px;color:#374151;line-height:1.7">'
                . '<strong>' . $this->t('thank_you', $lang) . (!empty($greeting_name) ? ' ' . $greeting_name : '') . '</strong>, '
                . $this->t('message_arrived', $lang)
                . '</p>'
                . '<p style="font-size:15px;color:#6b7280;line-height:1.7">' . $this->t('request_received', $lang) . ' ' . $this->t('we_will_contact', $lang) . '</p>';
        }

        // Data section title
        $data_title = ($type === 'admin')
            ? $this->t('data_received', $lang)
            : $this->t('your_data_summary', $lang);

        // "What happens now" section for client
        $next_section = '';
        if ($type === 'client') {
            $next_section = '<div style="margin-top:30px;padding:20px;background:#f0f9ff;border-radius:12px;border-left:4px solid ' . esc_attr($primary) . '">'
                . '<h3 style="margin:0 0 10px;color:' . esc_attr($primary) . ';font-size:16px">' . $this->t('what_happens_now', $lang) . '</h3>'
                . '<p style="margin:0;color:#374151;font-size:14px;line-height:1.6">' . $this->t('next_steps', $lang) . '</p>'
                . '</div>';
        }

        // Compose final HTML
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">'
            . '<title>' . esc_html($title) . '</title></head>'
            . '<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif">'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f4f6;padding:30px 0">'
            . '<tr><td align="center"><table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%">';

        // Header
        $html .= '<tr><td style="background-color:' . esc_attr($header_bg) . ';padding:30px 40px;border-radius:16px 16px 0 0;text-align:center">';
        if (!empty($logo_url)) {
            $html .= '<img src="' . esc_url($logo_url) . '" alt="' . $nome_sito . '" style="max-width:180px;height:auto;margin-bottom:16px"><br>';
        }
        $html .= '<h1 style="margin:0;font-size:22px;color:' . esc_attr($contrast) . '">' . $title . '</h1>';
        $html .= '</td></tr>';

        // Body
        $html .= '<tr><td style="background-color:#ffffff;padding:35px 40px">'
            . $client_intro
            . '<h2 style="font-size:16px;color:#1f2937;margin:20px 0 15px;padding-bottom:10px;border-bottom:2px solid ' . esc_attr($primary_light) . '">'
            . $data_title . '</h2>'
            . $fields_html
            . $next_section
            . '</td></tr>';

        // Footer
        $html .= '<tr><td style="background-color:' . esc_attr($footer_bg) . ';padding:30px 40px;border-radius:0 0 16px 16px;text-align:center">'
            . '<p style="margin:0 0 12px;font-size:15px;font-weight:600;color:' . esc_attr($footer_text) . '">' . $nome_sito . '</p>';
        if (!empty($footer_info)) {
            $html .= '<p style="margin:0 0 15px;font-size:12px;color:' . esc_attr($footer_text) . ';opacity:0.8">' . $footer_info . '</p>';
        }
        if (!empty($social_html)) {
            $html .= '<p style="margin:10px 0 0">' . $social_html . '</p>';
        }
        $html .= '</td></tr>';

        $html .= '</table></td></tr></table></body></html>';

        return $html;
    }
}
