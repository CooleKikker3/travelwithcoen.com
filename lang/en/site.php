<?php

return [
    'name' => 'Travel with Coen',
    'tagline' => 'Walking from the Netherlands to Hanoi',
    // Browser title on every page: :site = the name above, :page = the page title.
    'title_format' => ':site | :page',
    'departure' => 'late June 2027',
    'description' => 'Coen walks from the Netherlands to Hanoi, Vietnam: mostly on foot, over land, with a light backpack and a tent.',

    // Search engine descriptions per page (about 120-155 characters).
    'meta' => [
        'home' => 'From :departure Coen walks from Lisse in the Netherlands to Hanoi, Vietnam, on foot and over land. Follow the route, the stories and the photos.',
        'journey' => 'The route from the Netherlands to Hanoi, country by country: the map, the plan, the kilometres walked so far and a day-by-day log from the road.',
        'stories' => 'All stories about the walk to Hanoi: the preparation, the training and, once on the road, diary stories from every country along the way.',
        'equipment' => 'What Coen carries on his walk to Hanoi, from tent to backpack: why he chose it and how it holds up on the road.',
        'gallery' => 'Photos and videos from the walk from the Netherlands to Hanoi: from the preparation to the best places and moments along the way.',
        'about' => 'Who is Coen and why walk from Lisse to Hanoi? About the idea behind the journey, the planning and how you can follow along.',
        'live' => 'Where is Coen now? His last known location on the walk to Hanoi, on the map. For visitors it is shown :days days later.',
        'country' => ':country on the walk from Lisse to Hanoi: :status. The route, the map and the stories from this country.',
        'faq' => 'Answers to what people ask Coen most about his walk from Lisse to Hanoi.',
        'privacy' => 'How Travel with Coen handles your data: which cookies the website uses, what is measured with your permission and what your rights are.',
    ],

    // RSS feed with the latest stories.
    'feed' => [
        'title' => 'Travel with Coen: stories',
    ],

    // Privacy statement. DRAFT, written by Claude from what the website does technically: to be checked by Coen.
    'faq' => [
        'title' => 'Frequently asked questions',
        'lead' => 'What people ask me most about this walk, with the answers.',
        'empty' => 'The questions I get asked most will appear here soon.',
        'more' => 'Is your question not here? Feel free to send me a message.',
    ],

    'privacy' => [
        'title' => 'Privacy',
        'lead' => 'What this website keeps about you, why, and what you can choose yourself.',
        'updated' => 'Last updated: :date',
        'analytics_short_consent' => 'More detailed measuring (Google Analytics) only happens if you say "yes" to that yourself.',
        'analytics_short_notice' => 'I also use Google Analytics to see what is read; you can switch that off with one click.',
        'analytics_consent' => '## Google Analytics, only if you agree
I enjoy seeing how many people read along and which stories they like best, and it helps me write better ones. For this I use Google Analytics, but only if you click ":accept" in the cookie notice. Google then sets cookies (starting with `_ga`) and sees, for example, which pages you view, roughly for how long, on what kind of device and from which country. I only see totals, not who you are.

If you click ":decline", Google Analytics is not loaded at all and you miss nothing: the whole site works just the same. Your choice is remembered in your own browser. Changed your mind? Click "Cookies" at the bottom of the page and choose again.',
        'analytics_notice' => '## Google Analytics, off with one click
I enjoy seeing how many people read along and which stories they like best, and it helps me write better ones. For this I use Google Analytics. It sets cookies (starting with `_ga`) and sees, for example, which pages you view, roughly for how long, on what kind of device and from which country. I only see totals, not who you are. Google Analytics is set up so that Google does not use the data for its own purposes or for ads.

On your first visit you briefly see a notice about this. Rather not be measured? Click ":off" in that notice, or "Cookies" at the bottom of any page. Google Analytics is then no longer loaded and its cookies are removed; the whole site works just the same. Your choice is remembered in your own browser.',
        'body' => 'Thanks for reading along! On this website I share my walk from the Netherlands to Hanoi. I want you to be able to look around in peace, without being followed and without your data ending up elsewhere. Below you can read, in plain language, what happens when you visit this site.

## In short
- You can read and watch everything without an account and without filling in anything about yourself.
- I count visits without cookies and without remembering who you are. :analytics_short
- There are no ads on this site and I do not sell anything, data included.
- The maps show where I am. The website never asks for your location.

## Who I am
This website is mine, Coen\'s. I build it myself and I am responsible for what happens to the data that comes in through it. Do you have a question about your privacy? Send me a message through one of my social media; the links are at the bottom of every page.

## What is always needed
To work properly, the website uses a few small files in your browser (cookies). They are needed and do not require your permission:
- a session cookie, so the site knows that pages you open one after another belong to the same visit;
- a security cookie, which prevents others from sending forms on your behalf;
- a language cookie, only when you choose Dutch or English yourself, so you land in the right language next time.

I keep track of how often a story is read. It counts once per visit and nothing about you is stored: only the number goes up. If you click a link in one of my Instagram stories, I count that too, with only the story, the language and the time.

I also count visits to the whole site: per day, per page, what kind of website you came from (for example Google or Instagram) and whether you use a phone or a computer and which country you are in (Cloudflare derives that from your IP address). Only totals are kept, no IP address and nothing else that could identify you. No extra cookie is needed for this: the session cookie above only makes a visit of several pages count as one visit.

Like almost every web server, this one keeps a technical log, including your IP address and which page you requested. I only use it to track down problems and misuse, and it is deleted automatically after a while.

:analytics

## Services of others
For a few things I use services of other companies. When your browser fetches something from them, they see your IP address, just like with any other website:
- **Cloudflare** keeps the site fast and safe, and stores my photos and videos;
- **Bunny Fonts** provides the fonts;
- **NASA**, **Esri** and **OpenFreeMap** provide the imagery and place names on the maps;
- **YouTube** shows my videos, but only once you click play yourself, and through the privacy-friendly version (youtube-nocookie.com).

## Family and friends with an account
A few people close to me have an account, so they can follow my location live. For them I only store a name, an email address and an encrypted password, and when they are logged in also how often they visit the site and when they last did. If you want your account removed, just let me know.

## Your rights
You can always ask me which data I have about you, and ask me to correct or delete it. I am happy to help. If you feel I do not handle your data properly, you can file a complaint with the Dutch Data Protection Authority (Autoriteit Persoonsgegevens).

## When something changes
If something about the website changes so that this explanation is no longer right, I will update it. At the bottom you can see when that last happened.',
    ],
    'skip' => 'Skip to content',
    'menu' => 'Menu',
    'language' => 'Language',

    'nav' => [
        'stories' => 'Stories',
        'home' => 'Home',
        'journey' => 'Journey',
        'about' => 'About',
        'live' => 'Live',
        'equipment' => 'Gear',
        'media' => 'Gallery',
        'faq' => 'FAQ',
    ],

    'home' => [
        'hand_note' => 'yes, on foot!',
        // Description of the home photo for screen readers and search engines; empty = decorative.
        'image_alt' => '',
        'eyebrow' => 'The Netherlands → Hanoi, on foot',
        'title' => 'Walking from the Netherlands to Hanoi',
        'lead' => 'On :departure I set off east from the Netherlands to Hanoi, Vietnam: walking as much as possible and always over land, with a tent on my back.',
        'cta_preparation' => 'Road to Hanoi',
        'cta_about' => 'Why I’m doing this',
        'facts' => [
            'departure' => 'Departure',
            'duration' => 'Expected duration',
            'duration_value' => '16–20 months',
            'daily' => 'Base distance',
            'daily_value' => '~25 km a day',
            'pack' => 'Target base weight',
            'pack_value' => '8–10 kg',
        ],
        'photos_title' => 'Latest from the gallery',
        'photos_hand' => 'snapshots from the road',
        'video_title' => 'Latest video',
        'direction_title' => 'The rough plan',
        'direction_hand' => 'more or less...',
        'direction' => "Netherlands\nGermany\nEastern Europe / Balkans\nTurkey\nIran / Central Asia\nChina\nVietnam\nHanoi",
        'news_title' => 'Latest news',
        'news_hand' => 'fresh from the trail!',
        'all_updates' => 'All updates',
        'empty' => 'Nothing published yet. The first stories are on their way.',
        'map_hand' => 'follow along!',
        'last_seen' => 'Last seen :date',
        'map_title' => 'The route',
    ],

    'journey' => [
        'title' => 'The journey',
        'lead' => 'Every country on the way gets its own page, with the route, the kilometres and the stories.',
        'overview' => 'The whole journey',
        'timeline' => 'Country by country',
        'stories_title' => 'Stories',
        'all_stories' => 'All stories',
        'empty' => 'No countries added yet.',
        'stories' => '{0} No stories yet|{1} 1 story|[2,*] :count stories',
    ],

    'country' => [
        'back' => 'All countries',
        'story' => 'My story',
        'articles' => 'Stories from :country',
        'no_story' => 'I haven’t written about this country yet.',
    ],

    'articles' => [
        'read_more' => 'Read more',
        'not_translated' => 'This story is not yet available in English. You are reading the Dutch version.',
        'published' => 'Published :date',
        'country' => 'Country',
        'tags' => 'Tags',
        'back' => 'Back to all stories',
        'empty' => 'No articles yet.',
        'all_tags' => 'All',
        'tagged' => 'Tagged “:tag”',
        'guide' => 'reading guide',
        'reading_time' => ':minutes min read',
        'views' => 'read :count time|read :count times',
        'photos' => ':count photo|:count photos',
        'day' => ':day of the walk',
        'preview' => 'Preview: this is how visitors will see this story once it is published. This link works for 7 days.',
    ],

    'preparation' => [
        'title' => 'Road to Hanoi',
        'lead' => 'Everything that happens before departure: planning, training, gear, visas and the first nights outside.',
    ],

    'about' => [
        'hand' => "hi, I'm Coen!",
        'title' => 'About the project',
        'lead' => 'Why walk from the Netherlands to Hanoi?',
        'body' => "I’m Coen, from Lisse in the Netherlands. From :departure I walk from my front door to Hanoi, Vietnam: as much as possible on foot and over land, using transport only when a border, visa, safety or geography really requires it.\n\nIt isn’t about ticking off tourist sights. I want countryside, nature, quiet roads, dirt tracks and small villages. I camp a lot, cook for myself and keep the trip as cheap as it can be without making it unsafe.\n\nI’ve walked the Nijmegen Four Days Marches and finished an 80 km Kennedymars — and learned from my knees afterwards that walking far is one thing, and walking far day after day is another. That’s what the preparation is for.\n\nThis website is the home of the project: preparation first, then the journey itself, and afterwards the complete archive of the walk.",
        'uncertain' => 'Route, countries, distances and dates are plans, not promises. Where something is uncertain, this site says so.',
        'faq_title' => 'Any questions?',
        'faq_text' => 'Read the answers to what people ask me most.',
    ],

    'map' => [
        'exit' => 'Crossed the border',
        'zoom_hint' => 'Use Ctrl + scroll to zoom',
        'delay_note' => 'My location runs :days days behind, for my safety.',
        'pieces_title' => 'The plan, piece by piece',
        'legend' => 'Legend',
        'open' => 'Still to be planned',
        'position' => 'Latest location',
        'delay' => ':days days delay',
        'endpoints' => 'Start & finish',
        'label' => 'Map of the route',
        'planned' => 'Planned route',
        'rough' => 'Rough route (approximate)',
        'actual' => 'Walked route',
        'planned_note' => 'Planned routes are not final.',
        'no_route' => 'No route data yet.',
    ],

    'stats' => [
        'planned' => 'Planned',
        'walked' => 'Walked',
        'km' => ':km km',
        'countries' => 'Countries',
    ],
    'live' => [
        'title' => 'Live location',
        'heading' => 'Where is Coen now?',
        'lead_public' => 'For safety, the public location runs :days days behind. Family can follow along live.',
        'lead_private' => 'You are logged in and see the latest received location.',
        'last_location' => 'Last location',
        'recorded' => 'Recorded',
        'received' => 'Received by the website',
        'public_from' => 'Public from',
        'live_badge' => 'Live',
        'ago' => 'Last location received :time',
        'stale' => 'This is not a live location: the last update is more than an hour old.',
        'unavailable' => 'No location data available yet.',
        'family' => 'Family login',
    ],

    'login' => [
        'title' => 'Log in',
        'lead' => 'For family and friends with an account.',
        'email' => 'Email',
        'password' => 'Password',
        'remember' => 'Remember me',
        'submit' => 'Log in',
        'failed' => 'These details are incorrect.',
        'logout' => 'Log out',
        'logged_in_as' => 'Logged in as :name',
    ],

    'statistics' => [
        'days' => 'Days on the road',
        'walking_days' => 'Walking days',
        'rest_days' => 'Rest days',
        'average' => 'Average per walking day',
        'hours' => 'Walking hours',
        'countries' => 'Countries walked',
    ],

    'equipment' => [
        'hand' => 'everything I carry',
        'title' => 'Gear',
        'lead' => 'What I carry, why I chose it, and how it holds up.',
        'specs' => 'Specifications',
        'back' => 'All gear',
        'stars' => ':rating out of 5 stars',
        'reviews_title' => 'How is it holding up?',
        'reviews_hand' => 'updates from the road',
        'average' => 'average over the whole journey',
        'reviews_count' => ':count update|:count updates',
        'replaced' => 'Replaced',
        'replaced_on' => 'Replaced on :date.',
        'replaced_by' => 'Now I use:',
        'read_more' => 'Read more',
        'not_translated' => 'This page is not yet available in English. You are reading the Dutch version.',
        'empty' => 'The gear list is still being put together.',
    ],

    'media' => [
        'title' => 'Gallery',
        'lead' => 'Pictures and films from the preparation and the road.',
        'photos' => 'Photos',
        'videos' => 'Videos',
        'all' => 'All',
        'youtube' => 'On YouTube',
        'from_article' => 'From: :title',
        'more' => 'Show older',
        'sensitive_label' => 'Sensitive content',
        'sensitive_text' => 'This image may be upsetting to some viewers (for example an injury).',
        'sensitive_show' => 'Show anyway',
        'open' => 'Open',
        'play' => 'Play video',
        'previous' => 'Previous',
        'next' => 'Next',
        'close' => 'Close',
        'empty' => 'No photos or videos yet.',
    ],

    'day_type' => [
        'walk' => 'Walking day',
        'rest' => 'Rest day',
        'transport' => 'Transport',
    ],

    'overnight' => [
        'wild_camping' => 'Wild camping',
        'campsite' => 'Campsite',
        'hotel' => 'Hotel',
        'hostel' => 'Hostel',
        'host' => 'With a host',
        'other' => 'Other',
    ],

    'event_type' => [
        'border_crossing' => 'Border crossing',
        'milestone' => 'Milestone',
        'rest_day' => 'Rest day',
        'meeting' => 'Encounter',
        'special_walk' => 'Special walk',
        'other' => 'Other',
    ],

    'gear_category' => [
        'shelter' => 'Shelter',
        'sleep' => 'Sleep system',
        'pack' => 'Backpack',
        'clothing' => 'Clothing',
        'footwear' => 'Footwear',
        'cooking' => 'Cooking',
        'water' => 'Water',
        'electronics' => 'Electronics',
        'navigation' => 'Navigation & communication',
        'safety' => 'Safety & first aid',
        'hygiene' => 'Hygiene',
        'other' => 'Other',
    ],

    'day_name' => 'Day :number',

    'stories' => [
        'lead' => 'Everything I write about the walk: the preparation and the journey itself.',
    ],

    'errors' => [
        'not_found_title' => 'Wrong turn',
        'not_found_hand' => 'oops, this path leads nowhere!',
        'not_found_lead' => 'This page does not exist (any more). Maybe the route changed, or the link has a typo. Back to familiar ground?',
        'back_home' => 'Back home',
    ],

    'countdown' => [
        'label' => 'Countdown',
        'hand' => 'until I walk out the door',
        'days' => 'days',
        'hours' => 'hours',
        'minutes' => 'minutes',
        'seconds' => 'seconds',
        'when' => 'Departure: :date',
        'done' => 'I have set off!',
        'done_delayed' => 'In 1 day you will be able to see here where I am walking.|In :count days you will be able to see here where I am walking.',
    ],

    'status_block' => [
        'country' => 'Current country',
        'live' => 'Live',
        'to_hanoi' => 'To Hanoi (as the crow flies)',
        'walking' => 'on the road',
        'resting' => 'rest day',
        'walked_km' => 'Walked',
        'days' => 'Days on the road',
        'as_of' => 'As of :date',
    ],

    'day_log' => [
        'title' => 'Day by day',
        'hand' => 'my logbook',
    ],

    'story' => [
        'note' => 'new story!',
        'sticker' => 'read it here',
        'walked' => ':km km walked',
        'km_label' => 'km walked',
        'progress' => ':percent% of the way to Hanoi',
        'greetings' => 'greetings from :country',
        'from' => 'From',
        'to' => 'To',
        'label_day' => 'Day',
        'label_country' => 'Country',
        'label_date' => 'Date',
        'label_walked' => 'Walked',
        'home' => 'still at home',
        'stats_today' => 'Today',
        'stats_total' => 'So far',
        'after_days' => 'after :days day|after :days days',
        'km_today' => 'km today',
        'hours_walked' => 'hours walked',
        'crow_today' => 'km as the crow flies today',
        'crow_home' => 'km as the crow flies from :home',
        'crow_hanoi' => 'km as the crow flies to :destination',
        'days_on_road' => 'days on the road',
        'countries' => 'countries',
        'tent_nights' => 'nights in the tent',
        'of_the_way' => 'of the way to Hanoi',
        'stats_note' => 'this far already!',
        'stats_sticker' => 'follow the walk',
    ],

    'back_to_top' => 'Back to top',
    'coming_soon' => [
        'title' => 'Something is coming...',
        'hand' => 'lacing up my boots!',
        'lead' => 'This is where I will share my walk from the Netherlands to Hanoi: the route, the stories and the photos. Almost ready, come back soon!',
    ],

    'footer' => [
        'note' => 'A walk from the Netherlands to Hanoi.',
        'hand' => 'see you on the road!',
        'made_by' => 'Made by',
        'sitemap' => 'Sitemap',
        'cookies' => 'Cookies',
    ],

    'support' => [
        'title' => 'Support my journey',
        'text' => 'A cup of coffee really helps me along: a warm meal after a long day, a night at a campsite with a shower, or simply a coffee in a village where I catch my breath. Every bit brings me a little closer to Hanoi.',
        'button' => 'Buy me a coffee',
        'hand' => 'thank you!',
    ],

    'social' => [
        'title' => 'Follow along',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'youtube' => 'YouTube',
    ],

    'cookies' => [
        'title' => 'A cookie for the road?',
        'text' => 'This website uses cookies to see how often stories are read and what you enjoy. That helps me write better stories along the way. No ads, nothing is sold.',
        'accept' => 'Accept cookies',
        'decline' => 'Only necessary cookies',
        'notice' => 'I use Google Analytics to see what is read, so I can write better stories along the way. No ads, nothing is sold.',
        'notice_off_text' => 'You are not measured by Google Analytics.',
        'ok' => 'Fine',
        'off' => 'Switch off',
        'on' => 'Switch back on',
    ],
];
