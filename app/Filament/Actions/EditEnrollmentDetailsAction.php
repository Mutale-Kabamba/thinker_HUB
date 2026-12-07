<?php

namespace App\Filament\Actions;

use App\Models\Course;
use App\Models\CourseIntake;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class EditEnrollmentDetailsAction
{
    /**
     * Edit action for a single Enrollment record inside a RelationManager table.
     */
    public static function forEnrollment(?Closure $allowedCourseOptionsResolver = null): Action
    {
        return Action::make('edit_enrollment_details')
            ->label('Edit Enrollment Details')
            ->icon('heroicon-o-pencil-square')
            ->color('primary')
            ->modalWidth('3xl')
            ->modalHeading(fn (Enrollment $record): string => 'Edit Enrollment Details: ' . ($record->user?->name ?? 'Student') . ' — ' . ($record->course?->title ?? 'Course'))
            ->modalDescription('Update course/cohort assignment, academic standing, tuition/payment metadata, and instructor narrative.')
            ->modalSubmitActionLabel('Save Enrollment Details')
            ->fillForm(fn (Enrollment $record): array => static::extractFormData($record))
            ->schema(static::buildSchema($allowedCourseOptionsResolver, includeCourseSelect: true))
            ->action(function (Enrollment $record, array $data) use ($allowedCourseOptionsResolver): void {
                static::persistEnrollmentUpdate($record, $data, $allowedCourseOptionsResolver);

                Notification::make()
                    ->title('Enrollment details updated.')
                    ->body(($record->user?->name ?? 'Student') . ' enrollment changes saved.')
                    ->success()
                    ->send();
            });
    }

    /**
     * Edit action attached to Student rows (StudentResource tables) allowing selection of an enrollment to edit.
     */
    public static function forStudent(
        ?Closure $allowedCourseIdsResolver = null,
        ?Closure $allowedCourseOptionsResolver = null
    ): Action {
        return Action::make('edit_enrollment_details')
            ->label('Edit Enrollment Details')
            ->icon('heroicon-o-pencil-square')
            ->color('primary')
            ->modalWidth('3xl')
            ->modalHeading(fn (User $record): string => "Edit Enrollment Details for {$record->name}")
            ->modalDescription('Choose an enrollment below to modify its cohort, standing, drop/completion details, fee records, or instructor comments.')
            ->modalSubmitActionLabel('Save Enrollment Details')
            ->visible(function (User $record) use ($allowedCourseIdsResolver): bool {
                $query = $record->enrollments();
                if ($allowedCourseIdsResolver !== null) {
                    $courseIds = (array) $allowedCourseIdsResolver();
                    if ($courseIds === []) {
                        return false;
                    }
                    $query->whereIn('course_id', $courseIds);
                }

                return $query->exists();
            })
            ->fillForm(function (User $record) use ($allowedCourseIdsResolver): array {
                $query = $record->enrollments()->with(['course', 'intake', 'payment'])->latest('id');
                if ($allowedCourseIdsResolver !== null) {
                    $query->whereIn('course_id', (array) $allowedCourseIdsResolver());
                }

                $first = $query->first();
                if (! $first) {
                    return [];
                }

                return array_merge(
                    ['enrollment_id' => $first->id],
                    static::extractFormData($first)
                );
            })
            ->schema(array_merge([
                Select::make('enrollment_id')
                    ->label('Select Course Enrollment')
                    ->options(function (User $record) use ($allowedCourseIdsResolver): array {
                        $query = $record->enrollments()->with(['course', 'intake'])->latest('id');
                        if ($allowedCourseIdsResolver !== null) {
                            $query->whereIn('course_id', (array) $allowedCourseIdsResolver());
                        }

                        return $query->get()
                            ->mapWithKeys(function (Enrollment $e): array {
                                $label = ($e->course?->title ?? 'Course');
                                if ($e->intake?->name) {
                                    $label .= ' · ' . $e->intake->name;
                                }
                                if ($e->isDropped()) {
                                    $label .= ' [Dropped]';
                                } elseif ($e->isCompleted()) {
                                    $label .= ' [Completed]';
                                }

                                return [$e->id => $label];
                            })
                            ->toArray();
                    })
                    ->live()
                    ->required()
                    ->afterStateUpdated(function ($state, Set $set): void {
                        if (! $state) {
                            return;
                        }

                        $enrollment = Enrollment::with(['course', 'intake', 'payment'])->find((int) $state);
                        if (! $enrollment) {
                            return;
                        }

                        foreach (static::extractFormData($enrollment) as $key => $value) {
                            $set($key, $value);
                        }
                    }),
            ], static::buildSchema($allowedCourseOptionsResolver, includeCourseSelect: true)))
            ->action(function (User $record, array $data) use ($allowedCourseIdsResolver, $allowedCourseOptionsResolver): void {
                $enrollmentId = (int) ($data['enrollment_id'] ?? 0);
                $query = $record->enrollments()->where('id', $enrollmentId);

                if ($allowedCourseIdsResolver !== null) {
                    $query->whereIn('course_id', (array) $allowedCourseIdsResolver());
                }

                $enrollment = $query->first();
                if (! $enrollment) {
                    Notification::make()
                        ->title('Selected enrollment could not be found or is unauthorized.')
                        ->danger()
                        ->send();

                    return;
                }

                static::persistEnrollmentUpdate($enrollment, $data, $allowedCourseOptionsResolver);

                Notification::make()
                    ->title('Enrollment details updated.')
                    ->body("Updated {$record->name}'s enrollment in " . ($enrollment->fresh()->course?->title ?? 'course') . '.')
                    ->success()
                    ->send();
            });
    }

    /**
     * Extract flat form defaults from an Enrollment model.
     *
     * @return array<string, mixed>
     */
    protected static function extractFormData(Enrollment $record): array
    {
        $standing = $record->isDropped()
            ? Enrollment::ENROLLMENT_DROPPED
            : ($record->isCompleted() ? Enrollment::ENROLLMENT_COMPLETED : Enrollment::ENROLLMENT_ACTIVE);

        return [
            'course_id' => $record->course_id,
            'course_intake_id' => $record->course_intake_id,
            'enrollment_status' => $standing,
            'completed_date' => $record->completed_at?->format('Y-m-d') ?? now()->toDateString(),
            'dropped_date' => $record->dropped_at?->format('Y-m-d') ?? now()->toDateString(),
            'drop_reason' => $record->drop_reason ?? '',
            'registration_type' => $record->registration_type ?? (auth()->user()?->isInstructor() ? Enrollment::CHANNEL_INSTRUCTOR_MANUAL : Enrollment::CHANNEL_ADMIN_MANUAL),
            'fee_type' => $record->isFree() ? 'free' : 'paid',
            'fee_amount' => $record->fee_amount ?? ($record->payment?->amount ?? ($record->course?->fees ?? 0)),
            'payment_method' => $record->payment_method ?? ($record->payment?->payment_method ?? 'cash'),
            'provider' => $record->payment?->provider ?? '',
            'transaction_reference' => $record->transaction_reference ?? ($record->payment?->reference ?? ''),
            'payment_notes' => $record->payment_notes ?? ($record->payment?->payment_notes ?? ''),
            'instructor_narrative' => $record->instructor_narrative ?? '',
        ];
    }

    /**
     * Build the reusable Filament form schema for editing enrollment details.
     *
     * @return array<int, mixed>
     */
    protected static function buildSchema(?Closure $allowedCourseOptionsResolver = null, bool $includeCourseSelect = true): array
    {
        return [
            Section::make('Course & Cohort Assignment')
                ->columns(2)
                ->schema([
                    Select::make('course_id')
                        ->label('Course')
                        ->options(function () use ($allowedCourseOptionsResolver): array {
                            if ($allowedCourseOptionsResolver !== null) {
                                return (array) $allowedCourseOptionsResolver();
                            }

                            return Course::query()
                                ->where('is_active', true)
                                ->orderBy('title')
                                ->pluck('title', 'id')
                                ->toArray();
                        })
                        ->visible($includeCourseSelect)
                        ->required($includeCourseSelect)
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('course_intake_id', null)),

                    Select::make('course_intake_id')
                        ->label('Class / Intake (Cohort)')
                        ->placeholder('General (No specific cohort)')
                        ->options(function (Get $get): array {
                            $courseId = $get('course_id');
                            if (! $courseId) {
                                return [];
                            }

                            return CourseIntake::query()
                                ->where('course_id', $courseId)
                                ->where('status', '!=', CourseIntake::STATUS_ARCHIVED)
                                ->orderBy('start_date', 'desc')
                                ->get()
                                ->mapWithKeys(fn (CourseIntake $i): array => [$i->id => $i->name . ($i->is_active ? ' (Active)' : '')])
                                ->toArray();
                        })
                        ->searchable(),
                ]),

            Section::make('Academic Standing & Status')
                ->columns(2)
                ->schema([
                    Select::make('enrollment_status')
                        ->label('Enrollment Standing')
                        ->options([
                            Enrollment::ENROLLMENT_ACTIVE => 'Active / In Progress',
                            Enrollment::ENROLLMENT_COMPLETED => 'Completed',
                            Enrollment::ENROLLMENT_DROPPED => 'Dropped',
                        ])
                        ->live()
                        ->required(),

                    DatePicker::make('completed_date')
                        ->label('Completion Date')
                        ->format('Y-m-d')
                        ->visible(fn (Get $get): bool => $get('enrollment_status') === Enrollment::ENROLLMENT_COMPLETED)
                        ->required(fn (Get $get): bool => $get('enrollment_status') === Enrollment::ENROLLMENT_COMPLETED),

                    DatePicker::make('dropped_date')
                        ->label('Date Dropped')
                        ->format('Y-m-d')
                        ->visible(fn (Get $get): bool => $get('enrollment_status') === Enrollment::ENROLLMENT_DROPPED)
                        ->required(fn (Get $get): bool => $get('enrollment_status') === Enrollment::ENROLLMENT_DROPPED),

                    Textarea::make('drop_reason')
                        ->label('Instructor Comments / Reason Dropped')
                        ->rows(2)
                        ->maxLength(2000)
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => $get('enrollment_status') === Enrollment::ENROLLMENT_DROPPED)
                        ->required(fn (Get $get): bool => $get('enrollment_status') === Enrollment::ENROLLMENT_DROPPED),

                    Textarea::make('instructor_narrative')
                        ->label('Instructor Narrative / Academic Remarks (Optional)')
                        ->placeholder('Qualitative remarks displayed on the Student Dossier PDF report...')
                        ->rows(2)
                        ->maxLength(3000)
                        ->columnSpanFull(),
                ]),

            Section::make('Fee, Channel & Registration Details')
                ->columns(2)
                ->schema([
                    Select::make('registration_type')
                        ->label('Enrollment Channel')
                        ->options([
                            Enrollment::CHANNEL_INSTRUCTOR_MANUAL => 'Instructor Added',
                            Enrollment::CHANNEL_ADMIN_MANUAL => 'Admin Manual Added',
                            Enrollment::CHANNEL_DIRECT_CHECKOUT => 'Direct Online Checkout',
                        ])
                        ->required(),

                    Radio::make('fee_type')
                        ->label('Fee Classification')
                        ->options([
                            'paid' => 'Paying Student',
                            'free' => 'Free / Sponsored / Scholarship',
                        ])
                        ->live()
                        ->required(),

                    Group::make()
                        ->columns(2)
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => $get('fee_type') === 'paid')
                        ->schema([
                            TextInput::make('fee_amount')
                                ->label('Fee Amount (ZMW)')
                                ->numeric()
                                ->prefix('ZMW')
                                ->required(fn (Get $get): bool => $get('fee_type') === 'paid'),

                            Select::make('payment_method')
                                ->label('Payment Method')
                                ->options([
                                    'cash' => 'Cash Payment',
                                    'bank_transfer' => 'Bank Transfer / Deposit',
                                    'mobile_money' => 'Mobile Money',
                                    'card' => 'POS / Debit / Credit Card',
                                    'cheque' => 'Cheque',
                                    'other' => 'Other',
                                ])
                                ->required(fn (Get $get): bool => $get('fee_type') === 'paid'),

                            TextInput::make('provider')
                                ->label('Bank / Provider / Terminal')
                                ->placeholder('e.g. Stanbic Bank, Airtel Money'),

                            TextInput::make('transaction_reference')
                                ->label('Transaction Reference / Receipt #')
                                ->placeholder('e.g. TXN-8392019, Receipt #1204'),
                        ]),

                    Textarea::make('payment_notes')
                        ->label('Enrollment / Accounting Notes (Optional)')
                        ->placeholder('Waiver details, scholarship reference, or administrative remarks...')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ];
    }

    /**
     * Persist edited Enrollment fields safely (enforcing instructor course restrictions when supplied).
     */
    protected static function persistEnrollmentUpdate(
        Enrollment $record,
        array $data,
        ?Closure $allowedCourseOptionsResolver = null
    ): void {
        $targetCourseId = isset($data['course_id']) ? (int) $data['course_id'] : $record->course_id;
        if ($allowedCourseOptionsResolver !== null) {
            $allowedIds = array_map('intval', array_keys((array) $allowedCourseOptionsResolver()));
            if (! in_array($targetCourseId, $allowedIds, true)) {
                $targetCourseId = $record->course_id;
            }
        }

        if ($targetCourseId !== (int) $record->course_id) {
            $duplicateExists = Enrollment::query()
                ->where('user_id', $record->user_id)
                ->where('course_id', $targetCourseId)
                ->where('id', '!=', $record->id)
                ->exists();

            if ($duplicateExists) {
                $targetCourseId = $record->course_id;
            }
        }

        $intakeId = filled($data['course_intake_id'] ?? null) ? (int) $data['course_intake_id'] : null;
        if ($intakeId !== null) {
            $validIntake = CourseIntake::query()
                ->where('id', $intakeId)
                ->where('course_id', $targetCourseId)
                ->exists();

            if (! $validIntake) {
                $intakeId = null;
            }
        }

        $standing = (string) ($data['enrollment_status'] ?? Enrollment::ENROLLMENT_ACTIVE);
        $isFree = ($data['fee_type'] ?? 'paid') === 'free';
        $amount = $isFree ? 0.00 : (float) ($data['fee_amount'] ?? 0);
        $method = $isFree ? 'free_registration' : (string) ($data['payment_method'] ?? 'cash');
        $ref = $isFree
            ? ($record->transaction_reference ?: ('FREE-' . strtoupper(Str::random(8))))
            : trim((string) ($data['transaction_reference'] ?? ''));
        $notes = trim((string) ($data['payment_notes'] ?? ''));
        $channel = (string) ($data['registration_type'] ?? $record->registration_type ?? Enrollment::CHANNEL_INSTRUCTOR_MANUAL);

        $updatePayload = [
            'course_id' => $targetCourseId,
            'course_intake_id' => $intakeId,
            'registration_type' => $channel,
            'payment_status' => $isFree ? Enrollment::STATUS_FREE : Enrollment::STATUS_PAID,
            'is_free' => $isFree,
            'fee_amount' => $amount,
            'payment_method' => $method,
            'transaction_reference' => $ref !== '' ? $ref : null,
            'payment_notes' => $notes !== '' ? $notes : null,
            'instructor_narrative' => filled($data['instructor_narrative'] ?? null) ? trim((string) $data['instructor_narrative']) : null,
            'registered_by_user_id' => $record->registered_by_user_id ?? auth()->id(),
            'paid_at' => $isFree ? null : ($record->paid_at ?? now()),
        ];

        if ($standing === Enrollment::ENROLLMENT_DROPPED) {
            $droppedAt = filled($data['dropped_date'] ?? null)
                ? Carbon::parse((string) $data['dropped_date'])->setTimeFrom(now())
                : ($record->dropped_at ?? now());

            $updatePayload['status'] = Enrollment::ENROLLMENT_DROPPED;
            $updatePayload['completed_at'] = null;
            $updatePayload['completed_by_user_id'] = null;
            $updatePayload['dropped_at'] = $droppedAt;
            $updatePayload['dropped_by_user_id'] = $record->dropped_by_user_id ?? auth()->id();
            $updatePayload['drop_reason'] = filled($data['drop_reason'] ?? null) ? trim((string) $data['drop_reason']) : null;
        } elseif ($standing === Enrollment::ENROLLMENT_COMPLETED) {
            $completedAt = filled($data['completed_date'] ?? null)
                ? Carbon::parse((string) $data['completed_date'])->setTimeFrom(now())
                : ($record->completed_at ?? now());

            $updatePayload['status'] = Enrollment::ENROLLMENT_COMPLETED;
            $updatePayload['completed_at'] = $completedAt;
            $updatePayload['completed_by_user_id'] = $record->completed_by_user_id ?? auth()->id();
            $updatePayload['dropped_at'] = null;
            $updatePayload['dropped_by_user_id'] = null;
            $updatePayload['drop_reason'] = null;
        } else {
            $updatePayload['status'] = Enrollment::ENROLLMENT_ACTIVE;
            $updatePayload['completed_at'] = null;
            $updatePayload['completed_by_user_id'] = null;
            $updatePayload['dropped_at'] = null;
            $updatePayload['dropped_by_user_id'] = null;
            $updatePayload['drop_reason'] = null;
        }

        $record->update($updatePayload);

        if ($record->payment || ! $isFree || $notes !== '') {
            Payment::updateOrCreate(
                ['enrollment_id' => $record->id],
                [
                    'user_id' => $record->user_id,
                    'course_id' => $targetCourseId,
                    'amount' => $amount,
                    'original_amount' => $record->fresh()->course?->fees ?? $amount,
                    'discount_amount' => $isFree ? ($record->fresh()->course?->fees ?? 0) : 0,
                    'currency' => 'ZMW',
                    'payment_method' => $method,
                    'provider' => filled($data['provider'] ?? null) ? trim((string) $data['provider']) : ($isFree ? 'Tuition Waiver' : 'Manual Entry'),
                    'reference' => $ref !== '' ? $ref : ('REC-' . $record->id),
                    'status' => 'paid',
                    'is_free' => $isFree,
                    'registration_type' => $channel,
                    'registered_by_user_id' => $record->registered_by_user_id ?? auth()->id(),
                    'payment_notes' => $notes !== '' ? $notes : null,
                    'paid_at' => $isFree ? null : ($record->paid_at ?? now()),
                ]
            );
        }
    }
}
