<?php
/**
 * Texts of the booking e-mails, per language.
 *
 * Every customer e-mail is written in the language the customer used on the
 * storefront (order meta `_next_locale`, sent by the storefront at checkout);
 * shop e-mails are in the source language. Each e-mail has a subject, a heading
 * and a main text per language: built-in defaults (it, en, es) that can be
 * overridden on the "Email prenotazioni" screen, where missing languages can be
 * filled with DeepL (Next i18n).
 *
 * Placeholders: {name} {order_number} {site_title} {hours} {tour} {date}.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Next_Tours_Email_Texts {
    const OPTION = 'next_tours_email_texts';
    const ORDER_LANG_META = '_next_locale';
    const PAGE = 'next-tours-emails';
    const NONCE = 'next_tours_email_texts';

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'menu'), 1001);
        add_action('admin_post_next_tours_email_texts', array(__CLASS__, 'handle_save'));
    }

    // -----------------------------------------------------------------------
    // Languages
    // -----------------------------------------------------------------------

    /** Language the shop writes in (Next i18n source locale), e.g. "it". */
    public static function source() {
        return class_exists('Next_I18n') ? Next_I18n::source_locale() : 'it';
    }

    /** Source language first, then the storefront's other languages. */
    public static function languages() {
        $languages = array(self::source());
        if (class_exists('Next_I18n')) {
            $languages = array_merge($languages, Next_I18n::target_locales());
        }
        return array_values(array_unique($languages));
    }

    /** Language of an order's customer e-mails. */
    public static function order_lang($order) {
        $lang = $order instanceof WC_Order ? strtolower(substr((string) $order->get_meta(self::ORDER_LANG_META), 0, 2)) : '';
        return in_array($lang, self::languages(), true) ? $lang : self::source();
    }

    /** WordPress locale used while rendering (dates, month names, WooCommerce strings). */
    public static function wp_locale($lang) {
        $map = array(
            'it' => 'it_IT', 'en' => 'en_US', 'es' => 'es_ES', 'fr' => 'fr_FR',
            'de' => 'de_DE', 'pt' => 'pt_PT', 'nl' => 'nl_NL', 'ca' => 'ca',
        );
        $locale = isset($map[$lang]) ? $map[$lang] : $lang;
        return apply_filters('next_tours_email_wp_locale', $locale, $lang);
    }

    // -----------------------------------------------------------------------
    // Texts
    // -----------------------------------------------------------------------

    /** E-mail types: [title, who receives it]. */
    public static function types() {
        return array(
            'request_customer' => array(__('Richiesta ricevuta', 'next-tours'), __('cliente', 'next-tours')),
            'request_admin'    => array(__('Nuova richiesta', 'next-tours'), __('negozio', 'next-tours')),
            'confirmed'        => array(__('Richiesta confermata (link di pagamento)', 'next-tours'), __('cliente', 'next-tours')),
            'declined'         => array(__('Richiesta rifiutata', 'next-tours'), __('cliente', 'next-tours')),
            'booked'           => array(__('Prenotazione confermata (pagamento ricevuto)', 'next-tours'), __('cliente', 'next-tours')),
            'access'           => array(__('Codice di accesso (tour digitali, il giorno prenotato)', 'next-tours'), __('cliente', 'next-tours')),
        );
    }

    public static function fields() {
        return array(
            'subject' => __('Oggetto', 'next-tours'),
            'heading' => __('Titolo', 'next-tours'),
            'intro'   => __('Testo', 'next-tours'),
        );
    }

    public static function defaults() {
        return array(
            'request_customer' => array(
                'it' => array(
                    'subject' => 'Abbiamo ricevuto la tua richiesta #{order_number}',
                    'heading' => 'Richiesta ricevuta',
                    'intro'   => "Ciao {name}, grazie!\nAbbiamo ricevuto la tua richiesta di prenotazione. Verifichiamo la disponibilità e ti rispondiamo al più presto: se confermata, riceverai un’email con il link per pagare. Per ora non ti è stato addebitato nulla.",
                ),
                'en' => array(
                    'subject' => 'We have received your request #{order_number}',
                    'heading' => 'Request received',
                    'intro'   => "Hi {name}, thank you!\nWe have received your booking request. We are checking availability and will reply as soon as possible: once confirmed, you will get an email with the payment link. Nothing has been charged yet.",
                ),
                'es' => array(
                    'subject' => 'Hemos recibido tu solicitud #{order_number}',
                    'heading' => 'Solicitud recibida',
                    'intro'   => "Hola {name}, ¡gracias!\nHemos recibido tu solicitud de reserva. Comprobamos la disponibilidad y te respondemos lo antes posible: si se confirma, recibirás un email con el enlace para pagar. Por ahora no se te ha cobrado nada.",
                ),
            ),
            'request_admin' => array(
                'it' => array(
                    'subject' => '[{site_title}] Nuova richiesta di prenotazione #{order_number}',
                    'heading' => 'Nuova richiesta di prenotazione',
                    'intro'   => '{name} ha inviato una richiesta di prenotazione. Controlla disponibilità e prezzo, poi confermala o rifiutala dalla pagina dell’ordine.',
                ),
                'en' => array(
                    'subject' => '[{site_title}] New booking request #{order_number}',
                    'heading' => 'New booking request',
                    'intro'   => '{name} sent a booking request. Check availability and price, then confirm or decline it from the order page.',
                ),
                'es' => array(
                    'subject' => '[{site_title}] Nueva solicitud de reserva #{order_number}',
                    'heading' => 'Nueva solicitud de reserva',
                    'intro'   => '{name} ha enviado una solicitud de reserva. Comprueba disponibilidad y precio y confírmala o recházala desde la página del pedido.',
                ),
            ),
            'confirmed' => array(
                'it' => array(
                    'subject' => 'Prenotazione confermata: completa il pagamento (#{order_number})',
                    'heading' => 'La tua prenotazione è confermata',
                    'intro'   => 'Ciao {name}, buone notizie: abbiamo confermato la tua richiesta! Completa il pagamento entro {hours} ore per garantire i posti.',
                ),
                'en' => array(
                    'subject' => 'Booking confirmed: complete your payment (#{order_number})',
                    'heading' => 'Your booking is confirmed',
                    'intro'   => 'Hi {name}, good news: we have confirmed your request! Complete the payment within {hours} hours to secure your places.',
                ),
                'es' => array(
                    'subject' => 'Reserva confirmada: completa el pago (#{order_number})',
                    'heading' => 'Tu reserva está confirmada',
                    'intro'   => 'Hola {name}, buenas noticias: ¡hemos confirmado tu solicitud! Completa el pago en un plazo de {hours} horas para garantizar las plazas.',
                ),
            ),
            'declined' => array(
                'it' => array(
                    'subject' => 'La tua richiesta di prenotazione #{order_number}',
                    'heading' => 'Richiesta non disponibile',
                    'intro'   => 'Ciao {name}, ci dispiace: non possiamo confermare la tua richiesta di prenotazione. Non ti è stato addebitato nulla. Rispondi pure a questa email se vuoi valutare un’alternativa.',
                ),
                'en' => array(
                    'subject' => 'Your booking request #{order_number}',
                    'heading' => 'Request not available',
                    'intro'   => 'Hi {name}, we are sorry: we cannot confirm your booking request. Nothing has been charged. Just reply to this email if you would like to consider an alternative.',
                ),
                'es' => array(
                    'subject' => 'Tu solicitud de reserva #{order_number}',
                    'heading' => 'Solicitud no disponible',
                    'intro'   => 'Hola {name}, lo sentimos: no podemos confirmar tu solicitud de reserva. No se te ha cobrado nada. Responde a este email si quieres valorar una alternativa.',
                ),
            ),
            'booked' => array(
                'it' => array(
                    'subject' => 'Prenotazione confermata #{order_number}',
                    'heading' => 'Grazie, è tutto confermato!',
                    'intro'   => 'Ciao {name}, abbiamo ricevuto il pagamento e la tua prenotazione è confermata. Qui sotto trovi tutti i dettagli.',
                ),
                'en' => array(
                    'subject' => 'Booking confirmed #{order_number}',
                    'heading' => 'Thank you, you are all set!',
                    'intro'   => 'Hi {name}, we have received your payment and your booking is confirmed. You will find all the details below.',
                ),
                'es' => array(
                    'subject' => 'Reserva confirmada #{order_number}',
                    'heading' => '¡Gracias, todo confirmado!',
                    'intro'   => 'Hola {name}, hemos recibido el pago y tu reserva está confirmada. Abajo encontrarás todos los detalles.',
                ),
            ),
            'access' => array(
                'it' => array(
                    'subject' => 'Oggi si gioca: il tuo codice per {tour}',
                    'heading' => 'Oggi si gioca!',
                    'intro'   => "Ciao {name}, ecco il tuo codice di accesso per {tour}.\nÈ valido solo oggi, {date}: aprilo dal telefono quando sei al punto di partenza e condividilo con la tua squadra. Buon divertimento!",
                ),
                'en' => array(
                    'subject' => 'Game day: your code for {tour}',
                    'heading' => 'Today is game day!',
                    'intro'   => "Hi {name}, here is your access code for {tour}.\nIt is valid only today, {date}: open it on your phone when you are at the starting point and share it with your team. Have fun!",
                ),
                'es' => array(
                    'subject' => 'Hoy se juega: tu código para {tour}',
                    'heading' => '¡Hoy se juega!',
                    'intro'   => "Hola {name}, aquí tienes tu código de acceso para {tour}.\nSolo es válido hoy, {date}: ábrelo en el móvil cuando estés en el punto de inicio y compártelo con tu equipo. ¡Que os divirtáis!",
                ),
            ),
        );
    }

    /** Fixed labels of the e-mail body. */
    public static function labels() {
        return array(
            'it' => array(
                'date'          => 'Data',
                'participants'  => 'Partecipanti',
                'units'         => 'Quantità',
                'extras'        => 'Extra',
                'meeting_point' => 'Punto d’incontro',
                'what_to_bring' => 'Cosa portare',
                'total'         => 'Totale',
                'order'         => 'Ordine',
                'code'          => 'Il tuo codice',
                'play'          => 'Inizia a giocare',
                'pay'           => 'Paga ora',
                'open_order'    => 'Apri l’ordine',
                'access_on'     => 'Riceverai il codice di accesso via email il {date} alle {time}: è valido solo quel giorno.',
                'valid_on'      => 'Valido solo il {date}',
                'message'       => 'Messaggio per te',
            ),
            'en' => array(
                'date'          => 'Date',
                'participants'  => 'Participants',
                'units'         => 'Quantity',
                'extras'        => 'Extras',
                'meeting_point' => 'Meeting point',
                'what_to_bring' => 'What to bring',
                'total'         => 'Total',
                'order'         => 'Order',
                'code'          => 'Your code',
                'play'          => 'Start playing',
                'pay'           => 'Pay now',
                'open_order'    => 'Open the order',
                'access_on'     => 'You will receive your access code by email on {date} at {time}: it is valid only on that day.',
                'valid_on'      => 'Valid only on {date}',
                'message'       => 'A message for you',
            ),
            'es' => array(
                'date'          => 'Fecha',
                'participants'  => 'Participantes',
                'units'         => 'Cantidad',
                'extras'        => 'Extras',
                'meeting_point' => 'Punto de encuentro',
                'what_to_bring' => 'Qué llevar',
                'total'         => 'Total',
                'order'         => 'Pedido',
                'code'          => 'Tu código',
                'play'          => 'Empezar a jugar',
                'pay'           => 'Pagar ahora',
                'open_order'    => 'Abrir el pedido',
                'access_on'     => 'Recibirás el código de acceso por email el {date} a las {time}: solo es válido ese día.',
                'valid_on'      => 'Válido solo el {date}',
                'message'       => 'Un mensaje para ti',
            ),
        );
    }

    /** Texts edited on the settings screen: [type][lang][field]. */
    public static function stored() {
        $value = get_option(self::OPTION, array());
        return is_array($value) ? $value : array();
    }

    /** Built-in text (language, then source language, then Italian). */
    public static function default_text($type, $field, $lang) {
        $d = self::defaults();
        foreach (array($lang, self::source(), 'it') as $l) {
            if (isset($d[$type][$l][$field])) {
                return $d[$type][$l][$field];
            }
        }
        return '';
    }

    /** Text to send: edited one if any, else the built-in one. */
    public static function get($type, $field, $lang) {
        $stored = self::stored();
        if (isset($stored[$type][$lang][$field]) && trim($stored[$type][$lang][$field]) !== '') {
            return $stored[$type][$lang][$field];
        }
        return self::default_text($type, $field, $lang);
    }

    public static function label($key, $lang, array $vars = array()) {
        $labels = self::labels();
        foreach (array($lang, self::source(), 'it') as $l) {
            if (isset($labels[$l][$key])) {
                return self::fill($labels[$l][$key], $vars);
            }
        }
        return $key;
    }

    public static function fill($text, array $vars) {
        $pairs = array();
        foreach ($vars as $key => $value) {
            $pairs['{' . $key . '}'] = (string) $value;
        }
        return strtr((string) $text, $pairs);
    }

    // -----------------------------------------------------------------------
    // Admin screen
    // -----------------------------------------------------------------------

    public static function menu() {
        add_submenu_page(
            Next_Tours_Admin_Orders::menu_parent(),
            __('Email prenotazioni', 'next-tours'),
            __('Testi email', 'next-tours'),
            'manage_woocommerce',
            self::PAGE,
            array(__CLASS__, 'render')
        );
    }

    public static function render() {
        $stored = self::stored();
        $languages = self::languages();
        $can_translate = class_exists('Next_I18n_DeepL') && Next_I18n_DeepL::get_key() !== '';

        echo '<div class="wrap next-tours-email-texts"><h1>' . esc_html__('Testi delle email di prenotazione', 'next-tours') . '</h1>';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- notice only
        if (isset($_GET['saved'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Testi salvati.', 'next-tours') . '</p></div>';
        }
        echo '<p>' . esc_html__('Ogni email al cliente parte nella lingua che ha usato sul sito. I campi vuoti usano il testo predefinito (in grigio). Segnaposto:', 'next-tours')
            . ' <code>{name}</code> <code>{order_number}</code> <code>{site_title}</code> <code>{hours}</code> <code>{tour}</code> <code>{date}</code></p>';
        echo '<p>' . esc_html__('Per aggiungere un testo a un singolo tour usa il campo "Testo nell’email di conferma" nella scheda Tour del prodotto. Attivazione e destinatari delle email: WooCommerce → Impostazioni → Email.', 'next-tours') . '</p>';

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="next_tours_email_texts" />';
        wp_nonce_field(self::NONCE);

        foreach (self::types() as $type => $meta) {
            echo '<h2>' . esc_html($meta[0]) . ' <small style="font-weight:normal">(' . esc_html($meta[1]) . ')</small></h2>';
            echo '<table class="widefat striped" style="max-width:1200px"><thead><tr><th style="width:90px"></th>';
            foreach ($languages as $lang) {
                echo '<th>' . esc_html(strtoupper($lang)) . '</th>';
            }
            echo '</tr></thead><tbody>';
            foreach (self::fields() as $field => $label) {
                echo '<tr><th>' . esc_html($label) . '</th>';
                foreach ($languages as $lang) {
                    $name = 'texts[' . $type . '][' . $lang . '][' . $field . ']';
                    $value = isset($stored[$type][$lang][$field]) ? $stored[$type][$lang][$field] : '';
                    $placeholder = self::default_text($type, $field, $lang);
                    if ($field === 'intro') {
                        echo '<td><textarea name="' . esc_attr($name) . '" rows="4" style="width:100%" placeholder="' . esc_attr($placeholder) . '">' . esc_textarea($value) . '</textarea></td>';
                    } else {
                        echo '<td><input type="text" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" style="width:100%" placeholder="' . esc_attr($placeholder) . '" /></td>';
                    }
                }
                echo '</tr>';
            }
            echo '</tbody></table>';
        }

        echo '<p class="submit">';
        submit_button(__('Salva i testi', 'next-tours'), 'primary', 'save', false);
        if ($can_translate && count($languages) > 1) {
            echo ' ';
            submit_button(__('Salva e traduci con DeepL i campi vuoti', 'next-tours'), 'secondary', 'translate', false);
            echo '<br /><span class="description">' . esc_html(sprintf(
                /* translators: %s: language code */
                __('Traduce i testi personalizzati in %s nelle lingue in cui il campo è vuoto.', 'next-tours'),
                strtoupper(self::source())
            )) . '</span>';
        }
        echo '</p></form></div>';
    }

    public static function handle_save() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('Permesso negato.', 'next-tours'));
        }
        check_admin_referer(self::NONCE);

        $raw = isset($_POST['texts']) && is_array($_POST['texts']) ? wp_unslash($_POST['texts']) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below
        $languages = self::languages();
        $clean = array();
        foreach (array_keys(self::types()) as $type) {
            foreach ($languages as $lang) {
                foreach (array_keys(self::fields()) as $field) {
                    $value = isset($raw[$type][$lang][$field]) ? (string) $raw[$type][$lang][$field] : '';
                    $value = $field === 'intro' ? sanitize_textarea_field($value) : sanitize_text_field($value);
                    if ($value !== '') {
                        $clean[$type][$lang][$field] = $value;
                    }
                }
            }
        }

        if (isset($_POST['translate'])) {
            $clean = self::translate_missing($clean);
        }

        update_option(self::OPTION, $clean, false);
        wp_safe_redirect(add_query_arg(array('page' => self::PAGE, 'saved' => 1), admin_url('admin.php')));
        exit;
    }

    /** Custom source-language texts copied into the empty fields of the other languages, via DeepL. */
    private static function translate_missing(array $texts) {
        if (!class_exists('Next_I18n_DeepL') || !class_exists('Next_I18n')) {
            return $texts;
        }
        $source = self::source();
        foreach (self::languages() as $lang) {
            if ($lang === $source) {
                continue;
            }
            $payload = array();
            foreach ($texts as $type => $by_lang) {
                if (empty($by_lang[$source])) {
                    continue;
                }
                foreach ($by_lang[$source] as $field => $text) {
                    if (empty($texts[$type][$lang][$field])) {
                        $payload[$type . '|' . $field] = esc_html($text);
                    }
                }
            }
            if (!$payload) {
                continue;
            }
            $result = Next_I18n_DeepL::translate($payload, Next_I18n::deepl_target($lang));
            if (is_wp_error($result)) {
                continue;
            }
            foreach ($result as $key => $text) {
                list($type, $field) = explode('|', $key, 2);
                $text = html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
                $texts[$type][$lang][$field] = $field === 'intro' ? sanitize_textarea_field($text) : sanitize_text_field($text);
            }
        }
        return $texts;
    }
}
