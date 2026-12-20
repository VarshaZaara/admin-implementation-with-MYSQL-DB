document.addEventListener('DOMContentLoaded', () => {
  const CLINIC_WHATSAPP = '919176620666';
  const WA_BASE_URL = `https://wa.me/${CLINIC_WHATSAPP}`;

  const contactForm = document.getElementById('whatsappContactForm');
  if (!contactForm) return;

  contactForm.setAttribute('novalidate', 'true');

  const nameInput = document.getElementById('patientName');
  const phoneInput = document.getElementById('patientPhone');
  const emailInput = document.getElementById('patientEmail');
  const reasonSelect = document.getElementById('visitReason');
  const messageInput = document.getElementById('patientMessage');

  // --- Validation Rules ---
  const validateName = (val) => {
    const trimmed = val.trim();
    if (!trimmed) return 'Your name cannot be left blank.';
    if (trimmed.length < 3) return 'Please enter at least 3 characters.';
    if (!/^[a-zA-Z\s.]+$/.test(trimmed)) return 'Name can only contain letters, spaces, and dots.';
    return '';
  };

  const validatePhone = (val) => {
    const cleaned = val.replace(/[\s\-()]/g, '');
    if (!cleaned) return 'Contact number cannot be left blank.';
    if (!/^(\+91|91)?[6-9]\d{9}$/.test(cleaned)) return 'Enter a valid 10-digit Indian mobile number.';
    return '';
  };

  const validateEmail = (val) => {
    const trimmed = val.trim();
    if (!trimmed) return ''; // Optional field
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed)) return 'Please enter a valid email address.';
    return '';
  };

  const validateReason = (val) => {
    if (!val || val.trim() === '' || val === 'Choose a topic') {
      return 'Please select a reason for your visit.';
    }
    return '';
  };

  const validateMessage = (val) => {
    if (val.trim().length > 300) return 'Message cannot exceed 300 characters.';
    return '';
  };

  // --- Inline Error Helper ---
  const setFieldError = (inputEl, errorId, message) => {
    if (!inputEl) return;
    let errEl = document.getElementById(errorId);
    if (!errEl) {
      errEl = document.createElement('small');
      errEl.id = errorId;
      errEl.className = 'form-error';
      errEl.style.color = '#dc2626';
      errEl.style.display = 'block';
      errEl.style.marginTop = '4px';
      inputEl.insertAdjacentElement('afterend', errEl);
    }
    errEl.innerText = message;
    if (message) {
      inputEl.classList.add('is-invalid');
      inputEl.style.borderColor = '#dc2626';
    } else {
      inputEl.classList.remove('is-invalid');
      inputEl.style.borderColor = '';
    }
  };

  // --- Live Validation on Blur / Input ---
  if (nameInput) nameInput.addEventListener('blur', () => setFieldError(nameInput, 'patientNameError', validateName(nameInput.value)));
  if (phoneInput) phoneInput.addEventListener('blur', () => setFieldError(phoneInput, 'patientPhoneError', validatePhone(phoneInput.value)));
  if (emailInput) emailInput.addEventListener('blur', () => setFieldError(emailInput, 'patientEmailError', validateEmail(emailInput.value)));
  if (reasonSelect) reasonSelect.addEventListener('change', () => setFieldError(reasonSelect, 'visitReasonError', validateReason(reasonSelect.value)));
  if (messageInput) messageInput.addEventListener('input', () => setFieldError(messageInput, 'patientMessageError', validateMessage(messageInput.value)));

  // --- Submit Handler: Validate -> Save to Admin DB -> Open WhatsApp ---
  contactForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    e.stopImmediatePropagation();

    const nameVal = nameInput ? nameInput.value.trim() : '';
    const phoneVal = phoneInput ? phoneInput.value.trim() : '';
    const emailVal = emailInput ? emailInput.value.trim() : '';
    const reasonVal = reasonSelect ? reasonSelect.value.trim() : '';
    const noteVal = messageInput ? messageInput.value.trim() : '';

    const errors = {
      patientNameError: validateName(nameVal),
      patientPhoneError: validatePhone(phoneVal),
      patientEmailError: validateEmail(emailVal),
      visitReasonError: validateReason(reasonVal),
      patientMessageError: validateMessage(noteVal)
    };

    setFieldError(nameInput, 'patientNameError', errors.patientNameError);
    setFieldError(phoneInput, 'patientPhoneError', errors.patientPhoneError);
    setFieldError(emailInput, 'patientEmailError', errors.patientEmailError);
    setFieldError(reasonSelect, 'visitReasonError', errors.visitReasonError);
    setFieldError(messageInput, 'patientMessageError', errors.patientMessageError);

    if (Object.values(errors).some((msg) => msg !== '')) {
      const firstInvalid = contactForm.querySelector('.is-invalid');
      if (firstInvalid) firstInvalid.focus();
      return false;
    }

    // 1. Save to Admin Database via /Server/save_appointment.php (JSON)
    try {
      const res = await fetch('/Server/save_appointment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          source_page: 'Contact Page',
          patient_name: nameVal,
          patient_phone: phoneVal,
          patient_email: emailVal,
          treatment: reasonVal,
          message: noteVal
        })
      });

      const result = await res.json();
      if (!res.ok || result.status !== 'success') {
        alert('Database Error: ' + (result.message || 'Could not save record.'));
        return false;
      }
    } catch (err) {
      alert('Server Error: Make sure you opened this page via http://localhost:8000/');
      console.error('Fetch failed:', err);
      return false;
    }

    // 2. Build WhatsApp message and open (fixed whatsappUrl definition)
    const message = [
      `Hello Prem's Dental Care, I would like to book an appointment / inquiry.`,
      `Name: ${nameVal}`,
      `Phone: ${phoneVal}`,
      emailVal ? `Email: ${emailVal}` : '',
      `Reason for Visit: ${reasonVal}`,
      noteVal ? `Message: ${noteVal}` : ''
    ]
      .filter(Boolean)
      .join('\n');

    const whatsappUrl = `${WA_BASE_URL}?text=${encodeURIComponent(message)}`;

    alert('Enquiry submitted successfully!');
    window.open(whatsappUrl, '_blank', 'noopener,noreferrer');
    contactForm.reset();
    return true;
  });
});
