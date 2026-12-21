document.addEventListener('DOMContentLoaded', () => {
  const CLINIC_WHATSAPP = '919176620666';
  const WA_BASE_URL = `https://wa.me/${CLINIC_WHATSAPP}`;
  const today = new Date().toISOString().split('T')[0];

  const validateName = (val) => {
    const trimmed = val.trim();
    if (!trimmed) return 'Patient name cannot be left blank.';
    if (trimmed.length < 3) return 'Please enter at least 3 characters.';
    if (!/^[a-zA-Z\s.]+$/.test(trimmed)) return 'Name can only contain letters, spaces, and dots.';
    return '';
  };

  const validatePhone = (val) => {
    const cleaned = val.replace(/[\s\-()]/g, '');
    if (!cleaned) return 'Phone number cannot be left blank.';
    if (!/^(\+91|91)?[6-9]\d{9}$/.test(cleaned)) return 'Enter a valid 10-digit Indian mobile number.';
    return '';
  };

  const validateService = (val) => {
    if (!val || val.trim() === '' || val === '-- Choose Service --') return 'Please select a dental treatment.';
    return '';
  };

  const validateDate = (val) => {
    if (!val) return 'Please select a preferred appointment date.';
    if (val < today) return 'Appointment date cannot be in the past.';
    return '';
  };

  const validateTime = (val) => {
    if (!val || val.trim() === '') return 'Please select a preferred time slot.';
    return '';
  };

  const setFieldError = (inputEl, errorId, message) => {
    if (!inputEl) return;
    let errEl = document.getElementById(errorId);
    if (!errEl) {
      errEl = document.createElement('small');
      errEl.id = errorId;
      errEl.className = 'form-error';
      errEl.style.color = '#dc2626';
      inputEl.insertAdjacentElement('afterend', errEl);
    }
    errEl.innerText = message;
    inputEl.style.borderColor = message ? '#dc2626' : '';
  };

  const pageForm = document.getElementById('pageAppointmentForm');
  const formMsg = document.getElementById('pageFormMsg');
  const pNameInput = document.getElementById('pName');
  const pPhoneInput = document.getElementById('pPhone');
  const pServiceSelect = document.getElementById('pService');
  const pDoctorSelect = document.getElementById('pDoctor');
  const pDateInput = document.getElementById('pDate');
  const pTimeSelect = document.getElementById('pTime');

  if (pDateInput) {
    pDateInput.setAttribute('min', today);
    if (!pDateInput.value) pDateInput.value = today;
  }

  if (pageForm) {
    pageForm.setAttribute('novalidate', 'true');

    pageForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      e.stopImmediatePropagation();

      const name = pNameInput ? pNameInput.value.trim() : '';
      const phone = pPhoneInput ? pPhoneInput.value.trim() : '';
      const service = pServiceSelect ? pServiceSelect.value.trim() : '';
      const doctor = pDoctorSelect ? pDoctorSelect.value : 'Any Available Specialist';
      const date = pDateInput ? pDateInput.value : '';
      const time = pTimeSelect ? pTimeSelect.value : '';

      const errors = {
        pNameError: validateName(name),
        pPhoneError: validatePhone(phone),
        pServiceError: validateService(service),
        pDateError: validateDate(date),
        pTimeError: validateTime(time)
      };

      setFieldError(pNameInput, 'pNameError', errors.pNameError);
      setFieldError(pPhoneInput, 'pPhoneError', errors.pPhoneError);
      setFieldError(pServiceSelect, 'pServiceError', errors.pServiceError);
      setFieldError(pDateInput, 'pDateError', errors.pDateError);
      setFieldError(pTimeSelect, 'pTimeError', errors.pTimeError);

      if (Object.values(errors).some((msg) => msg !== '')) {
        if (formMsg) {
          formMsg.style.color = '#dc2626';
          formMsg.textContent = '⚠️ Please fix the highlighted fields above before booking.';
        }
        return false;
      }

      // 1. FIRST: Save to MySQL Database via save_appointment.php
      try {
        if (formMsg) {
          formMsg.style.color = '#0f766e';
          formMsg.textContent = '⏳ Saving appointment...';
        }

        // const response = await fetch('save_appointment.php', {
        const response = await fetch('/Server/save_appointment.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            source_page: 'Appointment Page',
            patient_name: name,
            patient_phone: phone,
            treatment: service,
            specialist: doctor,
            preferred_date: date,
            time_slot: time
          })
        });

        const result = await response.json();
        if (!response.ok || result.status !== 'success') {
          throw new Error(result.message || 'Database save failed');
        }

        // 2. SECOND: Open WhatsApp
        const message =
          `Hello *Prem's Dental Care*, I would like to book an appointment:\n\n` +
          ` * Patient Name: ${name}\n` +
          ` * Phone: ${phone}\n` +
          ` * Treatment: ${service}\n` +
          ` * Specialist: ${doctor}\n` +
          ` * Preferred Date: ${date}\n` +
          ` * Time Slot: ${time}\n\n` +
          `Please confirm my slot. Thank you!`;

        const whatsappURL = `${WA_BASE_URL}?text=${encodeURIComponent(message)}`;

        if (formMsg) {
          formMsg.style.color = '#0f766e';
          formMsg.textContent = '✅ Saved! Opening WhatsApp...';
        }

        window.open(whatsappURL, '_blank', 'noopener,noreferrer');
        pageForm.reset();
        if (pDateInput) pDateInput.value = today;
      } catch (err) {
        console.error(err);
        if (formMsg) {
          formMsg.style.color = '#dc2626';
          formMsg.textContent = '❌ Error: ' + err.message;
        }
      }
    });
  }
});
