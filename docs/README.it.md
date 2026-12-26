# DR Business Entry

[English overview](../README.md) · [Changelog](../CHANGELOG.md)

Plugin WordPress per centralizzare dati aziendali multilingua e riutilizzarli in Elementor, shortcode, template email e collegamenti di contatto.

**Versione corrente:** 5.7.0<br>
**Autore:** Francesco Borrelli<br>
**Sito:** [francescoborrelli.dev](https://www.francescoborrelli.dev)<br>
**Text domain:** `dr-business-entry`

## Stato del progetto

La versione 5.7.0 include:

- gestione dei dati in italiano, inglese, spagnolo, francese e tedesco;
- Dynamic Tags Elementor distinti per lingua;
- generazione automatica di link email, telefono, cellulare e WhatsApp;
- messaggi form e testo privacy localizzati;
- shortcode per form, privacy e copyright dinamico;
- generatore di template email per i form Elementor;
- associazione lingua-dominio e redirect 301 tramite Polylang;
- pannello amministrativo responsive con identità visiva DR Business Entry.

## Requisiti

| Componente | Versione provata |
| --- | --- |
| WordPress | 7.2 |
| PHP | 7.4 e 8.3 |
| Elementor (gratuito) | 4.4.4 |
| Polylang | 3.9.3 |

L'header del plugin dichiara WordPress 5.0 e PHP 7.4 come minimi: le versioni di WordPress precedenti alla 7.2 non sono state provate. La scansione dei widget Form richiede Elementor Pro e non è stata provata con Pro.

Elementor non è necessario per usare gli helper PHP e gli shortcode, ma è necessario per i Dynamic Tags e per la scansione dei widget Form. Il modulo Domain Redirect richiede Polylang.

L'interfaccia amministrativa carica Google Fonts e Font Awesome 6.5.1 da CDN.

## Installazione

1. Copiare la cartella del plugin in `wp-content/plugins/dr-business-entry`.
2. Verificare che il file principale sia `dr-business-entry.php`.
3. Attivare **DR Business Entry** da **Plugin** nel pannello WordPress.
4. Aprire **DR Business Entry → Impostazioni**.
5. Selezionare le lingue necessarie e compilare i dati.
6. Salvare la configurazione prima di usare Dynamic Tags o shortcode.

All'attivazione il plugin:

- attiva l'italiano come lingua predefinita;
- inizializza i messaggi form, i subject email, i link privacy e l'anno di creazione per le cinque lingue;
- crea l'opzione per la mappa lingua-dominio;
- converte i caratteri speciali noti nei messaggi già presenti;
- mantiene le opzioni esistenti quando un valore è già configurato.

La disattivazione e l'eliminazione del plugin non cancellano i dati salvati.

## Pagine amministrative

Il menu **DR Business Entry** contiene tre aree.

### Impostazioni

Consente di:

- attivare o disattivare le lingue supportate;
- gestire dati aziendali, contatti e social per ogni lingua;
- configurare messaggi form, subject email e link privacy;
- aggiornare retroattivamente l'encoding dei messaggi;
- generare automaticamente i campi link a partire dai rispettivi valori;
- passare tra le lingue tramite navigazione a tab.

L'italiano è sempre attivo e non può essere disabilitato. Nel salvataggio, nome sito ed email italiani sono validati come campi obbligatori; email e URL vengono controllati lato browser e sanitizzati lato WordPress.

### Genera Template Email

Il generatore cerca i widget Form nei dati Elementor dei contenuti pubblicati e produce due template:

- **ADMIN:** usa `[all-fields]` per mostrare tutti i dati ricevuti;
- **CLIENTE:** usa i singoli placeholder `[field id="..."]` e prova a riconoscere nome, email e messaggio.

Il generatore permette di scegliere:

- lingua del template;
- logo del tema o URL di un logo personalizzato;
- colore principale;
- sfondo header;
- sfondo e colore testo del footer.

I testi sono disponibili in IT, EN, ES, FR e DE. Il footer usa i dati realmente letti dal codice: nome sito, dominio, indirizzo, P.IVA e profili LinkedIn, Facebook e Instagram quando presenti.

Il risultato viene mostrato come HTML pronto da copiare nel campo **Messaggio** di Elementor, con **Tipo contenuto** impostato su `HTML`.

### Domain Redirect

Quando Polylang è attivo, questa pagina consente di associare un dominio a ciascuna lingua configurata in Polylang.

Il redirect:

- viene eseguito durante `template_redirect`;
- riguarda esclusivamente contenuti per cui `is_singular()` è vero;
- confronta il dominio visitato con la lingua assegnata al contenuto, dando precedenza alla corrispondenza esatta rispetto al sottodominio;
- non reindirizza se il dominio di destinazione coincide con quello visitato;
- reindirizza con stato HTTP `301` verso il dominio della lingua corretta;
- conserva `REQUEST_URI`, quindi path e query string rimangono invariati;
- non interviene su homepage non singolari, archivi o altri endpoint.

È necessario che i domini condividano una struttura URL compatibile. Prima dell'attivazione in produzione è consigliato verificare ogni combinazione lingua-dominio per evitare redirect permanenti errati.

## Lingue supportate

| Codice | Lingua | Link privacy iniziale |
| --- | --- | --- |
| `it` | Italiano | `/privacy-policy/` |
| `en` | Inglese | `/en/privacy-policy/` |
| `es` | Spagnolo | `/es/politica-de-privacidad/` |
| `fr` | Francese | `/fr/politique-de-confidentialite/` |
| `de` | Tedesco | `/de/datenschutzerklaerung/` |

Gli shortcode rilevano prima Polylang, poi la costante `ICL_LANGUAGE_CODE` di WPML e infine usano l'italiano. Il copyright dinamico rileva direttamente Polylang e usa l'italiano come fallback.

## Dati disponibili per lingua

Ogni valore è memorizzato con lo schema `udet_{lingua}_{campo}`.

| Chiave | Contenuto | Nota |
| --- | --- | --- |
| `nome_sito` | Nome azienda o sito | Usato anche nei template e nel copyright |
| `anno_creazione` | Anno iniziale | Usato da `[dynamic_year]` |
| `dominio` | Dominio del sito | Disponibile come testo e URL in Elementor |
| `indirizzo` | Indirizzo completo | Testo libero |
| `link_indirizzo` | Collegamento alla mappa | Categoria URL in Elementor |
| `iframe_mappa` | Codice iframe | Output filtrato con attributi consentiti |
| `email` | Indirizzo email | Origine del link `mailto:` |
| `link_email` | Collegamento email | Generato con subject e dominio |
| `telefono` | Numero telefonico | Origine del link `tel:` |
| `link_telefono` | Collegamento telefonico | Generato automaticamente |
| `cellulare` | Numero mobile | Origine del link `tel:` |
| `link_cellulare` | Collegamento mobile | Generato automaticamente |
| `whatsapp` | Numero WhatsApp | Origine del link `wa.me` |
| `link_whatsapp` | Collegamento WhatsApp | Può includere un messaggio precompilato |
| `piva` | P.IVA o codice fiscale | Dato aziendale e footer email |
| `rea` | Numero REA | Dato testuale |
| `cin` | Codice Identificativo Nazionale | Dato testuale |
| `capitale_sociale` | Capitale sociale | Dato testuale |
| `privacy_policy_link` | URL privacy | Usato dal testo privacy dinamico |

### Social network

I profili sono memorizzati come `udet_{lingua}_social_{network}`.

- Facebook
- Instagram
- LinkedIn
- Twitter/X
- Pinterest

È possibile inserire un URL completo oppure uno username. In quest'ultimo caso il plugin aggiunge il dominio base del social; per LinkedIn usa il percorso `/company/`.

### Campi form

Per ogni lingua sono disponibili:

- `form_success_message` — invio riuscito;
- `form_error_message` — errore generico;
- `form_server_error` — errore server;
- `form_invalid` — modulo non valido;
- `form_privacy_message` — testo di accettazione privacy con link.

## Link automatici

### Email

Il link viene costruito nel formato:

```text
mailto:info@example.com?subject=Richiesta%20inviata%20da%20www.example.com
```

Il subject è configurabile per lingua. Se manca, il plugin usa una frase predefinita localizzata e aggiunge il dominio pulito.

### Telefono e cellulare

Spazi e caratteri non numerici vengono rimossi. Se il numero non contiene un prefisso internazionale con `+`, il plugin assume `+39`.

```text
tel:+391234567890
```

### WhatsApp

Il link viene costruito tramite `wa.me`. Se è configurato un dominio, viene aggiunto il messaggio `richiesta inviata da www.dominio.it`.

```text
https://wa.me/+391234567890?text=richiesta%20inviata%20da%20www.dominio.it
```

Anche per WhatsApp viene assunto `+39` quando manca un prefisso internazionale esplicito.

## Integrazione Elementor

Il plugin crea un gruppo Dynamic Tags per ogni lingua attiva:

```text
user-data-{lingua}
```

Esempio: `user-data-it`, mostrato nell'editor come **DR Business Entry - Italiano**.

### Convenzioni dei tag

| Tipo | Schema |
| --- | --- |
| Dato | `user-data-{lang}-{campo}` |
| Dominio testo | `user-data-{lang}-dominio-text` |
| Dominio URL | `user-data-{lang}-dominio-url` |
| Social | `user-data-{lang}-social-{network}` |
| Messaggio form | `user-data-{lang}-form-{campo}` |

I campi con chiave `link_*` e `dominio-url` appartengono alla categoria URL. I campi testuali appartengono alla categoria Text. I social sono disponibili sia come URL sia come testo; i messaggi form sono testuali.

Il campo `iframe_mappa` consente esclusivamente un iframe filtrato tramite `wp_kses`. Il messaggio privacy consente un link `<a>` con attributi controllati; gli altri testi sono sottoposti a escaping.

## Shortcode

### Copyright dinamico

```text
[dynamic_year]
```

Genera nome sito, intervallo dall'anno di creazione all'anno corrente, testo localizzato e attribuzione a Francesco Borrelli.

Esempio:

```text
Nome Sito - Copyright © 2022 - 2026 - Tutti i diritti riservati. Siti Internet by Francesco Borrelli
```

### Privacy e GDPR

```text
[dr_be_privacy_text]
[dr_be_privacy_text lang="en"]
[dr_be_privacy_text lang="fr" fallback="it"]
[dr_be_gdpr_text]
```

`dr_be_gdpr_text` è un alias di `dr_be_privacy_text`. Il link contenuto nel messaggio viene aggiornato con il valore `privacy_policy_link` della lingua selezionata.

### Messaggi form

```text
[dr_be_form_message type="success"]
[dr_be_form_message type="error" lang="en"]
[dr_be_form_message type="server_error"]
[dr_be_form_message type="invalid" fallback="it"]
```

I valori ammessi per `type` sono `success`, `error`, `server_error` e `invalid`. Un tipo sconosciuto viene trattato come `success`.

## Helper PHP pubblici

Il file principale espone funzioni utilizzabili da temi e plugin.

```php
$site_name = dr_be_get_data('nome_sito');
$english_address = dr_be_get_data('indirizzo', 'en', 'Indirizzo non disponibile');
$instagram = dr_be_get_social_link('instagram');
$phone_link = dr_be_get_phone_link('telefono');
$mobile_link = dr_be_get_phone_link('cellulare', 'it');
$whatsapp = dr_be_get_whatsapp_link();
$email = dr_be_get_email_link('it');
```

| Funzione | Risultato |
| --- | --- |
| `dr_be_get_data($field, $lang, $default)` | Valore di un campo, con fallback italiano |
| `dr_be_get_social_link($platform, $lang)` | URL completo del profilo social |
| `dr_be_get_phone_link($field_type, $lang)` | Link `tel:` normalizzato |
| `dr_be_get_whatsapp_link($lang)` | URL WhatsApp con eventuale messaggio |
| `dr_be_get_email_link($lang)` | Link `mailto:` con subject |

Se `$lang` non viene specificato, gli helper usano la lingua corrente di Polylang oppure l'italiano.

## Archiviazione e compatibilità

Le principali opzioni WordPress sono:

| Opzione | Scopo |
| --- | --- |
| `dr_be_active_languages` | Elenco delle lingue attive |
| `udet_{lang}_{field}` | Dati e messaggi per lingua |
| `udet_{lang}_social_{network}` | Profili social per lingua |
| `dr_be_pdr_lang_domains` | Mappa lingua-dominio di Polylang |
| `dr_be_migration_version` | Versione della migrazione dati |

Il codice include una migrazione dalla struttura monolingua alla struttura `udet_it_*`. Le opzioni legacy eventualmente rilevate vengono copiate nei campi italiani senza sovrascrivere dati già presenti.

### Aggiornamento alla 5.7.0

La 5.7.0 rimuove gli identificatori del brand precedente e adotta la nomenclatura DR Business Entry per file, classi, costanti, hook proprietari, nonce, shortcode, text domain e selettori.

Dopo l'aggiornamento:

1. verificare le lingue attive;
2. salvare nuovamente la configurazione;
3. sostituire nei contenuti eventuali shortcode con i nomi `dr_be_*` documentati sopra;
4. riselezionare i Dynamic Tags se Elementor segnala riferimenti non disponibili;
5. svuotare cache WordPress, Elementor e CDN;
6. testare email, telefono, WhatsApp e redirect prima della pubblicazione.

## Sicurezza e trattamento dell'output

Il codice corrente applica:

- controllo della capability `manage_options` sulle operazioni amministrative sensibili;
- nonce WordPress per toggle lingue, conversione encoding, scansione form, generazione template e salvataggio domini;
- sanitizzazione di chiavi, testi, URL e colori ricevuti;
- escaping contestuale tramite `esc_html`, `esc_url`, `esc_attr` e `esc_url_raw`;
- allowlist `wp_kses` per link privacy, iframe e HTML dei template email;
- caricamento degli asset amministrativi limitato alle pagine del plugin.

## Limiti noti

- I link telefonici e WhatsApp assumono il prefisso italiano `+39` quando il numero non include `+`. Un `39` iniziale è letto come prefisso internazionale solo se seguito da `0` o da almeno 9 cifre; il formato `0039…` non è riconosciuto.
- Il messaggio WhatsApp precompilato è attualmente in italiano.
- La scansione email considera contenuti pubblicati con `_elementor_data` e widget `form`.
- Il redirect multi-dominio richiede Polylang e conserva lo stesso URI tra dominio sorgente e destinazione.
- I redirect sono permanenti (`301`): configurazioni errate possono essere memorizzate da browser e proxy.
- Il plugin conserva le opzioni alla disattivazione e non include una procedura di cancellazione dati in fase di uninstall.
- Le stringhe sono predisposte con text domain, ma nel progetto corrente non sono inclusi cataloghi di traduzione nella cartella `languages`.

## Cronologia delle versioni

La cronologia seguente è ricostruita dalle migrazioni, dalle annotazioni `@since`, dalle strutture dati e dalle funzionalità presenti nel codice 5.7.0. Le release intermedie di sola manutenzione sono consolidate nella milestone funzionale più vicina; non vengono attribuite date non verificabili.

### 5.7.0 — Identità DR Business Entry e redesign amministrativo

- adozione della nomenclatura DR per file, classi, costanti, hook proprietari, shortcode e text domain;
- nuova identità del plugin e attribuzione a Francesco Borrelli;
- pannello amministrativo ridisegnato con palette antracite, oro e avorio;
- redesign della pagina Domain Redirect;
- allineamento dei colori predefiniti del generatore email;
- documentazione riscritta in base al comportamento effettivo del codice.

### 5.0.0 — Consolidamento runtime e sicurezza

- bootstrap più robusto dell'area amministrativa e dell'integrazione Elementor;
- registrazione dei Dynamic Tags tramite più hook di compatibilità;
- controlli capability e nonce sulle operazioni AJAX;
- sanitizzazione contestuale di dati, URL, iframe e template email;
- validazione client-side, feedback toast e stati di caricamento.

### 4.1.0 — Polylang Domain Redirect

- nuova mappa lingua-dominio basata sulle lingue Polylang;
- redirect permanente verso il dominio associato alla lingua del contenuto;
- conservazione di path e query string;
- pagina amministrativa dedicata con stato live dei domini.

### 4.0.0 — Workflow email completo

- template distinti per amministratore e cliente;
- layout email responsive basato su tabelle;
- logo del tema o logo personalizzato;
- palette configurabile e calcolo automatico del contrasto;
- footer con dati aziendali e social;
- output copiabile direttamente nelle impostazioni email di Elementor.

### 3.1.0 — Generatore Template Email

- scansione dei widget Form presenti nei contenuti Elementor pubblicati;
- estrazione di ID, tipo, etichetta e placeholder dei campi;
- generazione AJAX dei template;
- testi email localizzati nelle cinque lingue supportate.

### 3.0.0 — Dati aziendali e link evoluti

- estensione dei campi con cellulare, REA, CIN, capitale sociale e link privacy;
- dominio disponibile come tag testuale e tag URL;
- generazione di link email con subject localizzato;
- normalizzazione dei link telefono e cellulare;
- link WhatsApp con dominio e messaggio precompilato;
- profili social per lingua.

### 2.1.0 — Messaggi form, privacy ed encoding

- messaggi form localizzati;
- testo privacy con link configurabile per lingua;
- shortcode dedicati ai campi Elementor che non accettano Dynamic Tags;
- encoding dei caratteri speciali e comando di conversione retroattiva;
- rilevamento lingua tramite Polylang e WPML per gli shortcode.

### 2.0.0 — Architettura multilingua

- passaggio dalla configurazione monolingua alle opzioni `udet_{lang}_*`;
- supporto IT, EN, ES, FR e DE;
- selezione dinamica delle lingue attive con italiano obbligatorio;
- gruppi e tag Elementor separati per lingua;
- migrazione dei dati monolingua nella configurazione italiana;
- copyright dinamico multilingua.

### 1.0.0 — Fondazione

- configurazione aziendale monolingua;
- dati di base, contatti e social;
- prime integrazioni con l'amministrazione WordPress;
- helper per recuperare e formattare le informazioni aziendali.

## Struttura del progetto

```text
dr-business-entry.php
assets/
├── css/
│   ├── admin.css
│   └── pdr-admin.css
└── js/
    ├── admin.js
    └── pdr-admin.js
includes/
├── admin/
│   ├── class-dr-be-admin.php
│   ├── class-dr-be-email-template-generator.php
│   ├── class-dr-be-multilang-admin.php
│   ├── class-dr-be-polylang-domain-redirect.php
│   └── class-dr-be-social.php
└── elementor/
    ├── class-dr-be-multilang-elementor.php
    └── tags/
        └── class-dr-be-multilang-tag-base.php
```

## Supporto

Per informazioni sul progetto o sullo sviluppatore:

- [francescoborrelli.dev](https://www.francescoborrelli.dev)

Quando si segnala un problema, includere versioni di WordPress, PHP, Elementor e DR Business Entry, passaggi di riproduzione ed eventuali log pertinenti.

---

**DR Business Entry 5.7.0**<br>
Sviluppato da [Francesco Borrelli](https://www.francescoborrelli.dev).
