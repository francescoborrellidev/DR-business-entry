<?php

if (!defined('ABSPATH')) {
    exit;
}

class DR_BE_Admin {
    private $options_group = 'dr_be_options';
    private $options_page = 'dr-business-entry-settings';

    public function __construct() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        
        // Carica la classe per i social media
        require_once DR_BE_PATH . 'includes/admin/class-dr-be-social.php';
    }

    public function add_admin_menu() {
        add_options_page(
            __('DR Business Entry Settings', 'dr-business-entry'),
            __('DR Business Entry', 'dr-business-entry'),
            'manage_options',
            $this->options_page,
            [$this, 'render_settings_page']
        );
    }

    public function register_settings() {
        // Registra le impostazioni base
        register_setting($this->options_group, 'dr_be_nome_sito');
        register_setting($this->options_group, 'dr_be_dominio_sito');
        register_setting($this->options_group, 'dr_be_indirizzo');
        register_setting($this->options_group, 'dr_be_indirizzo_link');
        register_setting($this->options_group, 'dr_be_iframe_mappa');
        register_setting($this->options_group, 'dr_be_email_contatto');
        register_setting($this->options_group, 'dr_be_numero_di_telefono', [
            'sanitize_callback' => [$this, 'sanitize_phone_display']
        ]);
        register_setting($this->options_group, 'dr_be_telefono_link', [
            'sanitize_callback' => [$this, 'sanitize_phone_link']
        ]);
        register_setting($this->options_group, 'dr_be_whatsapp', [
            'sanitize_callback' => [$this, 'sanitize_phone_display']
        ]);
        register_setting($this->options_group, 'dr_be_whatsapp_link', [
            'sanitize_callback' => [$this, 'sanitize_phone_link']
        ]);
        register_setting($this->options_group, 'dr_be_codice_fiscale_piva');
        register_setting($this->options_group, 'dr_be_is_hospitality', [
            'type' => 'boolean',
            'default' => false
        ]);
        register_setting($this->options_group, 'dr_be_cin');

        // Registra le impostazioni per i social media
        DR_BE_Social::register_settings();

        // Sezione informazioni principali
        add_settings_section(
            'dr_be_main_section',
            __('Business Information', 'dr-business-entry'),
            [$this, 'section_description'],
            $this->options_page
        );

        // Registra i campi principali
        $this->add_settings_fields();

        // Aggiungi la sezione social media
        DR_BE_Social::add_settings_section($this->options_page);
    }

    public function sanitize_phone_display($input) {
        // Permette spazi, parentesi e trattini per la visualizzazione
        return preg_replace('/[^0-9\s()\-+]/', '', $input);
    }

    public function sanitize_phone_link($input) {
        // Permette solo numeri e il segno + per il link
        return preg_replace('/[^0-9+]/', '', $input);
    }

    public function section_description() {
        echo '<p>' . __('Enter your business information below. These fields will be available as dynamic tags in Elementor.', 'dr-business-entry') . '</p>';
    }

    private function add_settings_fields() {
        $fields = [
            'nome_sito' => [
                'label' => __('Site Name', 'dr-business-entry'),
                'type' => 'text'
            ],
            'dominio_sito' => [
                'label' => __('Domain', 'dr-business-entry'),
                'type' => 'text'
            ],
            'indirizzo' => [
                'label' => __('Address', 'dr-business-entry'),
                'type' => 'text'
            ],
            'indirizzo_link' => [
                'label' => __('Address Link', 'dr-business-entry'),
                'type' => 'url'
            ],
            'iframe_mappa' => [
                'label' => __('Map iFrame', 'dr-business-entry'),
                'type' => 'textarea'
            ],
            'email_contatto' => [
                'label' => __('Contact Email', 'dr-business-entry'),
                'type' => 'email'
            ],
            'numero_di_telefono' => [
                'label' => __('Phone Number (Display)', 'dr-business-entry'),
                'type' => 'text',
                'description' => __('Enter the phone number as you want it to be displayed (e.g., +39 123 456 7890)', 'dr-business-entry')
            ],
            'telefono_link' => [
                'label' => __('Phone Number (Link)', 'dr-business-entry'),
                'type' => 'text',
                'description' => __('Enter only numbers and + symbol (e.g., +391234567890)', 'dr-business-entry')
            ],
            'whatsapp' => [
                'label' => __('WhatsApp Number (Display)', 'dr-business-entry'),
                'type' => 'text',
                'description' => __('Enter the WhatsApp number as you want it to be displayed', 'dr-business-entry')
            ],
            'whatsapp_link' => [
                'label' => __('WhatsApp Number (Link)', 'dr-business-entry'),
                'type' => 'text',
                'description' => __('Enter only numbers and + symbol (e.g., +391234567890)', 'dr-business-entry')
            ],
            'codice_fiscale_piva' => [
                'label' => __('Codice Fiscale / Partita IVA', 'dr-business-entry'),
                'type' => 'text',
                'description' => __('Enter your Codice Fiscale or Partita IVA', 'dr-business-entry')
            ],
            'is_hospitality' => [
                'label' => __('Is Hospitality Structure', 'dr-business-entry'),
                'type' => 'checkbox',
                'description' => __('Check if this is a hospitality structure', 'dr-business-entry')
            ],
            'cin' => [
                'label' => __('CIN', 'dr-business-entry'),
                'type' => 'text',
                'description' => __('Enter the CIN (Codice Identificativo Nazionale) for hospitality structures', 'dr-business-entry')
            ],
        ];

        foreach ($fields as $field_id => $field) {
            $args = [
                'field_id' => $field_id,
                'type' => $field['type']
            ];

            if (isset($field['description'])) {
                $args['description'] = $field['description'];
            }

            add_settings_field(
                "dr_be_{$field_id}",
                $field['label'],
                [$this, 'render_field'],
                $this->options_page,
                'dr_be_main_section',
                $args
            );
        }
    }

    public function render_field($args) {
        $field_id = $args['field_id'];
        $type = $args['type'];
        $option_name = "dr_be_{$field_id}";
        $value = get_option($option_name);

        switch ($type) {
            case 'textarea':
                printf(
                    '<textarea class="large-text code" id="%s" name="%s" rows="5">%s</textarea>',
                    esc_attr($option_name),
                    esc_attr($option_name),
                    esc_textarea($value)
                );
                break;
            
            case 'checkbox':
                printf(
                    '<input type="checkbox" id="%s" name="%s" value="1" %s />',
                    esc_attr($option_name),
                    esc_attr($option_name),
                    checked(1, $value, false)
                );
                break;
            
            default:
                printf(
                    '<input type="%s" class="regular-text" id="%s" name="%s" value="%s" />',
                    esc_attr($type),
                    esc_attr($option_name),
                    esc_attr($option_name),
                    esc_attr($value)
                );
                break;
        }

        if (isset($args['description'])) {
            printf('<p class="description">%s</p>', esc_html($args['description']));
        }
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields($this->options_group);
                do_settings_sections($this->options_page);
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
} 