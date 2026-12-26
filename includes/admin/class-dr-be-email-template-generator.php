<?php
/**
 * DR Email Template Generator
 *
 * Genera template HTML per le email dei form Elementor
 * con i dati aziendali dal plugin DR Business Entry
 *
 * @package DR_BE
 * @since 3.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class DR_BE_Email_Template_Generator {

    private $admin_instance;

    /**
     * Traduzioni per i template email
     */
    private $translations = [
        'it' => [
            'new_request_from' => 'Nuova richiesta dal sito',
            'new_request_title' => 'Nuova richiesta dal form',
            'intro_admin' => 'Hai ricevuto una nuova richiesta di contatto dal sito. Ecco i dati inviati:',
            'received_from' => 'Ricevuta da',
            'data_received' => 'Dati ricevuti:',
            'follow_us' => 'Seguici:',
            'confirm_request' => 'Conferma richiesta',
            'thank_you' => 'Grazie',
            'message_arrived' => 'il tuo messaggio &egrave; arrivato a destinazione.',
            'request_received' => 'Abbiamo ricevuto la tua richiesta e la leggeremo con attenzione.',
            'we_will_contact' => 'Ti ricontatteremo al pi&ugrave; presto per risponderti.',
            'your_data_summary' => 'Riepilogo dei tuoi dati:',
            'what_happens_now' => 'Cosa succede ora?',
            'next_steps' => 'Non devi fare altro: puoi conservare questa email come conferma. Ti risponderemo appena possibile.',
            'vat' => 'P.IVA'
        ],
        'en' => [
            'new_request_from' => 'New request from website',
            'new_request_title' => 'New request from form',
            'intro_admin' => 'You have received a new contact request from the website. Here is the submitted data:',
            'received_from' => 'Received from',
            'data_received' => 'Data received:',
            'follow_us' => 'Follow us:',
            'confirm_request' => 'Request confirmation',
            'thank_you' => 'Thank you',
            'message_arrived' => 'your message has been received.',
            'request_received' => 'We have received your request and will read it carefully.',
            'we_will_contact' => 'We will get back to you as soon as possible.',
            'your_data_summary' => 'Summary of your data:',
            'what_happens_now' => 'What happens now?',
            'next_steps' => 'There is nothing else you need to do: you can keep this email as confirmation. We will reply as soon as we can.',
            'vat' => 'VAT'
        ],
        'es' => [
            'new_request_from' => 'Nueva solicitud del sitio web',
            'new_request_title' => 'Nueva solicitud del formulario',
            'intro_admin' => 'Has recibido una nueva solicitud de contacto desde el sitio web. Estos son los datos enviados:',
            'received_from' => 'Recibida de',
            'data_received' => 'Datos recibidos:',
            'follow_us' => 'S&iacute;guenos:',
            'confirm_request' => 'Confirmaci&oacute;n de solicitud',
            'thank_you' => 'Gracias',
            'message_arrived' => 'tu mensaje ha llegado a destino.',
            'request_received' => 'Hemos recibido tu solicitud y la leeremos con atenci&oacute;n.',
            'we_will_contact' => 'Te responderemos lo antes posible.',
            'your_data_summary' => 'Resumen de tus datos:',
            'what_happens_now' => '&iquest;Qu&eacute; sucede ahora?',
            'next_steps' => 'No tienes que hacer nada m&aacute;s: puedes conservar este correo como confirmaci&oacute;n. Te responderemos en cuanto podamos.',
            'vat' => 'NIF'
        ],
        'fr' => [
            'new_request_from' => 'Nouvelle demande du site',
            'new_request_title' => 'Nouvelle demande du formulaire',
            'intro_admin' => 'Vous avez re&ccedil;u une nouvelle demande de contact depuis le site. Voici les donn&eacute;es envoy&eacute;es&nbsp;:',
            'received_from' => 'Re&ccedil;ue de',
            'data_received' => 'Donn&eacute;es re&ccedil;ues:',
            'follow_us' => 'Suivez-nous:',
            'confirm_request' => 'Confirmation de demande',
            'thank_you' => 'Merci',
            'message_arrived' => 'votre message est bien arriv&eacute;.',
            'request_received' => 'Nous avons bien re&ccedil;u votre demande et nous la lirons avec attention.',
            'we_will_contact' => 'Nous vous recontacterons dans les plus brefs d&eacute;lais.',
            'your_data_summary' => 'R&eacute;capitulatif de vos donn&eacute;es:',
            'what_happens_now' => 'Que se passe-t-il maintenant?',
            'next_steps' => 'Vous n\'avez rien d\'autre &agrave; faire&nbsp;: vous pouvez conserver cet e-mail comme confirmation. Nous vous r&eacute;pondrons d&egrave;s que possible.',
            'vat' => 'TVA'
        ],
        'de' => [
            'new_request_from' => 'Neue Anfrage von der Website',
            'new_request_title' => 'Neue Anfrage vom Formular',
            'intro_admin' => 'Sie haben eine neue Kontaktanfrage &uuml;ber die Website erhalten. Hier sind die &uuml;bermittelten Daten:',
            'received_from' => 'Erhalten von',
            'data_received' => 'Erhaltene Daten:',
            'follow_us' => 'Folgen Sie uns:',
            'confirm_request' => 'Anfragebest&auml;tigung',
            'thank_you' => 'Vielen Dank',
            'message_arrived' => 'Ihre Nachricht ist angekommen.',
            'request_received' => 'Wir haben Ihre Anfrage erhalten und werden sie aufmerksam lesen.',
            'we_will_contact' => 'Wir melden uns so schnell wie m&ouml;glich bei Ihnen.',
            'your_data_summary' => 'Zusammenfassung Ihrer Daten:',
            'what_happens_now' => 'Was passiert jetzt?',
            'next_steps' => 'Sie m&uuml;ssen nichts weiter tun: Sie k&ouml;nnen diese E-Mail als Best&auml;tigung aufbewahren. Wir antworten Ihnen so bald wie m&ouml;glich.',
            'vat' => 'USt-IdNr.'
        ]
    ];

    public function __construct($admin_instance = null) {
        $this->admin_instance = $admin_instance;

        // AJAX handlers
        add_action('wp_ajax_dr_be_scan_elementor_forms', [$this, 'ajax_scan_forms']);
        add_action('wp_ajax_dr_be_get_form_fields', [$this, 'ajax_get_form_fields']);
        add_action('wp_ajax_dr_be_generate_email_template', [$this, 'ajax_generate_template']);
    }

    /**
     * Ottieni traduzione per chiave e lingua
     */
    private function t($key, $lang = 'it') {
        return $this->translations[$lang][$key] ?? $this->translations['it'][$key] ?? $key;
    }

    /**
     * Scansiona tutte le pagine per trovare form Elementor
     */
    public function ajax_scan_forms() {
        check_ajax_referer('dr_be_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }

        $forms = $this->find_elementor_forms();

        wp_send_json_success([
            'forms' => $forms,
            'count' => count($forms)
        ]);
    }

    /**
     * Trova tutti i form Elementor nel sito
     */
    private function find_elementor_forms() {
        global $wpdb;

        $forms = [];

        // Query per trovare tutti i post con dati Elementor
        $posts = $wpdb->get_results("
            SELECT p.ID, p.post_title, p.post_type, pm.meta_value
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE pm.meta_key = '_elementor_data'
            AND p.post_status = 'publish'
            AND pm.meta_value LIKE '%\"widgetType\":\"form\"%'
        ");

        foreach ($posts as $post) {
            $elementor_data = json_decode($post->meta_value, true);

            if (is_array($elementor_data)) {
                $found_forms = $this->extract_forms_from_elementor_data($elementor_data, $post);
                $forms = array_merge($forms, $found_forms);
            }
        }

        return $forms;
    }

    /**
     * Estrae i form dai dati Elementor (ricorsivo)
     */
    private function extract_forms_from_elementor_data($elements, $post, &$forms = []) {
        foreach ($elements as $element) {
            // Se è un widget form
            if (isset($element['widgetType']) && $element['widgetType'] === 'form') {
                $form_name = $element['settings']['form_name'] ?? 'Form senza nome';
                $form_id = $element['id'] ?? '';

                $fields = $this->extract_form_fields($element['settings']);

                $forms[] = [
                    'post_id' => $post->ID,
                    'post_title' => $post->post_title,
                    'post_type' => $post->post_type,
                    'form_id' => $form_id,
                    'form_name' => $form_name,
                    'fields' => $fields,
                    'edit_url' => admin_url('post.php?post=' . $post->ID . '&action=elementor')
                ];
            }

            // Ricorsione per elementi figli
            if (!empty($element['elements'])) {
                $this->extract_forms_from_elementor_data($element['elements'], $post, $forms);
            }
        }

        return $forms;
    }

    /**
     * Estrae i campi da un form Elementor
     */
    private function extract_form_fields($settings) {
        $fields = [];

        if (!empty($settings['form_fields'])) {
            foreach ($settings['form_fields'] as $field) {
                $field_id = $field['custom_id'] ?? $field['_id'] ?? '';
                $field_type = $field['field_type'] ?? 'text';
                $field_label = $field['field_label'] ?? '';
                $field_placeholder = $field['placeholder'] ?? '';

                // Salta campi nascosti e bottoni
                if (in_array($field_type, ['hidden', 'step', 'recaptcha', 'recaptcha_v3', 'honeypot'])) {
                    continue;
                }

                $fields[] = [
                    'id' => $field_id,
                    'type' => $field_type,
                    'label' => $field_label,
                    'placeholder' => $field_placeholder,
                    'required' => !empty($field['required'])
                ];
            }
        }

        return $fields;
    }

    /**
     * AJAX: Ottieni i campi di un form specifico
     */
    public function ajax_get_form_fields() {
        check_ajax_referer('dr_be_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }

        $post_id = intval($_POST['post_id'] ?? 0);
        $form_id = sanitize_text_field($_POST['form_id'] ?? '');

        if (!$post_id) {
            wp_send_json_error('Post ID mancante');
        }

        $elementor_data = get_post_meta($post_id, '_elementor_data', true);
        $data = json_decode($elementor_data, true);

        if (!is_array($data)) {
            wp_send_json_error('Dati Elementor non validi');
        }

        $form = $this->find_form_by_id($data, $form_id);

        if (!$form) {
            wp_send_json_error('Form non trovato');
        }

        wp_send_json_success([
            'fields' => $this->extract_form_fields($form['settings'])
        ]);
    }

    /**
     * Trova un form per ID nei dati Elementor
     */
    private function find_form_by_id($elements, $form_id) {
        foreach ($elements as $element) {
            if (isset($element['widgetType']) && $element['widgetType'] === 'form') {
                if (($element['id'] ?? '') === $form_id) {
                    return $element;
                }
            }

            if (!empty($element['elements'])) {
                $found = $this->find_form_by_id($element['elements'], $form_id);
                if ($found) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * AJAX: Genera il template email
     */
    public function ajax_generate_template() {
        check_ajax_referer('dr_be_nonce', 'nonce');

        $fields = json_decode(stripslashes($_POST['fields'] ?? '[]'), true);
        $template_type = sanitize_text_field($_POST['template_type'] ?? 'admin');
        $lang_code = sanitize_text_field($_POST['lang_code'] ?? 'it');
        $form_name = sanitize_text_field($_POST['form_name'] ?? 'Modulo di contatto');
        $logo_url = esc_url_raw($_POST['logo_url'] ?? '');

        // Colori
        $colors = [
            'primary' => sanitize_hex_color($_POST['color_primary'] ?? '#C6A15B'),
            'header_bg' => sanitize_hex_color($_POST['color_header_bg'] ?? '#ffffff'),
            'footer_bg' => sanitize_hex_color($_POST['color_footer_bg'] ?? '#0B0F14'),
            'footer_text' => sanitize_hex_color($_POST['color_footer_text'] ?? '#ffffff'),
        ];

        // Raccogli dati aziendali
        $business_data = $this->get_business_data($lang_code);

        // Usa logo custom se fornito
        if (!empty($logo_url)) {
            $business_data['logo_url'] = $logo_url;
        }

        // Genera il template appropriato
        if ($template_type === 'admin') {
            $html = $this->generate_admin_template($fields, $business_data, $form_name, $lang_code, $colors);
        } else {
            $html = $this->generate_client_template($fields, $business_data, $form_name, $lang_code, $colors);
        }

        wp_send_json_success([
            'html' => $html,
            'type' => $template_type
        ]);
    }

    /**
     * Raccoglie i dati aziendali dal plugin
     */
    private function get_business_data($lang_code = 'it') {
        // Logo del sito
        $custom_logo_id = get_theme_mod('custom_logo');
        $logo_url = '';
        if ($custom_logo_id) {
            $logo_url = wp_get_attachment_image_url($custom_logo_id, 'medium');
        }

        return [
            'logo_url' => $logo_url,
            'nome_sito' => get_option("udet_{$lang_code}_nome_sito", get_bloginfo('name')),
            'dominio' => get_option("udet_{$lang_code}_dominio", home_url()),
            'indirizzo' => get_option("udet_{$lang_code}_indirizzo", ''),
            'email' => get_option("udet_{$lang_code}_email", ''),
            'telefono' => get_option("udet_{$lang_code}_telefono", ''),
            'cellulare' => get_option("udet_{$lang_code}_cellulare", ''),
            'piva' => get_option("udet_{$lang_code}_piva", ''),
            'privacy_policy_link' => get_option("udet_{$lang_code}_privacy_policy_link", '/privacy-policy/'),
            'social' => [
                'facebook' => get_option("udet_{$lang_code}_social_facebook", ''),
                'instagram' => get_option("udet_{$lang_code}_social_instagram", ''),
                'linkedin' => get_option("udet_{$lang_code}_social_linkedin", ''),
                'twitter' => get_option("udet_{$lang_code}_social_twitter", ''),
            ]
        ];
    }

    /**
     * Genera template per ADMIN (gestore sito)
     * Usa [all-fields] per semplicità
     */
    private function generate_admin_template($fields, $business_data, $form_name, $lang_code = 'it', $colors = []) {
        // Colori default
        $colors = wp_parse_args($colors, [
            'primary' => '#C6A15B',
            'header_bg' => '#ffffff',
            'footer_bg' => '#0B0F14',
            'footer_text' => '#ffffff',
        ]);

        // Calcola colore testo header (scuro se sfondo chiaro, chiaro se sfondo scuro)
        $header_text = $this->get_contrast_color($colors['header_bg']);
        $footer_link = $this->lighten_color($colors['primary'], 30);

        $logo_html = '';
        if (!empty($business_data['logo_url'])) {
            $logo_html = '<img src="' . esc_url($business_data['logo_url']) . '" width="160" alt="' . esc_attr($business_data['nome_sito']) . '" style="display:block;">';
        } else {
            $logo_html = '<h2 style="margin:0; color:' . $header_text . '; font-size:20px;">' . esc_html($business_data['nome_sito']) . '</h2>';
        }

        // Estrai dominio pulito
        $domain_clean = preg_replace('#^https?://(www\.)?#', '', $business_data['dominio']);
        $domain_clean = rtrim($domain_clean, '/');

        $html = '<table role="presentation" width="100%" bgcolor="#f3f4f6" style="border-spacing:0; border-collapse:collapse; background-color:#f3f4f6;">
<tr>
<td align="center" style="padding:24px 12px;">

<table role="article" width="600" style="width:600px; max-width:100%; background-color:#ffffff; border-radius:8px; border-spacing:0; border-collapse:collapse; border:1px solid #e5e7eb;">

<!-- Header -->
<tr>
<td style="background-color:' . esc_attr($colors['header_bg']) . '; padding:24px 32px; border-bottom:1px solid #e5e7eb;">
<table role="presentation" width="100%" style="border-spacing:0; border-collapse:collapse;">
<tr>
<td>' . $logo_html . '</td>
<td align="right" style="font-family:system-ui,-apple-system,sans-serif; color:#6b7280; font-size:12px;">
' . $this->t('new_request_from', $lang_code) . '
</td>
</tr>
</table>
</td>
</tr>

<!-- Titolo -->
<tr>
<td style="padding:32px 32px 16px 32px;">
<h1 style="margin:0 0 8px 0; font-family:system-ui,-apple-system,sans-serif; color:#0B0F14; font-size:22px; font-weight:700;">
' . $this->t('new_request_title', $lang_code) . ' "' . esc_html($form_name) . '"
</h1>
<p style="margin:0; font-family:system-ui,-apple-system,sans-serif; color:#6b7280; font-size:14px;">
' . $this->t('received_from', $lang_code) . ' <strong>' . esc_html($domain_clean) . '</strong>
</p>
</td>
</tr>

<!-- Testo introduttivo -->
<tr>
<td style="padding:0 32px 20px 32px; font-family:system-ui,-apple-system,sans-serif; color:#4b5563; font-size:14px; line-height:1.6;">
' . $this->t('intro_admin', $lang_code) . '
</td>
</tr>

<!-- Dati del form -->
<tr>
<td style="padding:0 32px 32px 32px;">
<table role="presentation" width="100%" style="background-color:#f9fafb; border-radius:8px; border:1px solid #e5e7eb; border-spacing:0; border-collapse:collapse;">
<tr>
<td style="padding:20px;">
<p style="margin:0 0 16px 0; font-family:system-ui,-apple-system,sans-serif; font-size:13px; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:#6b7280;">
' . $this->t('data_received', $lang_code) . '
</p>
<div style="font-family:system-ui,-apple-system,sans-serif; font-size:14px; color:#374151; line-height:1.8;">
[all-fields]
</div>
</td>
</tr>
</table>
</td>
</tr>

<!-- Footer -->
<tr>
<td style="background-color:' . esc_attr($colors['footer_bg']) . '; padding:24px 32px;">
<table role="presentation" width="100%" style="border-spacing:0; border-collapse:collapse;">
<tr>
<td style="vertical-align:top;">
<p style="margin:0 0 8px 0; font-family:system-ui,-apple-system,sans-serif; font-size:13px; color:' . esc_attr($colors['footer_text']) . '; font-weight:600;">
' . esc_html($business_data['nome_sito']) . '
</p>
<p style="margin:0; font-family:system-ui,-apple-system,sans-serif; font-size:12px; color:#9ca3af; line-height:1.6;">';

        if (!empty($business_data['indirizzo'])) {
            $html .= esc_html($business_data['indirizzo']) . '<br>';
        }
        if (!empty($business_data['piva'])) {
            $html .= $this->t('vat', $lang_code) . ' ' . esc_html($business_data['piva']) . '<br>';
        }

        $html .= '<a href="' . esc_url($business_data['dominio']) . '" style="color:' . esc_attr($footer_link) . '; text-decoration:underline;">' . esc_html($business_data['nome_sito']) . '</a>
</p>
</td>
<td align="right" style="vertical-align:top;">
<p style="margin:0; font-family:system-ui,-apple-system,sans-serif; font-size:11px; color:#9ca3af;">';

        $social_links = [];
        if (!empty($business_data['social']['linkedin'])) {
            $social_links[] = '<a href="' . esc_url($this->build_social_url('linkedin', $business_data['social']['linkedin'])) . '" style="color:' . esc_attr($colors['footer_text']) . '; text-decoration:none;">LinkedIn</a>';
        }
        if (!empty($business_data['social']['facebook'])) {
            $social_links[] = '<a href="' . esc_url($this->build_social_url('facebook', $business_data['social']['facebook'])) . '" style="color:' . esc_attr($colors['footer_text']) . '; text-decoration:none;">Facebook</a>';
        }
        if (!empty($business_data['social']['instagram'])) {
            $social_links[] = '<a href="' . esc_url($this->build_social_url('instagram', $business_data['social']['instagram'])) . '" style="color:' . esc_attr($colors['footer_text']) . '; text-decoration:none;">Instagram</a>';
        }

        if (!empty($social_links)) {
            $html .= $this->t('follow_us', $lang_code) . ' ' . implode(' &bull; ', $social_links);
        }

        $html .= '</p>
</td>
</tr>
</table>
</td>
</tr>

</table>

</td>
</tr>
</table>';

        return $this->sanitize_email_output($html);
    }

    /**
     * Genera template per CLIENTE (chi compila il form)
     * Usa [field id="xxx"] per ogni campo
     */
    private function generate_client_template($fields, $business_data, $form_name, $lang_code = 'it', $colors = []) {
        // Colori default
        $colors = wp_parse_args($colors, [
            'primary' => '#C6A15B',
            'header_bg' => '#ffffff',
            'footer_bg' => '#0B0F14',
            'footer_text' => '#ffffff',
        ]);

        // Calcola colore testo header
        $header_text = $this->get_contrast_color($colors['header_bg']);
        $footer_link = $this->lighten_color($colors['primary'], 30);

        $logo_html = '';
        if (!empty($business_data['logo_url'])) {
            $logo_html = '<img src="' . esc_url($business_data['logo_url']) . '" width="160" alt="' . esc_attr($business_data['nome_sito']) . '" style="display:block;">';
        } else {
            $logo_html = '<h2 style="margin:0; color:' . $header_text . '; font-size:20px;">' . esc_html($business_data['nome_sito']) . '</h2>';
        }

        // Estrai dominio pulito
        $domain_clean = preg_replace('#^https?://(www\.)?#', '', $business_data['dominio']);
        $domain_clean = rtrim($domain_clean, '/');

        // Trova campo nome per il saluto
        $name_field = $this->find_field_by_type($fields, ['name', 'nome', 'your-name', 'field_name']);
        $name_placeholder = $name_field ? '[field id="' . $name_field['id'] . '"]' : '';

        // Trova campo email
        $email_field = $this->find_field_by_type($fields, ['email', 'your-email', 'e-mail'], 'email');

        // Trova campo messaggio
        $message_field = $this->find_field_by_type($fields, ['message', 'messaggio', 'your-message'], 'textarea');

        $html = '<table role="presentation" width="100%" bgcolor="#f3f4f6" style="border-spacing:0; border-collapse:collapse; background-color:#f3f4f6;">
<tr>
<td align="center" style="padding:24px 12px;">

<table role="article" width="600" style="width:600px; max-width:100%; background-color:#ffffff; border-radius:8px; border-spacing:0; border-collapse:collapse; border:1px solid #e5e7eb;">

<!-- Header -->
<tr>
<td style="background-color:' . esc_attr($colors['header_bg']) . '; padding:24px 32px; border-bottom:1px solid #e5e7eb;">
<table role="presentation" width="100%" style="border-spacing:0; border-collapse:collapse;">
<tr>
<td>' . $logo_html . '</td>
<td align="right" style="font-family:system-ui,-apple-system,sans-serif; color:#6b7280; font-size:12px; font-weight:600;">
' . $this->t('confirm_request', $lang_code) . '
</td>
</tr>
</table>
</td>
</tr>

<!-- Hero / Messaggio Principale -->
<tr>
<td style="padding:32px 32px 20px 32px;">
<h1 style="margin:0 0 16px 0; font-family:system-ui,-apple-system,sans-serif; color:#0B0F14; font-size:24px; font-weight:700; line-height:1.3;">
' . $this->t('thank_you', $lang_code) . ' ' . $name_placeholder . ',<br>' . $this->t('message_arrived', $lang_code) . '
</h1>
<p style="margin:0 0 16px 0; font-family:system-ui,-apple-system,sans-serif; color:#4b5563; font-size:14px; line-height:1.6;">
' . $this->t('request_received', $lang_code) . '
</p>
<p style="margin:0; font-family:system-ui,-apple-system,sans-serif; color:#4b5563; font-size:14px; line-height:1.6;">
' . $this->t('we_will_contact', $lang_code) . '
</p>
</td>
</tr>

<!-- Riepilogo Dati -->
<tr>
<td style="padding:10px 32px 32px 32px;">
<table role="presentation" width="100%" style="background-color:#f9fafb; border-radius:8px; border:1px solid #e5e7eb; border-spacing:0; border-collapse:collapse;">
<tr>
<td style="padding:20px;">
<p style="margin:0 0 16px 0; font-family:system-ui,-apple-system,sans-serif; font-size:13px; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:#6b7280;">
' . $this->t('your_data_summary', $lang_code) . '
</p>
<table role="presentation" width="100%" style="border-spacing:0; border-collapse:collapse;">';

        // Genera righe per ogni campo (esclusi acceptance, hidden, ecc.)
        foreach ($fields as $field) {
            if (in_array($field['type'], ['acceptance', 'hidden', 'recaptcha', 'recaptcha_v3', 'honeypot', 'step'])) {
                continue;
            }

            $label = !empty($field['label']) ? $field['label'] : ucfirst($field['id']);
            $is_message = ($field['type'] === 'textarea' || in_array($field['id'], ['message', 'messaggio', 'your-message']));

            if ($is_message) {
                // Campo messaggio con stile diverso
                $html .= '
<tr>
<td style="padding-top:12px; font-family:system-ui,-apple-system,sans-serif; font-size:13px; color:#6b7280; vertical-align:top; border-top:1px dashed #d1d5db; width:100px;">' . esc_html($label) . ':</td>
<td style="padding-top:12px; font-family:system-ui,-apple-system,sans-serif; font-size:14px; color:#4b5563; font-style:italic; vertical-align:top; border-top:1px dashed #d1d5db;">
"[field id="' . esc_attr($field['id']) . '"]"
</td>
</tr>';
            } else {
                $html .= '
<tr>
<td style="padding-bottom:8px; font-family:system-ui,-apple-system,sans-serif; font-size:13px; color:#6b7280; width:100px;">' . esc_html($label) . ':</td>
<td style="padding-bottom:8px; font-family:system-ui,-apple-system,sans-serif; font-size:14px; color:#0B0F14; font-weight:500;">[field id="' . esc_attr($field['id']) . '"]</td>
</tr>';
            }
        }

        $html .= '
</table>
</td>
</tr>
</table>
</td>
</tr>

<!-- Next Steps -->
<tr>
<td style="padding:0 32px 32px 32px;">
<p style="margin:0 0 8px 0; font-family:system-ui,-apple-system,sans-serif; font-size:14px; color:#0B0F14; font-weight:600;">
' . $this->t('what_happens_now', $lang_code) . '
</p>
<p style="margin:0; font-family:system-ui,-apple-system,sans-serif; font-size:14px; color:#4b5563; line-height:1.6;">
' . $this->t('next_steps', $lang_code) . '
</p>
</td>
</tr>

<!-- Footer -->
<tr>
<td style="background-color:' . esc_attr($colors['footer_bg']) . '; padding:24px 32px;">
<table role="presentation" width="100%" style="border-spacing:0; border-collapse:collapse;">
<tr>
<td style="vertical-align:top;">
<p style="margin:0 0 8px 0; font-family:system-ui,-apple-system,sans-serif; font-size:13px; color:' . esc_attr($colors['footer_text']) . '; font-weight:600;">
' . esc_html($business_data['nome_sito']) . '
</p>
<p style="margin:0; font-family:system-ui,-apple-system,sans-serif; font-size:12px; color:#9ca3af; line-height:1.6;">';

        if (!empty($business_data['indirizzo'])) {
            $html .= esc_html($business_data['indirizzo']) . '<br>';
        }
        if (!empty($business_data['piva'])) {
            $html .= $this->t('vat', $lang_code) . ' ' . esc_html($business_data['piva']) . '<br>';
        }

        $html .= '<a href="' . esc_url($business_data['dominio']) . '" style="color:' . esc_attr($footer_link) . '; text-decoration:underline;">' . esc_html($business_data['nome_sito']) . '</a>
</p>
</td>
<td align="right" style="vertical-align:top;">
<p style="margin:0; font-family:system-ui,-apple-system,sans-serif; font-size:11px; color:#9ca3af;">';

        $social_links = [];
        if (!empty($business_data['social']['linkedin'])) {
            $social_links[] = '<a href="' . esc_url($this->build_social_url('linkedin', $business_data['social']['linkedin'])) . '" style="color:' . esc_attr($colors['footer_text']) . '; text-decoration:none;">LinkedIn</a>';
        }
        if (!empty($business_data['social']['facebook'])) {
            $social_links[] = '<a href="' . esc_url($this->build_social_url('facebook', $business_data['social']['facebook'])) . '" style="color:' . esc_attr($colors['footer_text']) . '; text-decoration:none;">Facebook</a>';
        }
        if (!empty($business_data['social']['instagram'])) {
            $social_links[] = '<a href="' . esc_url($this->build_social_url('instagram', $business_data['social']['instagram'])) . '" style="color:' . esc_attr($colors['footer_text']) . '; text-decoration:none;">Instagram</a>';
        }

        if (!empty($social_links)) {
            $html .= $this->t('follow_us', $lang_code) . ' ' . implode(' &bull; ', $social_links);
        }

        $html .= '</p>
</td>
</tr>
</table>
</td>
</tr>

</table>

</td>
</tr>
</table>';

        return $this->sanitize_email_output($html);
    }

    /**
     * Trova un campo per ID o tipo
     */
    private function find_field_by_type($fields, $ids = [], $type = null) {
        // Prima cerca per ID
        foreach ($fields as $field) {
            if (in_array(strtolower($field['id']), array_map('strtolower', $ids))) {
                return $field;
            }
        }

        // Poi cerca per tipo
        if ($type) {
            foreach ($fields as $field) {
                if ($field['type'] === $type) {
                    return $field;
                }
            }
        }

        return null;
    }

    /**
     * Costruisce URL social completo
     */
    private function build_social_url($platform, $value) {
        if (strpos($value, 'http') === 0) {
            return $value;
        }

        $base_urls = [
            'facebook' => 'https://facebook.com/',
            'instagram' => 'https://instagram.com/',
            'linkedin' => 'https://linkedin.com/company/',
            'twitter' => 'https://twitter.com/',
        ];

        return ($base_urls[$platform] ?? '') . $value;
    }

    /**
     * Sanifica l'output finale del template:
     * - converte eventuali link Markdown [testo](https://url) residui in <a> corretti
     *   (href e testo coerenti, niente mismatch http/https che insospettisce SpamAssassin)
     * - rimuove eventuali link Markdown malformati lasciando solo il testo
     * - rimuove residui di documento HTML (DOCTYPE/html/head/body) se presenti
     */
    private function sanitize_email_output($html) {
        // Rimuovi eventuali wrapper di documento completo (difesa in profondità)
        $html = preg_replace('#</?(?:!DOCTYPE|html|head|body)[^>]*>#i', '', $html);
        $html = preg_replace('#<(title|meta)[^>]*>.*?</title>#is', '', $html);
        $html = preg_replace('#<meta[^>]*>#i', '', $html);

        // Converti link Markdown validi [testo](https://url) in <a> coerente
        $html = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', function ($m) {
            return '<a href="' . esc_url($m[2]) . '" style="color:inherit; text-decoration:underline;">' . esc_html($m[1]) . '</a>';
        }, $html);

        // Rimuovi eventuali link Markdown malformati/relativi rimasti, tenendo il testo
        $html = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', $html);

        return trim($html);
    }

    /**
     * Calcola colore di contrasto (chiaro o scuro)
     */
    private function get_contrast_color($hex) {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        // Calcola luminosità (formula YIQ)
        $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;

        return ($yiq >= 128) ? '#0B0F14' : '#ffffff';
    }

    /**
     * Schiarisce un colore hex
     */
    private function lighten_color($hex, $percent) {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $r = min(255, $r + ($r * $percent / 100));
        $g = min(255, $g + ($g * $percent / 100));
        $b = min(255, $b + ($b * $percent / 100));

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Renderizza la sezione admin del generatore
     */
    public function render_generator_section() {
        $active_languages = get_option('dr_be_active_languages', ['it']);

        // Mappa nomi lingue
        $lang_names = [
            'it' => 'Italiano',
            'en' => 'English',
            'es' => 'Español',
            'fr' => 'Français',
            'de' => 'Deutsch'
        ];
        ?>
        <div class="dr-be-email-generator-section">
            <div class="section-header" style="margin-bottom: 20px;">
                <h2><i class="fas fa-envelope-open-text"></i> <?php _e('Generatore Template Email', 'dr-business-entry'); ?></h2>
                <p><?php _e('Genera template HTML professionali per le email dei form Elementor', 'dr-business-entry'); ?></p>
            </div>

            <!-- Step 1: Seleziona Form -->
            <div class="generator-step" id="step-select-form">
                <h3><span class="step-number">1</span> <?php _e('Seleziona il Form', 'dr-business-entry'); ?></h3>

                <div class="form-row" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 200px;">
                        <label for="dr-be-form-select" class="field-label"><?php _e('Form Elementor', 'dr-business-entry'); ?></label>
                        <select id="dr-be-form-select" class="field-input" style="width: 100%;">
                            <option value=""><?php _e('-- Clicca "Scansiona" per trovare i form --', 'dr-business-entry'); ?></option>
                        </select>
                    </div>
                    <div>
                        <button type="button" id="dr-be-scan-forms-btn" class="button button-secondary">
                            <i class="fas fa-search"></i> <?php _e('Scansiona Form', 'dr-business-entry'); ?>
                        </button>
                    </div>
                </div>

                <div id="dr-be-form-fields-preview" style="display: none; margin-top: 20px;">
                    <h4><i class="fas fa-list"></i> <?php _e('Campi trovati nel form:', 'dr-business-entry'); ?></h4>
                    <div id="dr-be-fields-list" style="background: #f9fafb; padding: 15px; border-radius: 8px; border: 1px solid #e5e7eb;"></div>
                </div>
            </div>

            <!-- Step 2: Configura -->
            <div class="generator-step" id="step-configure" style="margin-top: 30px;">
                <h3><span class="step-number">2</span> <?php _e('Configura Template', 'dr-business-entry'); ?></h3>

                <!-- Lingua e Logo -->
                <div class="form-row" style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 20px;">
                    <div style="flex: 1; min-width: 150px;">
                        <label for="dr-be-template-lang" class="field-label"><?php _e('Lingua Template', 'dr-business-entry'); ?></label>
                        <select id="dr-be-template-lang" class="field-input">
                            <?php foreach ($active_languages as $lang): ?>
                                <option value="<?php echo esc_attr($lang); ?>">
                                    <?php echo esc_html($lang_names[$lang] ?? strtoupper($lang)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="flex: 2; min-width: 250px;">
                        <label for="dr-be-logo-url" class="field-label"><?php _e('URL Logo', 'dr-business-entry'); ?></label>
                        <input type="url" id="dr-be-logo-url" class="field-input" placeholder="<?php _e('https://tuosito.it/logo.png (vuoto = logo tema)', 'dr-business-entry'); ?>">
                    </div>
                </div>

                <!-- Colori -->
                <div style="background: #f1f5f9; padding: 16px; border-radius: 8px; margin-top: 15px;">
                    <h4 style="margin: 0 0 15px 0; font-size: 14px; color: var(--dr-be-text);">
                        <i class="fas fa-palette"></i> <?php _e('Colori Template', 'dr-business-entry'); ?>
                    </h4>
                    <div class="form-row" style="display: flex; gap: 20px; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 140px;">
                            <label for="dr-be-color-primary" class="field-label" style="font-size: 12px;"><?php _e('Colore Primario', 'dr-business-entry'); ?></label>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="color" id="dr-be-color-primary" value="#C6A15B" style="width: 40px; height: 32px; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer;">
                                <input type="text" id="dr-be-color-primary-hex" value="#C6A15B" class="field-input" style="flex: 1; font-family: monospace; font-size: 12px;">
                            </div>
                        </div>
                        <div style="flex: 1; min-width: 140px;">
                            <label for="dr-be-color-header-bg" class="field-label" style="font-size: 12px;"><?php _e('Sfondo Header', 'dr-business-entry'); ?></label>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="color" id="dr-be-color-header-bg" value="#ffffff" style="width: 40px; height: 32px; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer;">
                                <input type="text" id="dr-be-color-header-bg-hex" value="#ffffff" class="field-input" style="flex: 1; font-family: monospace; font-size: 12px;">
                            </div>
                        </div>
                        <div style="flex: 1; min-width: 140px;">
                            <label for="dr-be-color-footer-bg" class="field-label" style="font-size: 12px;"><?php _e('Sfondo Footer', 'dr-business-entry'); ?></label>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="color" id="dr-be-color-footer-bg" value="#0B0F14" style="width: 40px; height: 32px; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer;">
                                <input type="text" id="dr-be-color-footer-bg-hex" value="#0B0F14" class="field-input" style="flex: 1; font-family: monospace; font-size: 12px;">
                            </div>
                        </div>
                        <div style="flex: 1; min-width: 140px;">
                            <label for="dr-be-color-footer-text" class="field-label" style="font-size: 12px;"><?php _e('Testo Footer', 'dr-business-entry'); ?></label>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <input type="color" id="dr-be-color-footer-text" value="#ffffff" style="width: 40px; height: 32px; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer;">
                                <input type="text" id="dr-be-color-footer-text-hex" value="#ffffff" class="field-input" style="flex: 1; font-family: monospace; font-size: 12px;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 3: Genera -->
            <div class="generator-step" id="step-generate" style="margin-top: 30px;">
                <h3><span class="step-number">3</span> <?php _e('Genera e Copia', 'dr-business-entry'); ?></h3>

                <div style="display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap;">
                    <button type="button" id="dr-be-generate-admin-btn" class="button button-primary" disabled>
                        <i class="fas fa-user-shield"></i> <?php _e('Genera Template ADMIN', 'dr-business-entry'); ?>
                    </button>
                    <button type="button" id="dr-be-generate-client-btn" class="button button-primary" disabled>
                        <i class="fas fa-user"></i> <?php _e('Genera Template CLIENTE', 'dr-business-entry'); ?>
                    </button>
                </div>

                <div id="dr-be-template-output" style="display: none;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 id="dr-be-template-type-label" style="margin: 0;"></h4>
                        <button type="button" id="dr-be-copy-template-btn" class="button button-secondary">
                            <i class="fas fa-copy"></i> <?php _e('Copia Template', 'dr-business-entry'); ?>
                        </button>
                    </div>
                    <textarea id="dr-be-template-code" readonly style="width: 100%; height: 400px; font-family: monospace; font-size: 12px; background: #1e293b; color: #e2e8f0; padding: 15px; border-radius: 8px; border: none;"></textarea>

                    <div style="margin-top: 15px; padding: 15px; background: #fef3c7; border: 1px solid #f59e0b; border-radius: 8px;">
                        <p style="margin: 0; font-size: 13px;">
                            <strong><i class="fas fa-lightbulb"></i> <?php _e('Come usare:', 'dr-business-entry'); ?></strong><br>
                            <?php _e('1. Clicca "Copia Template"', 'dr-business-entry'); ?><br>
                            <?php _e('2. Vai nel widget Form di Elementor', 'dr-business-entry'); ?><br>
                            <?php _e('3. Nella sezione "Email" o "Email 2", incolla nel campo "Messaggio"', 'dr-business-entry'); ?><br>
                            <?php _e('4. Assicurati che "Tipo contenuto" sia impostato su "HTML"', 'dr-business-entry'); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
