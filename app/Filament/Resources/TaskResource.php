<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskResource\Pages;
use App\Models\Task;
use App\Models\Label;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TextArea;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;
    protected static ?string $navigationGroup = 'Werkzaamheden';
    protected static ?string $navigationLabel = 'Taken';

    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('team_id', Auth::user()->currentTeam->id);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                FileUpload::make('images')
                    ->label('Task Images')
                    ->multiple()
                    ->image()
                    ->directory('task-images')
                    ->maxSize(2024) // in KB, optional
                    ->imagePreviewHeight('250')
                    ->nullable(),

                TextArea::make('description')
                    ->rows(4)
                    ->maxLength(65535),

                Select::make('label_id')
                    ->label('Label')
                    ->options(function () {
                        return Label::where('team_id', Auth::user()->currentTeam->id)
                            ->pluck('name', 'id');
                    })
                    ->searchable()
                    ->nullable(),

                Select::make('assigned_user_id')
                    ->label('Assign to')
                    ->options(function () {
                        return Auth::user()->currentTeam->allUsers()->pluck('name', 'id');
                    })
                    ->searchable()
                    ->nullable(),

                Select::make('priority')
                    ->options([
                        'low' => 'Low',
                        'medium' => 'Medium',
                        'high' => 'High',
                    ])
                    ->default('medium'),

                Select::make('status')
                    ->options([
                        'todo' => 'To Do',
                        'in_progress' => 'In Progress',
                        'done' => 'Done',
                    ])
                    ->default('todo'),

                TextInput::make('expected_hours')
                    ->numeric()
                    ->minValue(0)
                    ->label('Expected Hours')
                    ->helperText('Estimate hours to complete'),

                Hidden::make('team_id')
                    ->default(fn() => Auth::user()->currentTeam->id)
                    ->dehydrated()
                    ->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('assignedUser.name')->label('Assigned To')->sortable(),
                Tables\Columns\BadgeColumn::make('priority')
                    ->colors([
                        'danger' => 'low',
                        'primary' => 'medium',
                        'success' => 'high',
                    ])
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'todo',
                        'primary' => 'in_progress',
                        'success' => 'done',
                    ])
                    ->sortable(),
                Tables\Columns\TextColumn::make('expected_hours')->label('Hours')->sortable(),
                Tables\Columns\TextColumn::make('label.name')->label('Label'),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTasks::route('/'),
            'create' => Pages\CreateTask::route('/create'),
            'edit' => Pages\EditTask::route('/{record}/edit'),
        ];
    }
}
