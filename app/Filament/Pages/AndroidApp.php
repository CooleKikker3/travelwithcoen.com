<?php

namespace App\Filament\Pages;

use App\Models\AppToken;
use App\Support\MediaStorage;
use App\Support\Settings;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use UnitEnum;

/**
 * The Android app for on the road (mobile/): download link, a new version (the app sees it and offers the
 * update) and the phones that are signed in.
 */
class AndroidApp extends Page
{
    protected string $view = 'filament.pages.android-app';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 97;

    protected static ?string $navigationLabel = 'Android-app';

    protected static ?string $title = 'Android-app';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['version' => null, 'code' => (int) Settings::get('app_version_code') + 1]);
    }

    public function downloadUrl(): ?string
    {
        return ($path = Settings::get('app_apk')) ? MediaStorage::url($path) : null;
    }

    /** @return Collection<int, AppToken> */
    public function phones(): Collection
    {
        return AppToken::with('user')->latest('last_used_at')->get();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Nieuwe versie uploaden')
                    ->description('De app ziet de nieuwe versie zodra hij signaal heeft en biedt de update aan.')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        FileUpload::make('apk')->label('APK-bestand')
                            ->disk(MediaStorage::diskName())
                            ->directory('app')
                            ->acceptedFileTypes(['application/vnd.android.package-archive', 'application/octet-stream', 'application/zip'])
                            ->preserveFilenames(false)
                            ->maxSize(102400)
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('version')->label('Versie')->placeholder('bijv. 1.0.1')->required()->regex('/^\d+\.\d+\.\d+$/'),
                        TextInput::make('code')->label('Versienummer (versionCode)')->numeric()->integer()->minValue(1)->required()
                            ->helperText('Moet hoger zijn dan de vorige; staat in mobile/android/app/build.gradle.'),
                        Textarea::make('notes')->label('Wat is er nieuw (optioneel)')->rows(2)->maxLength(500)->columnSpanFull(),
                    ]),
            ]);
    }

    public function release(): void
    {
        $state = $this->form->getState();
        Settings::set([
            'app_apk' => is_array($state['apk']) ? array_values($state['apk'])[0] : $state['apk'],
            'app_version' => $state['version'],
            'app_version_code' => (int) $state['code'],
            'app_notes' => $state['notes'] ?? null,
        ]);
        Log::info('Android app released', ['version' => $state['version'], 'code' => $state['code'], 'user' => auth()->id()]);

        $this->form->fill(['version' => null, 'code' => (int) $state['code'] + 1]);
        Notification::make()->success()->title('Versie '.$state['version'].' staat klaar')->send();
    }

    public function signOut(int $id): void
    {
        AppToken::whereKey($id)->delete();
        Notification::make()->success()->title('Telefoon uitgelogd')->send();
    }
}
