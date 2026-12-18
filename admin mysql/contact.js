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

  // 1. FIRST: Save to MySQL Database
  try {
    const dbResponse = await fetch('save_appointment.php', {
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

    if (!dbResponse.ok) throw new Error('Database save failed');

    // 2. SECOND: Open WhatsApp after MySQL save succeeds
    const message = [
      `Hello Prem's Dental Care, I would like to book an appointment / inquiry.`,
      `Name: ${nameVal}`,
      `Phone: ${phoneVal}`,
      emailVal ? `Email: ${emailVal}` : '',
      `Reason for Visit: ${reasonVal}`,
      noteVal ? `Message: ${noteVal}` : ''
    ].filter(Boolean).join('\n');

    const clinicWhatsApp = '919176620666';
    const whatsappUrl = `https://wa.me{clinicWhatsApp}?text=${encodeURIComponent(message)}`;

    window.open(whatsappUrl, '_blank', 'noopener,noreferrer');
    contactForm.reset();
  } catch (err) {
    alert('Could not save your inquiry to the server. Please try again.');
  }
});
