<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Content';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->helperText('For your reference and image alt text.'),
            Forms\Components\TextInput::make('link')->placeholder('/product/... or /category/...'),
            Forms\Components\FileUpload::make('image')->label('Desktop image (1600×560)')->image()->directory('banners')->required()->maxSize(3072)->columnSpanFull(),
            Forms\Components\FileUpload::make('mobile_image')->label('Mobile image (optional, 800×600)')->image()->directory('banners')->maxSize(2048)->columnSpanFull(),
            Forms\Components\TextInput::make('sort_order')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->default(true)->inline(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('image')->height(60)->width(170),
                Tables\Columns\TextColumn::make('title')->placeholder('—'),
                Tables\Columns\TextColumn::make('link')->placeholder('—'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageBanners::route('/')];
    }
}
