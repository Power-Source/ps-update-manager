# PSOURCE Manager – Handbuch

Der PSOURCE Manager ist das Cockpit für dein PSOURCE-Ökosystem: Produkte finden,
installieren und aktualisieren, eine Multisite verwalten und mit unterstützten
Plugins Browser-Benachrichtigungen anbieten – ohne für jedes Plugin einen
eigenen Push-Dienst einrichten zu müssen.

> Dieses Handbuch beschreibt den aktuellen Entwicklungsstand. Der veröffentlichte
> Release und ältere Versionen können abweichen. Die Abbildungen stammen aus
> einer lokalen Multisite-Testinstallation; Auswahl und Status sind Beispiele.

## Inhalt

1. [Start und Voraussetzungen](#start-und-voraussetzungen)
2. [Dashboard und Updates](#dashboard-und-updates)
3. [PSOURCE-Katalog](#psource-katalog)
4. [Tools für Websites und Netzwerke](#tools-für-websites-und-netzwerke)
5. [Web-Push: Nachrichten, die Mitglieder selbst auswählen](#web-push-nachrichten-die-mitglieder-selbst-auswählen)
6. [Berechtigungen und Portal](#berechtigungen-und-portal)
7. [Hilfe bei Problemen](#hilfe-bei-problemen)

## Start und Voraussetzungen

- Eine ClassicPress- oder WordPress-Installation und PHP 7.4 oder neuer.
- Für Katalog-Downloads und Update-Abfragen ausgehende HTTPS-Verbindungen zu
  GitHub. Eine Sicherung von Dateien und Datenbank vor Updates ist ratsam.
- Für Web-Push zusätzlich HTTPS, OpenSSL, einen unterstützten Browser und einen
  funktionierenden WordPress-/ClassicPress-Cron.

Installiere den Plugin-Ordner `ps-update-manager` unter `wp-content/plugins/`
und aktiviere **PSOURCE Manager**. Auf einer Multisite aktivierst du ihn im
Netzwerk. Öffne anschließend **PS MANAGER** im Website-Admin einer Einzelwebsite
bzw. in der **Netzwerkverwaltung** einer Multisite.

Bei einer Multisite befinden sich Dashboard, Katalog und Manager-Tools in der
Netzwerkverwaltung. Das Standard-Theme und der Multisite-Datenschutz sind nur
im Netzwerk verfügbar. Ansichten und Aktionen hängen außerdem von den
erforderlichen ClassicPress-Berechtigungen ab.

## Dashboard und Updates

![Dashboard mit Produktzahlen und Update-Aktionen](assets/images/manual/dashboard.png)

Das Dashboard zeigt installierte und aktive PSOURCE-Produkte und verfügbare
Updates. Über **Updates prüfen** stößt du eine neue Prüfung an. Falls Updates
vorliegen, kannst du einzelne Produkte oder **Alle PSOURCE aktualisieren**
wählen. Die Updates erscheinen auch in den regulären ClassicPress-/WordPress-
Update-Listen; dort lässt sich die native automatische Aktualisierung nutzen.

Der Scanner erkennt installierte Produkte anhand des mitgelieferten
PSOURCE-Manifests. Ein täglicher Cron-Auftrag hält die Übersicht aktuell.
Verfügbarkeit und Geschwindigkeit hängen von Cron, Netzwerk und GitHub ab.
Empfehlungen auf Produktkarten zeigen passende Ergänzungen – sie installieren
keine zusätzlichen Produkte automatisch.

## PSOURCE-Katalog

![Katalog mit Suche, Filtern und Produktkarten](assets/images/manual/katalog.png)

Öffne **PS MANAGER → PSOURCE**. Wechsle zwischen **Plugins** und **Themes**,
suche nach Namen oder Beschreibung und verwende bei Bedarf die Kategorie- und
Statusfilter. Die Karten zeigen Beschreibung, Version, Status und Links.

1. Wähle ein geeignetes Produkt aus und prüfe sein Handbuch und seine
   Voraussetzungen.
2. Klicke, falls angeboten, auf **Installieren**.
3. Aktiviere das Produkt anschließend im passenden Website- oder
   Netzwerkkontext. Bei Themes kann im Netzwerk zunächst die Freigabe nötig sein.
4. Richte das Produkt nach dessen eigener Anleitung ein.

Der Katalog verwendet die offizielle Produktliste und Releases aus
`Power-Source`. Welche Aktivierungsmöglichkeiten angezeigt werden, hängt von
Produkt, Installation und Berechtigungen ab.

## Tools für Websites und Netzwerke

Öffne **PS MANAGER → Tools** und wähle den gewünschten Reiter.

### Standard-Theme

![Standard-Theme-Werkzeug im Netzwerk](assets/images/manual/standard-theme.png)

Im Netzwerk legt **Standard-Theme** das Theme für neue Blog-Registrierungen
fest. Wähle ein installiertes Theme und speichere. Vorhandene Websites werden
dadurch nicht automatisch umgestellt. **Upfront** ist die erste Empfehlung,
**PS Padma** und **PS Padma Child** bleiben als Alternative sichtbar. Die
Übersicht zeigt die Anzahl installierter Themes und das gespeicherte
Standard-Theme. Eine vorgeschlagene Auswahl gilt erst nach dem Speichern.

### Multisite-Datenschutz

![Netzwerkweite Auswahl der Datenschutzstufen](assets/images/manual/datenschutz.png)

Hier bestimmst du, welche Sichtbarkeitsstufen zur Auswahl stehen und welchen
Standard neue Websites erhalten. Dazu gehören öffentlich, Suchmaschinen
blockiert, Netzwerk- oder Seitenmitglieder, Administratoren und
passwortgeschützt. „Suchmaschinen blockiert“ ist keine Zugriffssperre.

Über **Statistik laden** wertest du die gespeicherten Datenschutzstufen aktiver
Websites im aktuellen Netzwerk aus, einschließlich der Hauptseite. Archivierte,
als Spam markierte und gelöschte Websites bleiben unberücksichtigt. Fehlt
eine gespeicherte Stufe, zählt die Website als öffentlich; unbekannte Werte
werden separat ausgewiesen. Die Auswertung läuft auf Abruf in kleinen Paketen
und ist eine Momentaufnahme, keine fortlaufende Überwachung.

Wenn Unterseiten Änderungen dürfen, finden ihre Administratoren die Auswahl
unter **Einstellungen → Lesen**. Die **Notfall-Synchronisierung** setzt die
Datenschutzstufe aller Unterseiten auf den Netzwerkstandard zurück. Verwende
sie nur bewusst und nach einer Sicherung: individuelle Einstellungen gehen
dabei verloren.

### Nutzungsbedingungen

![Werkzeug für Nutzungsbedingungen im Netzwerk](assets/images/manual/nutzungsbedingungen.png)

Unter **Nutzungsbedingungen (TOS)** hinterlegst du den Text und bestimmst, ob
seine Akzeptanz bei der Registrierung erforderlich ist. Im Netzwerk stehen die
Modi **Global**, **Global mit Unterseiten-Überschreibung** und **Pro
Unterseite** zur Verfügung. In den letzten beiden Modi erhalten Unterseiten
einen eigenen Menüpunkt **Einstellungen → Nutzungsbedingungen**. Auf einer
Einzelwebsite verwaltest du den Text direkt im Tool.

Der Konfigurationsstatus zeigt Geltungsbereich, hinterlegten Text und die
gespeicherte Einstellung zur erforderlichen Akzeptanz. Im Modus **Pro
Unterseite** gelten die jeweiligen Website-Einstellungen; der Netzwerktext
ist dort nicht maßgeblich. Die Übersicht dokumentiert keine Zustimmungen.

Prüfe Text, Registrierungsablauf und rechtliche Anforderungen für deine eigene
Installation; das Tool ersetzt keine Rechtsberatung.

### Web-Push

Das neue Tool verbindet unterstützte Plugins mit einer gemeinsamen Verwaltung
für Browser-Abonnements. [Die Einrichtung folgt im nächsten Abschnitt](#web-push-nachrichten-die-mitglieder-selbst-auswählen).

## Web-Push: Nachrichten, die Mitglieder selbst auswählen

![Web-Push-Einstellungen in der Netzwerkverwaltung](assets/images/manual/web-push.png)

*Die Testinstallation im Bild verwendet HTTP; deshalb meldet sie „HTTPS nicht
verfügbar“. Für den tatsächlichen Betrieb ist HTTPS erforderlich.*

### Was bringt die Push-Zentrale?

- **Eine gemeinsame Anlaufstelle:** Unterstützte Plugins stellen ihre Kanäle
  bereit; der Manager verwaltet Geräte und Abos.
- **Freiwillig und gezielt:** Mitglieder wählen die für sie verfügbaren Kanäle
  selbst, getrennt für ihren jeweiligen Browser.
- **Datensparsam:** Das Signal an den Browser-Push-Dienst enthält keinen
  Nachrichtentext. Inhalte werden gegebenenfalls erst nach erneuter
  Berechtigungsprüfung von der Website geladen.
- **Für Einzelwebsites und Netzwerke:** Website-Kanäle bleiben lokal;
  ausdrücklich netzwerkweite Kanäle können je Website oder zentral auf der
  Netzwerk-Hauptseite abonniert werden.
- **Ohne separates Push-Konto:** Der Browser nutzt seinen eigenen Push-Dienst.
  Es wird kein zusätzlicher API-Schlüssel eines Push-Anbieters benötigt.

### Schritt für Schritt einrichten

1. Öffne **PS MANAGER → Tools → Web-Push**. Aktiviere Web-Push und speichere.
   Auf einer Multisite geschieht dies in der Netzwerkverwaltung. Prüfe dort
   auch die Anzeige für HTTPS, OpenSSL und Cron: Sie bestätigt nicht, dass
   Cron tatsächlich ausgeführt wird.
2. Bei Netzwerkaktivierung wähle, ob **netzwerkweite Kanäle** auf jeder
   Website oder nur auf der Netzwerk-Hauptseite angeboten werden. Lokale
   Website-Kanäle sind davon nicht betroffen. Bestehende Abos werden bei
   einer Umstellung nicht automatisch übertragen.
3. Aktiviere die gewünschten Push-Bereiche im unterstützten Plugin. Ein
   eingeschalteter Manager allein erzeugt noch keine Kanäle.
4. Erstelle auf einer zugänglichen Website eine Seite oder nutze ein
   Shortcode-fähiges Widget und füge diesen Shortcode ein:

   ```text
   [psource_push_management_settings]
   ```

5. Angemeldete Mitglieder öffnen die Seite, wählen ihre Kanäle und speichern.
   Erst danach fragt der Browser bei Bedarf nach der Berechtigung. Die
   Freigabe gilt für den jeweiligen Browser und die jeweilige Origin.
6. Ein Administrator mit `manage_options` kann nach dem Abonnieren auf der
   Shortcode-Seite ein **Testsignal senden**. Die Erfolgsmeldung bestätigt die
   Annahme durch den Push-Dienst, nicht die tatsächliche Anzeige.

**Unterseiten-Überschreibungen:** Wenn die Netzwerkverwaltung Web-Push und
**Unterseiten dürfen diese Einstellungen überschreiben** aktiviert, können
Website-Administratoren unter **Einstellungen → Web-Push** die
Netzwerkeinstellung übernehmen oder Web-Push für ihre Website deaktivieren.
Sie können dort auch die Vorschau übernehmen, aktivieren oder deaktivieren.
Ist Web-Push im Netzwerk ausgeschaltet oder sind Überschreibungen nicht erlaubt,
zeigt die Seite einen entsprechenden Hinweis; die Netzwerkvorgabe gilt.

### PS Chat und PS Community

Bei **PS Chat** müssen die gewünschten Chat-Typen zusätzlich unter
**PS-Chat → Einstellungen → PSOURCE Push Management** freigegeben werden.
Die Chat-Netzwerkregeln gelten weiterhin.

![Fünf getrennte Community-Push-Bereiche](assets/images/manual/community-push.png)

Bei **PS Community** aktivierst du unter **PS Community → Integrationen →
PSOURCE Push Management** pro Website die gewünschten Bereiche:

| Bereich | Benachrichtigung über |
| --- | --- |
| Öffentliche Wall | lesbare öffentliche Wall-Beiträge |
| Persönliche Benachrichtigungen | eigene, ungelesene Community-Hinweise |
| Gruppenveranstaltungen | Veröffentlichungen zugänglicher Gruppenveranstaltungen |
| Projekte | zugängliche Aufgaben und Kommentare |
| Forum | zugängliche veröffentlichte Themen und freigegebene Antworten |

Alle fünf Bereiche sind standardmäßig aus und benötigen die jeweiligen
aktiven Community-Module; Gruppenveranstaltungen benötigen zusätzlich
PS Events und aktive Gruppen. Mitglieder abonnieren sie danach selbst über
den Shortcode. Die Community-Kanäle bleiben Website-lokal und verwenden
neutrale Texte, auch wenn der Manager Vorschauen erlaubt. Bestehende
Community-E-Mails und interne Benachrichtigungen bleiben unabhängig davon.
Eigene Wall- oder Forum-Sichtbarkeitsfilter können Push vorsorglich
unterdrücken. Weitere Voraussetzungen stehen im PS-Community-Handbuch.

### Datenschutz, Abmeldung und Betrieb

Vorschauen sind standardmäßig aus; bei Aktivierung können Inhalte auf dem
Sperrbildschirm erscheinen. Mitglieder können Kanäle auf derselben
Einstellungsseite wieder abwählen und die Berechtigung im Browser widerrufen.
Die Website speichert Browser-Endpunkte und Abos; Browserhersteller betreiben
die erforderlichen Push-Dienste. Ergänze deine Datenschutzerklärung.

Bei deaktiviertem Tool bleiben Abos zunächst erhalten. Die optionale
endgültige Löschung bei Deinstallation betrifft auch Schlüssel; sichere
Schlüssel und Datenbank und lies vor einer Änderung die
[Datenschutz- und Betriebshinweise](WEB-PUSH.md#datenschutz-und-abmeldung).
Web-Push garantiert weder eine Zustellung noch die Anzeige im Browser.

## Berechtigungen und Portal

![Beispiel für rollenbezogene Berechtigungen](assets/images/manual/berechtigungen.png)

In einer Multisite verwaltet die Netzwerkadministration unter **PS MANAGER →
Einstellungen** Rollen für einzelne Manager-Funktionen, etwa Katalog,
Updates, Installation und Tools. Gib nur frei, was benötigt wird. Diese
Einstellungen ersetzen keine zusätzlichen ClassicPress-/WordPress-
Berechtigungen; die Netzwerkadministration behält Zugriff. Die dargestellte
Berechtigungsseite ist im aktuellen Stand nur für Super-Admins auf Multisite
verfügbar.

Das **Portal** öffnet die PSOURCE-Webseite im Adminbereich und bietet
Verbindungen zu Dokumentation, Neuigkeiten und Community.

## Hilfe bei Problemen

| Problem | Prüfen |
| --- | --- |
| Produkt fehlt im Katalog | Ist es im aktuellen Manifest enthalten? Sind Filter gesetzt? |
| Update fehlt | Neue Version und GitHub-Release vorhanden? **Updates prüfen**, Cron und ausgehendes HTTPS kontrollieren. |
| Tool fehlt | Richtiger Website-/Netzwerkkontext und ausreichende Berechtigungen? Netzwerk-Tools benötigen Multisite. |
| Keine Push-Kanäle | Manager-Tool und unterstütztes Plugin aktiv? Dort Kanäle freigegeben und Mitglied berechtigt? |
| Keine Browserfreigabe | HTTPS, Browser-Unterstützung, Origin und gespeicherte Browserberechtigung prüfen. |
| Kein Push trotz Abo | Cron-Ausführung, Browser-Anmeldung, Kanalrechte und ausgehende Verbindungen prüfen. |

Ausführliche Hinweise zu Push, Mehrfachsignalen, Datenschutz und Fehlercodes:
[Web-Push](WEB-PUSH.md). Für Entwickler: [Entwicklungsübersicht](development/README.md).

Bei Fehlerberichten helfen Versionen von Manager, ClassicPress/WordPress und
PHP, Einzelwebsite oder Multisite sowie nachvollziehbare Schritte. Keine
Zugangsdaten, privaten Schlüssel oder persönlichen Inhalte mitsenden.
