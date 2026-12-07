@extends('reports.layout')

@section('title', 'Cohort Performance Report - ' . $intake->name)
@section('report_type', 'Cohort & Intake Performance Dossier')

@section('content')
    {{-- Intake Metadata Box --}}
    <div class="section-box">
        <div class="section-header">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="font-weight: 800; font-size: 8pt; color: #0f172a;">
                        COHORT: {{ $intake->name }} • {{ $course->title }} ({{ $course->code ?? 'COURSE' }})
                    </td>
                    <td class="text-right">
                        <span class="badge badge-info">{{ $intake->is_active ? 'ACTIVE COHORT' : 'CONCLUDED' }}</span>
                    </td>
                </tr>
            </table>
        </div>
        <div class="section-body">
            <table style="width: 100%; border-collapse: collapse; font-size: 7.5pt;">
                <tr>
                    <td style="width: 18%; padding: 2px 0; color: #64748b;"><strong>Start Date:</strong></td>
                    <td style="width: 32%; padding: 2px 0;">{{ $intake->start_date ? $intake->start_date->format('M d, Y') : '-' }}</td>
                    <td style="width: 18%; padding: 2px 0; color: #64748b;"><strong>End Date:</strong></td>
                    <td style="width: 32%; padding: 2px 0;">{{ $intake->end_date ? $intake->end_date->format('M d, Y') : '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; color: #64748b;"><strong>Instructor(s):</strong></td>
                    <td style="padding: 2px 0;">{{ $course->instructors->pluck('name')->join(', ') ?: ($course->course_by ?: 'Faculty Team') }}</td>
                    <td style="padding: 2px 0; color: #64748b;"><strong>Scheduled Sessions:</strong></td>
                    <td style="padding: 2px 0;">
                        {{ $attendance['total_all_scheduled_sessions'] ?? $attendance['total_sessions'] ?? 0 }} Total ({{ $attendance['total_sessions'] ?? 0 }} held to {{ $as_of_date ?? date('M d, Y') }})
                    </td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; color: #64748b;"><strong>Capacity:</strong></td>
                    <td style="padding: 2px 0;">{{ $total_students }} / {{ $intake->capacity ?? 'Unlimited' }} Enrolled</td>
                    <td style="padding: 2px 0; color: #64748b;"><strong>Report Period:</strong></td>
                    <td style="padding: 2px 0;">Start to {{ $as_of_date ?? date('M d, Y') }}</td>
                </tr>
            </table>
        </div>
    </div>

    {{-- Executive Stats Grid --}}
    <table class="stats-grid-table">
        <tr>
            <td style="width: 25%;">
                <div class="stat-value">{{ $total_students }}</div>
                <div class="stat-caption">Cohort Size</div>
            </td>
            <td style="width: 25%;">
                <div class="stat-value" style="color: #16a34a;">{{ $completion_rate }}%</div>
                <div class="stat-caption">Graduation Rate</div>
            </td>
            <td style="width: 25%;">
                <div class="stat-value">{{ $attendance['rate'] }}%</div>
                <div class="stat-caption">Attendance Rate</div>
            </td>
            <td style="width: 25%;">
                <div class="stat-value">{{ $assignments['average_score'] ? $assignments['average_score'] . '%' : 'N/A' }}</div>
                <div class="stat-caption">Avg Assignment Grade</div>
            </td>
        </tr>
    </table>

    {{-- Cohort Visual Charts & Gender-Based Reporting --}}
    @if (! empty($charts))
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
            <tr>
                <td style="width: 49%; vertical-align: top; padding-right: 6px;">
                    <div class="section-box" style="margin-bottom: 0;">
                        <div class="section-header">Attendance Composition Chart</div>
                        <div class="section-body" style="text-align: center;">
                            <img src="{{ $charts['attendance_donut'] }}" style="width: 240px; height: 120px;" alt="Attendance Chart" />
                        </div>
                    </div>
                </td>
                <td style="width: 51%; vertical-align: top; padding-left: 6px;">
                    <div class="section-box" style="margin-bottom: 0;">
                        <div class="section-header">Assignment Grade Distribution Chart</div>
                        <div class="section-body" style="text-align: center;">
                            <img src="{{ $charts['grade_distribution_bar'] }}" style="width: 260px; height: auto;" alt="Grades Chart" />
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    @endif

    <div class="section-box">
        <div class="section-header" style="background: #f5f3ff; border-left: 3px solid #3b0764;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="font-weight: 800; font-size: 8pt; color: #0f172a;">
                        GENDER-BASED ENROLLMENT &amp; PERFORMANCE REPORT
                    </td>
                    <td class="text-right">
                        <span class="badge badge-info">Gender Disaggregated</span>
                    </td>
                </tr>
            </table>
        </div>
        <div class="section-body">
            @if (! empty($charts['gender_donut']) || ! empty($charts['gender_attendance_bar']))
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
                    <tr>
                        <td style="width: 48%; vertical-align: top; padding-right: 6px; text-align: center;">
                            @if (! empty($charts['gender_donut']))
                                <img src="{{ $charts['gender_donut'] }}" style="width: 240px; height: 120px;" alt="Gender Donut Chart" />
                            @endif
                        </td>
                        <td style="width: 52%; vertical-align: top; padding-left: 6px; text-align: center;">
                            @if (! empty($charts['gender_attendance_bar']))
                                <div style="font-size: 6.5pt; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 3px; text-align: left;">
                                    Attendance Rate by Gender
                                </div>
                                <img src="{{ $charts['gender_attendance_bar'] }}" style="width: 255px; height: auto;" alt="Gender Attendance Chart" />
                            @endif
                        </td>
                    </tr>
                </table>
            @endif

            <table class="data-table" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th style="width: 20%;">Gender</th>
                        <th style="width: 16%; text-align: center;">Enrolled</th>
                        <th style="width: 16%; text-align: center;">Attendance Rate</th>
                        <th style="width: 16%; text-align: center;">Avg Assignment</th>
                        <th style="width: 16%; text-align: center;">Completed</th>
                        <th style="width: 16%; text-align: center;">Dropped</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($gender_breakdown ?? [] as $gRow)
                        <tr>
                            <td><strong>{{ $gRow['label'] }}</strong></td>
                            <td class="text-center"><strong>{{ $gRow['count'] }}</strong> <span class="text-muted" style="font-size: 6.5pt;">({{ $gRow['share_pct'] }}%)</span></td>
                            <td class="text-center"><strong>{{ $gRow['attendance_rate'] }}%</strong></td>
                            <td class="text-center">{{ $gRow['avg_assignment_grade'] !== null ? $gRow['avg_assignment_grade'] . '%' : '-' }}</td>
                            <td class="text-center"><span style="color: #16a34a; font-weight: 700;">{{ $gRow['completed_count'] }}</span> ({{ $gRow['completion_rate'] }}%)</td>
                            <td class="text-center"><span style="color: {{ $gRow['dropped_count'] > 0 ? '#dc2626' : '#64748b' }}; font-weight: 700;">{{ $gRow['dropped_count'] }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">No gender demographics available yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Cohort Roster Table --}}
    <div class="section-box">
        <div class="section-header">
            Cohort Student Performance Matrix ({{ count($roster) }} Students)
        </div>
        <div class="section-body" style="padding: 0;">
            <table class="data-table" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th style="width: 28%;">Student Name</th>
                        <th style="width: 11%;">Gender</th>
                        <th style="width: 13%;">Track</th>
                        <th style="width: 16%; text-align: center;">Attendance</th>
                        <th style="width: 12%; text-align: center;">Assign. Avg</th>
                        <th style="width: 10%; text-align: center;">Quizzes</th>
                        <th style="width: 10%; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roster as $s)
                        <tr>
                            <td>
                                <strong>{{ is_array($s) ? ($s['name'] ?? $s['student']?->name ?? 'Student') : ($s->name ?? 'Student') }}</strong>
                                <div class="text-muted" style="font-size: 6.5pt;">
                                    {{ is_array($s) ? ($s['email'] ?? $s['student']?->email ?? '') : ($s->email ?? '') }}
                                    @php
                                        $stObj = is_array($s) ? ($s['student'] ?? null) : $s;
                                    @endphp
                                    @if($stObj && (!empty($isPlayItForward) || $stObj->nrc_passport))
                                        • NRC: {{ $stObj->nrc_passport ?: '—' }}
                                    @endif
                                    @if(!empty($s['is_dropped']) && (!empty($s['drop_reason']) || !empty($s['dropped_at'])))
                                        <div style="color: #be123c; margin-top: 2px;">
                                            @if(!empty($s['dropped_at']))
                                                <strong>Date Dropped:</strong> {{ $s['dropped_at'] }}@if(!empty($s['drop_reason'])) • @endif
                                            @endif
                                            @if(!empty($s['drop_reason']))
                                                <strong>Reason:</strong> {{ $s['drop_reason'] }}
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-gray">{{ $s['gender'] ?? 'Unspecified' }}</span>
                            </td>
                            <td>
                                <span class="badge badge-gray">{{ strtoupper(is_array($s) ? ($s['track'] ?? $s['student']?->track ?? 'LEARNER') : ($s->track ?? 'LEARNER')) }}</span>
                            </td>
                            <td class="text-center">
                                <strong>{{ $s['attendance_rate'] ?? 0 }}%</strong>
                                <div class="text-muted" style="font-size: 6pt;">
                                    {{ $s['sessions_attended'] ?? $s['attended_sessions'] ?? 0 }}/{{ $s['sessions_total'] ?? $s['total_sessions'] ?? 0 }} to date ({{ $s['sessions_all_scheduled'] ?? $s['sessions_total'] ?? $s['total_sessions'] ?? 0 }} total)
                                </div>
                            </td>
                            <td class="text-center">
                                @if (isset($s['avg_assignment_grade']) && $s['avg_assignment_grade'] !== null)
                                    <strong>{{ $s['avg_assignment_grade'] }}%</strong>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <strong>{{ $s['quizzes_passed'] ?? 0 }}</strong> / {{ $s['total_quizzes'] ?? 0 }}
                            </td>
                            <td class="text-center">
                                @if (!empty($s['is_dropped']))
                                    <span class="badge badge-danger">Dropped</span>
                                    @if (!empty($s['dropped_at']))
                                        <div class="text-muted" style="font-size: 6pt; margin-top: 2px;">{{ $s['dropped_at'] }}</div>
                                    @endif
                                @elseif (!empty($s['is_completed']) || !empty($s['completed']))
                                    <span class="badge badge-success">Completed</span>
                                @else
                                    <span class="badge badge-warning">Active</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted" style="padding: 8px;">
                                No students enrolled in this cohort.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
