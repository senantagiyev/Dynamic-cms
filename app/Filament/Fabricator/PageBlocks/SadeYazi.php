<?php

namespace App\Filament\Fabricator\PageBlocks;

use Filament\Forms\Components\Builder\Block;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

class SadeYazi extends PageBlock
{
     public static function getBlockSchema(): Block
    {
        return Block::make('sade-yazi')
            ->schema([
                Translate::make()
                ->label('Mətn sahələri')
                ->locales(['az','en','ru'])
                ->schema([

                    RichEditor::make('content')
                        ->label('Məzmun')
                        ->minLength(50)
                        ->toolbarButtons([
                            'bold','italic','underline','strike',
                            'bulletList','orderedList',
                            'blockquote','codeBlock','h2','h3','undo','redo',
                        ])
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
            ]);
    }
    public static function mutateData(array $data): array
    {
        return $data;
    }
}