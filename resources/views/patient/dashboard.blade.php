@extends('layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'لوحة تحكم المريض' : 'Patient Dashboard')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">
            {{ app()->getLocale() === 'ar' ? 'مرحباً، ' . auth()->user()->name : 'Welcome, ' . auth()->user()->name }}
        </h1>
        <p class="page-subtitle">
            {{ app()->getLocale() === 'ar' ? 'إدارة مواعيدك وسجلاتك الطبية' : 'Manage your appointments and medical records' }}
        </p>
    </div>
    <div>
        <a href="{{ route('patient.profile') }}" class="btn btn-outline">
            <i class="ph-bold ph-user-circle"></i>
            <span>{{ app()->getLocale() === 'ar' ? 'ملفي الشخصي' : 'My Profile' }}</span>
        </a>
    </div>
</div>

{{-- Stats Row --}}
<div class="dashboard-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
        <div style="width: 48px; height: 48px; border-radius: var(--radius-md); background: rgba(59,130,246,.1); display: flex; align-items: center; justify-content: center;">
            <i class="ph-fill ph-calendar-blank" style="font-size: 22px; color: var(--primary);"></i>
        </div>
        <div>
            <div style="font-size: 24px; font-weight: 800; color: var(--text-primary);">{{ $stats['total_appointments'] }}</div>
            <div style="font-size: 12px; color: var(--text-muted);">{{ app()->getLocale() === 'ar' ? 'إجمالي المواعيد' : 'Total Appointments' }}</div>
        </div>
    </div>
    <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
        <div style="width: 48px; height: 48px; border-radius: var(--radius-md); background: rgba(16,185,129,.1); display: flex; align-items: center; justify-content: center;">
            <i class="ph-fill ph-calendar-check" style="font-size: 22px; color: var(--success);"></i>
        </div>
        <div>
            <div style="font-size: 24px; font-weight: 800; color: var(--text-primary);">{{ $stats['upcoming_appointments'] }}</div>
            <div style="font-size: 12px; color: var(--text-muted);">{{ app()->getLocale() === 'ar' ? 'مواعيد قادمة' : 'Upcoming' }}</div>
        </div>
    </div>
    <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
        <div style="width: 48px; height: 48px; border-radius: var(--radius-md); background: rgba(139,92,246,.1); display: flex; align-items: center; justify-content: center;">
            <i class="ph-fill ph-stethoscope" style="font-size: 22px; color: #8b5cf6;"></i>
        </div>
        <div>
            <div style="font-size: 24px; font-weight: 800; color: var(--text-primary);">{{ $stats['total_consultations'] }}</div>
            <div style="font-size: 12px; color: var(--text-muted);">{{ app()->getLocale() === 'ar' ? 'الاستشارات' : 'Consultations' }}</div>
        </div>
    </div>
    <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
        <div style="width: 48px; height: 48px; border-radius: var(--radius-md); background: rgba(239,68,68,.1); display: flex; align-items: center; justify-content: center;">
            <i class="ph-fill ph-bell" style="font-size: 22px; color: var(--danger);"></i>
        </div>
        <div>
            <div style="font-size: 24px; font-weight: 800; color: var(--text-primary);">{{ $stats['unread_notifications'] }}</div>
            <div style="font-size: 12px; color: var(--text-muted);">{{ app()->getLocale() === 'ar' ? 'إشعارات غير مقروءة' : 'Unread Notifications' }}</div>
        </div>
    </div>
</div>

{{-- Profile Incomplete Banner --}}
@if(! $patient)
<div style="background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.3); border-radius: var(--radius-md); padding: 16px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px;">
    <i class="ph-fill ph-warning" style="font-size: 22px; color: #f59e0b; flex-shrink: 0;"></i>
    <div style="flex: 1;">
        <div style="font-weight: 600; font-size: 14px; color: var(--text-primary);">
            {{ app()->getLocale() === 'ar' ? 'الملف الطبي غير مكتمل' : 'Medical profile incomplete' }}
        </div>
        <div style="font-size: 12px; color: var(--text-muted);">
            {{ app()->getLocale() === 'ar' ? 'أكمل ملفك الشخصي للحصول على تجربة أفضل.' : 'Complete your profile for a better experience.' }}
        </div>
    </div>
    <a href="{{ route('patient.profile') }}" class="btn btn-sm btn-warning" style="flex-shrink: 0;">
        {{ app()->getLocale() === 'ar' ? 'إكمال الملف' : 'Complete Now' }}
    </a>
</div>
@endif

{{-- Live Queue Tracking Widget --}}
<div id="queueWidgetContainer" style="display: none; margin-bottom: 24px;">
    <div class="card" style="padding: 24px; border: 2px solid var(--primary); background: linear-gradient(145deg, #ffffff, #f0fdf4);">
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 16px;">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 24px; box-shadow: 0 4px 12px rgba(16,185,129,0.3);">
                    <i class="ph-bold ph-users-three"></i>
                </div>
                <div>
                    <h2 style="font-size: 18px; font-weight: 800; color: var(--text-primary); margin: 0 0 4px;">
                        {{ app()->getLocale() === 'ar' ? 'دورك في الطابور' : 'Your Queue Status' }}
                    </h2>
                    <p style="font-size: 14px; color: var(--text-secondary); margin: 0;">
                        {{ app()->getLocale() === 'ar' ? 'موعدك اليوم مع د.' : 'Your appointment today with Dr. ' }}
                        <span id="qwDoctorName" style="font-weight: 700; color: var(--text-primary);"></span>
                        (<span id="qwStartTime"></span>)
                    </p>
                </div>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 13px; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">
                    {{ app()->getLocale() === 'ar' ? 'المرضى قبلك' : 'Patients Ahead' }}
                </div>
                <div id="qwPatientsAhead" style="font-size: 42px; font-weight: 900; color: var(--primary); line-height: 1;">
                    -
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const locale = '{{ app()->getLocale() }}';
    const queueUrl = '{{ route("patient.queue.status") }}';
    let lastPatientsAhead = null;
    let hasAlertedTurn = false;

    function fetchQueueStatus() {
        fetch(queueUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('queueWidgetContainer').style.display = 'block';
                document.getElementById('qwDoctorName').innerText = data.doctor_name;
                document.getElementById('qwStartTime').innerText = data.start_time;
                
                const currentAhead = data.patients_ahead;
                const patientsElement = document.getElementById('qwPatientsAhead');
                patientsElement.innerText = currentAhead;

                if (lastPatientsAhead !== null) {
                    if (currentAhead < lastPatientsAhead && currentAhead > 1) {
                        const msg = locale === 'ar' 
                            ? `لقد انتهى كشف مريض! المتبقي قبلك الآن: ${currentAhead}` 
                            : `A patient has finished! There are now ${currentAhead} patients ahead of you.`;
                        
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'info',
                            title: msg,
                            showConfirmButton: false,
                            timer: 4000
                        });
                    }
                    else if (currentAhead === 1 && !hasAlertedTurn) {
                        const title = locale === 'ar' ? 'اقترب دورك جداً!' : 'Almost your turn!';
                        const text = locale === 'ar'
                            ? `متبقي مريض واحد فقط قبلك. يرجى التوجه لغرفة الانتظار الخاصة بالطبيب.`
                            : `Only 1 patient left ahead of you. Please head to the doctor's waiting room.`;
                        
                        Swal.fire({
                            icon: 'warning',
                            title: title,
                            text: text,
                            confirmButtonText: locale === 'ar' ? 'حسناً' : 'OK',
                            confirmButtonColor: '#f59e0b'
                        });
                        hasAlertedTurn = true;
                        patientsElement.style.color = '#f59e0b';
                    }
                    else if (currentAhead === 0 && lastPatientsAhead > 0) {
                        const title = locale === 'ar' ? 'حان دورك!' : 'It is your turn!';
                        const text = locale === 'ar'
                            ? `تفضل بالدخول لغرفة الطبيب الآن.`
                            : `Please enter the doctor's room now.`;
                        
                        Swal.fire({
                            icon: 'success',
                            title: title,
                            text: text,
                            confirmButtonText: locale === 'ar' ? 'حسناً' : 'OK',
                            confirmButtonColor: '#10b981'
                        });
                        patientsElement.style.color = '#10b981';
                    }
                }
                
                lastPatientsAhead = currentAhead;
                if (currentAhead > 1) {
                    hasAlertedTurn = false;
                    patientsElement.style.color = 'var(--primary)';
                }
            } else {
                document.getElementById('queueWidgetContainer').style.display = 'none';
            }
        })
        .catch(err => console.error('Error fetching queue status:', err));
    }

    // Fetch immediately, then poll every 15 seconds
    fetchQueueStatus();
    setInterval(fetchQueueStatus, 15000);
});
</script>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    {{-- Upcoming Appointments --}}
    <div class="card">
        <div class="card-header" style="display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; margin: 0;">
                <i class="ph-bold ph-calendar-check" style="margin-inline-end: 6px; color: var(--primary);"></i>
                {{ app()->getLocale() === 'ar' ? 'المواعيد القادمة' : 'Upcoming Appointments' }}
            </h3>
            <a href="{{ route('patient.appointments') }}" class="btn btn-sm btn-ghost">
                {{ app()->getLocale() === 'ar' ? 'عرض الكل' : 'View All' }}
            </a>
        </div>
        <div>
            @forelse($upcomingAppointments as $appt)
            <div style="display: flex; align-items: center; gap: 12px; padding: 12px 20px; border-bottom: 1px solid var(--border-color);">
                <div style="width: 40px; height: 40px; border-radius: 50%; background: rgba(59,130,246,.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i class="ph-bold ph-stethoscope" style="color: var(--primary);"></i>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div style="font-size: 13px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        {{ $appt->doctor?->display_name ?? '—' }}
                    </div>
                    <div style="font-size: 11px; color: var(--text-muted);" dir="ltr">
                        {{ $appt->appointment_date?->format('d M Y') }} &bull;
                        {{ $appt->start_time ? \Carbon\Carbon::parse($appt->start_time)->format('h:i A') : '' }}
                    </div>
                </div>
                @if($appt->status === 'pending')
                    <span class="badge badge-warning" style="flex-shrink:0;">{{ app()->getLocale() === 'ar' ? 'قيد الانتظار' : 'Pending' }}</span>
                @else
                    <span class="badge badge-primary" style="flex-shrink:0;">{{ app()->getLocale() === 'ar' ? 'مؤكد' : 'Confirmed' }}</span>
                @endif
            </div>
            @empty
            <div style="padding: 32px; text-align: center; color: var(--text-muted); font-size: 13px;">
                <i class="ph ph-calendar-blank" style="font-size: 32px; display: block; margin-bottom: 8px; opacity: .3;"></i>
                {{ app()->getLocale() === 'ar' ? 'لا توجد مواعيد قادمة' : 'No upcoming appointments' }}
            </div>
            @endforelse
        </div>
    </div>

    {{-- Recent Consultations --}}
    <div class="card">
        <div class="card-header" style="display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; margin: 0;">
                <i class="ph-bold ph-file-text" style="margin-inline-end: 6px; color: #8b5cf6;"></i>
                {{ app()->getLocale() === 'ar' ? 'آخر الاستشارات' : 'Recent Consultations' }}
            </h3>
            <a href="{{ route('patient.consultations') }}" class="btn btn-sm btn-ghost">
                {{ app()->getLocale() === 'ar' ? 'عرض الكل' : 'View All' }}
            </a>
        </div>
        <div>
            @forelse($recentConsultations as $consult)
            <div style="display: flex; align-items: center; gap: 12px; padding: 12px 20px; border-bottom: 1px solid var(--border-color);">
                <div style="width: 40px; height: 40px; border-radius: 50%; background: rgba(139,92,246,.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i class="ph-bold ph-pill" style="color: #8b5cf6;"></i>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div style="font-size: 13px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        {{ $consult->diagnosis }}
                    </div>
                    <div style="font-size: 11px; color: var(--text-muted);">
                        {{ $consult->doctor?->display_name ?? '—' }} &bull; {{ $consult->created_at?->format('d M Y') }}
                    </div>
                </div>
                <a href="{{ route('patient.consultations.show', $consult->id) }}" class="btn btn-sm btn-ghost" style="flex-shrink:0;">
                    <i class="ph-bold ph-eye"></i>
                </a>
            </div>
            @empty
            <div style="padding: 32px; text-align: center; color: var(--text-muted); font-size: 13px;">
                <i class="ph ph-stethoscope" style="font-size: 32px; display: block; margin-bottom: 8px; opacity: .3;"></i>
                {{ app()->getLocale() === 'ar' ? 'لا توجد استشارات سابقة' : 'No consultations yet' }}
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
