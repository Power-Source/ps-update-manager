# PSOURCE Manager – Entwicklerreferenz

## PSOURCE Push Management

Das optionale Tool stellt anderen Plugins eine zentrale Schnittstelle für
Browser-Benachrichtigungen bereit. Die Installation und Bedienung einschließlich
des Shortcodes `[psource_push_management_settings]` stehen in
[WEB-PUSH.md](../WEB-PUSH.md). Ein integrierendes Plugin muss auch ohne aktiven
Manager funktionieren und vor dem Aufruf mit `function_exists()` prüfen, ob
die jeweilige Funktion verfügbar ist.

### Ablauf

1. Das Plugin registriert einen Kanal mit Name, Zugriffsprüfung und Renderer.
   Die Registrierung gilt nur für die aktuelle Website und den aktuellen
   Request. Sie muss auch bei AJAX und Cron erfolgen; dynamische Kanäle können
   über die unten beschriebenen Actions aufgelöst werden.
2. Ein angemeldetes Mitglied abonniert den Kanal über den Shortcode für seinen
   aktuellen Browser. Das Plugin prüft die Berechtigung bei `subscribe`.
3. Nach einem gespeicherten Ereignis ruft das Plugin `psource_push_management_send()`
   für jeden Empfänger auf. Der Manager prüft `send`, speichert pro abonniertem
   Gerät ein kurzlebiges Ereignis und plant einen gemeinsamen Cron-Auftrag pro
   Gerät und Website, sofern noch keiner aussteht.
4. Der Cron prüft `send` erneut und übermittelt ein **inhaltsloses** Signal an
   den Browser-Push-Dienst. Der Service Worker ruft anschließend Ereignisse mit
   der Browser-Anmeldung ab. Der Manager prüft `display` und ruft erst dann den
   Renderer auf. Ohne abrufbare Ereignisse zeigt der Worker einen neutralen Hinweis.

Der Kontext enthält ausschließlich zur erneuten Prüfung nötige Kennungen,
keine Geheimnisse oder Nachrichtentexte. Das Signal und ein Cron-Auftrag
garantieren keine Zustellung: Der Browser, sein Push-Dienst, die Anmeldung und
der Cron müssen verfügbar sein. Ereignisse verfallen nach fünf Minuten.

### Öffentliche PHP-Funktionen

| Funktion | Ergebnis und Bedeutung |
|---|---|
| `psource_push_management_register_channel( $id, $args )` | `true` oder `WP_Error`; registriert den Kanal für die aktuelle Website und den aktuellen Request. |
| `psource_push_management_send( $channel, $user_id, $context )` | Anzahl eingeplanter Geräte oder `WP_Error`. `0` bedeutet, dass kein passendes Gerät abonniert ist. `$user_id` muss ein `int`, `$context` ein JSON-kodierbares Array mit höchstens 2048 Byte sein. |
| `psource_push_management_subscribers( $channel )` | Array eindeutiger Benutzer-IDs der aktuellen Website oder `WP_Error`. Ein vorhandenes Abo ersetzt nicht die anschließende Berechtigungsprüfung. |
| `psource_push_management_subscription_sites( $channel )` | Array abonnierender Website-IDs oder `WP_Error`; nur bei Netzwerkaktivierung des Managers und aktiviertem Netzwerk-Push. Für auflösbare `network`-Kanäle im zentralen Modus nur die Hauptseite; andernfalls muss der Aufrufer bei mehreren Netzwerken selbst auf das gewünschte Netzwerk und aktive Websites filtern. |

Kanal-IDs beginnen mit einem Kleinbuchstaben oder einer Ziffer, dürfen nur
Kleinbuchstaben, Ziffern, `_` und `-` enthalten und höchstens 120 Zeichen lang
sein. IDs müssen pluginübergreifend eindeutig sein. `$args` enthält:

- `label`: nicht leerer, übersetzbarer Anzeigename.
- `scope`: optional `site` (Standard) oder `network`. Nur `network` unterliegt
  der Netzwerkeinstellung für zentral auf der Hauptseite abonnierbare Kanäle;
  die Kennzeichnung verteilt Ereignisse nicht automatisch.
- `authorize`: Callback `function ( $user_id, $context, $phase )`, der
  **ausschließlich** `true` oder `false` zurückgibt. `subscribe` erhält einen
  leeren Kontext; `send` und `display` erhalten den Ereigniskontext.
- `render`: Callback `function ( $user_id, $context )`; Rückgabe `false` oder
  ein Array mit den Strings `title`, `body` und `url`. Die absolute URL muss
  zur Origin der aktuellen Website gehören. HTML wird aus Texten entfernt;
  Vorschauen sind standardmäßig deaktiviert.

Bei `send` kann der aktuelle Benutzer der Absender sein oder ganz fehlen.
Prüfe daher anhand der übergebenen Benutzer-ID und aktueller dauerhafter Daten,
niemals anhand der aktuellen Anfrage-IP oder eines angenommenen
Empfängerkontexts. Kann eine Berechtigung nicht zuverlässig geprüft werden,
gib `false` zurück. Bei `display` ist der Empfänger angemeldet; prüfe dort
Zugriff und IP-Regeln erneut. Ein gelöschtes Ereignis oder ein entzogener
Zugriff darf keine Vorschau liefern.

Ein vollständiges Registrierungs- und Versandbeispiel steht im Abschnitt
[Schnittstelle für Plugins](../WEB-PUSH.md#schnittstelle-für-plugins).
Verarbeite `WP_Error` ausdrücklich. Da ein Fehler nach bereits eingeplanten
Geräten auftreten kann, ist ein pauschaler erneuter Aufruf nicht automatisch
duplikatfrei.

### Actions und interne Hooks

| Hook | Argumente | Zweck |
|---|---|---|
| `psource_push_management_discover_channels` | `$user_id` | Vor der Anzeige des Shortcodes: dynamische Kanäle registrieren, die für diesen angemeldeten Benutzer infrage kommen. `authorize` prüft anschließend jedes Abo. |
| `psource_push_management_resolve_channel` | `$channel` | Einen noch nicht registrierten dynamischen Kanal anhand seiner ID für diesen Request registrieren. Die ID allein ist kein Berechtigungsnachweis. |
| `ps_manager_push_deliver_device` | `$device_id`, `$attempt` | Interner Einzel-Cron für ein Gerät und die aktuelle Website. |
| `ps_manager_push_deliver` | `$event_id`, optional `$attempt` | Abwärtskompatibler interner Cron für bereits eingeplante Einzelereignisse. |
| `ps_manager_push_cleanup` | keine | Interner täglicher Cron zum Löschen abgelaufener Ereignisse. |

Die internen AJAX-Actions `ps_manager_push_save`,
`ps_manager_push_status`, `ps_manager_push_pending` und `ps_manager_push_test` dienen der
Browserverwaltung beziehungsweise dem authentifizierten Worker-Abruf und
sind keine öffentliche Plugin-API. Ebenfalls intern sind die WordPress-Hooks
`delete_user`, `wpmu_delete_user` und `admin_init` für Gerätebereinigung
beziehungsweise Datenschutzhinweise. Der Service Worker verarbeitet
`message`, `push` und `notificationclick`; diese Browser-Ereignisse sind keine
WordPress-Actions.

### Cron und Multisite

`psource_push_management_send()` plant pro Gerät und Website einen einmaligen
`ps_manager_push_deliver_device`-Aufruf, sofern noch keiner aussteht, und versucht, Cron
anzustoßen. Ein täglicher `ps_manager_push_cleanup`-Aufruf wird bei aktiviertem
Tool eingeplant. Bei wenig Verkehr sollte ein externer System-Cron regelmäßig
die jeweilige `wp-cron.php` aufrufen; die Planung ersetzt keinen laufenden
Cron. Bei Netzwerkfehlern, HTTP 429 oder 5xx erfolgen höchstens drei
Wiederholungen nach 15, 30 und 60 Sekunden innerhalb der Ereignisgültigkeit.
Der Geräteauftrag prüft höchstens 100 Ereignisse pro Durchlauf. Abgerufene
Ereignisse werden in Seiten zu 20 verarbeitet; bei einer vollen
Seite wird ein weiterer Geräteauftrag eingeplant. Bei deaktiviertem Tool, abgelaufenem Ereignis, entferntem Abo oder
fehlender Berechtigung wird kein Signal gesendet.

Geräte, Abonnements und Ereignisse liegen in drei Tabellen mit dem
netzwerkweiten Datenbankpräfix; Abonnements und Ereignisse sind zusätzlich an
eine Website gebunden. Nach `switch_to_blog()` muss der Kanal für die neue
Website erneut registriert oder dynamisch auflösbar sein. Bei gemeinsamen
Netzwerkereignissen muss das integrierende Plugin die Websites ermitteln, im
jeweiligen Website-Kontext ausliefern und Einstellungen und Rechte erneut
prüfen. Andere Plugins sollen weder Tabellen noch Cron-Hooks direkt verändern.

## PSOURCE Manifest (products-manifest.php)

### Übersicht

Das **PSOURCE Manifest** (`includes/products-manifest.php`) definiert die
offiziellen Katalogeinträge. Der Scanner erkennt installierte Produkte anhand
dieser Liste; eine ältere Schnittstelle zur manuellen Registrierung besteht
zusätzlich.

### Sicherheitskonzept

Der manifest-basierte Ansatz bietet mehrere Sicherheitsvorteile:

- ✅ **Auswahl über eine Liste**: Der Scanner berücksichtigt explizit gelistete Produkte
- ✅ **Explizite Zuordnung**: Produkt-Slugs werden mit dem Manifest abgeglichen
- ✅ **Zentrale Kontrolle**: Ein Repository (`Power-Source`) als Quelle der Wahrheit
- ✅ **Versionskontrolle**: Änderungen am Manifest sind nachvollziehbar über Git
- ✅ **Konsistenz**: Alle Metadaten (Icons, Links, Beschreibungen) sind einheitlich

### Struktur

Die Manifest-Datei gibt ein assoziatives Array zurück:

```php
return array(
    'plugin-slug' => array(
        'type'        => 'plugin',           // 'plugin' oder 'theme'
        'name'        => 'Plugin Name',      // Anzeigename
        'repo'        => 'Power-Source/repo-name', // GitHub Repo
        'description' => 'Beschreibung',     // Kurzbeschreibung
        'category'    => 'category',         // Kategorie für UI
        'icon'        => 'dashicons-name',   // ClassicPress Dashicon
    ),
);
```

### Pflichtfelder

| Feld | Typ | Beschreibung | Beispiel |
|------|-----|--------------|----------|
| `type` | string | Produkttyp | `'plugin'` oder `'theme'` |
| `name` | string | Anzeigename | `'PS Update Manager'` |
| `repo` | string | GitHub Repository | `'Power-Source/ps-update-manager'` |
| `description` | string | Kurzbeschreibung | `'Zentraler Update-Manager...'` |

### Optionale Felder

| Feld | Typ | Standard | Beschreibung |
|------|-----|----------|--------------|
| `category` | string | `'general'` | Kategorie für Sortierung/Filterung |
| `icon` | string | `'dashicons-admin-plugins'` | ClassicPress Dashicon-Name |

### Kategorien

Empfohlene Kategorien für bessere Organisation:

- `development` - Entwicklungs-Tools
- `multisite` - Multisite-spezifische Plugins
- `community` - Community/Social Features
- `ecommerce` - E-Commerce Plugins
- `content` - Content-Management
- `theme` - Themes
- `general` - Allgemeine Plugins

## Neuen PSOURCE-Eintrag hinzufügen

### Schritt 1: Repository erstellen

Stelle sicher, dass das Repository in der GitHub-Organisation existiert:
- **Power-Source** (Organisation für alle PSOURCE-Projekte)

### Schritt 2: Manifest aktualisieren

Füge das neue Produkt in `includes/products-manifest.php` hinzu:

```php
'mein-neues-plugin' => array(
    'type'        => 'plugin',
    'name'        => 'Mein Neues Plugin',
    'repo'        => 'Power-Source/mein-neues-plugin',
    'description' => 'Ein tolles neues Plugin für ClassicPress.',
    'category'    => 'content',
    'icon'        => 'dashicons-admin-post',
),
```

### Schritt 3: Plugin-Header vorbereiten

Das Plugin selbst sollte diese Header-Informationen haben:

```php
/**
 * Plugin Name: Mein Neues Plugin
 * Plugin URI: https://github.com/Power-Source/mein-neues-plugin
 * Description: Ein tolles neues Plugin für ClassicPress.
 * Version: 1.0.0
 * Author: PSource
 * Author URI: https://github.com/Power-Source
 * Text Domain: mein-neues-plugin
 * GitHub Plugin URI: Power-Source/mein-neues-plugin
 */
```

### Schritt 4: Slug-Konsistenz

**Wichtig**: Der Slug im Manifest muss mit dem Plugin-Verzeichnis-Namen übereinstimmen!

- ✅ Manifest-Slug: `'mein-neues-plugin'`
- ✅ Verzeichnis: `wp-content/plugins/mein-neues-plugin/`
- ✅ Hauptdatei: `wp-content/plugins/mein-neues-plugin/mein-neues-plugin.php`

### Schritt 5: Testen

1. Plugin im ClassicPress-Verzeichnis installieren
2. PS MANAGER → „Updates prüfen“ anklicken
3. Neues Plugin sollte in der Liste erscheinen mit "Auto"-Badge

## Scanner-Funktionsweise

### Auto-Discovery

Der Product Scanner (`class-product-scanner.php`) durchsucht automatisch:

1. **Plugin-Verzeichnis**: `wp-content/plugins/`
2. **Theme-Verzeichnis**: `wp-content/themes/`

Für jedes gefundene Plugin/Theme:
1. Extrahiert den Slug (Verzeichnisname)
2. Prüft, ob Slug im Manifest existiert
3. Verifiziert den Typ (Plugin vs. Theme)
4. Registriert das Produkt mit Manifest-Metadaten

### Scan-Zeitpunkte

- **Initial**: Beim ersten Laden des Update Managers
- **Täglich**: Via WP-Cron automatisch
- **Manuell**: Über „Updates prüfen“ im Dashboard

### Caching

Scan-Ergebnisse werden gecacht:
- **Entdeckte Produkte**: 1 Woche (Transient)
- **Scan-Zeitpunkt**: 1 Woche
- **Cache löschen**: Automatisch bei neuem Scan

## Metadaten-Handling

### Automatisch generierte URLs

`docs_url` kommt aus dem `Plugin URI` / `Theme URI` Header des jeweiligen Produkts (kein separates
GitHub-Pages-Hosting nötig). Nur falls der Header leer ist, wird auf das GitHub-Repo verlinkt:

```php
'docs_url'      => ! empty( $plugin_data['PluginURI'] ) ? $plugin_data['PluginURI'] : 'https://github.com/' . $manifest['repo'],
'support_url'   => 'https://github.com/' . $manifest['repo'] . '/issues',
'changelog_url' => 'https://github.com/' . $manifest['repo'] . '/releases',
'author_url'    => 'https://github.com/Power-Source',
```

### Icon-System

Icons werden aus ClassicPress Dashicons ausgewählt:
- [Dashicons Übersicht](https://developer.wordpress.org/resource/dashicons/)

Beispiele:
- `dashicons-update` - Update Manager
- `dashicons-format-chat` - Chat
- `dashicons-admin-appearance` - Themes
- `dashicons-admin-plugins` - Plugins

## API für Entwickler

### Manifest abfragen

```php
$scanner = PS_Update_Manager_Product_Scanner::get_instance();

// Alle offiziellen Produkte
$products = $scanner->get_official_products();

// Einzelnes Produkt
$product = $scanner->get_official_product( 'ps-chat' );

if ( $product ) {
    echo $product['name']; // "PS Chat"
    echo $product['repo']; // "Power-Source/ps-chat"
}
```

### Manuellen Scan auslösen

```php
$scanner = PS_Update_Manager_Product_Scanner::get_instance();
$discovered = $scanner->scan_all();

// Gibt Array der entdeckten Produkte zurück
foreach ( $discovered as $slug => $product ) {
    echo $product['name'] . ' - ' . $product['version'];
}
```

### Letzte Scan-Zeit

```php
$scanner = PS_Update_Manager_Product_Scanner::get_instance();
$last_scan = $scanner->get_last_scan_time();

if ( $last_scan ) {
    echo 'Letzter Scan: ' . human_time_diff( $last_scan ) . ' ago';
}
```

## Migration bestehender Plugins

### Von manueller Registrierung

**Alt** (in jedem Plugin):
```php
add_action( 'plugins_loaded', function() {
    if ( function_exists( 'ps_register_product' ) ) {
        ps_register_product( array(
            'slug' => 'mein-plugin',
            'name' => 'Mein Plugin',
            // ... viele Zeilen Code
        ) );
    }
}, 5 );
```

**Neu** (nur im Manifest):
```php
'mein-plugin' => array(
    'type' => 'plugin',
    'name' => 'Mein Plugin',
    'repo' => 'Power-Source/mein-plugin',
    'description' => '...',
),
```

### Vorteile

- ⚡ **Weniger Code** in jedem Plugin
- 🔧 **Zentrale Wartung** aller Metadaten
- 🎨 **Konsistentes Branding**
- 🔒 **Mehr Sicherheit**

## Best Practices

### 1. Repository-Naming

- Verwende Kebab-Case: `mein-super-plugin`
- Präfix für PSource-Plugins: `ps-` (optional)
- Keine Großbuchstaben
- Keine Underscores

### 2. Slug-Konsistenz

Der Slug im Manifest **muss** identisch sein mit:
- Plugin-Verzeichnis-Name
- Theme-Stylesheet-Name
- Text Domain

### 3. GitHub Releases

Stelle sicher, dass dein Repository:
- ✅ Releases mit Tags hat (`v1.0.0`)
- ✅ Release-Zipfile enthält (automatisch von GitHub)
- ✅ Changelog im Release-Body hat

### 4. Versionierung

Folge [Semantic Versioning](https://semver.org/):
- `1.0.0` - Major Release
- `1.1.0` - Minor Update (neue Features)
- `1.0.1` - Patch (Bugfixes)

### 5. Manifest-Pflege

- Commit-Messages bei Manifest-Änderungen: `Add: Produkt XYZ zum Manifest`
- Review-Prozess für neue Einträge
- Regelmäßige Überprüfung auf veraltete Produkte

## Sicherheitshinweise

### Was NICHT im Manifest

- ❌ Keine API-Keys oder Secrets
- ❌ Keine sensiblen Daten
- ❌ Keine Download-URLs (werden automatisch generiert)

### Manifest-Validierung

Der Scanner validiert:
- ✅ Typ muss 'plugin' oder 'theme' sein
- ✅ Repository-Angaben müssen für Installation und Updates zu den unterstützten Quellen passen
- ✅ Slug muss mit installiertem Produkt übereinstimmen

### Manipulation verhindern

Da nur Produkte im Manifest erkannt werden:
- Die Liste schränkt die vorgesehenen Produktquellen ein, ersetzt aber weder
  Integritätsprüfungen noch die Absicherung des Servers und des Quellcodes.

## Troubleshooting

### Plugin wird nicht erkannt

**Checkliste:**
1. ✅ Ist das Plugin im Manifest eingetragen?
2. ✅ Stimmt der Slug mit dem Verzeichnisnamen überein?
3. ✅ Ist der Typ korrekt gesetzt (`plugin` vs. `theme`)?
4. ✅ „Updates prüfen“ im Dashboard angeklickt?

### Update wird nicht angezeigt

**Checkliste:**
1. ✅ GitHub Release erstellt?
2. ✅ Tag-Format korrekt (`v1.0.0`)?
3. ✅ Version höher als installierte Version?
4. ✅ Cache gelöscht? (6 Stunden Transient)

### Performance-Probleme

**Optimierungen:**
- ✅ Cache für entdeckte Produkte läuft 1 Woche
- ✅ Update-Info-Cache läuft 6 Stunden
- ✅ Status-Cache läuft 1 Minute
- ✅ Keine API-Calls bei gecachten Daten

## Support & Fragen

- 📚 Dokumentation: `/docs/`
- 🐛 Issues: [GitHub Issues](https://github.com/Power-Source/ps-update-manager/issues)
- 💬 Diskussionen: [GitHub Discussions](https://github.com/Power-Source/ps-update-manager/discussions)

---

Zurück zur [Entwicklungsübersicht](README.md).
