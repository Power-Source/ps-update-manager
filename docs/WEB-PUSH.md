# Web-Push im PSOURCE Manager

Das optionale Tool bündelt Browser-Abonnements für Plugins, die Push-Kanäle registrieren. Die eigentliche Funktion des jeweiligen Plugins bleibt ohne Manager erhalten. Der Manager enthält keine fremde Push-Bibliothek und überträgt an den Push-Dienst nur ein inhaltsloses Signal.

## Einrichten

1. Unter **PS MANAGER → Tools → Web-Push** aktivieren. Bei Netzwerkaktivierung steuert die Netzwerkverwaltung den Hauptschalter und kann Überschreibungen durch Unterseiten erlauben.
2. Auf einer Seite oder in einem Shortcode-fähigen Widget den Shortcode `[psource_push_management_settings]` einfügen. Angemeldete Mitglieder können dort die verfügbaren Kanäle für ihren aktuellen Browser auswählen.
3. Änderungen mit **Benachrichtigungen speichern** übernehmen. Erst wenn mindestens ein Kanal ausgewählt und noch keine Berechtigung erteilt wurde, fragt der Browser nach der Freigabe. Ein Kanal erscheint erst, wenn ein aktives Plugin ihn registriert und das Mitglied berechtigt ist.

Website-Administratoren finden bei Netzwerkaktivierung des Managers unter
**Einstellungen → Web-Push** die Einstellungen ihrer Website. Wenn die
Netzwerkverwaltung Web-Push und Unterseiten-Überschreibungen erlaubt, können
sie die Netzwerkeinstellung übernehmen oder Web-Push für ihre Website
deaktivieren und die Vorschau individuell einstellen. Andernfalls zeigt die
Seite an, dass die Netzwerkverwaltung die Einstellung zentral steuert. Eine
Unterseite kann Web-Push nicht gegen einen deaktivierten Netzwerk-Hauptschalter
aktivieren.

In einer Netzwerkaktivierung wählt die Netzwerkverwaltung unter **Netzwerkweite Kanäle abonnieren**, ob solche Kanäle **auf jeder Website** oder **nur auf der Netzwerk-Hauptseite** verfügbar sind. Der Standard ist die bisherige Auswahl pro Website. Website-Kanäle bleiben auf ihrer jeweiligen Website. Die Option gilt nur für Kanäle, die das jeweilige Plugin als netzwerkweit kennzeichnet.

Für die zentrale Variante muss der Shortcode auf einer zugänglichen Seite der Netzwerk-Hauptseite stehen. Mitglieder müssen die gewünschten Netzwerk-Kanäle dort selbst abonnieren; bestehende Abos von Unterseiten werden nicht automatisch übertragen. Solange die zentrale Variante aktiv ist, erhalten diese alten Unterseiten-Abos für netzwerkweite Kanäle keine Benachrichtigungen. Sie bleiben gespeichert, bis sie entfernt werden. Bei Rückkehr zum Website-Modus können verbliebene Abos wieder aktiv werden.

PS Chat bietet bereits passende Kanäle. Dort müssen unter **PS-Chat → Einstellungen → PSOURCE Push Management** zusätzlich die gewünschten Chat-Typen aktiviert werden. Bei Netzwerkaktivierung von PS Chat gelten dessen Netzwerk-Hauptschalter und gegebenenfalls die Unterseiten-Überschreibungen zusätzlich zu den Einstellungen des Managers. Details stehen im PS-Chat-Handbuch.

PS Community bietet unter **PS Community → Integrationen → PSOURCE Push Management** fünf separat aktivierbare Website-Kanäle für Wall, persönliche Benachrichtigungen, Gruppenveranstaltungen, Projekte und Forum. Sie bleiben auch bei zentralen Netzwerk-Kanälen lokal auf ihrer jeweiligen Website. Die Community-Integration verwendet neutrale Texte und prüft aktuelle Zugriffsrechte erneut; ihre Voraussetzungen und Einschränkungen stehen im PS-Community-Handbuch.

Web-Push benötigt HTTPS, OpenSSL, einen unterstützten Browser und einen funktionierenden WordPress-/ClassicPress-Cron. Bei geringer Nutzung ist ein regelmäßig aufgerufener System-Cron für `wp-cron.php` empfehlenswert. Die Browserfreigabe gilt pro Origin und Browser; verschiedene Domains benötigen eigene Freigaben. Ein geschlossener Tab ist möglich, ein vollständig beendeter Browser garantiert aber keine Zustellung. Auf iOS können weitere Voraussetzungen des Browsers gelten.

Vorschauen sind standardmäßig deaktiviert. Wenn die Administration sie aktiviert, können Inhalte auch auf Sperrbildschirmen sichtbar sein. Andernfalls zeigt die Benachrichtigung nur einen neutralen Hinweis. Ein Klick öffnet den vom Plugin angegebenen Link innerhalb derselben Origin.

Treffen mehrere Ereignisse zusammen ein, werden sie zu einem neutralen Hinweis zusammengefasst, der die Website öffnet. Bei einzelnen Ereignissen bleibt der Link des Plugins erhalten. Verzögerte oder parallele Signale können zusätzlich neutrale Hinweise auslösen; Web-Push garantiert weder eine eindeutige noch eine erfolgreiche Anzeige.

Administratoren mit `manage_options` können nach dem Abonnieren eines Kanals auf der Shortcode-Seite ein **Testsignal senden**. Eine Erfolgsmeldung bedeutet nur, dass der Push-Dienst das Signal angenommen hat. Der Browser zeigt normalerweise einen neutralen Hinweis; vorhandene Ereignisse können stattdessen abgerufen werden.

## Datenschutz und Abmeldung

Der Manager speichert pro Browser den Push-Endpunkt und die abonnierten Kanäle; anstehende Ereignisse enthalten die vom Plugin gelieferten Kennungen und verfallen nach fünf Minuten. Abgelaufene Ereignisse werden bei aktivem Plugin durch Cron regelmäßig gelöscht. Nach Deaktivierung oder bei ausgefallenem Cron können sie länger in der Datenbank bleiben, werden aber nach Ablauf nicht mehr angezeigt oder versendet. Die Browserhersteller betreiben die für Web-Push technisch notwendigen Dienste. Es ist kein separates Konto oder API-Schlüssel erforderlich.

Mitglieder können auf der Einstellungsseite Kanäle für den aktuellen Browser abwählen. Sind auf dieser Origin keine Kanäle mehr abonniert, wird das Browser-Abo aufgehoben. Browser können die Berechtigung auch selbst entziehen. Ungültige Endpunkte entfernt der Manager nach entsprechender Antwort des Push-Dienstes; beim Löschen eines Benutzerkontos werden dessen Geräte entfernt. Beim Deaktivieren des Tools bleiben bestehende Abos zunächst gespeichert und können über den Shortcode abgewählt werden.

Ein leerer Ping kann nur dann eine Vorschau und einen Link nachladen, wenn der Browser noch auf der jeweiligen Website angemeldet ist und das Plugin den Zugriff erneut bestätigt. Andernfalls wird nur ein neutraler Hinweis angezeigt. Seitenbetreiber müssen ihre Datenschutzerklärung entsprechend ergänzen.

Der Datenschutzexport und die Löschanfrage der jeweiligen Website berücksichtigen ihre Push-Abos und wartenden Ereignisse. Abos anderer Websites bleiben erhalten. Die Löschung auf dem Server entzieht nicht automatisch die Browserberechtigung; diese muss im Browser widerrufen werden.

Bei Deinstallation bleiben Daten und Schlüssel standardmäßig erhalten. Optional kann die Administration vor der Deinstallation das endgültige Löschen aktivieren; in einer netzwerkaktivierten Multisite ist dies der Netzwerkverwaltung vorbehalten und betrifft das aktuelle Netzwerk. Die gemeinsamen Tabellen bleiben in Multisite bestehen. Eine nur für eine einzelne Unterseite aktivierte Installation kann diese globale Löschoption nicht setzen. IndexedDB und Service Worker in Browsern werden dadurch nicht automatisch entfernt.

Sichere den privaten und den öffentlichen VAPID-Schlüssel zusammen mit der Datenbank. Nach Verlust oder Austausch des Schlüsselpaars funktionieren bestehende Abonnements nicht zuverlässig: Die Mitglieder müssen die bisherigen Browser-Abos entfernen und neu abonnieren. Der private Schlüssel darf nicht veröffentlicht werden. Browser können Abonnements auch selbst ändern oder widerrufen; falls keine Benachrichtigungen mehr ankommen, das Abo auf der Einstellungsseite erneut einrichten.

## Fehlersuche

- **Keine Kanäle:** Ein aktives Plugin muss einen Kanal für die aktuelle Website registrieren und das Mitglied dafür berechtigen.
- **Keine Freigabe oder Ressourcenfehler:** HTTPS und Browserberechtigung prüfen. Worker-URL und AJAX-URL müssen dieselbe Origin wie die Einstellungsseite haben; insbesondere Domain-Mapping, abweichende WordPress-Adressen und CDNs können dies verhindern. Unter iOS gelten zusätzliche Browser- und Home-Bildschirm-Voraussetzungen.
- **Keine Zustellung:** Die Statusanzeige im Tool prüft HTTPS, OpenSSL und die Cron-Konfiguration, nicht aber deren tatsächliche Ausführung. System-Cron und ausgehende HTTPS-Verbindungen prüfen. Erlaubt sind derzeit die im Transport aufgeführten Push-Dienste von Google, Mozilla, Apple und Windows.
- **Letzter Zustellfehler:** Der Fehlercode und Zeitpunkt stehen im Tool, zusätzliche Details im PHP-Fehlerprotokoll. Bei Netzwerkfehlern, HTTP 429 und 5xx gibt es bis zu drei erneute Versuche nach 15, 30 und 60 Sekunden, sofern das Ereignis noch gültig ist. Andere Ablehnungen werden nicht erneut versucht.
- **Nur neutraler Hinweis:** Browser-Anmeldung, Zugriff auf das Ereignis und Vorschau-Einstellung prüfen. Ohne gültige Anmeldung oder nach Ablauf der fünf Minuten können keine Inhalte nachgeladen werden.

## Schnittstelle für Plugins

Die öffentliche Schnittstelle heißt **PSOURCE Push Management** und verwendet das Präfix `psource_push_management_`.
Eine Referenz zu Funktionen, Actions und Cron-Abläufen steht in der
[Entwicklerdokumentation](development/API.md#psource-push-management).

Kanäle müssen bei **jedem Request**, auch bei AJAX und Cron, registriert werden. Ein Kanal benötigt eine eindeutige ID, einen übersetzbaren Namen und zwei Callbacks. Optional kennzeichnet `scope` mit `network` einen netzwerkweit gemeinsamen Kanal; ohne diese Angabe gilt `site`. Die Kennzeichnung betrifft die Verfügbarkeit des Abos, ersetzt aber nicht die netzwerkweite Ereignisverteilung und Berechtigungsprüfung des Plugins:

- `authorize( $user_id, $context, $phase )` gibt ausschließlich `true` oder `false` zurück. Bei `subscribe` ist der Kontext leer; bei `send` und `display` enthält er die Ereignisdaten. Bei `send` läuft der Code möglicherweise im Kontext eines anderen Benutzers oder von Cron: Berechtigungen müssen anhand der übergebenen Benutzer-ID und aktueller Daten geprüft werden, **nicht** anhand der aktuellen Benutzer-ID oder IP-Adresse. Bei `display` ist der Empfänger angemeldet und seine aktuelle Anfrage verfügbar; hier müssen insbesondere aktuelle Zugriffs- und IP-Regeln erneut geprüft werden.
- `render( $user_id, $context )` gibt `title`, `body` und eine absolute, gleichursprüngliche `url` zurück oder `false`, wenn das Ereignis nicht mehr angezeigt werden soll. Text wird ohne HTML angezeigt. Nur nach erfolgreicher `display`-Prüfung wird dieser Callback ausgeführt.

Beispiel für einen Kanal mit öffentlichen Beiträgen:

```php
add_action( 'init', function () {
    if ( ! function_exists( 'psource_push_management_register_channel' ) ) {
        return;
    }

    $result = psource_push_management_register_channel( 'mein-plugin-beitraege', array(
        'label' => __( 'Neue Beiträge', 'mein-plugin' ),
        'authorize' => function ( $user_id, $context, $phase ) {
            if ( ! user_can( $user_id, 'read' ) ) {
                return false;
            }
            if ( $phase === 'subscribe' ) {
                return true;
            }
            $post = isset( $context['post_id'] ) ? get_post( (int) $context['post_id'] ) : null;
            return $post && $post->post_status === 'publish' && empty( $post->post_password )
                && user_can( $user_id, 'read_post', $post->ID );
        },
        'render' => function ( $user_id, $context ) {
            $post = get_post( (int) $context['post_id'] );
            if ( ! $post ) {
                return false;
            }
            return array(
                'title' => __( 'Neuer Beitrag', 'mein-plugin' ),
                'body'  => get_the_title( $post ),
                'url'   => get_permalink( $post ),
            );
        },
    ) );
    if ( is_wp_error( $result ) ) {
        error_log( 'Mein Plugin: Push-Kanal konnte nicht registriert werden.' );
    }
} );
```

Nach erfolgreichem Speichern des Ereignisses kann das Plugin gezielt pro Empfänger zustellen:

```php
if ( function_exists( 'psource_push_management_send' ) ) {
    $result = psource_push_management_send( 'mein-plugin-beitraege', (int) $recipient_id, array( 'post_id' => (int) $post_id ) );
    if ( is_wp_error( $result ) ) {
        error_log( 'Mein Plugin: Push konnte nicht eingeplant werden: ' . $result->get_error_code() );
    }
}
```

`psource_push_management_send()` gibt die Anzahl eingeplanter Geräte oder `WP_Error` zurück. `0` bedeutet, dass kein Gerät den Kanal abonniert hat. Die Prüfung beim Versand findet erneut im Cron-Job statt. Daten im Kontext dürfen keine Geheimnisse oder Nachrichtentexte enthalten; verwende nur Kennungen und lade Inhalte erst im `render`-Callback nach. Anbieter müssen die Berechtigungen selbst vollständig und aktuell prüfen; insbesondere darf ein Chat-Plugin keine fremde Anfrage-IP als Empfänger-IP verwenden.

Kanal-IDs bestehen aus Kleinbuchstaben, Zahlen, `_` und `-`, beginnen mit einem Buchstaben oder einer Zahl und sind höchstens 120 Zeichen lang. Unterschiedliche Plugins müssen unterschiedliche IDs verwenden. Für einzelne Chatinstanzen kann ein Plugin je Instanz einen eigenen Kanal registrieren; dieser muss auch in AJAX- und Cron-Requests zuverlässig anhand dauerhafter Daten auflösbar sein.

Für dynamische Kanäle kann ein Plugin bei `psource_push_management_discover_channels` die für den übergebenen Benutzer sichtbaren Kanäle registrieren. Zusätzlich muss es bei `psource_push_management_resolve_channel` einen angefragten Kanal anhand seiner ID erneut registrieren, damit er auch bei AJAX und Cron auflösbar ist. Beide Aktionen laufen serverseitig; die Kanal-ID ist nicht selbst ein Berechtigungsnachweis.

Beispiel für dynamische Kanäle (die `mein_plugin_*`-Funktionen stehen stellvertretend für die dauerhafte Datenhaltung und Berechtigungslogik des Plugins):

```php
function mein_plugin_push_kanal_registrieren( $id ) {
    if ( ! function_exists( 'psource_push_management_register_channel' )
        || ! preg_match( '/^mein-plugin-raum-([0-9]+)$/D', $id, $match ) ) {
        return;
    }
    $raum_id = (int) $match[1];
    if ( ! mein_plugin_raum_existiert( $raum_id ) ) {
        return;
    }
    $result = psource_push_management_register_channel( $id, array(
        'label' => mein_plugin_raum_name( $raum_id ),
        'authorize' => function ( $user_id, $context, $phase ) use ( $raum_id ) {
            return mein_plugin_push_erlaubt( $raum_id, $user_id, $context, $phase ) === true;
        },
        'render' => function ( $user_id, $context ) use ( $raum_id ) {
            return mein_plugin_push_anzeigen( $raum_id, $user_id, $context );
        },
    ) );
    if ( is_wp_error( $result ) ) {
        error_log( 'Mein Plugin: Push-Kanal konnte nicht registriert werden.' );
    }
}
add_action( 'psource_push_management_discover_channels', function ( $user_id ) {
    foreach ( mein_plugin_sichtbare_raum_ids( $user_id ) as $raum_id ) {
        mein_plugin_push_kanal_registrieren( 'mein-plugin-raum-' . (int) $raum_id );
    }
} );
add_action( 'psource_push_management_resolve_channel', 'mein_plugin_push_kanal_registrieren' );
```

`mein_plugin_push_erlaubt()` muss für jede Phase die aktuellen Rechte prüfen; bei `send` darf es keinen angemeldeten Empfänger voraussetzen. `mein_plugin_push_anzeigen()` muss das oben beschriebene Array oder `false` zurückgeben.

`psource_push_management_subscribers( $channel )` liefert die IDs der auf der aktuellen Website abonnierten Benutzer oder `WP_Error`. Ein Plugin kann diese IDs für Ereignisse an mehrere Empfänger verwenden. `psource_push_management_send()` prüft anschließend für jeden Benutzer erneut die Berechtigung und die zugehörigen Geräte.

Die Registrierung und die Abonnements gelten jeweils für die aktuelle Website. Nach `switch_to_blog()` muss der Kanal für die neue Website ebenfalls registriert oder über `psource_push_management_resolve_channel` auflösbar sein.

Für netzwerkweit gemeinsame Ereignisse liefert `psource_push_management_subscription_sites( $channel )` die Website-IDs mit Abonnements oder `WP_Error`. Die Funktion steht nur bei Netzwerkaktivierung des Managers zur Verfügung. Der Anbieter muss die Zustellung anschließend im jeweiligen Website-Kontext ausführen und dort alle Einstellungen und Berechtigungen neu prüfen.

```php
$sites = psource_push_management_subscription_sites( 'mein-plugin-beitraege' );
if ( is_wp_error( $sites ) ) {
    error_log( 'Mein Plugin: Push-Websites konnten nicht geladen werden: ' . $sites->get_error_code() );
} else {
    foreach ( $sites as $site_id ) {
        // Bei mehreren Netzwerken und inaktiven Websites vorher selbst filtern.
        switch_to_blog( $site_id );
        try {
            $users = psource_push_management_subscribers( 'mein-plugin-beitraege' );
            if ( is_wp_error( $users ) ) {
                error_log( 'Mein Plugin: Push-Empfänger konnten nicht geladen werden: ' . $users->get_error_code() );
                continue;
            }
            foreach ( $users as $user_id ) {
                $result = psource_push_management_send( 'mein-plugin-beitraege', $user_id, array( 'post_id' => (int) $post_id ) );
                if ( is_wp_error( $result ) ) {
                    error_log( 'Mein Plugin: Push konnte nicht eingeplant werden: ' . $result->get_error_code() );
                }
            }
        } finally {
            restore_current_blog();
        }
    }
}
```

Das Beispiel setzt voraus, dass die Funktionen verfügbar und der Kanal auch nach dem Website-Wechsel registriert oder über `psource_push_management_resolve_channel` auflösbar ist. Der Inhalt muss auf jeder Website existieren und ihre Regeln erfüllen.

## Entwicklung und Tests

Die eigenständigen Tests benötigen PHP mit OpenSSL und Node.js. Im Plugin-Verzeichnis:

```sh
for f in tests/*.php; do php "$f" || exit 1; done
for f in tests/*.js; do node "$f" || exit 1; done
```

Diese Tests simulieren WordPress, Datenbank und Browser. `tests/ps-chat-integration.php` prüft die Zusammenarbeit der beiden Plugin-Implementierungen, wenn PS Chat als Verzeichnis `ps-chat` neben dem Manager installiert ist; andernfalls wird dieser Test ausdrücklich übersprungen. Vor einem Release zusätzlich mit einem echten integrierten Plugin, einer Single-Site und einer Multisite sowie unterstützten Browsern testen: Anmeldung, Berechtigung, Testsignal, mehrere Ereignisse, Abmeldung, vorübergehende Dienstfehler und Datenschutzanfragen. Eine erfolgreiche Annahme durch den Push-Dienst ist keine Bestätigung der Anzeige.
