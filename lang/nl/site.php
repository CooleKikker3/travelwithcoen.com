<?php

return [
    'name' => 'Travel with Coen',
    'tagline' => 'Te voet van Nederland naar Hanoi',
    // Browser title on every page: :site = the name above, :page = the page title.
    'title_format' => ':site | :page',
    'departure' => 'eind juni 2027',
    'description' => 'Coen loopt van Nederland naar Hanoi, Vietnam: zoveel mogelijk te voet, over land, met een lichte rugzak en een tent.',

    // Beschrijving voor zoekmachines per pagina (ongeveer 120-155 tekens).
    'meta' => [
        'home' => 'Coen loopt vanaf :departure van Lisse naar Hanoi: zoveel mogelijk te voet en over land. Volg de route, de verhalen en de foto\'s van onderweg.',
        'journey' => 'De route van Nederland naar Hanoi, land voor land: de kaart, het plan, de kilometers die al gelopen zijn en het logboek van elke dag onderweg.',
        'stories' => 'Alle verhalen over de voettocht naar Hanoi: de voorbereiding, de training en straks de dagboekverhalen van onderweg, land voor land.',
        'equipment' => 'Wat Coen meeneemt op zijn voettocht naar Hanoi, van tent tot rugzak: waarom hij het koos en hoe het onderweg bevalt.',
        'gallery' => 'Foto\'s en video\'s van de voettocht van Nederland naar Hanoi: van de voorbereiding tot de mooiste plekken en momenten onderweg.',
        'about' => 'Wie is Coen en waarom loopt hij van Lisse naar Hanoi? Over het idee achter de voettocht, de planning en hoe je de reis kunt volgen.',
        'live' => 'Waar is Coen nu? De laatste bekende locatie op de voettocht naar Hanoi, op de kaart. Voor bezoekers met :days dagen vertraging.',
        'country' => ':country op de voettocht van Lisse naar Hanoi: :status. De route, de kaart en de verhalen uit dit land.',
        'privacy' => 'Hoe Travel with Coen met je gegevens omgaat: welke cookies de website gebruikt, wat er met je toestemming gemeten wordt en wat je rechten zijn.',
    ],

    // RSS-feed met de nieuwste verhalen.
    'feed' => [
        'title' => 'Travel with Coen: verhalen',
    ],

    // Privacyverklaring. CONCEPT, door Claude opgesteld op basis van wat de website technisch doet: laat Coen dit nalezen.
    'privacy' => [
        'title' => 'Privacy',
        'lead' => 'Wat deze website wel en niet over je bijhoudt.',
        'updated' => 'Laatst bijgewerkt: :date',
        'body' => "## Wie ben ik\nDeze website is van Coen, die te voet van Nederland naar Hanoi loopt. Ik ben verantwoordelijk voor de gegevens die via deze website binnenkomen. Vragen over privacy kun je me sturen via een van de sociale media onderaan deze pagina.\n\n## Wat de website altijd gebruikt\nVoor de werking van de site zijn een paar functionele cookies nodig: een sessiecookie en een beveiligingscookie (tegen misbruik van formulieren), en de cookie `locale` als je zelf een taal kiest. Daarvoor is geen toestemming nodig. Om bij te houden hoe vaak een verhaal gelezen wordt, telt de site één keer per bezoek; daarbij wordt niets over jou opgeslagen behalve die telling.\n\n## Google Analytics, alleen met jouw toestemming\nAls je op \":accept\" klikt in de cookiemelding, gebruik ik Google Analytics om te zien hoeveel mensen de site bezoeken en welke verhalen ze lezen. Google zet daarvoor cookies (`_ga`). Klik je op \":decline\", dan wordt Google Analytics niet geladen. Je kunt je keuze altijd wijzigen via \"Cookies\" onderaan de pagina.\n\n## Diensten van anderen\n- De website draait achter Cloudflare, die het verkeer doorgeeft en beveiligt; foto's en video's staan bij Cloudflare R2.\n- Lettertypes komen van Bunny Fonts.\n- De kaarten laden kaartbeelden van NASA, en bij inzoomen van Esri en OpenFreeMap.\n- YouTube-video's worden pas geladen als je op afspelen klikt, via youtube-nocookie.com.\n\nDeze diensten zien je IP-adres als je browser iets bij ze ophaalt.\n\n## Mijn locatie, niet de jouwe\nDe kaarten laten zien waar ík ben, met een vertraging. De website vraagt nooit naar jouw locatie.\n\n## Jouw rechten\nJe mag vragen welke gegevens ik van je heb, en vragen die te verbeteren of te verwijderen. Ben je het niet eens met hoe ik met je gegevens omga, dan kun je een klacht indienen bij de Autoriteit Persoonsgegevens.",
    ],
    'skip' => 'Naar de inhoud',
    'menu' => 'Menu',
    'language' => 'Taal',

    'nav' => [
        'stories' => 'Verhalen',
        'home' => 'Home',
        'journey' => 'Reis',
        'about' => 'Over',
        'live' => 'Live',
        'equipment' => 'Uitrusting',
        'media' => 'Galerij',
    ],

    'home' => [
        'hand_note' => 'ja, lopend!',
        // Beschrijving van de hoofdfoto voor schermlezers en zoekmachines; leeg = decoratief.
        'image_alt' => '',
        'eyebrow' => 'Nederland → Hanoi, te voet',
        'title' => 'Te voet van Nederland naar Hanoi',
        'lead' => 'Vanaf :departure loop ik vanuit Nederland oostwaarts naar Hanoi, Vietnam: zoveel mogelijk te voet en over land, met een tent op mijn rug.',
        'cta_preparation' => 'Road to Hanoi',
        'cta_about' => 'Waarom ik dit doe',
        'facts' => [
            'departure' => 'Vertrek',
            'duration' => 'Verwachte duur',
            'duration_value' => '16–20 maanden',
            'daily' => 'Basisafstand',
            'daily_value' => '~25 km per dag',
            'pack' => 'Doel basisgewicht',
            'pack_value' => '8–10 kg',
        ],
        'photos_title' => 'Nieuw in de galerij',
        'photos_hand' => 'kiekjes van onderweg',
        'video_title' => 'Nieuwste video',
        'direction_title' => 'Het globale plan',
        'direction_hand' => 'zo ongeveer...',
        'direction' => "Nederland\nDuitsland\nOost-Europa / Balkan\nTurkije\nIran / Centraal-Azië\nChina\nVietnam\nHanoi",
        'news_title' => 'Laatste nieuws',
        'news_hand' => 'vers van het pad!',
        'all_updates' => 'Alle updates',
        'empty' => 'Nog niets gepubliceerd. De eerste verhalen komen eraan.',
        'map_hand' => 'volg me!',
        'last_seen' => 'Laatst gezien :date',
        'map_title' => 'De route',
    ],

    'journey' => [
        'title' => 'De reis',
        'lead' => 'Elk land onderweg krijgt een eigen pagina, met de route, de kilometers en de verhalen.',
        'overview' => 'De hele reis',
        'timeline' => 'Land voor land',
        'stories_title' => 'Verhalen',
        'all_stories' => 'Alle verhalen',
        'empty' => 'Nog geen landen toegevoegd.',
        'stories' => '{0} Nog geen verhalen|{1} 1 verhaal|[2,*] :count verhalen',
    ],

    'country' => [
        'back' => 'Alle landen',
        'story' => 'Mijn verhaal',
        'articles' => 'Verhalen uit :country',
        'no_story' => 'Over dit land heb ik nog niets geschreven.',
    ],

    'articles' => [
        'read_more' => 'Lees verder',
        'not_translated' => 'Dit artikel is nog niet in het Nederlands beschikbaar. Je leest de Engelse versie.',
        'published' => 'Gepubliceerd :date',
        'country' => 'Land',
        'tags' => 'Tags',
        'back' => 'Terug naar alle verhalen',
        'empty' => 'Nog geen artikelen.',
        'all_tags' => 'Alles',
        'tagged' => 'Met tag “:tag”',
        'guide' => 'leeswijzer',
        'reading_time' => ':minutes min lezen',
        'views' => ':count keer gelezen|:count keer gelezen',
        'photos' => ":count foto|:count foto's",
        'day' => ':day van de reis',
    ],

    'preparation' => [
        'title' => 'Road to Hanoi',
        'lead' => 'Alles wat vóór vertrek gebeurt: planning, training, uitrusting, visa en de eerste nachten buiten.',
    ],

    'about' => [
        'hand' => 'hoi, ik ben Coen!',
        'title' => 'Over het project',
        'lead' => 'Waarom van Nederland naar Hanoi lopen?',
        'body' => "Ik ben Coen, uit Lisse. Vanaf :departure loop ik van mijn voordeur naar Hanoi, Vietnam: zoveel mogelijk te voet en over land, en ik gebruik alleen vervoer als een grens, visum, veiligheid of geografie dat echt nodig maakt.\n\nHet gaat me niet om toeristische hoogtepunten. Ik zoek platteland, natuur, rustige wegen, onverharde paden en kleine dorpen. Ik kampeer veel, kook zelf en houd de reis zo goedkoop als kan zonder hem onveilig te maken.\n\nIk heb de Nijmeegse Vierdaagse gelopen en een Kennedymars van 80 km uitgelopen — en daarna van mijn knieën geleerd dat één keer ver lopen iets anders is dan dag na dag ver lopen. Daar is de voorbereiding voor.\n\nDeze website is de thuisbasis van het project: eerst de voorbereiding, dan de reis zelf, en daarna het complete archief van de tocht.",
        'uncertain' => 'Route, landen, afstanden en data zijn plannen, geen beloftes. Waar iets onzeker is, staat dat erbij.',
    ],

    'map' => [
        'exit' => 'Grens over',
        'zoom_hint' => 'Gebruik Ctrl + scrollen om te zoomen',
        'delay_note' => 'Mijn locatie loopt :days dagen achter, voor mijn veiligheid.',
        'pieces_title' => 'Het plan, stuk voor stuk',
        'legend' => 'Legenda',
        'open' => 'Nog in te plannen',
        'position' => 'Laatste locatie',
        'delay' => ':days dagen vertraagd',
        'endpoints' => 'Start & bestemming',
        'label' => 'Kaart van de route',
        'planned' => 'Geplande route',
        'actual' => 'Gelopen route',
        'planned_note' => 'Geplande routes zijn niet definitief.',
        'no_route' => 'Nog geen routegegevens.',
    ],

    'stats' => [
        'planned' => 'Gepland',
        'walked' => 'Gelopen',
        'km' => ':km km',
        'countries' => 'Landen',
    ],
    'live' => [
        'title' => 'Live locatie',
        'heading' => 'Waar is Coen nu?',
        'lead_public' => 'Voor de veiligheid loopt de publieke locatie :days dagen achter. Familie kan live meekijken.',
        'lead_private' => 'Je bent ingelogd en ziet de laatst ontvangen locatie.',
        'last_location' => 'Laatste locatie',
        'recorded' => 'Vastgelegd',
        'received' => 'Ontvangen door de website',
        'public_from' => 'Publiek vanaf',
        'live_badge' => 'Live',
        'ago' => 'Laatste locatie ontvangen :time',
        'stale' => 'Dit is geen live locatie: de laatste update is meer dan een uur oud.',
        'unavailable' => 'Nog geen locatiegegevens beschikbaar.',
        'family' => 'Inloggen voor familie',
    ],

    'login' => [
        'title' => 'Inloggen',
        'lead' => 'Voor familie en vrienden met een account.',
        'email' => 'E-mail',
        'password' => 'Wachtwoord',
        'remember' => 'Onthoud mij',
        'submit' => 'Inloggen',
        'failed' => 'Deze gegevens kloppen niet.',
        'logout' => 'Uitloggen',
        'logged_in_as' => 'Ingelogd als :name',
    ],

    'statistics' => [
        'days' => 'Dagen onderweg',
        'walking_days' => 'Wandeldagen',
        'rest_days' => 'Rustdagen',
        'average' => 'Gemiddeld per wandeldag',
        'hours' => 'Wandeluren',
        'countries' => 'Landen gelopen',
    ],

    'equipment' => [
        'hand' => 'alles wat ik meesjouw',
        'title' => 'Uitrusting',
        'lead' => 'Wat ik meeneem, waarom ik het koos en hoe het bevalt.',
        'specs' => 'Specificaties',
        'back' => 'Alle uitrusting',
        'read_more' => 'Lees meer',
        'not_translated' => 'Deze pagina is nog niet in het Nederlands beschikbaar. Je leest de Engelse versie.',
        'empty' => 'De uitrustingslijst wordt nog samengesteld.',
    ],

    'media' => [
        'title' => 'Galerij',
        'lead' => 'Beelden van de voorbereiding en van onderweg.',
        'photos' => 'Foto’s',
        'videos' => 'Video’s',
        'all' => 'Alles',
        'youtube' => 'Op YouTube',
        'from_article' => 'Uit: :title',
        'more' => 'Oudere tonen',
        'sensitive_label' => 'Gevoelige inhoud',
        'sensitive_text' => 'Deze afbeelding kan als heftig ervaren worden (bijvoorbeeld een verwonding).',
        'sensitive_show' => 'Toch tonen',
        'open' => 'Openen',
        'play' => 'Video afspelen',
        'previous' => 'Vorige',
        'next' => 'Volgende',
        'close' => 'Sluiten',
        'empty' => 'Nog geen foto’s of video’s.',
    ],

    'day_type' => [
        'walk' => 'Wandeldag',
        'rest' => 'Rustdag',
        'transport' => 'Transport',
    ],

    'overnight' => [
        'wild_camping' => 'Wildkamperen',
        'campsite' => 'Camping',
        'hotel' => 'Hotel',
        'hostel' => 'Hostel',
        'host' => 'Bij een gastheer',
        'other' => 'Anders',
    ],

    'event_type' => [
        'border_crossing' => 'Grensovergang',
        'milestone' => 'Mijlpaal',
        'rest_day' => 'Rustdag',
        'meeting' => 'Ontmoeting',
        'special_walk' => 'Bijzondere wandeling',
        'other' => 'Anders',
    ],

    'gear_category' => [
        'shelter' => 'Onderdak',
        'sleep' => 'Slapen',
        'pack' => 'Rugzak',
        'clothing' => 'Kleding',
        'footwear' => 'Schoenen',
        'cooking' => 'Koken',
        'water' => 'Water',
        'electronics' => 'Elektronica',
        'navigation' => 'Navigatie & communicatie',
        'safety' => 'Veiligheid & EHBO',
        'hygiene' => 'Hygiëne',
        'other' => 'Overig',
    ],

    'day_name' => 'Dag :number',

    'stories' => [
        'lead' => 'Alles wat ik over de tocht schrijf: de voorbereiding en de reis zelf.',
    ],

    'errors' => [
        'not_found_title' => 'Verkeerde afslag',
        'not_found_hand' => 'oeps, dit pad loopt dood!',
        'not_found_lead' => 'Deze pagina bestaat niet (meer). Misschien is de route veranderd, of zit er een tikfout in de link. Terug naar bekend terrein?',
        'back_home' => 'Terug naar huis',
    ],

    'status_block' => [
        'country' => 'Huidig land',
        'live' => 'Live',
        'to_hanoi' => 'Hemelsbreed naar Hanoi',
        'walking' => 'onderweg',
        'resting' => 'rustdag',
        'walked_km' => 'Gelopen',
        'days' => 'Dagen onderweg',
        'as_of' => 'Stand van :date',
    ],

    'day_log' => [
        'title' => 'Dag voor dag',
        'hand' => 'mijn logboek',
    ],

    'story' => [
        'note' => 'nieuw verhaal!',
        'sticker' => 'lees het hier',
        'walked' => ':km km gelopen',
        'km_label' => 'km gelopen',
        'progress' => ':percent% van de weg naar Hanoi',
        'greetings' => 'groeten uit :country',
        'from' => 'Van',
        'to' => 'Naar',
        'label_day' => 'Dag',
        'label_country' => 'Land',
        'label_date' => 'Datum',
        'label_walked' => 'Gelopen',
        'home' => 'nog thuis',
        'stats_today' => 'Vandaag',
        'stats_total' => 'Tot nu toe',
        'after_days' => 'na :days dag|na :days dagen',
        'km_today' => 'km vandaag',
        'hours_walked' => 'uur gelopen',
        'crow_today' => 'km hemelsbreed vandaag',
        'crow_home' => 'km hemelsbreed van :home',
        'crow_hanoi' => 'km hemelsbreed tot :destination',
        'days_on_road' => 'dagen onderweg',
        'countries' => 'landen',
        'tent_nights' => 'nachten in de tent',
        'of_the_way' => 'van de weg naar Hanoi',
        'stats_note' => 'zo ver ben ik!',
        'stats_sticker' => 'volg de reis',
    ],

    'back_to_top' => 'Naar boven',
    'coming_soon' => [
        'title' => 'Er komt iets aan...',
        'hand' => 'de veters worden gestrikt!',
        'lead' => 'Hier deel ik straks mijn wandeltocht van Nederland naar Hanoi: de route, de verhalen en de foto’s. Bijna klaar, kom snel terug!',
    ],

    'footer' => [
        'note' => 'Een wandeltocht van Nederland naar Hanoi.',
        'hand' => 'tot ziens onderweg!',
        'made_by' => 'Gemaakt door',
        'sitemap' => 'Sitemap',
        'cookies' => 'Cookies',
    ],

    'social' => [
        'title' => 'Volg de reis',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'youtube' => 'YouTube',
    ],

    'cookies' => [
        'title' => 'Een koekje voor onderweg?',
        'text' => 'Deze website gebruikt cookies om te zien hoe vaak verhalen gelezen worden en wat je leuk vindt. Daarmee kan ik onderweg betere verhalen schrijven. Geen advertenties, er wordt niets verkocht.',
        'accept' => 'Cookies accepteren',
        'decline' => 'Alleen noodzakelijke',
    ],
];
