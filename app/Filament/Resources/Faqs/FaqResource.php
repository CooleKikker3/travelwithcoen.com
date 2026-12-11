<?php

namespace App\Filament\Resources\Faqs;

use App\Filament\Blocks\FaqImageBlock;
use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Support\TranslatableTabs;
use App\Filament\Support\ViewOnSite;
use App\Models\Faq;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** The questions on the FAQ page: drag to change the order. */
class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Inhoud';

    protected static ?string $modelLabel = 'vraag';

    protected static ?string $pluralModelLabel = 'Veelgestelde vragen';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Vraag en antwoord')
                    ->description('Nederlands is verplicht; de Engelse vertaling komt vanzelf langs op "Vertalingen".')
                    ->columnSpan(2)
                    ->schema([
                        TranslatableTabs::make(fn (string $locale, bool $isDefault) => [
                            TextInput::make("question.{$locale}")->label('Vraag')->required($isDefault)->maxLength(200),
                            RichEditor::make("answer.{$locale}")->label('Antwoord')
                                ->helperText('Foto\'s zet je erin met het blok "Afbeelding met bijschrift" (werkbalk, blokken-icoon).')
                                ->customBlocks([FaqImageBlock::class])
                                ->fileAttachments(false)
                                ->required($isDefault),
                        ], main: 'nl'),
                    ]),
                Section::make('Details')
                    ->columnSpan(1)
                    ->schema([
                        Toggle::make('is_public')->label('Tonen op de website')->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('question')->label('Vraag')->state(fn (Faq $record) => $record->translate('question', 'nl'))->wrap(),
                IconColumn::make('english')->label('EN')->state(fn (Faq $record) => filled($record->translate('question', 'en', fallback: false)))->boolean(),
                IconColumn::make('is_public')->label('Openbaar')->boolean(),
            ])
            ->recordActions([ViewOnSite::record(), EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'edit' => EditFaq::route('/{record}/edit'),
        ];
    }
}
