<?php

if (!defined('ABSPATH')) {
    exit;
}

// Base class for all CBE tags - embedded in this file to avoid loading issues
abstract class DR_BE_Multilang_Tag_Base extends \Elementor\Core\DynamicTags\Tag {
    
    /**
     * Check if string starts with a given substring (PHP 7.4 compatibility)
     */
    private function str_starts_with($haystack, $needle) {
        if (function_exists('str_starts_with')) {
            return str_starts_with($haystack, $needle);
        }
        return strpos($haystack, $needle) === 0;
    }
    
    /**
     * Generate email link with automatic subject
     */
    protected function generate_email_link($lang_code) {
        $email = get_option("udet_{$lang_code}_email", '');
        if (empty($email)) {
            return '';
        }

        $subject = get_option("udet_{$lang_code}_email_subject", '');
        
        // Fallback ai subject predefiniti se non impostato
        if (empty($subject)) {
            $default_subjects = [
                'it' => 'Nuova richiesta di contatto',
                'en' => 'New contact request',
                'es' => 'Nueva solicitud de contacto',
                'fr' => 'Nouvelle demande de contact',
                'de' => 'Neue Kontaktanfrage'
            ];
            $subject = $default_subjects[$lang_code] ?? $default_subjects['it'];
        }
        
        $dominio = get_option("udet_{$lang_code}_dominio", '');
        
        $full_subject = $subject . ' ' . $dominio;
        
        return 'mailto:' . $email . '?subject=' . rawurlencode($full_subject);
    }

    /**
     * Generate phone link with +39 prefix
     */
    protected function generate_phone_link($lang_code, $field_type) {
        $phone = get_option("udet_{$lang_code}_{$field_type}", '');
        if (empty($phone)) {
            return '';
        }

        // Remove all non-numeric characters except +
        $clean_phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Add +39 if not already present
        if (!$this->str_starts_with($clean_phone, '+')) {
            $clean_phone = '+39' . preg_replace('/^39/', '', $clean_phone);
        }

        return 'tel:' . $clean_phone;
    }

    /**
     * Generate WhatsApp link
     */
    protected function generate_whatsapp_link($lang_code) {
        $whatsapp = get_option("udet_{$lang_code}_whatsapp", '');
        if (empty($whatsapp)) {
            return '';
        }

        // Remove all non-numeric characters except +
        $clean_whatsapp = preg_replace('/[^0-9+]/', '', $whatsapp);
        
        // Add +39 if not already present
        if (!$this->str_starts_with($clean_whatsapp, '+')) {
            $clean_whatsapp = '+39' . preg_replace('/^39/', '', $clean_whatsapp);
        }

        // Get domain for message
        $dominio = get_option("udet_{$lang_code}_dominio", '');
        $message = '';
        if (!empty($dominio)) {
            // Clean domain to extract just the domain name
            $domain_name = preg_replace('#^https?://(www\.)?#i', '', $dominio);
            $domain_name = preg_replace('#/.*$#', '', $domain_name);
            $message = 'richiesta inviata da www.' . $domain_name;
        }

        $whatsapp_url = 'https://wa.me/' . $clean_whatsapp;
        if (!empty($message)) {
            $whatsapp_url .= '?text=' . rawurlencode($message);
        }

        return $whatsapp_url;
    }

    /**
     * Generate social network link
     */
    protected function generate_social_link($lang_code, $social_key, $base_url) {
        $value = get_option("udet_{$lang_code}_social_{$social_key}", '');
        if (empty($value)) {
            return '';
        }

        // Controlla se il valore è già un URL completo
        if ($this->str_starts_with($value, 'http://') || $this->str_starts_with($value, 'https://')) {
            return $value; // Restituisci l'URL completo così com'è
        }

        // Altrimenti trattalo come username e concatena con base_url
        return $base_url . $value;
    }

    /**
     * Get formatted phone number for display
     */
    protected function format_phone_display($phone) {
        if (empty($phone)) {
            return '';
        }

        // Remove all non-numeric characters except + and spaces
        $clean_phone = preg_replace('/[^0-9+\s()]/', '', $phone);
        
        // Add +39 if not already present
        if (!$this->str_starts_with($clean_phone, '+')) {
            $clean_phone = '+39 ' . preg_replace('/^39/', '', $clean_phone);
        }

        return $clean_phone;
    }

    /**
     * Get option value with language fallback
     */
    protected function get_option_with_fallback($option_key, $lang_code, $default = '') {
        $value = get_option("udet_{$lang_code}_{$option_key}", '');
        
        // If empty and not Italian, try to get Italian value as fallback
        if (empty($value) && $lang_code !== 'it') {
            $value = get_option("udet_it_{$option_key}", '');
        }
        
        return !empty($value) ? $value : $default;
    }

    /**
     * Sanitize output for HTML display
     */
    protected function sanitize_output($value, $context = 'text') {
        switch ($context) {
            case 'url':
                return esc_url($value);
            case 'html':
                return wp_kses_post($value);
            case 'attr':
                return esc_attr($value);
            case 'form_message':
                // Decodifica le entità HTML per i messaggi del form
                return esc_html(html_entity_decode($value, ENT_QUOTES, 'UTF-8'));
            case 'form_privacy':
                // Per il campo privacy, decodifica entità e permetti link
                $decoded_value = html_entity_decode($value, ENT_QUOTES, 'UTF-8');
                return wp_kses($decoded_value, [
                    'a' => [
                        'href' => true,
                        'target' => true,
                        'rel' => true
                    ]
                ]);
            default:
                return esc_html($value);
        }
    }

    /**
     * Get form message with proper encoding
     */
    protected function get_form_message($lang_code, $field_key) {
        $option_key = "udet_{$lang_code}_{$field_key}";
        $value = get_option($option_key, '');
        
        if (empty($value)) {
            return '';
        }
        
        // Gestisci il tipo di encoding in base al campo
        if ($field_key === 'form_privacy_message') {
            return $this->sanitize_output($value, 'form_privacy');
        } else {
            return $this->sanitize_output($value, 'form_message');
        }
    }

    /**
     * Check if field should be displayed (not empty)
     */
    protected function should_display($value) {
        return !empty(trim($value));
    }

    /**
     * Get current language code from Polylang if available
     */
    protected function get_current_language() {
        if (function_exists('pll_current_language')) {
            return pll_current_language();
        }
        
        // Fallback to Italian if no multilingual plugin
        return 'it';
    }

    /**
     * Auto-detect language based on current context
     */
    protected function get_auto_language_value($field_key) {
        $current_lang = $this->get_current_language();
        $active_languages = get_option('dr_be_active_languages', ['it']);
        
        // If current language is active, use it
        if (in_array($current_lang, $active_languages)) {
            return get_option("udet_{$current_lang}_{$field_key}", '');
        }
        
        // Otherwise, use the first active language
        $first_lang = $active_languages[0] ?? 'it';
        return get_option("udet_{$first_lang}_{$field_key}", '');
    }

    /**
     * Generate structured data for contact information
     */
    protected function get_structured_data($lang_code) {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => get_option("udet_{$lang_code}_nome_sito", ''),
            'url' => get_option("udet_{$lang_code}_dominio", ''),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => get_option("udet_{$lang_code}_indirizzo", '')
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => $this->format_phone_display(get_option("udet_{$lang_code}_telefono", '')),
                'email' => get_option("udet_{$lang_code}_email", ''),
                'contactType' => 'customer service'
            ]
        ];

        // Add social media profiles
        $social_networks = ['facebook', 'instagram', 'linkedin', 'twitter', 'pinterest'];
        $social_profiles = [];
        
        foreach ($social_networks as $social) {
            $username = get_option("udet_{$lang_code}_social_{$social}", '');
            if (!empty($username)) {
                $social_profiles[] = $this->generate_social_link($lang_code, $social, $this->get_social_base_url($social));
            }
        }
        
        if (!empty($social_profiles)) {
            $data['sameAs'] = $social_profiles;
        }

        return $data;
    }

    /**
     * Get social media base URL
     */
    private function get_social_base_url($social_key) {
        $base_urls = [
            'facebook' => 'https://facebook.com/',
            'instagram' => 'https://instagram.com/',
            'linkedin' => 'https://linkedin.com/company/',
            'twitter' => 'https://twitter.com/',
            'pinterest' => 'https://pinterest.com/'
        ];

        return $base_urls[$social_key] ?? '';
    }
}

class DR_BE_Multilang_Elementor {
    private $admin_instance;

    public function __construct($admin_instance) {
        $this->admin_instance = $admin_instance;
        
        // Debug: Log that Elementor integration is being initialized
        // error_log('DR Business Entry: Elementor integration initialized with admin instance: ' . (is_object($admin_instance) ? get_class($admin_instance) : 'null'));
        
        // Declare unified tag classes first
        $this->declare_unified_tag_classes();
        
        // Hook più sicuro per Elementor
        add_action('elementor/dynamic_tags/register', [$this, 'register_dynamic_tags'], 10);
        add_action('elementor/frontend/after_enqueue_styles', [$this, 'enqueue_styles']);
    }

    private function declare_unified_tag_classes() {
        // Classes will be declared outside this class
    }

    public function register_dynamic_tags($dynamic_tags) {
        // Debug: Log the start of tag registration
        // error_log('DR Business Entry: Starting dynamic tag registration...');
        
        // Verifica che Elementor sia disponibile
        if (!class_exists('\Elementor\Core\DynamicTags\Tag')) {
            // error_log('DR Business Entry: Elementor Tag class not available');
            return;
        }

        // Verifica che l'admin instance sia valida
        if (!$this->admin_instance || !method_exists($this->admin_instance, 'get_languages')) {
            // error_log('DR Business Entry: Admin instance not valid for Elementor integration');
            return;
        }

        $languages = $this->admin_instance->get_languages();
        $data_fields = $this->admin_instance->get_data_fields();
        $social_networks = $this->admin_instance->get_social_networks();
        $form_fields = $this->admin_instance->get_form_fields();
        $active_languages = get_option('dr_be_active_languages', ['it']);

        // Debug: Log the data we're working with
        // error_log('DR Business Entry: Starting tag registration for languages: ' . implode(', ', $active_languages));
        // error_log('DR Business Entry: Data fields count: ' . count($data_fields));
        // error_log('DR Business Entry: Data fields list: ' . implode(', ', array_keys($data_fields)));
        
        // Check specifically for dominio field
        /*
        if (isset($data_fields['dominio'])) {
            error_log('DR Business Entry: ✅ DOMINIO field found in data_fields with title: ' . $data_fields['dominio']);
        } else {
            error_log('DR Business Entry: ❌ DOMINIO field NOT found in data_fields');
        }
        */

        // Register tag groups for each active language
        foreach ($active_languages as $lang_code) {
            if (isset($languages[$lang_code])) {
                $lang_data = $languages[$lang_code];
                
                // Registra gruppo con controllo errori
                try {
                    \Elementor\Plugin::$instance->dynamic_tags->register_group(
                        'user-data-' . $lang_code,
                        [
                            'title' => $lang_data['flag'] . ' DR Business Entry - ' . $lang_data['name']
                        ]
                    );
                    // error_log('DR Business Entry: Registered group for ' . $lang_code);
                } catch (Exception $e) {
                    // error_log('DR Business Entry: Errore registrazione gruppo ' . $lang_code . ': ' . $e->getMessage());
                    continue;
                }

                // Registra i tag in modo sicuro
                $this->register_safe_tags($dynamic_tags, $lang_code, $lang_data, $data_fields, $social_networks, $form_fields);
            }
        }
        
        // Debug: Log completion
        // error_log('DR Business Entry: Dynamic tag registration completed');
    }

    private function register_safe_tags($dynamic_tags, $lang_code, $lang_data, $data_fields, $social_networks, $form_fields) {
        // Debug: log all data fields being processed
        // error_log('DR Business Entry: Processing data fields for ' . $lang_code . ': ' . print_r(array_keys($data_fields), true));
        
        // Register data field tags - create individual tags for each field
        foreach ($data_fields as $field_key => $field_title) {
            try {
                // Debug: Log each field being processed
                // error_log('DR Business Entry: Processing field: ' . $field_key . ' (' . $field_title . ') for ' . $lang_code);
                
                // Special case for dominio: create both TEXT and URL versions
                if ($field_key === 'dominio') {
                    // Create TEXT version (original dominio field)
                    $tag_class_name_text = 'DR_BE_Data_Tag_' . ucfirst($lang_code) . '_DominioText';
                    $this->create_specific_data_tag_class($tag_class_name_text, 'dominio_text', $field_title . ' (Testo)', $lang_code, $lang_data);
                    
                    $tag_text = new $tag_class_name_text();
                    $dynamic_tags->register($tag_text);
                    
                    // Create URL version
                    $tag_class_name_url = 'DR_BE_Data_Tag_' . ucfirst($lang_code) . '_DominioUrl';
                    $this->create_specific_data_tag_class($tag_class_name_url, 'dominio_url', $field_title . ' (Link)', $lang_code, $lang_data);
                    
                    $tag_url = new $tag_class_name_url();
                    $dynamic_tags->register($tag_url);
                    
                    // error_log('DR Business Entry: ✅ DOMINIO registered as both TEXT and URL for ' . $lang_code . ' - Text: ' . $tag_text->get_name() . ' | URL: ' . $tag_url->get_name());
                } else {
                    // Create a specific tag class for this field
                    $tag_class_name = 'DR_BE_Data_Tag_' . ucfirst($lang_code) . '_' . ucfirst(str_replace('_', '', $field_key));
                    $this->create_specific_data_tag_class($tag_class_name, $field_key, $field_title, $lang_code, $lang_data);
                    
                    $tag = new $tag_class_name();
                    $dynamic_tags->register($tag);
                    
                    // error_log('DR Business Entry: Registered specific data tag ' . $field_key . ' for ' . $lang_code . ' - Type: ' . (strpos($field_key, 'link_') === 0 ? 'URL' : 'TEXT'));
                }
            } catch (Exception $e) {
                // error_log('DR Business Entry: Errore registrazione tag data ' . $field_key . ': ' . $e->getMessage());
            }
        }

        // Register social network tags - create individual tags for each social
        foreach ($social_networks as $social_key => $social_data) {
            try {
                // Create a specific tag class for this social network
                $tag_class_name = 'DR_BE_Social_Tag_' . ucfirst($lang_code) . '_' . ucfirst($social_key);
                $this->create_specific_social_tag_class($tag_class_name, $social_key, $social_data, $lang_code, $lang_data);
                
                $tag = new $tag_class_name();
                $dynamic_tags->register($tag);
                // error_log('DR Business Entry: Registered specific social tag ' . $social_key . ' for ' . $lang_code);
            } catch (Exception $e) {
                // error_log('DR Business Entry: Errore registrazione tag social ' . $social_key . ': ' . $e->getMessage());
            }
        }

        // Register form field tags - create individual tags for each form field
        foreach ($form_fields as $field_key => $field_title) {
            try {
                // Create a specific tag class for this form field
                $tag_class_name = 'DR_BE_Form_Tag_' . ucfirst($lang_code) . '_' . ucfirst(str_replace('_', '', $field_key));
                $this->create_specific_form_tag_class($tag_class_name, $field_key, $field_title, $lang_code, $lang_data);
                
                $tag = new $tag_class_name();
                $dynamic_tags->register($tag);
                // error_log('DR Business Entry: Registered specific form tag ' . $field_key . ' for ' . $lang_code);
            } catch (Exception $e) {
                // error_log('DR Business Entry: Errore registrazione tag form ' . $field_key . ': ' . $e->getMessage());
            }
        }
    }

    private function create_specific_data_tag_class($class_name, $field_key, $field_title, $lang_code, $lang_data) {
        if (class_exists($class_name)) {
            // error_log('DR Business Entry: Class ' . $class_name . ' already exists, skipping creation');
            return;
        }

        // Create the specific class using eval (safe because we control all the inputs)
        $tag_name = 'user-data-' . $lang_code . '-' . str_replace('_', '-', $field_key);
        $tag_title = addslashes($lang_data['flag'] . ' ' . $field_title);
        $group_name = 'user-data-' . $lang_code;
        
        $categories_code = $this->get_categories_code_for_field($field_key);
        $render_code = $this->get_render_code_for_field($field_key, $lang_code);
        $output_code = $this->get_output_code_for_field($field_key);

        // Debug: Log what type of tag we're creating
        $tag_type = (strpos($field_key, 'link_') === 0 || $field_key === 'dominio') ? 'URL' : 'TEXT';
        // error_log('DR Business Entry: Creating ' . $tag_type . ' tag for field: ' . $field_key . ' (' . $field_title . ')');

        $class_code = "
        class {$class_name} extends DR_BE_Multilang_Tag_Base {
            public function get_name() {
                return '{$tag_name}';
            }
            
            public function get_title() {
                return '{$tag_title}';
            }
            
            public function get_group() {
                return '{$group_name}';
            }
            
            public function get_categories() {
                {$categories_code}
            }
            
            public function render() {
                \$lang_code = '{$lang_code}';
                \$field_key = '{$field_key}';
                \$option_key = 'udet_' . \$lang_code . '_' . \$field_key;
                \$value = get_option(\$option_key, '');
                
                // error_log('CBE Specific Tag Debug - Class: {$class_name}, Option: ' . \$option_key . ', Value: ' . \$value);
                
                try {
                    {$render_code}
                } catch (Exception \$e) {
                    // error_log('DR Business Entry: Errore generazione link {$field_key}: ' . \$e->getMessage());
                    \$value = get_option(\$option_key, '');
                }
                
                {$output_code}
            }
        }";

        eval($class_code);
        // error_log('DR Business Entry: Created class: ' . $class_name);
    }

    private function create_specific_social_tag_class($class_name, $social_key, $social_data, $lang_code, $lang_data) {
        if (class_exists($class_name)) {
            return;
        }

        $tag_name = 'user-data-' . $lang_code . '-social-' . $social_key;
        $tag_title = addslashes($lang_data['flag'] . ' ' . $social_data['name']);
        $group_name = 'user-data-' . $lang_code;
        $base_url = addslashes($social_data['base_url']);

        $class_code = "
        class {$class_name} extends DR_BE_Multilang_Tag_Base {
            public function get_name() {
                return '{$tag_name}';
            }
            
            public function get_title() {
                return '{$tag_title}';
            }
            
            public function get_group() {
                return '{$group_name}';
            }
            
            public function get_categories() {
                return [\Elementor\Modules\DynamicTags\Module::URL_CATEGORY, \Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY];
            }
            
            public function render() {
                \$lang_code = '{$lang_code}';
                \$social_key = '{$social_key}';
                \$base_url = '{$base_url}';
                
                try {
                    \$value = \$this->generate_social_link(\$lang_code, \$social_key, \$base_url);
                    // error_log('CBE Social Tag Debug - Social: {$social_key}, Lang: {$lang_code}, Value: ' . \$value);
                    echo esc_url(\$value);
                } catch (Exception \$e) {
                    // error_log('DR Business Entry: Errore generazione social link {$social_key}: ' . \$e->getMessage());
                    echo '';
                }
            }
        }";

        eval($class_code);
    }

    private function create_specific_form_tag_class($class_name, $field_key, $field_title, $lang_code, $lang_data) {
        if (class_exists($class_name)) {
            return;
        }

        $tag_name = 'user-data-' . $lang_code . '-form-' . str_replace('_', '-', $field_key);
        $tag_title = addslashes($lang_data['flag'] . ' ' . $field_title);
        $group_name = 'user-data-' . $lang_code;

        $class_code = "
        class {$class_name} extends DR_BE_Multilang_Tag_Base {
            public function get_name() {
                return '{$tag_name}';
            }
            
            public function get_title() {
                return '{$tag_title}';
            }
            
            public function get_group() {
                return '{$group_name}';
            }
            
            public function get_categories() {
                return [\Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY];
            }
            
            public function render() {
                \$lang_code = '{$lang_code}';
                \$field_key = '{$field_key}';
                \$option_key = 'udet_' . \$lang_code . '_' . \$field_key;
                \$value = get_option(\$option_key, '');
                
                // error_log('CBE Form Tag Debug - Class: {$class_name}, Option: ' . \$option_key . ', Value: ' . \$value);
                
                // Per il campo privacy, mantieni HTML per i link ma decodifica le entità
                if (\$field_key === 'form_privacy_message') {
                    // Decodifica le entità HTML e permetti i tag di link
                    \$decoded_value = html_entity_decode(\$value, ENT_QUOTES, 'UTF-8');
                    echo wp_kses(\$decoded_value, [
                        'a' => [
                            'href' => true,
                            'target' => true,
                            'rel' => true
                        ]
                    ]);
                } else {
                    // Per gli altri messaggi, decodifica le entità HTML ma mantieni il testo sicuro
                    echo esc_html(html_entity_decode(\$value, ENT_QUOTES, 'UTF-8'));
                }
            }
        }";

        eval($class_code);
    }

    private function get_categories_code_for_field($field_key) {
        if (strpos($field_key, 'link_') === 0 || $field_key === 'dominio_url') {
            // error_log('DR Business Entry: Field ' . $field_key . ' set as URL_CATEGORY');
            return 'return [\Elementor\Modules\DynamicTags\Module::URL_CATEGORY];';
        }
        
        // error_log('DR Business Entry: Field ' . $field_key . ' set as TEXT_CATEGORY');
        return 'return [\Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY];';
    }

    private function get_render_code_for_field($field_key, $lang_code) {
        if (strpos($field_key, 'link_email') !== false) {
            return "\$value = \$this->generate_email_link('{$lang_code}');";
        } elseif (strpos($field_key, 'link_telefono') !== false || strpos($field_key, 'link_cellulare') !== false) {
            $base_field = str_replace('link_', '', $field_key);
            return "\$value = \$this->generate_phone_link('{$lang_code}', '{$base_field}');";
        } elseif (strpos($field_key, 'link_whatsapp') !== false) {
            return "\$value = \$this->generate_whatsapp_link('{$lang_code}');";
        } elseif ($field_key === 'dominio_text' || $field_key === 'dominio_url') {
            return "\$value = get_option('udet_{$lang_code}_dominio', '');";
        }
        
        return "// No special processing needed";
    }

    private function get_output_code_for_field($field_key) {
        if ($field_key === 'iframe_mappa') {
            return "echo wp_kses(\$value, [
                'iframe' => [
                    'src' => true,
                    'width' => true,
                    'height' => true,
                    'frameborder' => true,
                    'allowfullscreen' => true,
                    'style' => true,
                    'class' => true,
                    'loading' => true
                ]
            ]);";
        }
        
        // For link fields and dominio_url, output as URL
        if (strpos($field_key, 'link_') === 0 || $field_key === 'dominio_url') {
            return "echo esc_url(\$value);";
        }
        
        // For dominio_text, output as text only
        if ($field_key === 'dominio_text') {
            return "echo esc_html(\$value);";
        }
        
        return "echo esc_html(\$value);";
    }

    public function enqueue_styles() {
        // Carica Font Awesome per le icone social
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css',
            [],
            '6.5.1'
        );
    }
} 