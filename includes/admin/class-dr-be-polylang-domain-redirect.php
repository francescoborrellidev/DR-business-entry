<?php
/**
 * DR Polylang Domain Redirect – Admin Settings
 *
 * Gestisce la pagina impostazioni per il redirect dominio/lingua Polylang,
 * integrato come sottomenu di DR Business Entry.
 *
 * @package DR_BE
 * @since 4.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DR_BE_Polylang_Domain_Redirect {

    const OPTION_KEY   = 'dr_be_pdr_lang_domains';
    const NONCE_ACTION = 'dr_be_pdr_save_settings';
    const NONCE_NAME   = 'dr_be_pdr_nonce';

    public function __construct() {
        // Frontend redirect
        add_action( 'template_redirect', [ $this, 'maybe_redirect' ] );
    }

    /**
     * Enqueue CSS/JS solo sulla pagina del Domain Redirect.
     */
    public function enqueue_assets( string $hook ): void {
        if ( strpos( $hook, 'dr-be-polylang-domain-redirect' ) === false ) {
            return;
        }

        wp_enqueue_style(
            'dr-be-pdr-admin',
            DR_BE_URL . 'assets/css/pdr-admin.css',
            [],
            DR_BE_VERSION
        );
        wp_enqueue_script(
            'dr-be-pdr-admin',
            DR_BE_URL . 'assets/js/pdr-admin.js',
            [ 'jquery' ],
            DR_BE_VERSION,
            true
        );
    }

    /**
     * Avviso se Polylang non è attivo (mostrato solo nella pagina PDR).
     */
    public function maybe_show_polylang_notice(): void {
        $screen = get_current_screen();
        if ( ! $screen || strpos( $screen->id, 'dr-be-polylang-domain-redirect' ) === false ) {
            return;
        }
        if ( ! function_exists( 'pll_languages_list' ) ) {
            echo '<div class="notice notice-error"><p><strong>DR Domain Redirect:</strong> ' .
                 esc_html__( 'Polylang non è attivo. Il plugin richiede Polylang per funzionare.', 'dr-business-entry' ) .
                 '</p></div>';
        }
    }

    /**
     * Rendering della pagina impostazioni e gestione del salvataggio.
     */
    public function render_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Accesso non autorizzato.', 'dr-business-entry' ) );
        }

        $saved     = false;
        $languages = $this->get_polylang_languages();
        $domains   = get_option( self::OPTION_KEY, [] );
        if ( ! is_array( $domains ) ) {
            $domains = [];
        }

        // Salvataggio form
        if (
            isset( $_POST[ self::NONCE_NAME ] ) &&
            wp_verify_nonce( sanitize_key( $_POST[ self::NONCE_NAME ] ), self::NONCE_ACTION )
        ) {
            $new_domains = [];
            $posted      = $_POST['dr_be_pdr_domains'] ?? [];

            foreach ( $posted as $lang_slug => $domain_url ) {
                $lang_slug  = sanitize_key( $lang_slug );
                $domain_url = esc_url_raw( trim( $domain_url ) );

                if ( ! empty( $domain_url ) ) {
                    $new_domains[ $lang_slug ] = $domain_url;
                }
            }

            update_option( self::OPTION_KEY, $new_domains, false );
            $domains = $new_domains;
            $saved   = true;
        }

        ?>
        <div class="wrap dr-be-pdr-wrap">
            <div class="dr-be-pdr-header">
                <h1>
                    <span class="dr-be-pdr-logo">DR</span>
                    <?php esc_html_e( 'Polylang Domain Redirect', 'dr-business-entry' ); ?>
                </h1>
                <p class="dr-be-pdr-subtitle">
                    <?php esc_html_e( 'Associa ogni lingua Polylang al dominio corretto. Il plugin reindirizzerà automaticamente i visitatori con un 301.', 'dr-business-entry' ); ?>
                </p>
                <a class="dr-be-pdr-author" href="https://www.francescoborrelli.dev" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'Sviluppato da Francesco Borrelli', 'dr-business-entry' ); ?> <span aria-hidden="true">&nearr;</span>
                </a>
            </div>

            <?php if ( $saved ) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Impostazioni salvate correttamente.', 'dr-business-entry' ); ?></p>
                </div>
            <?php endif; ?>

            <?php if ( empty( $languages ) ) : ?>
                <div class="notice notice-warning">
                    <p>
                        <?php esc_html_e( 'Nessuna lingua rilevata. Assicurati che Polylang sia attivo e che almeno una lingua sia configurata.', 'dr-business-entry' ); ?>
                    </p>
                </div>
            <?php else : ?>

            <form method="post" action="" id="dr-be-pdr-form">
                <?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

                <div class="dr-be-pdr-card">
                    <h2><?php esc_html_e( 'Mappa Lingua → Dominio', 'dr-business-entry' ); ?></h2>
                    <p class="description">
                        <?php esc_html_e( 'Inserisci il dominio completo (es. https://www.miosito.it) per ogni lingua. Lascia vuoto per non applicare il redirect a quella lingua.', 'dr-business-entry' ); ?>
                    </p>

                    <table class="dr-be-pdr-table widefat">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Bandiera', 'dr-business-entry' ); ?></th>
                                <th><?php esc_html_e( 'Lingua', 'dr-business-entry' ); ?></th>
                                <th><?php esc_html_e( 'Codice', 'dr-business-entry' ); ?></th>
                                <th><?php esc_html_e( 'Dominio assegnato', 'dr-business-entry' ); ?></th>
                                <th><?php esc_html_e( 'Stato', 'dr-business-entry' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $languages as $lang ) :
                                $slug        = esc_attr( $lang['slug'] );
                                $name        = esc_html( $lang['name'] );
                                $flag        = $lang['flag'] ?? '';
                                $saved_url   = $domains[ $lang['slug'] ] ?? '';
                                $field_id    = 'dr_be_pdr_domain_' . $slug;
                                $has_domain  = ! empty( $saved_url );
                            ?>
                            <tr class="dr-be-pdr-row <?php echo $has_domain ? 'has-domain' : 'no-domain'; ?>">
                                <td class="col-flag">
                                    <?php if ( $flag ) : ?>
                                        <img src="<?php echo esc_url( $flag ); ?>" alt="<?php echo esc_attr( $lang['slug'] ); ?>" class="dr-be-pdr-flag" />
                                    <?php else : ?>
                                        <span class="dr-be-pdr-flag-placeholder">🌐</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-name"><label for="<?php echo $field_id; ?>"><?php echo $name; ?></label></td>
                                <td class="col-slug"><code><?php echo $slug; ?></code></td>
                                <td class="col-domain">
                                    <input
                                        type="url"
                                        id="<?php echo $field_id; ?>"
                                        name="dr_be_pdr_domains[<?php echo $slug; ?>]"
                                        value="<?php echo esc_attr( $saved_url ); ?>"
                                        placeholder="https://www.esempio.it"
                                        class="regular-text dr-be-pdr-domain-input"
                                    />
                                </td>
                                <td class="col-status">
                                    <?php if ( $has_domain ) : ?>
                                        <span class="dr-be-pdr-badge active">
                                            <?php esc_html_e( 'Attivo', 'dr-business-entry' ); ?>
                                        </span>
                                    <?php else : ?>
                                        <span class="dr-be-pdr-badge inactive">
                                            <?php esc_html_e( 'Non configurato', 'dr-business-entry' ); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="dr-be-pdr-card dr-be-pdr-card--options">
                    <h2><?php esc_html_e( 'Come funziona', 'dr-business-entry' ); ?></h2>
                    <ul class="dr-be-pdr-howto">
                        <li><?php esc_html_e( 'Il visitatore apre una URL su un dominio (es. poggiopiano.it/about-us/).', 'dr-business-entry' ); ?></li>
                        <li><?php esc_html_e( 'Il plugin legge la lingua assegnata a quella pagina in Polylang.', 'dr-business-entry' ); ?></li>
                        <li><?php esc_html_e( 'Se il dominio visitato non corrisponde alla lingua della pagina, scatta il redirect 301 verso il dominio corretto.', 'dr-business-entry' ); ?></li>
                        <li><?php esc_html_e( 'Path e query string vengono mantenuti intatti nell\'URL di destinazione.', 'dr-business-entry' ); ?></li>
                    </ul>
                    <p class="description">
                        <?php esc_html_e( 'Il redirect si attiva solo sulle pagine singole (is_singular). Archivi, homepage e altre pagine non vengono toccati.', 'dr-business-entry' ); ?>
                    </p>
                </div>

                <p class="submit">
                    <?php submit_button( __( 'Salva impostazioni', 'dr-business-entry' ), 'primary', 'submit', false ); ?>
                </p>
            </form>

            <?php endif; ?>
        </div>
        <?php
    }

    /* ─────────────────────────────────────────────────
     *  REDIRECT LOGIC (frontend)
     * ───────────────────────────────────────────────── */

    /**
     * Controlla se la pagina corrente è sul dominio sbagliato e reindirizza.
     */
    public function maybe_redirect(): void {

        if ( ! function_exists( 'pll_get_post_language' ) ) {
            return;
        }

        if ( ! is_singular() ) {
            return;
        }

        global $post;
        if ( ! $post ) {
            return;
        }

        $lang_domains = $this->get_lang_domains();
        if ( empty( $lang_domains ) ) {
            return;
        }

        // Mappa inversa: dominio → lingua
        $host_to_lang = [];
        foreach ( $lang_domains as $lang => $domain ) {
            if ( empty( $domain ) ) {
                continue;
            }
            $normalized = $this->normalize_domain( $domain );
            if ( $normalized ) {
                $host_to_lang[ $normalized ] = $lang;
            }
        }

        if ( empty( $host_to_lang ) ) {
            return;
        }

        $current_host = strtolower( $_SERVER['HTTP_HOST'] ?? '' );
        $current_host = preg_replace( '/:\d+$/', '', $current_host );

        // Exact host first: with it=example.com and en=en.example.com the suffix match would pick "it" for the "en" host.
        $expected_lang = $host_to_lang[ $current_host ] ?? null;
        if ( null === $expected_lang ) {
            foreach ( $host_to_lang as $normalized_host => $lang ) {
                $suffix = '.' . $normalized_host;
                if ( substr( $current_host, -strlen( $suffix ) ) === $suffix ) {
                    $expected_lang = $lang;
                    break;
                }
            }
        }

        if ( null === $expected_lang ) {
            return;
        }

        $post_lang = pll_get_post_language( $post->ID );

        if ( ! $post_lang || $post_lang === $expected_lang ) {
            return;
        }

        $target_domain = $lang_domains[ $post_lang ] ?? null;
        // Two languages on the same host: redirecting would loop forever.
        if ( empty( $target_domain ) || $this->normalize_domain( $target_domain ) === $current_host ) {
            return;
        }

        if ( strpos( $target_domain, 'http' ) !== 0 ) {
            $target_domain = 'https://' . $target_domain;
        }
        $target_domain = rtrim( $target_domain, '/' );

        $request_uri  = $_SERVER['REQUEST_URI'] ?? '/';
        $redirect_url = $target_domain . $request_uri;

        wp_redirect( esc_url_raw( $redirect_url ), 301 );
        exit;
    }

    /* ─────────────────────────────────────────────────
     *  HELPERS
     * ───────────────────────────────────────────────── */

    private function get_lang_domains(): array {
        $option = get_option( self::OPTION_KEY, [] );
        return is_array( $option ) ? $option : [];
    }

    private function normalize_domain( string $domain ): string {
        $domain = strtolower( trim( $domain ) );
        $domain = preg_replace( '#^https?://#', '', $domain );
        $domain = explode( '/', $domain )[0];
        $domain = preg_replace( '/:\d+$/', '', $domain );
        return $domain;
    }

    /**
     * Recupera le lingue attive da Polylang.
     */
    private function get_polylang_languages(): array {
        if ( ! function_exists( 'pll_languages_list' ) ) {
            return [];
        }

        $slugs = pll_languages_list( [ 'fields' => 'slug' ] );
        $names = pll_languages_list( [ 'fields' => 'name' ] );
        $flags = pll_languages_list( [ 'fields' => 'flag_url' ] );

        if ( empty( $slugs ) || ! is_array( $slugs ) ) {
            return [];
        }

        $languages = [];
        foreach ( $slugs as $i => $slug ) {
            $languages[] = [
                'slug' => $slug,
                'name' => $names[ $i ] ?? $slug,
                'flag' => $flags[ $i ] ?? '',
            ];
        }

        return $languages;
    }
}
