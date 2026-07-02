/**
 * booking.js — Booking Logic
 */

import { fetchDoctor, fetchAvailableSlots, bookAppointment, fetchReviews } from './api.js';

let doctor = null;
let slots = [];
let step = 1;
let visitType = 'new';
let selectedSlot = '';
let form = { 
  patientName: window.authUser?.name || '', 
  patientPhone: window.authUser?.phone || '', 
  patientAge: window.authUser?.age || '', 
  patientGender: window.authUser?.gender || 'male', 
  patientEmail: window.authUser?.email || '', 
  notes: '' 
};
let loading = false;
let toastMsg = null;
let slotsLoading = false;

function renderStars(rating, size = 18) {
  return Array(5).fill(0).map((_, i) => {
    const filled = i < Math.round(rating || 0);
    return `<svg width="${size}" height="${size}" viewBox="0 0 24 24"
      fill="${filled ? '#F59E0B' : 'none'}"
      stroke="${filled ? '#F59E0B' : 'var(--text-muted)'}" stroke-width="1.5">
      <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
    </svg>`;
  }).join('');
}

function getTodayStr() {
  const now = new Date();
  return (
    now.getFullYear() +
    '-' +
    String(now.getMonth() + 1).padStart(2, '0') +
    '-' +
    String(now.getDate()).padStart(2, '0')
  );
}

let selectedDate = getTodayStr();
let workingDays = [0, 1, 2, 3, 4];
let calendarView = {
  year: new Date().getFullYear(),
  month: new Date().getMonth(),
};

const AR_WEEKDAYS = ['أحد', 'اثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت'];
const AR_MONTHS = [
  'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
  'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر',
];

function getDayOfWeek(dateStr) {
  return new Date(dateStr + 'T12:00:00').getDay();
}

function isPastDate(dateStr) {
  return dateStr < getTodayStr();
}

function isWorkingDay(dateStr) {
  return workingDays.includes(getDayOfWeek(dateStr));
}

function isDateSelectable(dateStr) {
  return !isPastDate(dateStr) && isWorkingDay(dateStr);
}

function findNextWorkingDay(fromDateStr) {
  const base = new Date(fromDateStr + 'T12:00:00');
  for (let i = 0; i < 90; i++) {
    const d = new Date(base);
    d.setDate(base.getDate() + i);
    const dateStr =
      d.getFullYear() +
      '-' +
      String(d.getMonth() + 1).padStart(2, '0') +
      '-' +
      String(d.getDate()).padStart(2, '0');
    if (isDateSelectable(dateStr)) {
      return dateStr;
    }
  }
  return fromDateStr;
}

function syncCalendarViewToDate(dateStr) {
  const d = new Date(dateStr + 'T12:00:00');
  calendarView.year = d.getFullYear();
  calendarView.month = d.getMonth();
}

function buildCalendarCells(year, month) {
  const firstDay = new Date(year, month, 1).getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const cells = [];
  for (let i = 0; i < firstDay; i++) {
    cells.push(null);
  }
  for (let day = 1; day <= daysInMonth; day++) {
    const dateStr =
      year +
      '-' +
      String(month + 1).padStart(2, '0') +
      '-' +
      String(day).padStart(2, '0');
    cells.push(dateStr);
  }
  return cells;
}

function renderCalendarSection() {
  const cells = buildCalendarCells(calendarView.year, calendarView.month);
  const [selYear, selMonth, selDay] = selectedDate.split('-').map(Number);
  const today = getTodayStr();

  const daysHtml = cells.map((dateStr) => {
    if (!dateStr) {
      return '<div class="cal-day cal-day-empty"></div>';
    }

    const dayNum = dateStr.split('-')[2];
    const past = isPastDate(dateStr);
    const closed = !past && !isWorkingDay(dateStr);
    const selected = dateStr === selectedDate;
    const isToday = dateStr === today;
    const classes = [
      'cal-day',
      selected ? 'selected' : '',
      isToday ? 'today' : '',
      past ? 'disabled' : '',
      closed ? 'closed' : '',
      !past && !closed ? 'open' : '',
    ].filter(Boolean).join(' ');

    const title = closed ? 'العيادة مغلقة' : past ? 'تاريخ سابق' : 'متاح للحجز';
    const action = !past && !closed ? `onclick="selectCalendarDay('${dateStr}')"` : '';

    return `<button type="button" class="${classes}" ${action} title="${title}" ${past || closed ? 'disabled' : ''}>${Number(dayNum)}</button>`;
  }).join('');

  const workDaysHtml = (doctor?.workDays || []).map((day) =>
    `<span class="workday-chip">${day}</span>`
  ).join('');

  const monthOptions = AR_MONTHS.map((name, idx) =>
    `<option value="${idx + 1}" ${idx + 1 === selMonth ? 'selected' : ''}>${name}</option>`
  ).join('');

  return `
    <div class="booking-calendar">
      <div class="cal-header">
        <button type="button" class="cal-nav-btn" onclick="changeCalendarMonth(-1)" aria-label="الشهر السابق">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg>
        </button>
        <div class="cal-title">${AR_MONTHS[calendarView.month]} ${calendarView.year}</div>
        <button type="button" class="cal-nav-btn" onclick="changeCalendarMonth(1)" aria-label="الشهر التالي">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
        </button>
      </div>

      <div class="cal-weekdays">
        ${AR_WEEKDAYS.map((d) => `<span>${d}</span>`).join('')}
      </div>
      <div class="cal-grid">${daysHtml}</div>

      <div class="cal-legend">
        <span><i class="legend-dot open"></i> يوم عمل</span>
        <span><i class="legend-dot closed"></i> إجازة / مغلق</span>
        <span><i class="legend-dot selected"></i> المختار</span>
      </div>

      ${workDaysHtml ? `<div class="workdays-row"><span class="workdays-label">أيام عمل العيادة:</span>${workDaysHtml}</div>` : ''}

      <div class="manual-date-box">
        <div class="manual-date-title">أو أدخل التاريخ يدوياً</div>
        <div class="manual-date-row">
          <div class="manual-field">
            <label for="manual-day">اليوم</label>
            <input class="input" id="manual-day" type="number" min="1" max="31" value="${selDay}" inputmode="numeric" />
          </div>
          <div class="manual-field">
            <label for="manual-month">الشهر</label>
            <select class="input" id="manual-month">${monthOptions}</select>
          </div>
          <div class="manual-field">
            <label for="manual-year">السنة</label>
            <input class="input" id="manual-year" type="number" min="${new Date().getFullYear()}" max="${new Date().getFullYear() + 2}" value="${selYear}" inputmode="numeric" />
          </div>
          <button type="button" class="btn btn-outline manual-apply-btn" onclick="applyManualDate()">تحديد</button>
        </div>
      </div>

      <p class="booking-date-display">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        ${formatDateDisplay(selectedDate)}
      </p>

      ${!isWorkingDay(selectedDate) ? `
        <div class="closed-day-alert">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          العيادة لا تعمل في هذا اليوم. اختر يوماً من أيام العمل الموضحة أعلاه.
        </div>
      ` : ''}
    </div>
  `;
}

function setSelectedDate(dateStr, { reloadSlots = true } = {}) {
  if (!dateStr) {
    return;
  }
  if (isPastDate(dateStr)) {
    showToast('لا يمكن الحجز في تاريخ سابق', 'error');
    return;
  }
  if (!isWorkingDay(dateStr)) {
    showToast('العيادة مغلقة في هذا اليوم', 'error');
    return;
  }

  selectedDate = dateStr;
  syncCalendarViewToDate(dateStr);
  if (reloadSlots) {
    loadSlots();
  } else {
    render();
  }
}

window.changeCalendarMonth = function(delta) {
  calendarView.month += delta;
  if (calendarView.month > 11) {
    calendarView.month = 0;
    calendarView.year += 1;
  } else if (calendarView.month < 0) {
    calendarView.month = 11;
    calendarView.year -= 1;
  }
  render();
};

window.selectCalendarDay = function(dateStr) {
  setSelectedDate(dateStr);
};

window.applyManualDate = function() {
  const day = parseInt(document.getElementById('manual-day')?.value, 10);
  const month = parseInt(document.getElementById('manual-month')?.value, 10);
  const year = parseInt(document.getElementById('manual-year')?.value, 10);

  if (!day || !month || !year) {
    showToast('أدخل اليوم والشهر والسنة', 'error');
    return;
  }

  const dateStr =
    year +
    '-' +
    String(month).padStart(2, '0') +
    '-' +
    String(day).padStart(2, '0');

  const parsed = new Date(dateStr + 'T12:00:00');
  if (
    parsed.getFullYear() !== year ||
    parsed.getMonth() + 1 !== month ||
    parsed.getDate() !== day
  ) {
    showToast('التاريخ غير صحيح', 'error');
    return;
  }

  setSelectedDate(dateStr);
};

function formatDateDisplay(dateStr) {
  try {
    return new Date(dateStr + 'T12:00:00').toLocaleDateString('ar-EG', {
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric',
    });
  } catch {
    return dateStr;
  }
}

async function loadSlots() {
  if (!doctor) {
    return;
  }

  slotsLoading = true;
  selectedSlot = '';
  slots = [];
  render();

  if (!isWorkingDay(selectedDate)) {
    slotsLoading = false;
    render();
    return;
  }

  try {
    const docSlots = await fetchAvailableSlots(doctor.id, selectedDate, doctor.clinicId || null);
    slots = docSlots || [];
  } catch (err) {
    console.error('Failed to load slots:', err);
    slots = [];
  }

  slotsLoading = false;
  render();
}
function showToast(msg, type = 'info') {
  toastMsg = { msg, type };
  render();
  setTimeout(() => { toastMsg = null; render(); }, 3000);
}

function updateBackLink(docId) {
  const link = document.getElementById('back-link');
  if (link) link.href = `/doctor?id=${docId}`;
}

window.setVisitType = function(type) { visitType = type; render(); };
window.selectSlot = function(slot) { selectedSlot = slot; render(); };
window.nextStep = function() {
  if (step === 1) {
    if (!isWorkingDay(selectedDate)) {
      showToast('العيادة مغلقة في هذا اليوم', 'error');
      return;
    }
    if (!selectedSlot) {
      showToast('يرجى اختيار ميعاد', 'error');
      return;
    }
  }
  if (step === 2) {
    const fn = document.getElementById('fn')?.value || '';
    const fp = document.getElementById('fp')?.value || '';
    const fa = document.getElementById('fa')?.value || '';
    if (!fn || !fp || !fa) { showToast('يرجى ملء الحقول المطلوبة', 'error'); return; }
    form.patientName = fn;
    form.patientPhone = fp;
    form.patientAge = fa;
    form.patientGender = document.getElementById('fg')?.value || 'male';
    form.patientEmail = document.getElementById('femail')?.value || '';
    form.notes = document.getElementById('fnotes')?.value || '';
  }
  step++;
  render();
};
window.prevStep = function() { step--; render(); };
window.confirmBooking = async function() {
  if (loading) return;
  loading = true;
  render();
  try {
    const payload = {
      doctor_id: parseInt(doctor.id),
      clinic_id: parseInt(doctor.clinicId || 1),
      appointment_date: selectedDate,
      start_time: selectedSlot,
      full_name: form.patientName,
      phone: form.patientPhone,
      gender: form.patientGender.toLowerCase(),
      notes: form.notes,
      ...(form.patientEmail ? { email: form.patientEmail } : {}),
    };

    const response = await bookAppointment(payload);
    const appointment = response.data || response;
    
    step = 4;
    window.bookedAppointment = appointment;
    loading = false;
    render();
  } catch (e) {
    console.error("Booking Confirm Error:", e);
    loading = false;
    showToast(e.message || 'حدث خطأ أثناء الحجز', 'error');
  }
};

function render() {
  const container = document.getElementById('booking-container');
  if (!container) return;
  if (!doctor) return;

  const initial = (doctor.name || '?').replace('د. ', '').charAt(0);
  const effectivePrice = visitType === 'followup' ? Math.round((doctor.price || 0) * 0.6) : (doctor.price || 0);

  let html = '';
  
  if (step === 4) {
    const appt = window.bookedAppointment || {};
    html = `
      <div class="booking-card card animate-fade-in" style="text-align:center; padding: 40px 20px;">
        <div style="width: 64px; height: 64px; background: #10B981; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
          <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <h2 style="margin-bottom: 8px; color: var(--text-primary); font-size: 24px; font-weight: 700;">تم تأكيد الحجز!</h2>
        <p style="color: var(--text-secondary); margin-bottom: 24px;">يرجى الاحتفاظ بلقطة شاشة لهذه البطاقة لتأكيد حضورك</p>
        
        <div class="ticket-card" style="background: var(--bg-alt); border: 2px dashed var(--border-light); border-radius: 12px; padding: 24px; max-width: 380px; margin: 0 auto; text-align: right; position: relative;">
          <!-- Ticket notches -->
          <div style="position: absolute; left: -12px; top: 70px; width: 24px; height: 24px; border-radius: 50%; background: var(--bg-body); border-right: 2px dashed var(--border-light);"></div>
          <div style="position: absolute; right: -12px; top: 70px; width: 24px; height: 24px; border-radius: 50%; background: var(--bg-body); border-left: 2px dashed var(--border-light);"></div>
          
          <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px dashed var(--border-light); padding-bottom: 20px; margin-bottom: 20px;">
            <span style="color: var(--text-muted); font-size: 15px; font-weight: 600;">رقم الدور (الطابور)</span>
            <span style="background: rgba(16, 185, 129, 0.15); color: #10B981; padding: 6px 16px; border-radius: 20px; font-weight: 800; font-size: 22px;">
              #${appt.queue_number || '1'}
            </span>
          </div>
          
          <div style="margin-bottom: 16px;">
            <div style="color: var(--text-muted); font-size: 13px; margin-bottom: 4px;">اسم المريض</div>
            <div style="font-weight: 700; color: var(--text-primary); font-size: 16px;">${form.patientName}</div>
          </div>
          
          <div style="margin-bottom: 16px;">
            <div style="color: var(--text-muted); font-size: 13px; margin-bottom: 4px;">رقم الهاتف</div>
            <div style="font-weight: 700; color: var(--text-primary); font-size: 16px;" dir="ltr" style="text-align: right">${form.patientPhone}</div>
          </div>
          
          <div style="margin-bottom: 16px;">
            <div style="color: var(--text-muted); font-size: 13px; margin-bottom: 4px;">التاريخ والميعاد</div>
            <div style="font-weight: 700; color: var(--text-primary); font-size: 16px;">${formatDateDisplay(selectedDate)} | ${selectedSlot}</div>
          </div>
          
          <div style="margin-bottom: 0;">
            <div style="color: var(--text-muted); font-size: 13px; margin-bottom: 4px;">الطبيب المعالج</div>
            <div style="font-weight: 700; color: var(--text-primary); font-size: 16px;">${doctor.name} - <span style="font-weight: 500; font-size: 14px; color: var(--text-muted);">${doctor.specialty}</span></div>
          </div>
        </div>
        
        <div style="margin-top: 32px; max-width: 380px; margin-left: auto; margin-right: auto;">
          <a href="/dashboard" class="btn btn-primary btn-lg" style="width: 100%; justify-content: center;">العودة لصفحتي الشخصية</a>
        </div>
      </div>
    `;
  } else {
    const photoHTML = doctor.photo 
      ? `<img src="${doctor.photo}" style="width:100%;height:100%;object-fit:cover" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-block'">
         <span style="display:none">${initial}</span>`
      : `<span>${initial}</span>`;

    const reviews = doctor.reviews || [];

    html = `
      <!-- HERO CARD -->
      <div class="profile-hero glass-strong">
        <div class="profile-bg-decoration"></div>
        <div class="profile-hero-content">
          <div class="avatar avatar-xl profile-avatar" style="overflow:hidden">
            ${photoHTML}
          </div>
          <div class="profile-hero-info">
            <div class="specialty-tag" style="margin-bottom:10px">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
              ${doctor.specialty || ''}
            </div>
            <h1 class="profile-name">${doctor.name || ''}</h1>
            ${doctor.qualification ? `<p style="font-size:15px; font-weight:600; color:var(--primary-light); margin:4px 0 12px;">${doctor.qualification}</p>` : ''}
            <p class="profile-about-short">${doctor.bio || doctor.about || 'لا توجد نبذة حالياً.'}</p>
            <div class="profile-rating-row">
              ${renderStars(doctor.rating, 18)}
              <span class="rating-big">${doctor.rating || 0}</span>
              <span style="color:var(--text-muted);font-size:13px">(${doctor.reviewCount || doctor.reviews_count || reviews.length || 0} تقييم)</span>
            </div>
          </div>
          <div class="profile-cta">
            <div class="price-display">
              <span class="price-label-sm">رسوم الكشف</span>
              <span class="price-big">EGP ${doctor.price || 0}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- STATS ROW -->
      <div class="profile-stats">
        <div class="pstat-card">
          <div class="pstat-icon-wrap"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 3v4M8 3v4M2 11h20"/></svg></div>
          <span class="pstat-val">${doctor.experience_years || doctor.experience || 0}+</span>
          <span class="pstat-label">سنة خبرة</span>
        </div>
        <div class="pstat-card">
          <div class="pstat-icon-wrap"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
          <span class="pstat-val">${doctor.reviewCount || doctor.reviews_count || reviews.length || 0}+</span>
          <span class="pstat-label">مريض</span>
        </div>
        <div class="pstat-card">
          <div class="pstat-icon-wrap"><svg width="20" height="20" viewBox="0 0 24 24" fill="#FCD34D" stroke="#FCD34D" stroke-width="1"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>
          <span class="pstat-val">${doctor.rating || 0}</span>
          <span class="pstat-label">التقييم</span>
        </div>
        <div class="pstat-card">
          <div class="pstat-icon-wrap"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
          <span class="pstat-val" style="font-size:12px;text-align:center">${doctor.address || doctor.city || 'غير محدد'}</span>
          <span class="pstat-label">الموقع</span>
        </div>
      </div>

      <div class="profile-grid booking-layout" style="align-items: flex-start;">
        <!-- LEFT COL (BIO & REVIEWS) -->
        <div>
          <!-- About -->
          <div class="card" style="margin-bottom:20px">
            <h2 class="section-title">نبذة عن الطبيب</h2>
            <p style="color:var(--text-secondary);line-height:1.7">${doctor.bio || doctor.about || 'لا توجد نبذة متاحة.'}</p>
          </div>

          <!-- Working Schedule -->
          <div class="card" style="margin-bottom:20px">
            <h2 class="section-title">مواعيد العمل</h2>
            <div class="schedule-time">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
              ${doctor.workHours ? doctor.workHours.start + ' – ' + doctor.workHours.end : '9:00 ص – 5:00 م'}
            </div>
            <div class="days-row">
              ${['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'].map(day => 
                `<div class="day-chip ${(doctor.workDays || []).includes(day) || (doctor.schedule && doctor.schedule[day]) ? 'active' : ''}">${day}</div>`
              ).join('')}
            </div>
          </div>

          <!-- Gallery -->
          ${doctor.gallery_images && doctor.gallery_images.length > 0 ? `
          <div class="card" style="margin-bottom:20px; overflow:hidden;">
            <h2 class="section-title">معرض الصور والشهادات</h2>
            <div class="swiper mySwiper" style="border-radius:12px; border:1px solid var(--border-light);">
              <div class="swiper-wrapper">
                ${doctor.gallery_images.map(img => `
                  <div class="swiper-slide" style="aspect-ratio:16/9; display:flex; align-items:center; justify-content:center; background:#f9f9f9; cursor:pointer;" onclick="window.open('${img}', '_blank')">
                    <img src="${img}" style="width:100%; height:100%; object-fit:contain;">
                  </div>
                `).join('')}
              </div>
              <div class="swiper-pagination"></div>
              <div class="swiper-button-next" style="color:var(--primary-light);"></div>
              <div class="swiper-button-prev" style="color:var(--primary-light);"></div>
            </div>
          </div>
          ` : ''}

          <!-- Reviews -->
          <div class="card" style="margin-bottom: 20px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
              <h2 class="section-title" style="margin:0">تقييمات المرضى</h2>
            </div>
            ${reviews.length > 0 ? reviews.map(r => `
              <div class="review-item">
                <div class="review-header">
                  <div class="review-avatar">${(r.patient_name || r.reviewer_name || r.patientName || 'م').charAt(0)}</div>
                  <div style="flex:1">
                    <div class="review-name">${r.patient_name || r.reviewer_name || r.patientName || 'مريض'}</div>
                    <div class="review-stars">
                      ${renderStars(r.rating, 13)}
                      <span class="review-date">· ${r.created_at || new Date().toLocaleDateString('ar-EG')}</span>
                    </div>
                  </div>
                </div>
                ${r.comment ? `<p class="review-text">${r.comment}</p>` : ''}
              </div>
            `).join('') : `
              <div class="empty-state" style="padding:36px 0; background:none; border:none; box-shadow:none">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="var(--border-light)" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <p style="color:var(--text-muted);margin:8px 0 4px">لا توجد تقييمات بعد</p>
                <p style="font-size:12px;color:var(--text-muted)">كن أول من يقيّم!</p>
              </div>
            `}
          </div>
        </div>

        <!-- RIGHT COL (BOOKING FORM) -->
        <div style="flex: 1; max-width: 500px;">
          <!-- Steps indicator -->
          <div class="steps-bar">
            ${[1, 2, 3].map(s => `
              <div class="step-item ${step >= s ? 'active' : ''} ${step === s ? 'current' : ''}">
                <div class="step-circle">
                  ${step > s 
                    ? `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>` 
                    : s}
                </div>
                <span class="step-label">${['اختر الميعاد', 'بياناتك', 'الدفع'][s - 1]}</span>
              </div>
              ${s < 3 ? `<div class="step-line ${step > s ? 'done' : ''}"></div>` : ''}
            `).join('')}
          </div>
    `;

    if (step === 1) {
    html += `
      <div class="booking-card card animate-fade-in">
        <div class="booking-section-header" style="margin-bottom:12px">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          <h2 class="booking-section-title">نوع الزيارة</h2>
        </div>
        <div class="visit-type-row">
          <button class="visit-type-btn ${visitType === 'new' ? 'active' : ''}" onclick="setVisitType('new')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14m-7-7h14"/></svg>
            <span class="vt-label">كشف جديد</span>
            <span class="vt-price">EGP ${doctor.price || 0}</span>
          </button>
          <button class="visit-type-btn ${visitType === 'followup' ? 'active' : ''}" onclick="setVisitType('followup')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 2v6h-6"/></svg>
            <span class="vt-label">إعادة كشف</span>
            <span class="vt-price">EGP ${Math.round((doctor.price || 0) * 0.6)} <span class="vt-discount">-40%</span></span>
          </button>
        </div>

        <div class="divider"></div>

        <div class="booking-section-header">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          <h2 class="booking-section-title">اختر ميعادك</h2>
        </div>
        ${renderCalendarSection()}
        <div class="slots-section-label">المواعيد المتاحة</div>
        <div class="slots-grid">
          ${!isWorkingDay(selectedDate)
            ? '<p style="grid-column:1/-1;color:var(--text-muted);font-size:13px">اختر يوم عمل لعرض المواعيد المتاحة</p>'
            : slotsLoading
            ? '<p style="grid-column:1/-1;color:var(--text-muted);font-size:13px">جاري تحميل المواعيد...</p>'
            : (Array.isArray(slots) ? slots : []).map(s => {
            const time = typeof s === 'string' ? s : (s.start_time || '');
            if (!time) return '';
            return `<button class="slot-btn ${selectedSlot === time ? 'selected' : ''}" onclick="selectSlot('${time}')">${time}</button>`;
          }).join('')}
          ${(isWorkingDay(selectedDate) && !slotsLoading && (!Array.isArray(slots) || slots.length === 0)) ? '<p style="grid-column:1/-1;color:var(--text-muted);font-size:13px">لا يوجد مواعيد متاحة في هذا اليوم</p>' : ''}
        </div>
        <div class="step-actions">
          <a class="btn btn-ghost" href="/doctor?id=${doctor.id}">إلغاء</a>
          <button class="btn btn-primary" onclick="nextStep()" ${!selectedSlot ? 'disabled' : ''}>
            التالي: بياناتك
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
          </button>
        </div>
      </div>
    `;
  } else if (step === 2) {
    html += `
      <div class="booking-card card animate-fade-in">
        <div class="booking-section-header">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <h2 class="booking-section-title">بيانات المريض</h2>
        </div>
        <div class="selected-slot-badge">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
          الميعاد: ${formatDateDisplay(selectedDate)} — ${selectedSlot}
        </div>
        <div class="form-grid">
          <div class="input-group" style="grid-column:1/-1">
            <label class="input-label">الاسم كاملاً *</label>
            <input class="input" id="fn" type="text" placeholder="أدخل اسمك كاملاً" value="${form.patientName}" />
          </div>
          <div class="input-group">
            <label class="input-label">رقم الهاتف *</label>
            <input class="input" id="fp" type="tel" placeholder="+20 1XX XXX XXXX" value="${form.patientPhone}" />
          </div>
          <div class="input-group">
            <label class="input-label">العمر *</label>
            <input class="input" id="fa" type="number" placeholder="عمرك" min="1" max="120" value="${form.patientAge}" />
          </div>
          <div class="input-group">
            <label class="input-label">الجنس</label>
            <select class="input" id="fg">
              <option value="male" ${form.patientGender === 'male' ? 'selected' : ''}>ذكر</option>
              <option value="female" ${form.patientGender === 'female' ? 'selected' : ''}>أنثى</option>
            </select>
          </div>
          <div class="input-group" style="grid-column:1/-1">
            <label class="input-label">البريد الإلكتروني (اختياري — لاستلام تأكيد الحجز)</label>
            <input class="input" id="femail" type="email" placeholder="example@email.com" value="${form.patientEmail}" dir="ltr" />
          </div>
          <div class="input-group" style="grid-column:1/-1">
            <label class="input-label">ملاحظات / أعراض (اختياري)</label>
            <textarea class="input" id="fnotes" rows="3" placeholder="اوصف أعراضك أو أي ملاحظات للطبيب...">${form.notes}</textarea>
          </div>
        </div>
        <div class="step-actions">
          <button class="btn btn-ghost" onclick="prevStep()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
            رجوع
          </button>
          <button class="btn btn-primary" onclick="nextStep()">
            التالي: الدفع
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
          </button>
        </div>
      </div>
    `;
  } else if (step === 3) {
    html += `
      <div class="booking-card card animate-fade-in">
        <div class="booking-section-header">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
          <h2 class="booking-section-title">ملخص الدفع</h2>
        </div>
        <div class="payment-summary">
          <div class="summary-row"><span>الطبيب</span><span class="summary-val">${doctor.name}</span></div>
          <div class="summary-row"><span>التخصص</span><span class="summary-val">${doctor.specialty}</span></div>
          <div class="summary-row"><span>المريض</span><span class="summary-val">${form.patientName}</span></div>
          <div class="summary-row"><span>الميعاد</span><span class="summary-val">${formatDateDisplay(selectedDate)} في ${selectedSlot}</span></div>
          ${form.patientEmail ? `<div class="summary-row"><span>البريد الإلكتروني</span><span class="summary-val" dir="ltr">${form.patientEmail}</span></div>` : ''}
          <div class="divider"></div>
          <div class="summary-row total">
            <span>الإجمالي</span>
            <span class="total-price">EGP ${effectivePrice}</span>
          </div>
        </div>

        <div class="payment-methods">
          <div class="pm-chip active">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M22 10H2"/></svg>
            نقدي في العيادة
          </div>
        </div>

        <div class="step-actions">
          <button class="btn btn-ghost" onclick="prevStep()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
            رجوع
          </button>
          <button class="btn btn-accent btn-lg" onclick="confirmBooking()" ${loading ? 'disabled' : ''}>
            ${loading 
              ? `<span class="spinner"></span> جاري المعالجة...` 
              : `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> تأكيد الحجز`
            }
          </button>
        </div>
      </div>
    `;
  }

  html += `
      </div>
    </div>
  `;
} // Close the else block for step 1-3

  if (toastMsg) {
    html += `
      <div class="toast toast-${toastMsg.type}">
        ${toastMsg.type === 'success'
          ? `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>`
          : `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`
        }
        ${toastMsg.msg}
      </div>
    `;
  }

  container.innerHTML = html;

  if (step !== 4 && doctor.gallery_images && doctor.gallery_images.length > 0) {
    if (window.Swiper) {
      new Swiper(".mySwiper", {
        spaceBetween: 30,
        centeredSlides: true,
        autoplay: { delay: 3500, disableOnInteraction: false },
        pagination: { el: ".swiper-pagination", clickable: true },
        navigation: { nextEl: ".swiper-button-next", prevEl: ".swiper-button-prev" },
      });
    }
  }
}

async function init() {
  const urlParams = new URLSearchParams(window.location.search);
  const id = urlParams.get('id');
  if (!id) {
    document.getElementById('booking-container').innerHTML = '<div style="text-align:center;padding:50px">الطبيب غير موجود.</div>';
    return;
  }
  updateBackLink(id);

  try {
    let [docData, revs] = await Promise.all([ fetchDoctor(id), fetchReviews(id) ]);
    if (!docData) throw new Error("لم يتم العثور على بيانات الطبيب");
    if (docData.reviews && docData.reviews.length > 0) revs = docData.reviews;
    docData.reviews = revs || [];
    doctor = docData;
    workingDays = Array.isArray(doctor.working_days) && doctor.working_days.length
      ? doctor.working_days.map(Number)
      : [0, 1, 2, 3, 4];

    const urlDate = urlParams.get('date');
    if (urlDate && urlDate >= getTodayStr() && isWorkingDay(urlDate)) {
      selectedDate = urlDate;
    } else if (!isDateSelectable(selectedDate)) {
      selectedDate = findNextWorkingDay(getTodayStr());
    }

    syncCalendarViewToDate(selectedDate);
    await loadSlots();
  } catch (err) {
    console.error("Booking Init Error:", err);
    document.getElementById('booking-container').innerHTML = `<div style="text-align:center;padding:50px;color:red">فشل تحميل البيانات: ${err.message}</div>`;
  }
}

init();
