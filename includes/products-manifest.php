<?php
/**
 * Offizielle PSOURCE Manifest-Datei
 * 
 * Diese Liste definiert alle offiziellen PSource Plugins und Themes.
 * Nur Einträge in dieser Liste werden vom Update Manager erkannt.
 * 
 * Quelle: https://github.com/Power-Source
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	/**
	 * PLUGINS
	 */
	'ps-update-manager' => array(
		'type'        => 'plugin',
		'name'        => 'PSOURCE Manager',
		'repo'        => 'Power-Source/ps-update-manager',
		'description' => 'Zentraler Update-Manager für alle PSource Plugins und Themes. Installiere, aktualisiere und verwalte alle PSource Produkte direkt aus dem ClassicPress-Dashboard. Inklusive Multisite-Unterstützung und hilfreichen Multisite-Tools. Unser Ziel: PSOURCE Open-Source für ClassicPress nach Deutschen Bedürfnissen.',
		'category'    => 'development',
		'icon'        => 'dashicons-update',
		'featured'    => true,
		'compatible_with' => array(
			'ps-live-debug' => 'Debug-Logs direkt im Dashboard anzeigen',
			'cp-defender' => 'Sicherheitsüberprüfungen und Empfehlungen für deine ClassicPress-Installation',
			'psource-branding' => 'White-Label-Optionen für deine ClassicPress-Seite',
			'ps-snapshot' => 'Schnelle Backup-Snapshots deiner Datenbank und Webseite erstellen und verwalten',
			'ps-chat' => 'Ergänze die Push-Zentrale optional um Chat-Benachrichtigungen',
			'ps-community' => 'Ergänze die Push-Zentrale optional um Community-Benachrichtigungen',
		),
	),

	'ps-seo' => array(
		'type'        => 'plugin',
		'name'        => 'PS SEO',
		'repo'        => 'Power-Source/ps-seo',
		'description' => 'Moderne SEO-Werkzeuge für Metadaten, Social Sharing, Schema und Sitemaps.',
		'category'    => 'content',
		'icon'        => 'dashicons-search',
		'compatible_with' => array(
			'marketpress' => 'Optimiere Produktseiten für Suchmaschinen und Social Sharing',
		),
	),

	'bonips' => array(
		'type'        => 'plugin',
		'name'        => 'BoniPress',
		'repo'        => 'Power-Source/bonips',
		'description' => 'Ein flexibles Punktesystem für Deine Webseite: Belohne Aktivitäten, verwalte Guthaben und ermögliche das Einlösen oder Übertragen von Punkten.',
		'category'    => 'community',
		'icon'        => 'dashicons-awards',
		'compatible_with' => array(
			'marketpress'         => 'Belohne Einkäufe mit Punkten und ermögliche Punktzahlungen im Shop',
			'ps-mitgliedschaften' => 'Vergib Punkte für Registrierungen und bezahlte Mitgliedschaftsrechnungen',
			'events-and-bookings' => 'Belohne Veranstaltungsveröffentlichungen und Teilnahmezusagen mit Punkten',
			'coursepress'         => 'Belohne Kursanmeldungen und Lernfortschritte mit Punkten',
			'ps-community'        => 'Belohne Aktivitäten, Forenbeiträge, Gruppen und Freundschaften mit Punkten',
		),
	),

	'ps-snapshot' => array(
		'type'        => 'plugin',
		'name'        => 'PS Snapshot',
		'repo'        => 'Power-Source/ps-snapshot',
		'description' => 'Dieses Plugin ermöglicht es Dir, bei Bedarf schnelle Backup-Snapshots Deiner funktionierenden Datenbank zu erstellen. Du kannst aus den standardmäßigen ClassicPress-Tabellen sowie benutzerdefinierten Plugin-Tabellen innerhalb der Datenbankstruktur auswählen. Alle Snapshots werden protokolliert und Du kannst den Snapshot nach Bedarf wiederherstellen.',
		'category'    => 'sicherheit',
		'icon'        => 'dashicons-admin-appearance',
		'featured'    => true,
		'compatible_with' => array(
			'ps-live-debug' => 'Debug-Logs direkt im Dashboard anzeigen',
			'cp-defender' => 'Sicherheitsüberprüfungen und Empfehlungen für deine ClassicPress-Installation',
			'psource-branding' => 'White-Label-Optionen für deine ClassicPress-Seite',
		),
	),


	'ps-mitgliedschaften' => array(
		'type'        => 'plugin',
		'name'        => 'PS Mitgliedschaften',
		'repo'        => 'Power-Source/ps-mitgliedschaften',
		'description' => 'Das leistungsstärkste, benutzerfreundlichste und flexibelste Mitgliedschafts-Plugin für ClassicPress-Seiten. Erstelle und verwalte Mitgliedschaftspläne, schütze Inhalte und akzeptiere Zahlungen – alles direkt von Deinem ClassicPress-Dashboard aus! Die perfekte Lösung für Abonnements, Online-Kurse, Premium-Communities und mehr.',
		'category'    => 'community',
		'icon'        => 'dashicons-groups',
		'featured'    => true,
		'compatible_with' => array(
			'marketpress' => 'Verwalte Zahlungen & Abrechnungen für Mitgliedschaften',
			'ps-community' => 'Grenze Communityfunktionen auf Mitglieder ein',
			'ps-kleinanzeigen' => 'Erlaube das veröffentlichen von Anzeigen nur für Mitglieder.',
			'cp-defender' => 'Verhindere Spam-Registrierungen und biete deinen Mitgliedern mehr Sicherheit',
			'bonips' => 'Belohne Registrierungen und bezahlte Mitgliedschaftsrechnungen mit Punkten',
			'affiliate' => 'Vergib Provisionen für vermittelte Mitgliedschaften',
		),
	),

	'ps-dsgvo' => array(
		'type'        => 'plugin',
		'name'        => 'PSOURCE DSGVO',
		'repo'        => 'Power-Source/ps-dsgvo',
		'description' => 'Dieses Plugin unterstützt Website- und Webshop-Besitzer bei der Einhaltung der europäischen Datenschutzbestimmungen, die als DSGVO bekannt sind. Es bietet Werkzeuge zur Verwaltung von Einwilligungen, Datenschutzrichtlinien und Benutzeranfragen, um sicherzustellen, dass Deine Webseite den gesetzlichen Anforderungen entspricht. Für beliebte Embedded-Dienste wie YouTube, Google Maps und Facebook sind Voreinstellungen enthalten.',
		'category'    => 'tools',
		'icon'        => 'dashicons-shield-alt',
		'compatible_with' => array(
			'marketpress'      	  => 'E-Commerce DSGVO-konform',
			'ps-mitgliedschaften' => 'Datenschutz für Mitgliedschaften',
			'ps-community' 		  => 'Datenschutz für Community-Funktionen',
		),
	),

	'marketpress' => array(
		'type'        => 'plugin',
		'name'        => 'PS MarketPress',
		'repo'        => 'Power-Source/marketpress',
		'description' => 'Das komplette ClassicPress E-Commerce-Plugin – funktioniert auch perfekt mit Multisite, um einen sozialen Marktplatz zu erstellen, auf dem Du eine Provision einbehalten kannst! Aktiviere das Plugin, passe Deine Einstellungen an und füge dann Produkte zu Deinem Shop hinzu.',
		'category'    => 'ecommerce',
		'icon'        => 'dashicons-cart',
		'compatible_with' => array(
			'ps-mitgliedschaften' => 'Integriere Mitgliedschaften & Rabatte',
			'ps-dsgvo'            => 'DSGVO-konform verkaufen',
			'ps-smart-crm'        => 'Kundenverwaltung & Buchhaltung direkt im CRM',
			'ps-kleinanzeigen'    => 'Verlange Zahlungen für die Platzierung von Anzeigen oder Premium-Listings',
			'ps-jobboard'         => 'Erhalte Zahlungen für Jobangebote oder Premium-Listings',
			'events-and-bookings' => 'Verkaufe Tickets für Veranstaltungen und Partys direkt auf Deiner Webseite',
			'bonips'              => 'Belohne Einkäufe mit Punkten und ermögliche Punktzahlungen im Shop',
			'affiliate'           => 'Vergib Provisionen für vermittelte Shop-Bestellungen',
		),
	),

	'psource-branding' => array(
		'type'        => 'plugin',
		'name'        => 'PSOURCE Toolkit',
		'repo'        => 'Power-Source/psource-branding',
		'description' => 'Eine komplette White-Label- und Branding-Lösung für Multisite. Adminbar, Loginsreens, Wartungsmodus, Favicons, Entfernen von ClassicPress-Links und Branding und vielem mehr. Schalte Deine Webseite in den Wartungsmodus, um anstehende Updates oder Wartungsarbeiten anzukündigen. Nutze SMTP-Einstellungen, oder gib anderen Nutzern in deiner Multisite Tipps vom Admin-Dashboard aus.',
		'category'    => 'tools',
		'icon'        => 'dashicons-admin-links',
		'compatible_with' => array(
			'ps-mitgliedschaften' => 'Rebrande Emails, ClassicPress-Branding entfernen',
			'ps-dsgvo'            => 'Stellt Deinem Netzwerk oder Deiner Webseite DSGVO Optionen hinzu',
			'cp-defender'         => 'Füge Sicherheitsfunktionen und -optionen zu deinem Netzwerk oder deiner Webseite hinzu',
		),
	),

	'ps-bloghosting' => array(
		'type'        => 'plugin',
		'name'        => 'PS Bloghosting',
		'repo'        => 'Power-Source/ps-bloghosting',
		'description' => 'Das ultimative Bloghosting-Plugin für Multisites verwandelt reguläre Webseiten in mehrere PRO-Webseite-Abonnementstufen, die Zugriff auf Speicherplatz, Premium-Themen, Premium-Plugins und vieles mehr bieten! Ideal für Agenturen und Entwickler, die ihren Kunden hochwertige Bloghosting-Dienste anbieten möchten. In Verbindung mit anderen PSOURCE-Produkten wie PS Mitgliedschaften und MarketPress kannst Du ein komplettes Bloghosting-Geschäftsmodell erstellen.',
		'category'    => 'multisite',
		'icon'        => 'dashicons-cloud',
		'compatible_with' => array(
			'marketpress' => 'Biete Deinen Webseiten-Betreibern einen integrierten E-Commerce-Shop mit Netzwerkweiten Marktplatzfunktionen',
			'ps-support' => 'Premiumsupport für Deine Webseiten-Betreiber mit Features wie Ticketing, FAQs und mehr',
			'ps-postindexer' => 'Sammle Content aus dem gesamten Netzwerk und stelle ihn in einem benutzerfreundlichen Dashboard zur Verfügung',
			'blogvorlagen' => 'Biete passende Webseiten-Vorlagen für Deine Hosting-Tarife an',
			'affiliate' => 'Vergib Provisionen für vermittelte Hosting-Upgrades',
		),
	),

	'ps-smart-crm' => array(
		'type'        => 'plugin',
		'name'        => 'PS Smart Business',
		'repo'        => 'Power-Source/ps-smart-crm',
		'description' => 'Fügt ClassicPress eine leistungsstarkes Business-Suite hinzu. Du erältst CRM, Dokumentenmanagement, Zeiterfassung, Newsletter-Integration, Webapp deiner Homepage und vieles mehr – alles in einem benutzerfreundlichen Plugin.',
		'category'    => 'ecommerce',
		'icon'        => 'dashicons-businessperson',
		'featured'    => true,
		'compatible_with' => array(
			'marketpress' => 'Buche erfolgreiche Verkäufe direkt in Deiner Buchhaltung ein',
			'private-messaging' => 'Kommunikation mit Kunden und im Team direkt auf der eigenen Webseite',
			'terminmanager' => 'Verwalte Termine und Meetings direkt in Deinem Dashboard und der Webapp',
			'ps-support' => 'Integriere Dein Support-System direkt in die Webapp und das CRM, um Kundenanfragen effizient zu verwalten',
		),
	),

	'ps-custom-post-widget' => array(
		'type'        => 'plugin',
		'name'        => 'PS-Beitrags-Widget',
		'repo'        => 'Power-Source/ps-custom-post-widget',
		'description' => 'Ermöglicht die Anzeige von benutzerdefinierten Beitragstypen und normalen Beiträgen mit Beitragsbildern und Auszügen als Widget. Ideal für Seitenleisten und Fußzeilen. Bringe Deinen Content dorthin, wo Deine Besucher ihn sehen sollen!',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'ps-popup' => array(
		'type'        => 'plugin',
		'name'        => 'PS Popup',
		'repo'        => 'Power-Source/ps-popup',
		'description' => 'Ermöglicht es Besuchern auf der ganzen Webseite ein ausgefallenes PopUp anzuzeigen. Eine *sehr* effektive Art, eine Mailingliste, ein Sonderangebot oder eine einfache alte Anzeige zu bewerben.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'ps-slide-in' => array(
		'type'        => 'plugin',
		'name'        => 'PS SlideIn',
		'repo'        => 'Power-Source/ps-slide-in',
		'description' => 'Ermöglicht das Hinzufügen von Slide-In-Benachrichtigungen und -Inhalten auf Deiner ClassicPress-Seite. Ideal für Ankündigungen, Werbung oder wichtige Informationen.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'powerform' => array(
		'type'        => 'plugin',
		'name'        => 'PS PowerForm',
		'repo'        => 'Power-Source/powerform',
		'description' => 'Erfasse Benutzerinformationen (so detailliert wie Du möchtest), beteilige Benutzer an interaktiven Umfragen, die Echtzeitergebnisse und Grafiken, Quizfragen im Facebook-Stil und Wissenstests ohne falsche Antwort anzeigen.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'easyblogging' => array(
		'type'        => 'plugin',
		'name'        => 'Easy Blogging',
		'repo'        => 'Power-Source/easyblogging',
		'description' => 'Ändert den ClassicPress-Verwaltungsbereich so, dass er standardmäßig einen "Anfänger" -Bereich enthält, mit der Option, zum normalen "Erweitert" -Bereich zu wechseln.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'msreader'      => 'Netzwerkweiter Reader mit dem Benutzer Beiträge im Netzwerk durchsuchen können',
		),
	),

	'ps-kleinanzeigen' => array(
		'type'        => 'plugin',
		'name'        => 'PS Kleinanzeigen',
		'repo'        => 'Power-Source/ps-kleinanzeigen',
		'description' => 'Füge Kleinanzeigen zu Deinem Blog oder Netzwerk hinzu. Erstelle und verwalte Anzeigen, lade Bilder hoch, sende E-Mails, aktiviere das Kreditsystem und berechne Deinen Benutzern die Platzierung von Anzeigen in Deinem Netzwerk.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'marketpress'      	  => 'Verlange Zahlungen für die Platzierung von Anzeigen oder Premium-Listings',
			'ps-mitgliedschaften' => 'Erlaube das veröffentlichen von Anzeigen nur für Mitglieder.',
			'affiliate'           => 'Vergib über MarketPress Provisionen für vermittelte Credit-Pakete und Einmalzahlungen',
			'ps-maps'             => 'Zeige Kleinanzeigenregionen mit Kartenmarkern an',
		),
	),

	'ps-jobboard' => array(
		'type'        => 'plugin',
		'name'        => 'PS Jobboard',
		'repo'        => 'Power-Source/ps-jobboard',
		'description' => 'Bringe Menschen mit Projekten und Branchenfachleute zusammen - es ist mehr als eine durchschnittliche Jobbörse. PS Jobboard ist eine umfassende Lösung für die Erstellung und Verwaltung von Jobbörsen auf Deiner ClassicPress-Seite. Mit Funktionen wie benutzerdefinierten Jobkategorien, Bewerbungsformularen, Lebenslauf-Uploads und mehr bietet es eine benutzerfreundliche Plattform für Arbeitgeber und Arbeitssuchende.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'marketpress'      => 'Erhalte Zahlungen für Jobangebote oder Premium-Listings',
			'ps-community'     => 'Integriere Jobboard Funktionen in die Community-Funktionen',
			'private-messaging' => 'Erlaube die Kommunikation zwischen Arbeitgebern und Bewerbern direkt auf der Webseite'
		),
	),

	'ps-voting' => array(
		'type'        => 'plugin',
		'name'        => 'PS Voting',
		'repo'        => 'Power-Source/ps-voting',
		'description' => 'Ein mächtiges Voting-Plugin für Deine ClassicPress-Seite. Ermögliche Benutzern, Inhalte zu bewerten, Umfragen zu erstellen und Feedback zu sammeln. Ideal für Community-Engagement und Meinungsforschung.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'terminmanager' => array(
		'type'        => 'plugin',
		'name'        => 'Terminmanager',
		'repo'        => 'Power-Source/terminmanager',
		'description' => 'Ein mächtiges Terminmanager-Plugin für Deine ClassicPress-Seite. Ermögliche Benutzern, Termine zu verwalten, Erinnerungen zu erhalten und vieles mehr. Ideal für die Organisation von Meetings und Veranstaltungen.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'ps-maps' => 'Zeige Terminstandorte über die Standort- und Karten-Erweiterungen auf einer Karte an',
		),
	),

	'ps-postindexer' => array(
		'type'        => 'plugin',
		'name'        => 'Multisite Index',
		'repo'        => 'Power-Source/ps-postindexer',
		'description' => 'Ein mächtiges Multisite-Index Plugin - Bringe deinen Content dahin wo du ihn brauchst! Multisite-weite Suche, Anzeige von Beiträgen aus dem gesamten Netzwerk, Filteroptionen und vieles mehr. Ideal für Netzwerke mit vielen Blogs und umfangreichem Content. Inklusive hilfreicher Widgets und Monitoring-Tools.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'msreader'      => 'Netzwerkweiter Reader mit dem Benutzer Beiträge im Netzwerk durchsuchen können',
			'ps-maps'       => 'Zeige Karten zu Beiträgen aus dem gesamten Netzwerk anhand ihrer Schlagwörter an',
		),
	),

	'ps-community' => array(
		'type'        => 'plugin',
		'name'        => 'PS Community',
		'repo'        => 'Power-Source/ps-community',
		'description' => 'Füge Deiner ClassicPress-Webseite schnell und einfach ein soziales Netzwerk hinzu! PS Community ist unsere Community-Lösung für ClassicPress mit Benutzerprofilen, Freundschaften, privaten Nachrichten, Aktivitäts-Feeds, Gruppen und vielem mehr. Erstelle eine lebendige Community rund um Deine Webseite und binde Deine Benutzer mit sozialen Funktionen ein.',
		'category'    => 'community',
		'icon'        => 'dashicons-groups',
		'compatible_with' => array(
			'bonips' => 'Belohne Aktivitäten, Forenbeiträge, Gruppen und Freundschaften mit Punkten',
			'pen-and-classicpress' => 'Ergänze Pen-and-Paper-Spielrunden mit Profilen, Freunden, Inventar, Wirtschaft und Handel',
			'ps-update-manager' => 'Nutze optional zentrale Web-Push-Benachrichtigungen für Community-Aktivitäten',
		),
	),

	'pen-and-classicpress' => array(
		'type'        => 'plugin',
		'name'        => 'PS Pen & Paper (Beta)',
		'repo'        => 'Power-Source/pen-and-classicpress',
		'description' => 'Ein universeller Pen-and-Paper-Baukasten für eigene Universen, Kampagnen, Regelwerke, Charaktere und Abenteuer. Mit Würfelwürfen, Spielprotokollen und einem themeunabhängigen Frontend-Spielbereich. Beta-Version: Vor dem Einsatz mit wichtigen Spielständen bitte eine Sicherung anlegen.',
		'category'    => 'community',
		'icon'        => 'dashicons-book-alt',
		'compatible_with' => array(
			'ps-chat'             => 'Nutze den Rundenchat am virtuellen Spieltisch',
			'ps-community'        => 'Ergänze Profile, Freunde, Inventar, Wirtschaft und Handel für Deine Spielrunden',
			'events-and-bookings' => 'Verknüpfe Spielrunden mit Veranstaltungen und verwalte dort Termine, Anmeldungen und Absagen',
		),
	),

	'ps-smart-forum' => array(
		'type'        => 'plugin',
		'name'        => 'Quick Forum',
		'repo'        => 'Power-Source/ps-smart-forum',
		'description' => 'Erstelle Foren für Deine Webseite oder Dein Multisite-Netzwerk und binde sie in Seiten oder Beiträge ein.',
		'category'    => 'community',
		'icon'        => 'dashicons-format-chat',
	),

	'ps-wiki' => array(
		'type'        => 'plugin',
		'name'        => 'PS Wiki',
		'repo'        => 'Power-Source/ps-wiki',
		'description' => 'Ein simples aber mächtiges Wiki-Plugin für Deine ClassicPress Seite, inkl. Multisitesupport, Frontend-Editor, Rechtemanagment. und vielem mehr. Erstelle und verwalte Wissensdatenbanken, Dokumentationen oder kollaborative Inhalte direkt auf Deiner Webseite.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'private-messaging' => array(
		'type'        => 'plugin',
		'name'        => 'PS PM System',
		'repo'        => 'Power-Source/private-messaging',
		'description' => 'Private Benutzer-zu-Benutzer-Kommunikation zur Abgabe von Angeboten, zum Teilen von Projektspezifikationen und zur versteckten internen Kommunikation. Komplett mit Front-End-Integration, geschützten Kontaktinformationen und geschützter Dateifreigabe.',
		'category'    => 'community',
		'icon'        => 'dashicons-groups',
	),

	'custompress' => array(
		'type'        => 'plugin',
		'name'        => 'CustomPress',
		'repo'        => 'Power-Source/custompress',
		'description' => 'CustomPress - Benutzerdefinierter Post-, Taxonomie- und Feldmanager für ClassicPress. Erstelle und verwalte benutzerdefinierte Beitragstypen, Taxonomien und benutzerdefinierte Felder mit Leichtigkeit – alles direkt aus Deinem ClassicPress-Dashboard heraus.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'in-post-ads' => array(
		'type'        => 'plugin',
		'name'        => 'PS BeitragsAds',
		'repo'        => 'Power-Source/in-post-ads',
		'description' => 'Definiere benutzerdefinierte Werbeanzeigen für Beitragstypen und mehr, das einfachste Werkzeug um effektiv Werbeanzeigen zu schalten. Integriert sich nahtlos in Dein ClassicPress-Dashboard und bietet flexible Platzierungsoptionen für maximale Sichtbarkeit und Einnahmen.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'blogs-directory' => array(
		'type'        => 'plugin',
		'name'        => 'PS Blogs Directory',
		'repo'        => 'Power-Source/blogs-directory',
		'description' => 'Erstelle ein Verzeichnis für Blogs in Deinem Netzwerk. Benutzer können Blogs durchsuchen, nach Kategorien filtern und ihre Favoriten markieren.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'blogvorlagen' => 'Blende Vorlagen-Webseiten aus dem Blogverzeichnis aus',
		),
	),

	'blogvorlagen' => array(
		'type'        => 'plugin',
		'name'        => 'Neue Blog-Vorlagen',
		'repo'        => 'Power-Source/blogvorlagen',
		'description' => 'Erstelle Vorlagen aus bestehenden Webseiten, um neue Webseiten in Deinem Multisite-Netzwerk schneller einzurichten.',
		'category'    => 'multisite',
		'icon'        => 'dashicons-admin-page',
		'compatible_with' => array(
			'ps-bloghosting'          => 'Biete passende Webseiten-Vorlagen für Deine Hosting-Tarife an',
			'multisite-content-copier' => 'Verteile Inhalte an Webseiten einer Vorlagengruppe',
			'blogs-directory'         => 'Blende Vorlagen-Webseiten aus dem Blogverzeichnis aus',
			'upfront'                 => 'Passe Upfront-Einstellungen beim Erstellen neuer Webseiten aus Vorlagen an',
			'ps-cloner'               => 'Klone Webseiten, ohne beim Anlegen eine Blog-Vorlage anzuwenden',
			'affiliate'               => 'Übernimm mit der Bloghosting-Erweiterung keine Affiliate-Zuordnungen aus Vorlagen',
		),
	),

	'affiliate' => array(
		'type'        => 'plugin',
		'name'        => 'PS Affiliate',
		'repo'        => 'Power-Source/affiliate',
		'description' => 'Verwalte Dein Affiliate-Programm direkt aus Deinem ClassicPress-Dashboard. Verfolge Partner, Provisionen und Zahlungen einfach und effizient.',
		'category'    => 'ecommerce',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'marketpress'         => 'Vergib Provisionen für vermittelte Shop-Bestellungen',
			'ps-mitgliedschaften' => 'Vergib Provisionen für vermittelte Mitgliedschaften',
			'ps-bloghosting'      => 'Vergib Provisionen für vermittelte Hosting-Upgrades',
			'directory'           => 'Vergib Provisionen für vermittelte Verzeichnis-Mitgliedschaften',
			'ps-kleinanzeigen'    => 'Vergib über MarketPress Provisionen für vermittelte Credit-Pakete und Einmalzahlungen',
			'blogvorlagen'        => 'Übernimm mit der Bloghosting-Erweiterung keine Affiliate-Zuordnungen aus Vorlagen',
		),
	),

	'ps-cloner' => array(
		'type'        => 'plugin',
		'name'        => 'PS Cloner',
		'repo'        => 'Power-Source/ps-cloner',
		'description' => 'Klonen von Webseiten innerhalb eines Netzwerks einfach gemacht. Erstelle Kopien von bestehenden Seiten mit allen Inhalten, Einstellungen und Plugins.',
		'category'    => 'tools',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'blogvorlagen' => 'Klone Webseiten, ohne beim Anlegen eine Blog-Vorlage anzuwenden',
		),
	),

	'msreader' => array(
		'type'        => 'plugin',
		'name'        => 'Multisite Reader',
		'repo'        => 'Power-Source/msreader',
		'description' => 'Mit dem Multisite-Reader erstellst Du einen Netzwerkweiten Newsfeed für Deine Benutzer/Autoren, etc. Du kannst eigene Listen mit Deinen Lieblingsinhalten anlegen, Empfehlen & Bewerten. Du kannst ganz einfach einzelnen Blogs in Deinem Netzwerk folgen um so über die Neusten Beiträge und Inhalte Deiner favorisierten Netzwerk-Seiten informiert zu bleiben.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'coursepress' => array(
		'type'        => 'plugin',
		'name'        => 'CoursePress',
		'repo'        => 'Power-Source/coursepress',
		'description' => 'CoursePress vereinfacht die Online-Ausbildung mit Kursseiten, Paywalls, Social Sharing und einer interaktiven Lernumgebung, mit der mehr Schüler miteinander verbunden werden können. Erstelle und verwalte Online-Kurse direkt von Deinem ClassicPress-Dashboard aus – ideal für Lehrer, Trainer und Bildungseinrichtungen.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'bonips' => 'Belohne Kursanmeldungen und Lernfortschritte mit Punkten',
		),
	),

	'e-newsletter' => array(
		'type'        => 'plugin',
		'name'        => 'PS e-Newsletter',
		'repo'        => 'Power-Source/e-newsletter',
		'description' => 'Das ultimative Newsletter Plugin für ClassicPress. Keine Drittanbieterdienste oder Abo-Kosten, Newsletter direkt aus dem ClassicPress-Dashboard managen und versenden.',
		'category'    => 'tools',
		'icon'        => 'dashicons-admin-links',
	),
	
	'ps-chat' => array(
		'type'        => 'plugin',
		'name'        => 'PS Chat',
		'repo'        => 'Power-Source/ps-chat',
		'description' => 'Echtzeit-Chat für ClassicPress Multisite Netzwerke. Ermögliche es Deinen Benutzern, in Echtzeit zu kommunizieren, private Nachrichten zu senden und Gruppen-Chats zu erstellen. Alles bleibt auf Deinem eigenen Server – keine Drittanbieter erforderlich!',
		'category'    => 'community',
		'icon'        => 'dashicons-format-chat',
		'compatible_with' => array(
			'ps-support' => 'Ermögliche private Supportchats mit Deinem Support-Team',
			'pen-and-classicpress' => 'Ermögliche Rundenchats am virtuellen Pen-and-Paper-Spieltisch',
			'ps-update-manager' => 'Nutze optional zentrale Web-Push-Benachrichtigungen für Chats',
		),
	),

	'benutzerdefinierte-seitenleisten' => array(
		'type'        => 'plugin',
		'name'        => 'PS Power-Seitenleisten',
		'repo'        => 'Power-Source/benutzerdefinierte-seitenleisten',
		'description' => 'Ermöglicht das Erstellen von Widget-Bereichen und benutzerdefinierten Seitenleisten. Ersetze ganze Seitenleisten oder einzelne Widgets für bestimmte Beiträge und Seiten.',
		'category'    => 'tools',
		'icon'        => 'dashicons-admin-links',
	),

	'cp-defender' => array(
		'type'        => 'plugin',
		'name'        => 'PS Security',
		'repo'        => 'Power-Source/cp-defender',
		'description' => 'Erhalte regelmäßige Sicherheitsüberprüfungen, Schwachstellenberichte, Sicherheitsempfehlungen und individuelle Sicherheitsmaßnahmen für Deine Webseite – mit nur wenigen Klicks. PS Security ist Dein Analyst und Sicherheitsexperte, der rund um die Uhr für Dich da ist.',
		'category'    => 'sicherheit',
		'icon'        => 'dashicons-admin-appearance',
	),

	'ps-stats' => array(
		'type'        => 'plugin',
		'name'        => 'PS Stats',
		'repo'        => 'Power-Source/ps-stats',
		'description' => 'Kompaktes, benutzerfreundliches und datenschutzkonformes Statistik-Plugin für ClassicPress.',
		'category'    => 'tools',
		'icon'        => 'dashicons-admin-links',
	),

	'events-and-bookings' => array(
		'type'        => 'plugin',
		'name'        => 'PS Events',
		'repo'        => 'Power-Source/events-and-bookings',
		'description' => 'PS Events bietet Dir ein flexibles System zur Organisation von Partys, Abendessen, Spendenaktionen – was auch immer Du Dir vorstellen kannst.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'bonips'      => 'Belohne Veranstaltungsveröffentlichungen und Teilnahmezusagen mit Punkten',
			'marketpress' => 'Verkaufe Veranstaltungsbuchungen über MarketPress und nutze dessen Zahlungsarten',
			'ps-maps'     => 'Zeige Veranstaltungsorte und Veranstaltungen auf Karten an',
			'pen-and-classicpress' => 'Verknüpfe Veranstaltungen mit Pen-and-Paper-Kampagnen und Spielrunden',
		),
	),

	'ps-fundraising' => array(
		'type'        => 'plugin',
		'name'        => 'PS Fundraising',
		'repo'        => 'Power-Source/ps-fundraising',
		'description' => 'PS Fundraising ist das ultimative WordPress-Plugin zur Verwaltung von Spendenaktionen, Crowdfunding-Kampagnen und Fundraising-Initiativen direkt auf Deiner Website. Mit voller Integration in BuddyPress und einer beeindruckenden Bandbreite an Features bietet es eine sichere, flexible und benutzerfreundliche Lösung für alle Fundraising-Anforderungen.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'rss-autoblog' => array(
		'type'        => 'plugin',
		'name'        => 'PS RSS AutoBlog',
		'repo'        => 'Power-Source/rss-autoblog',
		'description' => 'Dieses Plugin veröffentlicht automatisch Inhalte aus RSS-Feeds in verschiedenen Blogs auf Deiner ClassicPress Seite oder in Deiner Multisite.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'ps-maps' => array(
		'type'        => 'plugin',
		'name'        => 'PS Maps',
		'repo'        => 'Power-Source/ps-maps',
		'description' => 'Google Maps lässt sich ganz einfach in Deine Webseite einbinden, anpassen und nutzen – in Beiträgen, Seiten oder als benutzerfreundliches Widget. Zeige lokale Bilder an und ermögliche Deinen Besuchern, innerhalb von Sekunden Wegbeschreibungen zu erhalten.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'events-and-bookings' => 'Zeige Veranstaltungsorte und Veranstaltungen auf Karten an',
			'ps-kleinanzeigen'    => 'Zeige Kleinanzeigenregionen mit Kartenmarkern an',
			'terminmanager'       => 'Zeige Terminstandorte über die Standort- und Karten-Erweiterungen auf einer Karte an',
			'ps-postindexer'      => 'Zeige Karten zu Beiträgen aus dem gesamten Netzwerk anhand ihrer Schlagwörter an',
		),
	),

	'ps-medienoptimierung' => array(
		'type'        => 'plugin',
		'name'        => 'PS Medienoptimierung',
		'repo'        => 'Power-Source/ps-medienoptimierung',
		'description' => 'Lokale Bildoptimierung für WordPress-Medien ohne externe API-Abhängigkeiten.',
		'category'    => 'community',
		'icon'        => 'dashicons-admin-links',
	),

	'ps-pretty-plugins' => array(
		'type'        => 'plugin',
		'name'        => 'PS Pretty Plugins',
		'repo'        => 'Power-Source/ps-pretty-plugins',
		'description' => 'Verleihe Deinen Plugin-Seiten in Multisite-Netzwerken das Aussehen eines App Stores mit ausgewählten Bildern, Kategorien und einer erstaunlichen Suche.',
		'category'    => 'tools',
		'icon'        => 'dashicons-admin-links',
	),
			
	'psource-link-checker' => array(
		'type'        => 'plugin',
		'name'        => 'PS Link Checker',
		'repo'        => 'Power-Source/psource-link-checker',
		'description' => 'Dieses Plugin überwacht Deinen Blog auf defekte Links und teilt Dir mit, ob welche gefunden wurden. Du kannst dann die defekten Links ganz einfach in Deinem Dashboard anzeigen und korrigieren.',
		'category'    => 'tools',
		'icon'        => 'dashicons-admin-links',
	),

	'directory' => array(
		'type'        => 'plugin',
		'name'        => 'Directory',
		'repo'        => 'Power-Source/directory',
		'description' => 'Ein Verzeichnis-Plugin für ClassicPress, mit dem Du Einträge erstellen und verwalten kannst.',
		'category'    => 'tools',
		'icon'        => 'dashicons-admin-links',
		'compatible_with' => array(
			'affiliate' => 'Vergib Provisionen für vermittelte Verzeichnis-Mitgliedschaften',
		),
	),

	'multisite-content-copier' => array(
		'type'        => 'plugin',
		'name'        => 'Multisite Content Copier',
		'repo'        => 'Power-Source/multisite-content-copier',
		'description' => 'Kopiere Inhalte zwischen verschiedenen Webseiten in einem Multisite-Netzwerk.',
		'category'    => 'tools',
		'icon'        => 'dashicons-admin-links',
		'compatible_with' => array(
			'blogvorlagen' => 'Verteile Inhalte an Webseiten einer Vorlagengruppe',
		),
	),

	'ps-support' => array(
		'type'        => 'plugin',
		'name'        => 'PS-Support System',
		'repo'        => 'Power-Source/ps-support',
		'description' => 'Richte auf jeder ClassicPress-Seite ein fantastisches Support-Ticket-System mit häufig gestellten Fragen ein, oder biete Deinen Usern einen Netzwerkweiten HelpDesk an.',
		'category'    => 'community',
		'icon'        => 'dashicons-welcome-widgets-menus',
		'compatible_with' => array(
			'ps-chat' => 'Ergänze Dein Support-System um private Supportchats',
		),
	),

	'upfront-builder' => array(
		'type'        => 'plugin',
		'name'        => 'Upfront Builder',
		'repo'        => 'Power-Source/upfront-builder',
		'description' => 'Die schnellste und visuellste Art, WordPress-Themes zu erstellen. Jetzt kann jeder WordPress-Themes entwerfen, bauen, exportieren, teilen und verkaufen.',
		'category'    => 'content',
		'icon'        => 'dashicons-welcome-widgets-menus',
	),

	'ps-live-debug' => array(
		'type'        => 'plugin',
		'name'        => 'PSOURCE Live Debug',
		'repo'        => 'Power-Source/ps-live-debug',
		'description' => 'Aktiviert das Debuggen und fügt dem ClassicPress-Admin einen Bildschirm hinzu, um das debug.log anzuzeigen.',
		'category'    => 'development',
		'icon'        => 'dashicons-search',
	),
	
	/**
	 * THEMES
	 */
	'ps-padma' => array(
		'type'        => 'theme',
		'name'        => 'PS Padma',
		'repo'        => 'Power-Source/ps-padma',
		'description' => 'Leistungsstarker Drag & Drop Pagebuilder für ClassicPress. Erstelle professionelle Websites mit visuellem Editor, exportiere und importiere Templates.',
		'category'    => 'pagebuilder',
		'icon'        => 'dashicons-layout',
		'featured'    => true,
		'badge'       => 'framework',
	),

	'ps-padma-child' => array(
	 	'type'        => 'theme',
	 	'name'        => 'PS Padma Child',
	 	'repo'        => 'Power-Source/ps-padma-child',
	 	'description' => 'Sicheres Child-Theme für PS Padma. Perfekt für eigene Anpassungen und Custom Code, ohne Updates des Parent-Themes zu verlieren.',
	 	'category'    => 'pagebuilder',
	 	'icon'        => 'dashicons-admin-customizer',
	 	'featured'    => true,
	 	'badge'       => 'child-theme',
	),

	'upfront' => array(
	 	'type'        => 'theme',
	 	'name'        => 'Upfront',
	 	'repo'        => 'Power-Source/upfront',
	 	'description' => 'Ein leistungsstarkes Theme für ClassicPress mit umfangreichen Anpassungsmöglichkeiten.',
	 	'category'    => 'pagebuilder',
	 	'icon'        => 'dashicons-admin-customizer',
	 	'featured'    => true,
	 	'badge'       => 'framework',
		'compatible_with' => array(
			'blogvorlagen' => 'Passe Upfront-Einstellungen beim Erstellen neuer Webseiten aus Vorlagen an',
		),
	),

	'uf-fixer' => array(
	 	'type'        => 'theme',
	 	'name'        => 'UF Fixer',
	 	'repo'        => 'Power-Source/uf-fixer',
	 	'description' => 'Ein flaches und lebendiges Geschäftsthema, um Ihre Dienstleistungen zu verkaufen und sich von der Masse abzuheben. Fixer ist groß, mutig und will gesehen werden.',
	 	'category'    => 'pagebuilder',
	 	'icon'        => 'dashicons-admin-customizer',
	 	'featured'    => true,
	 	'badge'       => 'child-theme',
	),

	'uf-issue' => array(
	 	'type'        => 'theme',
	 	'name'        => 'Issue Magazine',
	 	'repo'        => 'Power-Source/uf-issue',
	 	'description' => 'Bringe Deine Artikel von Boutique-Magazinen bis hin zu Kiosk-fähigen Publikationen einem digitalen Publikum, ohne die einfache Kunstfertigkeit des Drucklayouts zu verlieren.',
	 	'category'    => 'pagebuilder',
	 	'icon'        => 'dashicons-admin-customizer',
	 	'featured'    => true,
	 	'badge'       => 'child-theme',
	),

	'uf-parrot' => array(
	 	'type'        => 'theme',
	 	'name'        => 'Parrot',
	 	'repo'        => 'Power-Source/uf-parrot',
	 	'description' => 'Egal, ob Du das nächste Snapchat erstellt hast oder einfach nur Dein neues ClassicPress-Plug-in in der Masse bewerben möchtest, Parrot bietet ein klares und professionelles Design, das den Fokus direkt auf Ihr Produkt legt – und warum Kunden es kaufen sollten.',
	 	'category'    => 'pagebuilder',
	 	'icon'        => 'dashicons-admin-customizer',
	 	'featured'    => true,
	 	'badge'       => 'child-theme',
	),

	'uf-spirit' => array(
		'type'        => 'theme',
		'name'        => 'Spirit',
		'repo'        => 'Power-Source/uf-spirit',
		'description' => 'Ein professionell gestaltetes High-End-Portfoliothema mit einem frischen, natürlichen Design, inspiriert von atemberaubender Fotografie und sauberer, mutiger Typografie.',
		'category'    => 'pagebuilder',
		'icon'        => 'dashicons-admin-customizer',
		'featured'    => true,
		'badge'       => 'child-theme',
	),

	
	/**
	 * Weitere Produkte können hier hinzugefügt werden:
	 * 
	 * 'plugin-slug' => array(
	 *     'type'        => 'plugin',           // 'plugin' oder 'theme'
	 *     'name'        => 'Plugin Name',      // Anzeigename
	 *     'repo'        => 'Power-Source/repo-name', // GitHub Repo (Owner/Name)
	 *     'description' => 'Beschreibung',     // Kurzbeschreibung
	 *     'category'    => 'category',         // Kategorie für Sortierung
	 *     'icon'        => 'dashicons-name',   // Dashicon für UI
	 * ),
	 */
);
