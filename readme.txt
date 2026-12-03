=== PSOURCE Manager ===
Contributors: PSOURCE
Tags: updates, github, plugins, themes, auto-update
Requires at least: 5.0
Tested up to: 7.1
ClassicPress: 2.7.4
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zentraler Installations & Update-Manager für alle PSOURCE Plugins und Themes.

== Description ==

Der **PS Manager** ist deine zentrale Lösung für die Verwaltung von PSOURCE Plugins und Themes auf deiner ClassicPress Installation, egal ob Single oder Multisite.

= Features =

* **Zentrales Dashboard** mit Übersicht aller registrierten PSOURCE Plugins/Themes
* **Update-Benachrichtigungen** im ClassicPress Admin
* **Plugin-Info Popup** mit Changelog aus GitHub Releases
* **Multisite-kompatibel** - funktioniert netzwerkweit
* **Links zu Docs, Support, Changelog** direkt im Dashboard
* **Open Source** - vollständig anpassbar

Das war's! Mehr brauchst du nicht.

= Dashboard Features =

Das PS Manager Dashboard bietet:

* **Statistiken:** Anzahl Produkte, verfügbare Updates, aktive Produkte
* **Produkt-Karten:** Übersicht mit Status, Version, Update-Info
* **Schnelllinks:** Direkte Links zu Docs, Support, GitHub
* **Update-Check:** Manuell Updates prüfen
* **Multisite:** Funktioniert im Netzwerk-Admin

= Dokumentation =

Vollständige Dokumentation findest du auf [GitHub](https://github.com/Power-Source/ps-update-manager).

= PSOURCE unterstützen =

[Unterstütze PSOURCE](https://psource.eimen.net/spendenaktionen/psource-unterstuetzen/).

== Installation ==

1. Plugin hochladen in `/wp-content/plugins/ps-update-manager/`
2. Plugin im ClassicPress Admin aktivieren
3. Dashboard ist unter "PS MANAGER" verfügbar

== Changelog ==

= 1.4.1 =
* Neu: Optionale Web-Push-Zentrale als Manager-Tool für Single-Sites und Multisite-Netzwerke.
* Web-Push: Netzwerkweite Steuerung mit optionaler Überschreibung für Unterseiten und einstellbaren Benachrichtigungsvorschauen.
* Web-Push: Zentrale Verwaltung der Browser-Abonnements und Benachrichtigungskanäle über einen Shortcode.
* Entwickler: Schnittstelle und Dokumentation für Plugins, die eigene Push-Kanäle und Ereignisse bereitstellen.
* Web-Push: Geräteweise Bündelung, begrenzte Wiederholungen bei vorübergehenden Fehlern und Testsignal für Administratoren.
* Web-Push: Netzwerkweite Kanäle wahlweise je Website oder zentral auf der Netzwerk-Hauptseite abonnieren.
* Web-Push: Datenschutzexport und -löschung, optionale Datenlöschung bei Deinstallation sowie erweiterte Fehlersuche.
* Web-Push: Unterseiten können freigegebene Einstellungen unter „Einstellungen → Web-Push“ verwalten.
* Dokumentation: Bebildertes Handbuch und strukturierte Entwicklerdokumentation ergänzt.

= 1.4.0 =
* Add: PS Pen & Paper (Beta) zum offiziellen Produktkatalog hinzugefügt, mit gegenseitigen Kompatibilitätsempfehlungen für PS Chat, PS Community und PS Events sowie einem Hinweis zur Sicherung wichtiger Spielstände.

= 1.3.9 =
* Add: BoniPress, Neue Blog-Vorlagen und Quick Forum zum offiziellen Produktkatalog hinzugefügt.
* Add: Gegenseitige Kompatibilitätsempfehlungen für BoniPress, Blog-Vorlagen, PS Affiliate und PS Maps sowie für PS Support und PS Chat und für MarketPress und PS Events ergänzt.

= 1.3.8 =
* Fix: Parallele GitHub-Abfragen bevorzugen die PSR-4-Klassen der Requests-Bibliothek, um Deprecation-Warnungen zu vermeiden; ältere Core-Versionen nutzen weiterhin den Legacy-Fallback.
* Fix: Änderungen am offiziellen Produkt-Manifest invalidieren jetzt automatisch die Scan- und Registry-Caches. Bereits installierte, neu ins Manifest aufgenommene Plugins und Themes werden beim nächsten Katalog-Aufruf erkannt.
* Add: PS SEO und das Upfront-Child-Theme Spirit wurden zum offiziellen PSOURCE-Katalog hinzugefügt.

= 1.3.7 =
* Fix: Einzelne Plugin-Updates stellen den vorherigen Aktivierungsstatus nach dem AJAX-Update wieder her, auch bei Netzwerkaktivierung.
* Fix: Batch-Updates verwenden jetzt die ClassicPress-Bulk-Upgrader-API, damit mehrere Plugins und Themes in einem Durchlauf ohne leeren Update-Transient aktualisiert werden.
* Fix: Manuelle Update-Prüfungen aktualisieren GitHub-Release-Caches parallel, damit neue Releases sofort erkannt werden ohne serielle Abfragen und Timeouts.

= 1.3.6 =
* Fix: Docs-Links für Plugins/Themes nutzen jetzt den echten `Plugin URI`/`Theme URI`-Header statt einer erfundenen `power-source.github.io`-Adresse (Fallback: GitHub-Repo-Link).
* Fix: Plugin-Updates wurden nach "Updates prüfen" bzw. im täglichen Cron nicht erkannt, weil ClassicPress/WordPress-Core die `checked`-Liste im Update-Transient nach einem Force-Check leer lässt. Der Update-Checker verlässt sich jetzt nicht mehr auf dieses leere Feld – Plugin-Updates erscheinen wieder zuverlässig im Dashboard, in den Plugin-Listen und inkl. nativer Auto-Update-Umschaltung.
* Fix: PSOURCE-Portal-Einbettung (iFrame) benötigte horizontales Scrollen, weil die eingebettete Seite breiter ist als der verfügbare Adminbereich. Das iFrame wird nun passend skaliert, sodass es ohne Scrollen komplett sichtbar ist.
* Fix: Fehlerhaft geschlossene Media Query in den Einstellungen sorgte dafür, dass mobile Styles für Portal/Community-Links immer (auch auf Desktop) griffen.
* Add: Vollständige Übersetzungsinfrastruktur – POT-Vorlage sowie komplette englische Übersetzung (`en_US`) im Ordner `languages/`.
* Add: README.md (Deutsch) und README.en.md (Englisch) mit Feature-Übersicht, Schnellstart, Multisite- und Entwickler-Hinweisen.

= 1.3.5 =

* Fix: Tab-Wechsel im PSOURCE Katalog lädt Plugins/Themes jetzt wieder direkt per AJAX nach, ohne manuellen Seiten-Reload.
* Fix: Installation aus dem PSOURCE Katalog nutzt jetzt denselben Core-Upgrader-Flow wie Produkt-Updates und behandelt GitHub-Release-ZIPs robuster.
* Fix: Install- und Update-Handling für PSOURCE-Produkte wurde weiter vereinheitlicht, um inkonsistente Ordner-/Paketstrukturen besser abzufangen.
* Add: Neue Admin-Unterseite "Portal" im PS MANAGER Menü mit eingebetteter Ansicht von https://psource.eimen.net/.
* Add: Portal-Seite mit Willkommensbereich, Kurzhilfe, Schnelllinks zu Wiki/Forum/News und externem Login-Button ergänzt.

= 1.3.4 =

* Upfront, Upfront Builder und mehrere UpFront Themes hinzugefügt

= 1.3.3 =

* Fix: Update-Ordnernamen werden beim Core-Upgrader für PSOURCE-Produkte auf den erwarteten Slug normalisiert (keine Versionssuffixe wie `-1.0.2` mehr im Plugin-/Theme-Verzeichnis).
* Fix: Dashboard-Update-Prüfung nutzt denselben synchronen Update-Flow wie das WordPress/ClassicPress-Aktualisierungsdashboard (inkl. sauberem Force-Check ohne Delay-Workaround).
* Fix: Dashboard-Update-Erkennung verarbeitet WP/ClassicPress-Transient-Einträge jetzt robust als Array oder Objekt; dadurch erscheinen verfügbare Updates zuverlässig auch im PSOURCE Dashboard.
* Fix: Produkt-Updates aus dem PSOURCE Dashboard laufen stabil über den integrierten AJAX-Upgrader und aktualisieren danach den Update-Stand konsistent.
* Fix: Batch-Update im Dashboard wurde vereinfacht und nutzt jetzt einen zentralen Server-Endpunkt statt fragiler clientseitiger Einzel-Queue.
* Remove: Abschnitt "Was willst du bauen?" (Stack-Karten) aus dem Dashboard vollständig entfernt.

= 1.3.2 =

* Fix: Täglicher Update-Sync triggert jetzt wieder die WordPress-Update-Transients.
* Fix: Update-Checker speichert einen Snapshot für den verlässlichen Update-Zähler.
* Fix: Dashboard zeigt wieder den aktuellen Update-Stand und „Letzter Sync vor …“ an.
* Fix: Cron-basierter Produkt-Scan und Update-Refresh laufen wieder zusammen.

= 1.3.1 =

* Neu: Mehr PSOURCE
* Fix: Unterseiten-Datenschutz wird in Multisite nun zuverlässig gespeichert, wenn Überschreiben im Netzwerk-Admin aktiviert ist (kein unerwarteter Rückfall auf "Öffentlich").
* Fix: Datenschutz-Auswahl für Unterseiten/Signup hat jetzt einen robusten Fallback, wenn im Netzwerk noch keine verfügbaren Stufen konfiguriert sind.
* Fix: "Erweitere deine Möglichkeiten mit"-Box im Katalog zeigt nur noch die direkt beim jeweiligen Plugin definierten compatible_with-Einträge – kein unerwünschter Reverse-Lookup mehr aus anderen Plugins.
* Fix: Doppelter Install-Handler entfernt – der globale Handler in admin.js greift nicht mehr auf der Katalog-Seite, verhinderte korrekte AJAX-Verarbeitung und erzwang unnötigen Seiten-Reload.
* Add: Aktiver Tab im PSOURCE Katalog bleibt nach Reload, Installation, Aktivierung und Deaktivierung erhalten (URL-Hash + sessionStorage).
* Add: Hero-Banner auf der Einstellungsseite mit direkten Links zur PSOURCE-Webseite: DEV-News (Aktivitätswall), Wiki-Dokumentation, Forum und GitHub-Repository.

= 1.3.0 =

* Fix: Hero-Stat-Layout im Dashboard repariert (saubere HTML-Struktur, korrekt geschlossene Container)
* Fix: Empfehlung aus rechter Dark-Sidebar in den Hero-Stats-Bereich integriert
* Fix: Empfehlungskachel visuell an restliche Hinweis-/Stat-Kacheln angepasst (kein aggressiver Hervorhebungsstil)
* Fix: Empfehlungsbereich zeigt bis zu 3 Plugin-Empfehlungen mit Logo, Name und Kurzbegründung
* Fix: Responsive-/Overflow-Probleme im Empfehlungsbereich beseitigt (kein Herausragen über Container)
* Fix: Community-Pulse-Kachel und zugehörige Dashboard-JS-Initialisierung entfernt
* Fix: Dashboard-Hinweis "GitHub Token fehlt" vollständig entfernt
* Fix: Token-bezogene Logik aus GitHub-API-Request entfernt (keine Token-Option/Anzeige mehr im UI)
* Fix: Fehlermeldung bei GitHub-Rate-Limit neutralisiert (kein Verweis mehr auf Token-Konfiguration)
* Fix: Multisite-Privacy-Tool weiter lokalisiert (Tool-Metadaten + JS-Fehlermeldungen über Textdomain)

= 1.2.9 =

* WEITER PSOURCE: PS Medienoptimierer, PS Cloner
* Fix: JavaScript-Fehler `$(...).pointer is not a function` durch fehlende `wp-pointer`-Abhängigkeit behoben
* Fix: Seitenladung extrem beschleunigt – GitHub-API-Calls werden nicht mehr synchron beim Rendern des Dashboards ausgeführt
* Fix: `scan_all()` läuft jetzt nur bei abgelaufenem Cache, nicht mehr bei jedem Seitenaufruf
* Fix: Update-Anzeige im Dashboard nutzt WP-eigene Update-Transients – Updates werden nun zuverlässig erkannt
* Fix: Fehlerhafter `SimplePie_Misc::absolutize_url()`-Aufruf im Changelog-Formatter entfernt

= 1.2.8 =

* Bugfixes
* Mehr PSOURCE hinzugefügt!
* Updater sollte nun zuverlässiger arbeiten

= 1.2.7 =

* Bugfixes
* Mehr PSOURCE hinzugefügt!

= 1.2.6 =

* Bugfixes
* Mehr PSOURCE hinzugefügt!
* PSOURCE Logos hinzugefügt

= 1.2.5 =

* Bugfixes
* Veraltete Betafunktionen entfernt
* Mehr PSOURCE hinzugefügt!

= 1.2.4 =

* Add: More PSOURCE Plugins

= 1.2.3 =

* Add: More PSOURCE Plugins

= 1.2.2 =

* Add: More PSOURCE Plugins

= 1.2.1 =
* **PSOURCE Katalog komplett überarbeitet** - Moderne Tab-basierte UI
* **AJAX-System** - Filter und Pagination ohne Seiten-Reload
* **Featured System** - PS Padma als Pagebuilder-Framework hervorgehoben
* **Badge-System** - Framework, Child Theme und Template Badges
* **Visual Upgrades** - Ribbon-Banner, Gradients, Animationen
* **Getrennte Kategorien** - Plugins und Themes haben eigene Kategorien
* **Dynamische Filter** - Kategorie-Dropdown lädt automatisch per AJAX
* **Multisite Privacy Tool** - AJAX Batch-Sync für alle Sites
* **Improved Scanner** - Bessere Erkennung und Registry-Cleanup
* **Pagebuilder-Präsentation** - PS Padma & Child visuell hervorgehoben

= 1.0.0 (2025-12-05) =
* Erstes Release

Vollständiger Changelog: [CHANGELOG.md](https://github.com/Power-Source/ps-update-manager/blob/master/CHANGELOG.md)

== Support ==

* GitHub Issues: https://github.com/Power-Source/ps-update-manager/issues
* Dokumentation: https://github.com/Power-Source/ps-update-manager

== Translations ==

Die Standardsprache des Plugins ist Deutsch. Verfügbare Übersetzungen:

* Englisch (en_US)

Übersetzungsdateien liegen im Ordner `languages/` (`.pot`-Vorlage, `.po`/`.mo` je Sprache).
Weitere Sprachen können auf Basis von `languages/ps-update-manager.pot` erstellt werden
(z.B. mit Poedit) und als `ps-update-manager-{locale}.po`/`.mo` im selben Ordner abgelegt werden.

== Contribute ==

Dieses Plugin ist Open Source! Contributions sind willkommen auf [GitHub](https://github.com/Power-Source/ps-update-manager).
