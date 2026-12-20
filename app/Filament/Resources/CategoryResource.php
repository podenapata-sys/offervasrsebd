<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make([
                Forms\Components\TextInput::make('name')->required()->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, Forms\Set $set, ?Category $record) => $record?->exists ? null : $set('slug', Str::slug($state))),
                Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
                Forms\Components\Select::make('parent_id')->label('Parent category')->relationship('parent', 'name')->searchable()->preload(),
                Forms\Components\FileUpload::make('image')->image()->directory('categories')->maxSize(2048),
                Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower shows first.'),
                Forms\Components\Toggle::make('show_in_menu')->default(true),
                Forms\Components\Toggle::make('is_active')->label('Visible')->default(true),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->circular()->defaultImageUrl(asset('images/placeholder.svg')),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->description(fn (Category $c) => $c->parent?->name),
                Tables\Columns\TextColumn::make('products_count')->counts('products')->label('Products')->sortable(),
                Tables\Columns\ToggleColumn::make('show_in_menu')->label('In menu'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Visible'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('show_in_menu'),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCategories::route('/')];
    }
}
