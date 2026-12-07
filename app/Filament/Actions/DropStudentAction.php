<?php

namespace App\Filament\Actions;

use App\Models\Enrollment;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;

class DropStudentAction
{
    /**
     * Drop action for a single Enrollment record inside a RelationManager table.
     */
    public static function forEnrollment(): Action
    {
        return Action::make('drop_student')
            ->label('Drop Student')
            ->icon('heroicon-o-user-minus')
            ->color('danger')
            ->visible(fn (Enrollment $record): bool => ! $record->isDropped())
            ->modalHeading(fn (Enrollment $record): string => 'Drop ' . ($record->user?->name ?? 'Student') . ' from ' . ($record->course?->title ?? 'Course'))
            ->modalDescription('Dropping a student retains their academic history and displays your instructor comments on their report.')
            ->modalSubmitActionLabel('Confirm Drop Student')
            ->form([
                DatePicker::make('dropped_date')
                    ->label('Date Dropped')
                    ->default(fn (): string => now()->toDateString())
                    ->format('Y-m-d')
                    ->required(),
                Textarea::make('drop_reason')
                    ->label('Instructor Comments / Reason for Dropping Student')
                    ->placeholder('Explain why the student was dropped from this course or cohort...')
                    ->rows(3)
                    ->maxLength(2000)
                    ->required(),
            ])
            ->action(function (Enrollment $record, array $data): void {
                $record->markAsDropped(
                    auth()->user(),
                    (string) ($data['drop_reason'] ?? ''),
                    $data['dropped_date'] ?? null
                );

                Notification::make()
                    ->title(($record->user?->name ?? 'Student') . ' marked as dropped.')
                    ->body('Your drop date and instructor comments will appear on generated student & cohort reports.')
                    ->warning()
                    ->send();
            });
    }

    /**
     * Re-instate action for a dropped Enrollment record.
     */
    public static function reinstateForEnrollment(): Action
    {
        return Action::make('reinstate_student')
            ->label('Re-instate Student')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('success')
            ->visible(fn (Enrollment $record): bool => $record->isDropped())
            ->requiresConfirmation()
            ->modalHeading(fn (Enrollment $record): string => 'Re-instate ' . ($record->user?->name ?? 'Student') . '?')
            ->modalDescription('Clears the dropped status and comments so the enrollment returns to active/completed standing.')
            ->action(function (Enrollment $record): void {
                $record->reinstate();

                Notification::make()
                    ->title(($record->user?->name ?? 'Student') . ' re-instated.')
                    ->success()
                    ->send();
            });
    }

    /**
     * Drop action attached to Student rows (StudentResource tables) allowing selection of an active enrollment.
     */
    public static function forStudent(?Closure $allowedCourseIdsResolver = null): Action
    {
        return Action::make('drop_student')
            ->label('Drop Student from Course')
            ->icon('heroicon-o-user-minus')
            ->color('danger')
            ->visible(function (User $record) use ($allowedCourseIdsResolver): bool {
                $query = $record->enrollments()
                    ->whereNull('dropped_at')
                    ->where('status', '!=', Enrollment::ENROLLMENT_DROPPED);

                if ($allowedCourseIdsResolver !== null) {
                    $courseIds = (array) $allowedCourseIdsResolver();
                    if ($courseIds === []) {
                        return false;
                    }
                    $query->whereIn('course_id', $courseIds);
                }

                return $query->exists();
            })
            ->modalHeading(fn (User $record): string => "Drop {$record->name} from Course")
            ->modalDescription('Select the course/cohort to drop this student from and record your instructor comments.')
            ->modalSubmitActionLabel('Confirm Drop Student')
            ->form([
                Select::make('enrollment_id')
                    ->label('Course / Cohort Enrollment')
                    ->options(function (User $record) use ($allowedCourseIdsResolver): array {
                        $query = $record->enrollments()
                            ->with(['course', 'intake'])
                            ->whereNull('dropped_at')
                            ->where('status', '!=', Enrollment::ENROLLMENT_DROPPED);

                        if ($allowedCourseIdsResolver !== null) {
                            $query->whereIn('course_id', (array) $allowedCourseIdsResolver());
                        }

                        return $query->get()
                            ->mapWithKeys(function (Enrollment $e): array {
                                $label = ($e->course?->title ?? 'Course');
                                if ($e->intake?->name) {
                                    $label .= ' · ' . $e->intake->name;
                                }

                                return [$e->id => $label];
                            })
                            ->toArray();
                    })
                    ->required()
                    ->searchable(),

                DatePicker::make('dropped_date')
                    ->label('Date Dropped')
                    ->default(fn (): string => now()->toDateString())
                    ->format('Y-m-d')
                    ->required(),

                Textarea::make('drop_reason')
                    ->label('Instructor Comments / Reason for Dropping Student')
                    ->placeholder('Explain why the student was dropped from this course or cohort...')
                    ->rows(3)
                    ->maxLength(2000)
                    ->required(),
            ])
            ->action(function (User $record, array $data): void {
                $enrollment = $record->enrollments()->find((int) ($data['enrollment_id'] ?? 0));
                if (! $enrollment) {
                    return;
                }

                $enrollment->markAsDropped(
                    auth()->user(),
                    (string) ($data['drop_reason'] ?? ''),
                    $data['dropped_date'] ?? null
                );

                Notification::make()
                    ->title("{$record->name} dropped from " . ($enrollment->course?->title ?? 'course') . '.')
                    ->body('Instructor comments have been saved for academic reporting.')
                    ->warning()
                    ->send();
            });
    }
}
