<?php

namespace App\Filament\Pages;

use App\Services\ImageProcessor;
use App\Support\MediaStorage;
use App\Support\Settings as SiteSettings;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Log;
use UnitEnum;

class Settings extends Page
{
    protected string $view = 'filament.pages.site-texts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 99;

    protected static ?string $navigationLabel = 'Instellingen';

    protected static ?string $title = 'Instellingen';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(SiteSettings::all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Toegang tot de website')->schema([
                    Toggle::make('site_open')
                        ->label('Website is open'),
                ]),
                Section::make('Google Analytics')->schema([
                    Radio::make('analytics_mode')
                        ->label('Wanneer meten')
                        ->options([
                            'consent' => 'Eerst toestemming vragen (cookiemelding met "accepteren" en "weigeren"; zoals de wet het wil, maar weinig mensen zeggen ja)',
                            'notice' => 'Meteen meten, met een melding van 10 seconden om het uit te zetten (meer gegevens, maar juridisch niet waterdicht)',
                        ])
                        ->required()
                        ->helperText('De privacyverklaring past zich vanzelf aan. Bezoekers die al hebben gekozen, houden hun keuze.'),
                ]),
                Section::make('Homepagina')->schema([
                    DateTimePicker::make('departure_at')
                        ->label('Vertrekmoment')
                        ->helperText('Nederlandse tijd. De homepagina telt hiernaartoe af, tot je eerste reisdag zichtbaar is. Leeg = geen aftelklok.')
                        ->timezone('Europe/Amsterdam')
                        ->seconds(false)
                        ->native(false)
                        ->displayFormat('l j F Y, H:i'),
                    FileUpload::make('home_image')
                        ->label('Hoofdfoto')
                        ->helperText('Grote foto bovenaan de homepagina. Liggend werkt het best.')
                        ->image()
                        ->disk(MediaStorage::diskName())
                        ->imageResizeTargetWidth('2400')
                        ->imageResizeTargetHeight('2400')
                        ->imageResizeMode('contain')
                        ->imageResizeUpscale(false)
                        ->directory('site')
                        ->maxSize(8192),
                ]),
                Section::make('Foto\'s op pagina\'s')->columns(3)->schema([
                    self::photo('about_image', 'Foto op de pagina "Over"', 'Een foto van jezelf.'),
                    self::photo('gear_image', 'Foto op de pagina "Uitrusting"', 'Jij met je spullen.'),
                    self::photo('gear_cover_image', 'Standaard-omslagfoto bij uitrusting', 'Groot achter de titel van een uitrustingsstuk zonder eigen omslagfoto.'),
                ]),
                Section::make('Social media')
                    ->description('Staan als icoontjes onderaan elke pagina en op de pagina "Over". Laat leeg om te verbergen.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('facebook_url')->label('Facebook')->url()->placeholder('https://facebook.com/...'),
                        TextInput::make('instagram_url')->label('Instagram')->url()->placeholder('https://instagram.com/...'),
                        TextInput::make('youtube_url')->label('YouTube')->url()->placeholder('https://youtube.com/@...'),
                    ]),
                Section::make('Steun mijn reis')
                    ->description('Link naar je Ko-fi-pagina (of een andere betaallink). Staat als knop onderaan elke pagina, onder je verhalen en op de pagina "Over". Laat leeg om te verbergen.')
                    ->schema([
                        TextInput::make('support_url')->label('Link')->url()->placeholder('https://ko-fi.com/...'),
                    ]),
                Section::make('Privacy van je locatie')->columns(2)->schema([
                    Select::make('public_tracking_delay_hours')
                        ->label('Bezoekers zien je locatie van')
                        ->options([0 => 'Nu (geen vertraging)', 168 => '1 week geleden', 336 => '2 weken geleden', 504 => '3 weken geleden', 720 => '1 maand geleden'])
                        ->required()
                        ->helperText('Familie (ingelogd) ziet je locatie altijd live.'),
                ]),
            ]);
    }

    private static function photo(string $name, string $label, string $hint): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->helperText($hint)
            ->image()
            ->disk(MediaStorage::diskName())
            ->imageResizeTargetWidth('1600')
            ->imageResizeTargetHeight('1600')
            ->imageResizeMode('contain')
            ->imageResizeUpscale(false)
            ->directory('site')
            ->maxSize(8192);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        if (! $state['home_image']) {
            $state['home_image_variants'] = null;
        } elseif ($state['home_image'] !== SiteSettings::get('home_image')) {
            app(ImageProcessor::class)->process($state['home_image']); // re-encode, strip EXIF/GPS
            $state['home_image_variants'] = app(ImageProcessor::class)->variants($state['home_image']);
        }

        // New page photos: re-encoded without EXIF/GPS, like every upload.
        foreach (['about_image', 'gear_image', 'gear_cover_image'] as $photo) {
            if ($state[$photo] && $state[$photo] !== SiteSettings::get($photo)) {
                app(ImageProcessor::class)->process($state[$photo]);
            }
        }

        SiteSettings::set($state);
        Log::info('Settings changed', ['user' => auth()->id(), 'settings' => $state]);

        Notification::make()->success()->title('Instellingen opgeslagen')->send();
    }
}
