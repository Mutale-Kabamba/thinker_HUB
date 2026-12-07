@extends('reports.layout')

@section('title', 'Student Academic Report - ' . $student->name)
@section('report_type', 'Student Academic Dossier & Transcript')

@section('content')
    {{-- ========================================================================= --}}
    {{-- PAGE 1: STUDENT PROFILE DOSSIER & EXECUTIVE TRANSCRIPT OVERVIEW          --}}
    {{-- ========================================================================= --}}
    <div class="section-box">
        <div class="section-header">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="font-weight: 800; font-size: 8.5pt; color: #0f172a;">
                        STUDENT PROFILE & ACADEMIC TRANSCRIPT
                    </td>
                    <td class="text-right">
                        <span class="badge badge-info">{{ strtoupper($student->track ?? 'LEARNER') }} TRACK</span>
                    </td>
                </tr>
            </table>
        </div>
        <div class="section-body">
            <table style="width: 100%; border-collapse: collapse; font-size: 7.5pt;">
                <tr>
                    <td style="width: 18%; padding: 2px 0; color: #64748b;"><strong>Student Name:</strong></td>
                    <td style="width: 32%; padding: 2px 0; font-weight: 700; color: #0f172a;">{{ $student->name }}</td>
                    <td style="width: 18%; padding: 2px 0; color: #64748b;"><strong>Enrollment Date:</strong></td>
                    <td style="width: 32%; padding: 2px 0;">{{ $enrollment_date ?? ($student->created_at ? $student->created_at->format('M d, Y') : '-') }}</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; color: #64748b;"><strong>Email Address:</strong></td>
                    <td style="padding: 2px 0;">{{ $student->email }}</td>
                    @if (! ($hide_gamification ?? false))
                        <td style="padding: 2px 0; color: #64748b;"><strong>XP & Coins:</strong></td>
                        <td style="padding: 2px 0;">{{ number_format($student->lifetime_xp ?? 0) }} XP • {{ number_format($student->spendable_coins ?? 0) }} Coins</td>
                    @else
                        <td style="padding: 2px 0; color: #64748b;"><strong>Cohort / Intake:</strong></td>
                        <td style="padding: 2px 0;">{{ $cohort_name ?: 'Active Cohort' }}</td>
                    @endif
                </tr>
                <tr>
                    <td style="padding: 2px 0; color: #64748b;"><strong>Focus / Track:</strong></td>
                    <td style="padding: 2px 0;">
                        {{ $student->specialty ?: 'Software & Systems Engineering' }}
                        <span class="text-muted">• Gender:</span> <strong>{{ $student_gender ?? ($student->gender ?: 'Unspecified') }}</strong>
                    </td>
                    @if (! ($hide_gamification ?? false))
                        <td style="padding: 2px 0; color: #64748b;"><strong>Active Streak:</strong></td>
                        <td style="padding: 2px 0;">🔥 {{ $student->current_streak ?? 0 }} Days</td>
                    @else
                        <td style="padding: 2px 0; color: #64748b;"><strong>Report Standing:</strong></td>
                        <td style="padding: 2px 0;">
                            @if (! empty($dropped_courses))
                                <span class="badge badge-danger">Dropped</span>
                            @elseif (($overall_stats['completed_courses_count'] ?? 0) > 0 && ($overall_stats['completed_courses_count'] ?? 0) >= ($overall_stats['enrolled_courses_count'] ?? 0))
                                <span class="badge badge-success">Completed</span>
                            @else
                                <span class="badge badge-warning">Active</span>
                            @endif
                            <span class="text-muted" style="font-size: 6.5pt; margin-left: 4px;">As of {{ $as_of_date ?? date('M d, Y') }}</span>
                        </td>
                    @endif
                </tr>
            </table>
        </div>
    </div>

    {{-- Aggregate Summary Stats Grid --}}
    <table class="stats-grid-table">
        <tr>
            <td style="width: 20%;">
                <div class="stat-value">{{ $overall_stats['enrolled_courses_count'] }}</div>
                <div class="stat-caption">Enrolled Courses</div>
            </td>
            <td style="width: 20%;">
                <div class="stat-value" style="color: #16a34a;">{{ $overall_stats['completed_courses_count'] }}</div>
                <div class="stat-caption">Completed</div>
            </td>
            <td style="width: 20%;">
                <div class="stat-value">{{ $overall_stats['overall_attendance_rate'] }}%</div>
                <div class="stat-caption">Attendance Rate (To {{ $as_of_date ?? date('M d, Y') }})</div>
            </td>
            <td style="width: 20%;">
                <div class="stat-value">{{ $overall_stats['average_assignment_grade'] ? $overall_stats['average_assignment_grade'] . '%' : 'N/A' }}</div>
                <div class="stat-caption">Avg Assignment</div>
            </td>
            <td style="width: 20%;">
                <div class="stat-value">{{ $overall_stats['total_quizzes_passed'] }}</div>
                <div class="stat-caption">Quizzes Passed</div>
            </td>
        </tr>
    </table>

    {{-- Visual Charts Overview --}}
    @if (! empty($charts))
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
            <tr>
                <td style="width: 48%; vertical-align: top; padding-right: 6px;">
                    <div class="section-box" style="margin-bottom: 0;">
                        <div class="section-header">Attendance Composition Chart</div>
                        <div class="section-body" style="text-align: center; padding: 6px;">
                            <img src="{{ $charts['attendance_donut'] }}" style="width: 245px; height: 124px;" alt="Attendance Chart" />
                        </div>
                    </div>
                </td>
                <td style="width: 52%; vertical-align: top; padding-left: 6px;">
                    <div class="section-box" style="margin-bottom: 0;">
                        <div class="section-header">Academic Performance Chart</div>
                        <div class="section-body" style="text-align: center; padding: 6px;">
                            <img src="{{ $charts['performance_bar'] }}" style="width: 275px; height: auto;" alt="Performance Overview Chart" />
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    @endif

    {{-- Enrolled Curriculum Overview Table --}}
    <div class="section-box">
        <div class="section-header">
            Enrolled Courses & Academic Standing Summary
        </div>
        <div class="section-body" style="padding: 0;">
            <table class="data-table" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th style="width: 30%;">Course Curriculum</th>
                        <th style="width: 15%;">Code</th>
                        <th style="width: 15%; text-align: center;">Attendance</th>
                        <th style="width: 15%; text-align: center;">Assignment Avg</th>
                        <th style="width: 15%; text-align: center;">Progress</th>
                        <th style="width: 10%; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($courses_data as $cOverview)
                        <tr>
                            <td>
                                <strong>{{ $cOverview['course']->title }}</strong>
                                <div class="text-muted" style="font-size: 6pt; margin-top: 1px;">
                                    Start: {{ $cOverview['enrollment_date'] ?? '-' }}
                                    @if (!empty($cOverview['cohort_name']))
                                        • {{ $cOverview['cohort_name'] }}
                                    @endif
                                </div>
                            </td>
                            <td>{{ $cOverview['course']->code ?? 'N/A' }}</td>
                            <td class="text-center">
                                <strong>{{ $cOverview['attendance_rate'] }}%</strong>
                                <div class="text-muted" style="font-size: 6pt;">
                                    {{ $cOverview['sessions_attended'] }}/{{ $cOverview['sessions_total'] }} to date ({{ $cOverview['sessions_all_scheduled'] ?? $cOverview['sessions_total'] }} total)
                                </div>
                            </td>
                            <td class="text-center">
                                @if ($cOverview['avg_assignment_grade'] !== null)
                                    <strong>{{ $cOverview['avg_assignment_grade'] }}%</strong>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <strong>{{ $cOverview['academic_progress_rate'] }}%</strong>
                            </td>
                            <td class="text-center">
                                @if (!empty($cOverview['is_dropped']))
                                    <span class="badge badge-danger">Dropped</span>
                                    @if (!empty($cOverview['dropped_at']))
                                        <div class="text-muted" style="font-size: 6pt; margin-top: 2px;">{{ $cOverview['dropped_at'] }}</div>
                                    @endif
                                @elseif ($cOverview['is_completed'])
                                    <span class="badge badge-success">Completed</span>
                                @else
                                    <span class="badge badge-warning">Active</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Dropped Student Notice & Instructor Comments --}}
    @if (! empty($dropped_courses))
        <div class="section-box" style="border-color: #fecdd3; background: #fff1f2;">
            <div class="section-header" style="background: #ffe4e6; border-bottom-color: #fecdd3; color: #9f1239;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="font-weight: 800; font-size: 8pt; color: #9f1239;">
                            DROPPED ENROLLMENT NOTICE
                        </td>
                        <td class="text-right">
                            <span class="badge badge-danger">STUDENT DROPPED</span>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="section-body" style="font-size: 7.5pt; color: #334155;">
                @foreach ($dropped_courses as $dCourse)
                    <div style="margin-bottom: {{ !$loop->last ? '8px' : '0' }}; padding-bottom: {{ !$loop->last ? '8px' : '0' }}; {{ !$loop->last ? 'border-bottom: 1px solid #fecdd3;' : '' }}">
                        <div style="font-weight: 700; color: #881337; margin-bottom: 3px;">
                            {{ $dCourse['course']->title }} ({{ $dCourse['course']->code ?? 'COURSE' }})
                            @if (!empty($dCourse['dropped_at']))
                                <span style="font-weight: 400; color: #64748b;">• Dropped on {{ $dCourse['dropped_at'] }}</span>
                            @endif
                            @if (!empty($dCourse['dropped_by_name']))
                                <span style="font-weight: 400; color: #64748b;">by {{ $dCourse['dropped_by_name'] }}</span>
                            @endif
                        </div>
                        <div style="background: #ffffff; border: 1px solid #fecdd3; border-left: 3px solid #dc2626; padding: 6px 8px; border-radius: 3px;">
                            <strong style="color: #9f1239;">Instructor Comments (Reason Dropped):</strong><br>
                            {!! !empty($dCourse['drop_reason']) ? nl2br(e($dCourse['drop_reason'])) : '<span style="color:#64748b; font-style:italic;">No reason provided.</span>' !!}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Instructor Narrative Section --}}
    <div class="section-box">
        <div class="section-header" style="background: #f8fafc; border-left: 3px solid #3b0764;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="font-weight: 800; font-size: 8pt; color: #0f172a;">
                        INSTRUCTOR NARRATIVE &amp; ACADEMIC REMARKS
                    </td>
                    <td class="text-right">
                        <span class="badge badge-info">INSTRUCTOR COMMENTS</span>
                    </td>
                </tr>
            </table>
        </div>
        <div class="section-body" style="font-size: 7.5pt; line-height: 1.5; color: #1e293b;">
            @if (!empty($instructor_narrative))
                {!! nl2br(e($instructor_narrative)) !!}
            @else
                <span style="color: #64748b; font-style: italic;">No additional instructor narrative comments entered for this report.</span>
            @endif
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- FOR EACH COURSE: DEDICATED PAGES FOR ATTENDANCE, ASSIGNMENTS, ETC.        --}}
    {{-- ========================================================================= --}}
    @foreach ($courses_data as $cData)

        {{-- --------------------------------------------------------------------- --}}
        {{-- DEDICATED PAGE: ATTENDANCE LOG                                        --}}
        {{-- --------------------------------------------------------------------- --}}
        @if ($options['include_attendance_log'] ?? true)
            <div class="page-break"></div>

            <div class="section-box">
                <div class="section-header" style="background: #f1f5f9; border-left: 3px solid #0f172a;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td>
                                <strong style="font-size: 8.5pt; color: #0f172a;">ATTENDANCE LOG: {{ $cData['course']->title }}</strong>
                                <span class="text-muted" style="font-size: 7pt; margin-left: 4px;">({{ $cData['course']->code ?? 'COURSE' }})</span>
                            </td>
                            <td class="text-right">
                                <span class="badge badge-info">Student: {{ $student->name }}</span>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="section-body">
                    <div style="margin-bottom: 6px; padding: 4px 6px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 3px; font-size: 7pt; color: #334155;">
                        <strong>Full Course Schedule:</strong> {{ $cData['sessions_all_scheduled'] ?? $cData['sessions_total'] }} total scheduled sessions
                        <span class="text-muted" style="margin: 0 4px;">•</span>
                        <strong>Reported Start-to-Date:</strong> {{ $cData['sessions_attended'] }}/{{ $cData['sessions_total'] }} sessions attended ({{ $cData['attendance_rate'] }}%) as of {{ $as_of_date ?? date('M d, Y') }}
                    </div>

                    {{-- Summary stats strip --}}
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 7pt;">
                        <tr>
                            <td style="width: 25%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                <div style="font-size: 10pt; font-weight: 800; color: #0f172a;">{{ $cData['attendance_rate'] }}%</div>
                                <div class="stat-caption">Attendance Rate ({{ $cData['sessions_attended'] }}/{{ $cData['sessions_total'] }} held to {{ $as_of_date ?? date('M d, Y') }})</div>
                            </td>
                            <td style="width: 25%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                <div style="font-size: 10pt; font-weight: 800; color: #16a34a;">{{ $cData['present_count'] }}</div>
                                <div class="stat-caption">Sessions Present</div>
                            </td>
                            <td style="width: 25%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                <div style="font-size: 10pt; font-weight: 800; color: #d97706;">{{ $cData['late_count'] }} • {{ $cData['apology_count'] }}</div>
                                <div class="stat-caption">Late • Excused</div>
                            </td>
                            <td style="width: 25%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                <div style="font-size: 10pt; font-weight: 800; color: #dc2626;">{{ $cData['absent_count'] }}</div>
                                <div class="stat-caption">Unexcused Absences</div>
                            </td>
                        </tr>
                    </table>

                    @if (empty($cData['session_log']))
                        <p style="font-size: 7.5pt; color: #94a3b8; font-style: italic; margin: 6px 0;">No scheduled sessions recorded for this course.</p>
                    @else
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width: 40%;">Session Topic / Lesson</th>
                                    <th style="width: 25%;">Scheduled Date & Time</th>
                                    <th style="width: 15%; text-align: center;">Attendance Status</th>
                                    <th style="width: 20%;">Instructor Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cData['session_log'] as $session)
                                    <tr>
                                        <td><strong>{{ $session['title'] }}</strong></td>
                                        <td>{{ $session['session_date'] }} {{ $session['time'] ? '• ' . $session['time'] : '' }}</td>
                                        <td class="text-center">
                                            @php
                                                $st = strtolower((string) ($session['status'] ?? ''));
                                            @endphp
                                            @if ($st === 'present')
                                                <span class="badge badge-success">Present</span>
                                            @elseif ($st === 'late')
                                                <span class="badge badge-warning">Late</span>
                                            @elseif ($st === 'apology' || $st === 'excused')
                                                <span class="badge badge-info">Excused</span>
                                            @elseif ($st === 'upcoming')
                                                <span class="badge badge-gray">Upcoming</span>
                                            @elseif ($st === 'cancelled')
                                                <span class="badge badge-gray">Cancelled</span>
                                            @else
                                                <span class="badge badge-danger">Absent</span>
                                            @endif
                                        </td>
                                        <td class="text-muted">{{ $session['remarks'] ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        @endif

        {{-- --------------------------------------------------------------------- --}}
        {{-- DEDICATED PAGE: ASSIGNMENT GRADES & EVALUATIONS                       --}}
        {{-- --------------------------------------------------------------------- --}}
        <div class="page-break"></div>

        <div class="section-box">
            <div class="section-header" style="background: #f1f5f9; border-left: 3px solid #0f172a;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td>
                            <strong style="font-size: 8.5pt; color: #0f172a;">ASSIGNMENT GRADES & EVALUATIONS: {{ $cData['course']->title }}</strong>
                            <span class="text-muted" style="font-size: 7pt; margin-left: 4px;">({{ $cData['course']->code ?? 'COURSE' }})</span>
                        </td>
                        <td class="text-right">
                            <span class="badge badge-info">Student: {{ $student->name }}</span>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="section-body">
                {{-- Summary stats strip --}}
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 7pt;">
                    <tr>
                        <td style="width: 33.3%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                            <div style="font-size: 10pt; font-weight: 800; color: #0f172a;">
                                {{ $cData['avg_assignment_grade'] !== null ? $cData['avg_assignment_grade'] . '%' : 'N/A' }}
                            </div>
                            <div class="stat-caption">Average Assignment Score</div>
                        </td>
                        <td style="width: 33.3%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                            <div style="font-size: 10pt; font-weight: 800; color: #16a34a;">
                                {{ count($cData['assignments_log']) }}
                            </div>
                            <div class="stat-caption">Total Assignments</div>
                        </td>
                        <td style="width: 33.3%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                            <div style="font-size: 10pt; font-weight: 800; color: #0284c7;">
                                {{ collect($cData['assignments_log'])->where('status', 'Graded')->count() }} / {{ count($cData['assignments_log']) }}
                            </div>
                            <div class="stat-caption">Graded Evaluations</div>
                        </td>
                    </tr>
                </table>

                @if (empty($cData['assignments_log']))
                    <p style="font-size: 7.5pt; color: #94a3b8; font-style: italic; margin: 6px 0;">No assignments assigned for this course curriculum.</p>
                @else
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 30%;">Assignment Name</th>
                                <th style="width: 15%;">Due Date</th>
                                <th style="width: 18%;">Submitted At</th>
                                <th style="width: 12%; text-align: center;">Score</th>
                                <th style="width: 12%; text-align: center;">Timing</th>
                                <th style="width: 13%;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cData['assignments_log'] as $assign)
                                <tr>
                                    <td>
                                        <strong>{{ $assign['name'] }}</strong>
                                        @if ($assign['feedback'])
                                            <div class="text-muted" style="font-size: 6.5pt; margin-top: 1px;">
                                                Feedback: <em>{{ $assign['feedback'] }}</em>
                                            </div>
                                        @endif
                                    </td>
                                    <td>{{ $assign['due_date'] }}</td>
                                    <td>{{ $assign['submitted_at'] ?: 'Not Submitted' }}</td>
                                    <td class="text-center">
                                        @if ($assign['grade'] !== null)
                                            <strong style="font-size: 8pt;">{{ $assign['grade'] }}%</strong>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($assign['on_time_status'] === 'On Time')
                                            <span class="badge badge-success">On Time</span>
                                        @elseif ($assign['on_time_status'] === 'Late')
                                            <span class="badge badge-danger">Late</span>
                                        @elseif ($assign['on_time_status'] === 'Overdue')
                                            <span class="badge badge-danger">Overdue</span>
                                        @else
                                            <span class="badge badge-gray">{{ $assign['on_time_status'] }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($assign['status'] === 'Graded')
                                            <span class="badge badge-success">Graded</span>
                                        @elseif ($assign['status'] === 'Submitted')
                                            <span class="badge badge-info">Submitted</span>
                                        @else
                                            <span class="badge badge-gray">{{ $assign['status'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        {{-- --------------------------------------------------------------------- --}}
        {{-- DEDICATED PAGE: FORMAL ASSESSMENTS (if assessments exist)             --}}
        {{-- --------------------------------------------------------------------- --}}
        @if (!empty($cData['assessments_log']))
            <div class="page-break"></div>

            <div class="section-box">
                <div class="section-header" style="background: #f1f5f9; border-left: 3px solid #0f172a;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td>
                                <strong style="font-size: 8.5pt; color: #0f172a;">FORMAL ASSESSMENTS & BENCHMARKS: {{ $cData['course']->title }}</strong>
                                <span class="text-muted" style="font-size: 7pt; margin-left: 4px;">({{ $cData['course']->code ?? 'COURSE' }})</span>
                            </td>
                            <td class="text-right">
                                <span class="badge badge-info">Student: {{ $student->name }}</span>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="section-body">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Assessment Benchmark</th>
                                <th style="width: 25%;">Due Date / Submission</th>
                                <th style="width: 15%; text-align: center;">Passing Score</th>
                                <th style="width: 10%; text-align: center;">Score</th>
                                <th style="width: 10%; text-align: center;">Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cData['assessments_log'] as $assmt)
                                <tr>
                                    <td>
                                        <strong>{{ $assmt['name'] }}</strong>
                                        @if ($assmt['feedback'])
                                            <div class="text-muted" style="font-size: 6.5pt; margin-top: 1px;">
                                                Feedback: <em>{{ $assmt['feedback'] }}</em>
                                            </div>
                                        @endif
                                    </td>
                                    <td>{{ $assmt['due_date'] }}</td>
                                    <td class="text-center">{{ $assmt['passing_score'] }}%</td>
                                    <td class="text-center">
                                        @if ($assmt['score'] !== null)
                                            <strong style="font-size: 8pt;">{{ $assmt['score'] }}%</strong>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($assmt['passed'])
                                            <span class="badge badge-success">Passed</span>
                                        @elseif ($assmt['score'] !== null)
                                            <span class="badge badge-danger">Retake Required</span>
                                        @else
                                            <span class="badge badge-gray">{{ $assmt['status'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- --------------------------------------------------------------------- --}}
        {{-- DEDICATED PAGES: QUIZ EVALUATIONS & ANSWER SHEETS (PER QUIZ PER PAGE) --}}
        {{-- --------------------------------------------------------------------- --}}
        @if (($options['include_answer_sheets'] ?? true) && !empty($cData['quizzes_log']))
            @foreach ($cData['quizzes_log'] as $qIndex => $qLog)
                <div class="page-break"></div>

                <div class="section-box">
                    <div class="section-header" style="background: #f1f5f9; border-left: 3px solid #0f172a;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td>
                                    <strong style="font-size: 8.5pt; color: #0f172a;">
                                        QUIZ ANSWER SHEET: {{ $qLog['title'] }}
                                    </strong>
                                    <span class="text-muted" style="font-size: 7pt; margin-left: 4px;">
                                        ({{ $cData['course']->title }})
                                    </span>
                                </td>
                                <td class="text-right">
                                    <span class="badge badge-info">Student: {{ $student->name }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="section-body">
                        {{-- Quiz Performance KPI Bar --}}
                        <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 7pt;">
                            <tr>
                                <td style="width: 25%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                    <div style="font-size: 10pt; font-weight: 800; color: #0f172a;">
                                        {{ $qLog['best_score'] ?? $qLog['percentage'] }} / {{ $qLog['total_points'] ?? 100 }}
                                    </div>
                                    <div class="stat-caption">Points Earned</div>
                                </td>
                                <td style="width: 25%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                    <div style="font-size: 10pt; font-weight: 800; color: #0f172a;">
                                        {{ $qLog['percentage'] }}%
                                    </div>
                                    <div class="stat-caption">Overall Percentage</div>
                                </td>
                                <td style="width: 25%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                    <div style="font-size: 10pt; font-weight: 800; color: #64748b;">
                                        {{ $qLog['passing_score'] }}%
                                    </div>
                                    <div class="stat-caption">Passing Benchmark</div>
                                </td>
                                <td style="width: 25%; padding: 4px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                                    <div style="margin-top: 2px;">
                                        @if ($qLog['passed'])
                                            <span class="badge badge-success" style="font-size: 7.5pt; padding: 2px 8px;">✓ PASSED</span>
                                        @else
                                            <span class="badge badge-danger" style="font-size: 7.5pt; padding: 2px 8px;">✗ FAILED</span>
                                        @endif
                                    </div>
                                    <div class="stat-caption" style="margin-top: 4px;">{{ $qLog['completed_at'] ?: 'Attempt Logged' }}</div>
                                </td>
                            </tr>
                        </table>

                        {{-- Full Questions & Official Answer Sheet --}}
                        <div style="margin-top: 6px;">
                            @foreach ($qLog['answer_sheet'] as $idx => $sheet)
                                <div class="question-item">
                                    <div class="question-title-row">
                                        Q{{ $sheet['question_number'] }}. {{ $sheet['question_text'] }}
                                        <span class="text-muted" style="font-weight: normal; font-size: 6.5pt;">
                                            [{{ $sheet['points_earned'] }}/{{ $sheet['points_available'] }} pts]
                                        </span>
                                    </div>

                                    @if (!empty($sheet['options']))
                                        <table class="option-list">
                                            @foreach ($sheet['options'] as $opt)
                                                @php
                                                    $isStudentChoice = $opt['is_student_choice'];
                                                    $isCorrect = $opt['is_correct'];
                                                @endphp
                                                <tr>
                                                    <td style="width: 18px; font-weight: bold; text-align: center;">
                                                        @if ($isCorrect)
                                                            <span style="color: #15803d;">[✓]</span>
                                                        @elseif ($isStudentChoice && !$isCorrect)
                                                            <span style="color: #b91c1c;">[✗]</span>
                                                        @else
                                                            <span style="color: #94a3b8;">[ ]</span>
                                                        @endif
                                                    </td>
                                                    <td class="{{ $isCorrect ? 'opt-correct' : ($isStudentChoice ? 'opt-wrong' : 'opt-neutral') }}">
                                                        {{ $opt['text'] }}
                                                        @if ($isCorrect && $isStudentChoice)
                                                            <span style="font-size: 6pt; color: #15803d; font-weight: bold;">(Correct Student Selection)</span>
                                                        @elseif ($isStudentChoice && !$isCorrect)
                                                            <span style="font-size: 6pt; color: #b91c1c; font-weight: bold;">(Student Choice - Incorrect)</span>
                                                        @elseif ($isCorrect && !$isStudentChoice)
                                                            <span style="font-size: 6pt; color: #15803d; font-weight: bold;">(Correct Answer)</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </table>
                                    @elseif ($sheet['student_selected_text'])
                                        <div style="font-size: 7pt; margin-top: 2px; padding: 2px 4px; background: #f8fafc; border-radius: 3px;">
                                            <strong>Student Written Response:</strong> {{ $sheet['student_selected_text'] }}
                                        </div>
                                    @endif

                                    @if ($sheet['explanation'])
                                        <div class="explanation-text">
                                            <strong>Key Concept / Explanation:</strong> {{ $sheet['explanation'] }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        @endif

    @endforeach
@endsection
