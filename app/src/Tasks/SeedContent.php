<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Elements\ElementFeeTable;
use App\Elements\ElementRegionMap;
use App\Pages\AccessPage;
use App\Pages\LegalPage;
use App\Pages\PortalPage;
use App\Pages\RegistrationPage;
use App\Pages\ResignationPage;
use DNADesign\ElementalUserForms\Model\ElementForm;
use YouWillLikeIT\Elements\Elements\ElementFaq;
use YouWillLikeIT\Elements\Elements\ElementFeatureGrid;
use YouWillLikeIT\Elements\Elements\ElementHero;
use YouWillLikeIT\Elements\Elements\ElementTextMedia;

/** Copy of the old site, corrected and arranged for the new pages. */
final class SeedContent
{
    /** @return array<string,array<string,mixed>> URL segment => page fields, in menu order */
    public static function pages(): array
    {
        $page = static fn (string $title, string $metaTitle, string $description, array $more = []): array =>
            ['Title' => $title, 'MetaTitle' => $metaTitle, 'MetaDescription' => $description] + $more;
        $menu = ['ShowInMenus' => true];

        return [
            'home' => $page('Startseite', 'Übernachten auf Radtour, kostenlos bei Radfreunden',
                'Übernachten auf Radtour: Im DACHGEBER nehmen sich über 3.700 Radreisende gegenseitig für eine Nacht kostenlos auf. Mitglied werden ab 12 Euro im Jahr.'),
            'infos' => $page('Infos', 'Übernachtungsverzeichnis für Radfahrer: So geht es',
                'So funktioniert das Übernachtungsverzeichnis für Radfahrer: Gegenseitigkeit, Aufnahme, Beiträge, Karte und Verzeichnis. Alles Wichtige zum DACHGEBER.',
                $menu + ['FooterGroup' => 'mitgliedschaft', 'ShowSectionNav' => true]),
            'regeln' => $page('Regeln', 'DACHGEBER: Regeln für Gäste und Gastgeber',
                'Die Regeln im DACHGEBER: vorher anfragen, Schlafsack mitbringen, Ausweis zeigen. Was Gäste und Gastgeber voneinander erwarten dürfen, kurz erklärt.',
                $menu + ['FooterGroup' => 'mitgliedschaft', 'ShowSectionNav' => true]),
            'dachgeber-karte' => $page('Schlaf-Orte', 'Private Unterkunft auf Radreise: Karte der Schlaf-Orte',
                'Private Unterkunft auf Radreise finden: Die Karte zeigt, wie viele Schlaf-Orte es in jeder Region gibt. Namen und Adressen sehen nur aktive Mitglieder.', $menu),
            'kontakt' => $page('Kontakt', 'Kontakt zum DACHGEBER',
                'Fragen zu Anmeldung, Mitgliedschaft oder Ihrem Eintrag im DACHGEBER? Schreiben Sie uns über das Kontaktformular, Sie bekommen die Antwort per E-Mail.',
                $menu + ['FooterGroup' => 'projekt']),
            'anmeldung' => $page('Mitglied werden', 'DACHGEBER: Mitglied werden und übernachten',
                'Mitglied im DACHGEBER werden: in fünf Schritten anmelden, eigenen Schlaf-Ort anbieten und auf Radtouren kostenlos bei anderen Mitgliedern übernachten.',
                ['ClassName' => RegistrationPage::class, 'FooterGroup' => 'mitgliedschaft']),
            'mitglieder' => $page('Mitgliederbereich', 'Mitgliederbereich, DACHGEBER',
                'Mitgliederbereich des DACHGEBER: Schlaf-Orte auf der Karte finden, den eigenen Eintrag ändern, Verzeichnis und Mitgliedsausweis herunterladen.',
                ['ClassName' => PortalPage::class, 'NoIndex' => true, 'FooterGroup' => 'mitgliedschaft']),
            'rueckmeldung' => $page('Rückmeldung', 'Rückmeldung: Eintrag im DACHGEBER ändern',
                'Neue Adresse, neue Telefonnummer oder neues Konto? So ändern Mitglieder ihren Eintrag im DACHGEBER und fordern den Zugang zum Mitgliederbereich an.',
                ['ClassName' => AccessPage::class, 'FooterGroup' => 'mitgliedschaft', 'Content' => self::access()]),
            'austritt' => $page('Austritt', 'Austritt aus dem DACHGEBER',
                'Austritt aus dem DACHGEBER: Formular ausfüllen, Bestätigung per E-Mail bekommen. Ein Login ist nicht nötig. Hier steht auch, wann der Austritt gilt.',
                ['ClassName' => ResignationPage::class, 'FooterGroup' => 'mitgliedschaft', 'Content' => self::resignation()]),
            'ueber-mich' => $page('Über mich', 'Wolfgang Reiche, Gründer des DACHGEBER',
                'Wolfgang Reiche aus Bremen hat nach seiner Weltumradlung den DACHGEBER gegründet. Wie aus erlebter Gastfreundschaft 1987 ein Verzeichnis wurde.', ['FooterGroup' => 'projekt']),
            'danksagung' => $page('Danksagung', 'Danksagung: Die Titelbilder des DACHGEBER',
                'Seit 1987 zeichnen Almut Küppers und inzwischen ihre Tochter Merit die Titelbilder des DACHGEBER. Die Geschichte einer langen Zeichenfreundschaft.', ['FooterGroup' => 'projekt']),
            'abkuerzungen' => $page('Abkürzungen', 'Abkürzungen im DACHGEBER-Verzeichnis',
                'Was bedeuten Du, FK, akA oder ZO? Alle Abkürzungen aus dem Adressverzeichnis des DACHGEBER mit ihrer Bedeutung, alphabetisch geordnet zum Nachschlagen.', ['FooterGroup' => 'projekt']),
            'links-zu-anderen-seiten' => $page('Links', 'Links: ADFC und Verzeichnisse in anderen Ländern',
                'Links zum ADFC und zu ähnlichen Verzeichnissen in anderen Ländern: Velodach in der Schweiz, Cyclo-Camping in Frankreich, Warmshowers und Bett+Bike.', ['FooterGroup' => 'projekt']),
            'impressum' => $page('Impressum', 'Impressum, DACHGEBER',
                'Impressum des DACHGEBER: Anschrift, Telefon und E-Mail von Wolfgang Reiche in Bremen, der das Übernachtungsverzeichnis für Radreisende herausgibt.',
                ['ClassName' => LegalPage::class, 'NoIndex' => true, 'FooterGroup' => 'rechtliches', 'Content' => self::imprint()]),
            'datenschutzerklaerung' => $page('Datenschutzerklärung', 'Datenschutzerklärung, DACHGEBER',
                'Datenschutzerklärung des DACHGEBER: welche Daten wir bei Anmeldung, Zahlung und Nutzung der Karte verarbeiten, wer sie sieht und welche Rechte Sie haben.',
                ['ClassName' => LegalPage::class, 'NoIndex' => true, 'FooterGroup' => 'rechtliches', 'Content' => self::privacy()]),
        ];
    }

    /** @return array<string,string> old path => new URL segment (or path) */
    public static function redirects(): array
    {
        return [
            'membership-login' => 'mitglieder', 'membership-join' => 'anmeldung', 'membership-profile' => 'mitglieder', 'login' => 'mitglieder',
            'password-reset' => 'rueckmeldung', 'dg26-anmeldung' => 'anmeldung', 'dg26-rueckmeldung' => 'rueckmeldung', 'dg2026-2a' => 'dachgeber-karte',
            '2024-02-29-linkumap-karte' => 'dachgeber-karte', 'dachgeber-karte/dg2024-karte' => 'dachgeber-karte', 'thank-you' => 'home', 'dg-abkuerzungen' => 'abkuerzungen',
            'danksagung/dg-titel-1992' => 'danksagung', 'danksagung/dgtitel-2007-3' => 'danksagung', 'danksagung/dgtitel2004-2' => 'danksagung', 'danksagung/titel' => 'danksagung',
            'wp-content/uploads/2026/11/DG26-Anmeldung.pdf' => 'anmeldung', 'wp-content/uploads/2026/11/DG26-Rueckmeldung.pdf' => 'rueckmeldung',
        ];
    }

    /** @return array<int,array<string,string>> */
    public static function errorPages(): array
    {
        $links = '<p><a href="/">Zur Startseite</a> oder <a href="/kontakt">Kontakt aufnehmen</a></p>';

        return [
            404 => ['Title' => 'Diese Seite gibt es nicht', 'URLSegment' => 'seite-nicht-gefunden', 'Content' => '<p>Vielleicht ist die Adresse vertippt oder die Seite ist umgezogen.</p>' . $links],
            500 => ['Title' => 'Hier hakt es gerade', 'URLSegment' => 'technischer-fehler', 'Content' => '<p>Bitte versuchen Sie es in ein paar Minuten noch einmal.</p>' . $links],
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function blocks(string $segment): array
    {
        $hero = static fn (string $title, string $lead, array $more = []): array => $more + [
            'class' => ElementHero::class, 'Title' => $title, 'Lead' => $lead, 'HeadingLevel' => 'h1', 'Variant' => 'compact', 'Spacing' => 'none',
        ];
        $text = static fn (string $title, string $content, string $anchor = ''): array => [
            'class' => ElementTextMedia::class, 'Title' => $title, 'Content' => $content, 'TextLayout' => 'article', 'AnchorName' => $anchor, 'Spacing' => 'none', 'ShowTitle' => $title !== '',
        ];
        $map = [
            'class' => ElementRegionMap::class, 'Title' => 'Über 3.700 Schlaf-Orte', 'Background' => 'light',
            'Content' => '<p>Die meisten liegen in Deutschland, weitere in Europa und Übersee. Hier sehen Sie, wie viele Mitglieder es in jeder Region gibt.</p><p>Namen, Adressen und Telefonnummern bleiben im Mitgliederkreis. Aktive Mitglieder sehen nach dem Login jeden Schlaf-Ort auf der Karte und können nach Plätzen und Ausstattung filtern.</p>',
            'links' => [['mitglieder', 'Login für Mitglieder'], ['anmeldung', 'Noch kein Mitglied?']],
        ];

        return match ($segment) {
            'home' => [
                $hero('Übernachten auf Radtour, kostenlos bei Radfreunden', 'Der DACHGEBER ist das Übernachtungsverzeichnis für Mehrtagesradler*innen. Mitglieder nehmen sich gegenseitig für eine Nacht auf, seit 1987.', [
                    'Variant' => 'home', 'links' => [['anmeldung', 'Mitglied werden'], ['infos', 'So funktioniert es']],
                ]),
                [
                    'class' => ElementTextMedia::class, 'Title' => 'Wer ein Dach sucht, bietet auch eins an',
                    'Content' => '<p>Einzige Voraussetzung: Sie sind selbst bereit, andere Radler*innen für eine Nacht kostenfrei zu beherbergen, nach Anfrage und wenn es bei Ihnen passt.</p><p>Ihr Angebot darf einfach sein. Eine Ecke im Wohnzimmer oder ein Stück Rasen für das Zelt reicht. Viele Gäste schlafen auf dem Sofa oder im früheren Kinderzimmer.</p><p>Sie möchten nur aufnehmen und selbst nicht übernachten? Als Nur-Gastgeber sind Sie kostenlos dabei.</p>',
                ],
                $map,
                [
                    'class' => ElementFeatureGrid::class, 'Title' => 'Von der Anmeldung zur ersten Nacht', 'Variant' => 'steps',
                    'items' => [
                        ['Title' => 'Anmelden', 'Text' => 'Adresse, Schlafplätze und Zahlungsart eintragen. Wir prüfen die Angaben und schalten Sie frei.'],
                        ['Title' => 'Schlaf-Orte finden', 'Text' => 'Auf der Karte suchen, das Verzeichnis als PDF mitnehmen oder die Punkte als GPX und KMZ aufs Navi laden.'],
                        ['Title' => 'Vorher anfragen', 'Text' => 'Am besten telefonisch und spätestens einen Tag vorher. Wer unangemeldet kommt, kann abgewiesen werden.'],
                        ['Title' => 'Ankommen', 'Text' => 'Schlafsack oder Bettbezug mitbringen und den gültigen Mitgliedsausweis zeigen.'],
                    ],
                    'links' => [['regeln', 'Alle Regeln lesen']],
                ],
                self::fees(),
                [
                    'class' => ElementTextMedia::class, 'Title' => 'Eine Idee von der Weltumradlung',
                    'Content' => '<p>Wolfgang Reiche aus Bremen hat auf seinen Fernreisen erlebt, wie viel Gastfreundschaft Radreisenden begegnet. 1987, zwei Jahre nach seiner Rückkehr, startete er den DACHGEBER mit rund 230 Radler*innen.</p><p>Die Titelbilder zeichnet seit der ersten Ausgabe Almut Küppers, inzwischen ihre Tochter Merit.</p><p><a href="/ueber-mich">Mehr über Wolfgang Reiche</a></p>',
                ],
                [
                    'class' => ElementFaq::class, 'Title' => 'Häufige Fragen', 'Background' => 'light',
                    'items' => [
                        ['Question' => 'Muss ich Mitglied im ADFC sein?', 'Answer' => '<p>Nein. ADFC-Vollmitglieder zahlen aber einen niedrigeren Jahresbeitrag.</p>'],
                        ['Question' => 'Wer sieht meine Adresse?', 'Answer' => '<p>Nur aktive Mitglieder. Auf der öffentlichen Karte steht lediglich die Zahl der Schlaf-Orte je Region.</p>'],
                        ['Question' => 'Kann ich auch ohne Fahrrad übernachten?', 'Answer' => '<p>Autofahrer sind ausgeschlossen. Einzelne Gastgeber nehmen Bahn- und Busreisende oder Wanderer auf. Bitte vorher telefonisch klären.</p>'],
                        ['Question' => 'Wie melde ich mich wieder ab?', 'Answer' => '<p>Über das <a href="/austritt">Austrittsformular</a>, sobald Sie mindestens ein Jahr eingetragen waren. Der Austritt gilt ab der nächsten Ausgabe.</p>'],
                    ],
                ],
            ],
            'infos' => [
                $text('Entstehung', '<p>Das DACHGEBER-Verzeichnis entstand 1987 als Folge einer vierjährigen Radreise um die Welt. Unterwegs luden uns immer wieder völlig fremde und doch so nahe Menschen von der Straße weg ein: zu einem Tee, einem Gespräch, einem Essen oder sogar zu einer Nacht unter ihren Dächern. Sie ließen die Idee reifen, auch in Deutschland der Gastfreundschaft mehr Gewicht zu geben, wenigstens unter uns Radlern.</p><p>Nach der Rückkehr begann die Suche nach solch weltoffenen Menschen. Bald waren rund 230 Radlerinnen und Radler gefunden, und das private Netzwerk konnte starten. Inzwischen stehen über 3.700 Radfreunde im Verzeichnis.</p>', 'Entstehung'),
                $text('Gegenseitigkeit', '<p>Das Grundprinzip: Nur wer selbst grundsätzlich bereit ist, Radler*innen auf Tour kostenfrei unterzubringen, kann das Verzeichnis auf eigenen Radreisen nutzen. Deshalb ist jedes Mitglied für mindestens ein Jahr gelistet, und seine Adresse ist für die anderen aktiven Mitglieder sichtbar.</p><p>Wer mit dem Auto reist, ist vom Übernachtungsangebot ausgeschlossen. Einzelne Mitglieder nehmen auch Bahn- und Busreisende und Wanderer auf. Klären Sie das bitte immer vorher am Telefon.</p>', 'Gegenseitigkeitsprinzip'),
                $text('Aufnahme', '<p>Mitglied wird, wer die <a href="/anmeldung">Anmeldung</a> ausfüllt und abschickt. Nach der Freigabe steht Ihr Eintrag für aktive Mitglieder auf der Karte und in der nächsten Ausgabe des Verzeichnisses.</p>', 'Aufnahme'),
                $text('Nur-Gastgeber', '<p>Sie möchten Radler*innen aufnehmen, das Verzeichnis aber nicht selbst nutzen? Dann tragen wir Sie als Nur-Gastgeber ein, im Verzeichnis mit dem Kürzel NG. Das ist kostenlos. Adressen und Mitgliedsausweis bekommen Sie dann nicht.</p>', 'Nur-Gastgeber'),
                $text('Beitrag', '<p>Der Beitrag beträgt 18 € im Jahr, für ADFC-Vollmitglieder 12 €. Bei der Anmeldung kommt einmalig eine Aufnahmegebühr von 3 € dazu. Sie zahlen per SEPA-Lastschrift oder Überweisung.</p><p>Bei einer Überweisung geben Sie bitte Ihre DG-Nummer und Ihren Namen an. Die Überweisung allein ist noch keine Anmeldung.</p>', 'Mitgliedsgebuehr'),
                $text('Sofort losfahren', '<p>Neue Mitglieder zahlen den Beitrag für das kommende Jahr, denn dann stehen sie zum ersten Mal im Verzeichnis. Wer schon vorher bei anderen übernachten möchte, zahlt auch das laufende Jahr. Mit Aufnahmegebühr sind das zusammen 39 €, für ADFC-Vollmitglieder 27 €.</p><p>Den Mitgliedsausweis, das Verzeichnis und die Karte finden Sie dann gleich nach der Freigabe im Mitgliederbereich.</p>', 'Verzeichnis'),
                $text('Karte und Verzeichnis', '<p>Die Karte im Mitgliederbereich ist immer aktuell. Zweimal im Jahr, in den ersten Januarwochen und im Juni, erscheint außerdem eine neue Ausgabe des Verzeichnisses als PDF, dazu alle Punkte als GPX für Fahrrad-Navis und als KMZ für Google Earth.</p><p>So haben Sie die Adressen auch ohne Netz auf dem Smartphone dabei oder drucken nur die Region aus, durch die Sie fahren.</p>', 'Versand'),
                $text('Bearbeitung', '<p>Der DACHGEBER wird in der Regel von einer einzelnen Person bearbeitet. Es kann also ein wenig dauern, bis Ihre Anmeldung freigegeben ist. Wir bemühen uns, alle möglichst zügig aufzunehmen.</p>', 'Bearbeitung'),
                $text('ADFC-Mitgliedschaft', '<p>Der DACHGEBER ist ein privates, nichtkommerzielles Projekt und steht dem Allgemeinen Deutschen Fahrrad-Club nahe. Eine Mitgliedschaft im ADFC ist nicht nötig. Wir freuen uns aber über jedes neue ADFC-Mitglied, und Sie sich vielleicht über den niedrigeren Beitrag. Mehr dazu auf <a href="https://www.adfc.de/mitgliedschaft/mitglied-werden">adfc.de</a>.</p>', 'ADFC-Mitgliedschaft'),
            ],
            'regeln' => [
                $text('Angaben', '<p>Pro Anmeldung nehmen wir einen Namen und eine Adresse ins Verzeichnis auf. Familien und WGs können bis zu sechs weitere Personen melden, die unter derselben Adresse leben. Ihre Namen stehen dann mit auf Ihrem Mitgliedsausweis.</p><p>Möchte eine dieser Personen zur gleichen Zeit, aber unabhängig von Ihnen auf Radreise gehen, bekommt sie auf Anfrage einen eigenen Ausweis und ein weiteres Verzeichnis. Das kostet extra.</p>', 'Angaben'),
                $text('Angebot', '<p>Ihr Angebot darf einfach sein. Meist reicht eine Ecke im Wohnzimmer, in der sich der Radelgast auf einer Matratze oder Liegematte ausbreiten kann. Oft ist es eine Couch oder sogar ein eigenes Zimmer. Auch eine Rasenfläche im Garten hilft allen, die mit Zelt unterwegs sind.</p>', 'Angebot'),
                $text('Anfrage', '<p>Vor jedem Besuch müssen Sie anfragen, ob Sie am gewünschten Tag willkommen sind, am besten telefonisch und spätestens einen Tag vorher. Wer plötzlich vor der Tür steht, kann abgewiesen werden.</p>', 'Anfrage'),
                $text('Gepäck', '<p>Ein leichter Schlafsack oder ein Bettbezug gehört immer ins Gepäck. Er erspart den Gastgebern unnötige Wäsche.</p>', 'Gepaeck'),
                $text('Auslandsreisen', '<p>Ähnliche Verzeichnisse gibt es zurzeit in der Schweiz und in Frankreich. Sie können sich dort selbst eintragen lassen oder bei uns nachfragen. Die Adressen finden Sie unter <a href="/links-zu-anderen-seiten">Links</a>.</p>', 'Auslandsreisen'),
                $text('Rückmeldung', '<p>Hat sich etwas geändert? Bitte melden Sie neue Adressen, Telefonnummern, E-Mail-Adressen und Bankverbindungen über die <a href="/rueckmeldung">Rückmeldung</a>, damit Karte und Verzeichnis stimmen.</p>', 'Rueckmeldung'),
                $text('Abmeldung', '<p>Der <a href="/austritt">Austritt</a> ist jederzeit möglich, sobald Sie mindestens ein Jahr eingetragen waren. Er gilt ab der nächsten Ausgabe. Bitte melden Sie sich wirklich ab: Ungültige Adressen sind für Sie und für alle anderen ärgerlich.</p>', 'Abmeldung'),
                $text('Missbrauch', '<p>Das Verzeichnis dürfen nur diejenigen nutzen, deren Adresse darin steht oder die sich gerade angemeldet haben und einen gültigen Mitgliedsausweis zeigen können. Alle Gastgeber haben das Recht, Unbefugte abzuweisen.</p><p>Eine Ausnahme sind Radreisende, die von weit her aus dem Ausland kommen. Sie sollen das Angebot als Zeichen der Gastfreundschaft nutzen dürfen, ohne selbst im Verzeichnis zu stehen.</p><p>Wer das Verzeichnis oder einzelne Adressen daraus für andere Zwecke nutzt, missbraucht das Vertrauen aller. Das dulden wir nicht.</p>', 'Missbrauch'),
            ],
            'dachgeber-karte' => [
                $hero('Private Unterkunft auf Radreise', 'In jeder Ecke Deutschlands und in vielen anderen Ländern öffnen Mitglieder ihre Tür für Radreisende.'),
                $map,
            ],
            'kontakt' => [
                $hero('Kontakt', 'Sie haben eine Frage zur Anmeldung, zu Ihrem Eintrag oder zum Projekt? Schreiben Sie uns.'),
                ['class' => ElementForm::class, 'Title' => 'Ihre Nachricht', 'ShowTitle' => true, 'Spacing' => 'sm', 'SubmitButtonText' => 'Nachricht senden', 'OnCompleteMessage' => '<p>Danke für Ihre Nachricht. Sie bekommen die Antwort per E-Mail. Der DACHGEBER wird von einer einzelnen Person betreut, deshalb kann es ein paar Tage dauern.</p>'],
            ],
            'ueber-mich' => [
                $hero('Über mich', 'Wolfgang Reiche aus Bremen, Gründer und Herausgeber des DACHGEBER'),
                ['Spacing' => 'sm'] + $text('', '<p>Ich bin ein leidenschaftlicher Alltags- und Reiseradler. Die große Gastfreundschaft, die ich auf meinen ausgedehnten Fernreisen erfahren habe, und die Einladungen unzähliger Menschen zum Tee, zum Essen und zur Übernachtung unter ihren Dächern haben die Idee des DACHGEBERs reifen lassen. 1987, zwei Jahre nach dem Ende meiner Weltumradlung, hatten sich hierzulande genügend Menschen gefunden, und das Projekt mit den Adressen offenherziger Radler konnte starten.</p><p>Das ist mit wenigen Worten der Ursprung meines Engagements für ein weltoffenes Übernachtungsverzeichnis für Reise- und Tourenradler. Es beruht auf Gegenseitigkeit: Nur wer selbst bereit ist, anderen Radlerinnen oder Radlern auf Tour für eine Nacht ein einfaches Quartier zu bieten, darf umgekehrt bei den anderen Mitgliedern kostenfrei unterkommen.</p><p>Wolfgang Reiche, Bremen</p>'),
            ],
            'danksagung' => [
                $hero('Danksagung', 'Seit 1987 geben zwei Künstlerinnen dem DACHGEBER sein Gesicht.'),
                ['Spacing' => 'sm'] + $text('', '<p>Alles begann Ende 1985. Damals kamen zwei junge Frauen nach Bremen und wollten wissen, wie man eine Weltreise per Fahrrad plant. Einen ganzen Tag lang habe ich auf ihre unzähligen Fragen geantwortet. Bald darauf erhielt ich einen Brief aus Langen in Hessen. Eine der beiden, Almut Küppers, bedankte sich noch einmal ganz herzlich. Mit im Umschlag lag eine kleine Zeichnung. Sie gefiel mir auf Anhieb so gut, dass ich sie in die Titelseite meines Büchleins über die globale Strampeltour einbaute.</p><p>Als dann 1987 der erste DACHGEBER fertig war, fehlte mir ein passendes Titelmotiv. Was lag näher, als die Zeichnerin von damals zu fragen, ob sie auch zum Thema „Schlafen auf Radtour“ einen Einfall hätte? Schon wenige Tage später lagen die ersten Skizzen in meinem Postfach.</p><p>Seitdem gab Almut dem DACHGEBER immer wieder ein neues Gesicht, immer ähnlich und doch immer anders. Manche ihrer kleinen Werke spiegeln Momente aus ihrem Leben: die abendlichen Märchenstunden am Bett ihrer Kinder, die Jahre mit ihrer Familie in den Staaten und in der Türkei oder die ersten Radtouren mit dem Nachwuchs.</p><p>Inzwischen hat ihre Tochter Merit Küppers diese Aufgabe übernommen. Sie versorgt mich genauso einfallsreich und farbenfroh wie ihre Mutter mit neuen Titelzeichnungen, immer pünktlich, immer zuverlässig.</p><p>Es ist schon eine ungewöhnliche „Zeichenfreundschaft“ zu den beiden Künstlerinnen aus Hessen. Ich danke euch beiden für eure Treue!</p><p>Wolfgang</p>'),
            ],
            'abkuerzungen' => [
                $hero('Abkürzungen', 'Diese Kürzel stehen im PDF-Verzeichnis. Auf der Karte im Mitgliederbereich schreiben wir alles aus.'),
                ['Spacing' => 'sm'] + $text('', self::abbreviations()),
            ],
            'links-zu-anderen-seiten' => [
                $hero('Links', 'Mehr rund ums Radreisen und Übernachten'),
                ['Spacing' => 'sm'] + $text('Allgemeiner Deutscher Fahrrad-Club', '<ul><li><a href="https://www.adfc.de/auf-tour">ADFC Bundesverband</a></li><li><a href="https://www.bettundbike.de/unterkuenfte-finden">Bett+Bike</a>, radlerfreundliche Gastbetriebe in Deutschland und Europa</li><li><a href="https://www.adfc-bremen.de">ADFC Landesverband Bremen</a></li></ul>'),
                ['Spacing' => 'sm'] + $text('Verzeichnisse in anderen Ländern', '<ul><li><a href="https://www.velodach.ch/">Velodach</a>, Schweiz</li><li><a href="https://www.cyclo-camping.international/cyclo-accueil-cyclo/">Cyclo-Camping</a>, Frankreich</li><li><a href="https://www.warmshowers.org/">Warmshowers</a>, weltweit</li></ul>'),
            ],
            default => [],
        };
    }

    /** @return array<string,mixed> */
    private static function fees(): array
    {
        return [
            'class' => ElementFeeTable::class, 'Title' => 'Was die Mitgliedschaft kostet', 'Background' => 'dark',
            'Content' => '<p>Der DACHGEBER ist ein privates, nichtkommerzielles Projekt und steht dem ADFC nahe. Eine Mitgliedschaft im ADFC ist nicht nötig, wird aber gern gesehen.</p>',
            'Footnote' => 'Für aktive Mitglieder kommt einmalig eine Aufnahmegebühr von {aufnahme} dazu. Bezahlt wird per SEPA-Lastschrift oder Überweisung.',
        ];
    }

    private static function access(): string
    {
        return '<p>Neue Adresse, neue Telefonnummer, neues Konto? Im Mitgliederbereich ändern Sie Ihre Angaben unter „Mein Eintrag“. Wir prüfen die Änderung und schreiben Ihnen, sobald sie gilt.</p>'
            . '<p>Hat sich nichts geändert, brauchen Sie nichts zu tun.</p>';
    }

    private static function resignation(): string
    {
        return '<p>Schade, dass Sie gehen. Füllen Sie das Formular aus, dann bekommen Sie sofort eine Bestätigung per E-Mail.</p>'
            . '<p>Der Austritt ist möglich, sobald Sie mindestens ein Jahr eingetragen waren, und gilt ab der nächsten Ausgabe. Damit endet auch Ihr Lastschriftmandat.</p>'
            . '<p>Möchten Sie nur nicht mehr selbst übernachten, aber weiter Gäste aufnehmen? Dann können Sie unter „Mein Eintrag“ kostenlos auf Nur-Gastgeber umstellen.</p>';
    }

    private static function abbreviations(): string
    {
        $list = [
            'AB' => 'Anrufbeantworter', 'akA' => 'auch kurzfristige Anmeldung möglich', 'aoF' => 'auch ohne Fahrrad', 'aoI' => 'auch ohne Isomatte', 'aoS' => 'auch ohne Schlafsack',
            'Beh' => 'behindertengerechte Wohnung', 'Bf' => 'Bahnhof', 'D:' => 'Diensttelefon', 'Du' => 'Dusche', 'E, I' => 'Spanisch, Italienisch', '(E)' => 'etwas Spanisch', 'eZ' => 'eigenes Zimmer für Gäste',
            'F, NL' => 'Französisch, Niederländisch', 'FHW' => 'Fahrrad- und Hobbywerkstatt', 'FK' => 'Fahrradkeller oder Garage', 'G:' => 'Plätze im Garten (Zelte)', 'GB' => 'Englisch', 'Geo:' => 'Koordinaten in Dezimalgrad',
            'GZi' => 'Gästezimmer', 'H:' => 'Plätze im Haus', 'HBf' => 'Hauptbahnhof', 'Hdy:' => 'Handynummer', 'HG' => 'Hausgemeinschaft', 'HiH' => 'Hund(e) im Haus', 'HPV' => 'Verband für Human-Powered-Vehicles',
            'Hw' => 'Hunde willkommen', 'Iso' => 'Isomatte oder Luftmatratze', 'kA' => 'keine Anmeldung nötig', 'KaH' => 'Katze(n) im Haus', 'KB' => 'Küchenbenutzung', 'kDu' => 'keine Dusche', 'kH' => 'keine Hunde',
            'Ki(x)' => 'Kinder im Haus (x = Anzahl)', 'kPed' => 'keine Pedelecs', 'kT' => 'keine Haustiere', 'KW!' => 'Kinder willkommen', 'LF' => 'Leihfahrrad', 'nF' => 'nur Frauen', 'NG' => 'Nur-Gastgeber', 'nP' => 'nur Paare',
            'NR' => 'Nichtraucher', 'NW, O, SO, W' => 'nordwestlich, östlich, südöstlich, westlich von', 'OT' => 'Orts- oder Stadtteil', 'R' => 'Raucher', 'Rep' => 'Reparaturmöglichkeit', 'RFW' => 'Radfernweg', 'Roll' => 'rollstuhlgerechte Wohnung',
            '(Rus)' => 'etwas Russisch', 'RWW' => 'Radwanderweg', 'S' => 'Schlafsack notwendig', 'SaB' => 'Schlafplatz auf dem Balkon', 'Sp:' => 'Sprachen', 'T:' => 'Telefon (privat)', 'UK' => 'Unterkunft', 'UTM' => 'UTM-Koordinaten',
            'Veg' => 'vegetarischer Haushalt', 'vgl.' => 'vergleiche', 'WG' => 'Wohngemeinschaft', 'Whg' => 'Wohnung', 'WM' => 'Waschmaschine', 'WT' => 'Wäschetrockner', 'www' => 'Internetzugang', 'WZi' => 'Wohnzimmer',
            'xÜN' => 'höchstens x Übernachtungen', 'xZ' => 'Zelt für x Personen vorhanden', 'z:, &amp;' => 'weitere Personen', 'ZE' => 'Zweiteintrag (kostenlos)', 'Zi' => 'Zimmer', 'ZOxx' => 'Zelten ohne Anmeldung, Ankunft bis xx Uhr',
            '(*91)' => 'Geburtsjahr 1991', '?' => 'Angabe fehlt noch',
        ];
        $rows = '';
        foreach ($list as $short => $meaning) {
            $rows .= "<tr><th scope=\"row\">$short</th><td>$meaning</td></tr>";
        }

        return '<table><thead><tr><th scope="col">Kürzel</th><th scope="col">Bedeutung</th></tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    private static function imprint(): string
    {
        return '<h2>Verantwortlich für diese Seiten</h2><p>Wolfgang Reiche<br>Manteuffelstr. 60<br>28203 Bremen<br>Deutschland</p>'
            . '<p>Telefon: +49 421 75890<br>Handy: +49 152 54065815<br>E-Mail: kontakt@dachgeber.info</p><p>Umsatzsteuer-ID: DE114497979</p>'
            . '<h2>Bankverbindung</h2><p>DACHGEBER, W. Reiche<br>IBAN DE45 2001 0020 0559 1012 00<br>BIC PBNKDEFFXXX<br>Postbank Hamburg</p>'
            . '<h2>Karten</h2><p>Kartendaten: © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap-Mitwirkende</a></p>';
    }

    /** Draft: old text shortened to what the new site does. */
    private static function privacy(): string
    {
        return '<p><strong>Entwurf, vor dem Start rechtlich prüfen lassen.</strong></p>'
            . '<h2>Verantwortlich</h2><p>Wolfgang Reiche, Manteuffelstr. 60, 28203 Bremen<br>Telefon 0421 75890, E-Mail kontakt@dachgeber.info</p>'
            . '<h2>Besuch der Website</h2><p>Der Hosting-Provider speichert bei jedem Aufruf Browsertyp und -version, Betriebssystem, Referenz-URL, Hostname sowie Datum und Uhrzeit. Diese Daten werden nicht mit anderen zusammengeführt (Art. 6 Abs. 1 lit. f DSGVO). Schriften und Skripte liegen auf unserem Server. Es gibt keine Statistik- und keine Werbedienste.</p>'
            . '<h2>Cookies</h2><p>Für Formulare und Login setzen wir ein technisch notwendiges Sitzungs-Cookie. Wenn Sie im Mitgliederbereich „Auf diesem Gerät immer laden“ wählen, merkt sich Ihr Browser diese Entscheidung.</p>'
            . '<h2>Mitgliedschaft</h2><p>Bei der Anmeldung speichern wir Namen, Anschrift, Kontaktdaten, Angaben zu Ihrem Schlaf-Ort, die Namen weiterer Personen auf Ihrem Ausweis und, falls angegeben, Ihre ADFC-Mitgliedsnummer (Art. 6 Abs. 1 lit. b DSGVO).</p>'
            . '<p>Aktive Mitglieder sehen Name, Anschrift, Telefonnummern, die E-Mail-Adresse für Mitglieder, Ihren Punkt auf der Karte und Ihre Angaben zum Schlaf-Ort. Sie können diese Angaben auch als PDF, GPX und KMZ herunterladen. Grundlage ist Ihre Einwilligung (Art. 6 Abs. 1 lit. a DSGVO). Sie können sie jederzeit widerrufen. Ohne sie ist eine Mitgliedschaft nicht möglich, weil sie auf Gegenseitigkeit beruht.</p>'
            . '<h2>Zahlung</h2><p>Bei Lastschrift speichern wir IBAN, BIC, Kontoinhaber und Mandat verschlüsselt und geben sie an unsere Bank weiter (Art. 6 Abs. 1 lit. b DSGVO).</p>'
            . '<h2>Karte</h2><p>Die Karte im Mitgliederbereich und im Anmeldeformular lädt erst, wenn Sie es auslösen. Dann erfährt die OpenStreetMap Foundation, St John’s Innovation Centre, Cowley Road, Cambridge CB4 0WS, Vereinigtes Königreich, Ihre IP-Adresse und den Kartenausschnitt. Für den Kartenpunkt senden wir Anschriften ohne Namen an deren Suchdienst Nominatim. Mehr dazu in der <a href="https://osmfoundation.org/wiki/Privacy_Policy">Datenschutzerklärung der OpenStreetMap Foundation</a>.</p>'
            . '<h2>Kontaktformular</h2><p>Ihre Angaben speichern wir, um die Anfrage und mögliche Anschlussfragen zu beantworten (Art. 6 Abs. 1 lit. b und f DSGVO).</p>'
            . '<h2>Speicherdauer</h2><p>Nicht bestätigte Anmeldungen löschen wir nach 14 Tagen. Nach dem Austritt löschen wir Konto, Kontaktdaten, Kartenpunkt und Bankdaten. Name, Anschrift und Beiträge bewahren wir so lange auf, wie es das Steuerrecht verlangt.</p>'
            . '<h2>Ihre Rechte</h2><p>Sie haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch. Eine erteilte Einwilligung können Sie jederzeit widerrufen. Außerdem können Sie sich bei einer Datenschutz-Aufsichtsbehörde beschweren, in Bremen bei der Landesbeauftragten für Datenschutz und Informationsfreiheit.</p>';
    }
}
