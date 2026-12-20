document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('adminAppointmentForm');
    if (!form) return;

    const today = new Date().toISOString().split('T')[0];
    const nameInput = form.querySelector('[name="patient_name"]');
    const phoneInput = form.querySelector('[name="patient_phone"]');
    const emailInput = form.querySelector('[name="patient_email"]');
    const treatmentSelect = form.querySelector('[name="treatment"]');
    const dateInput = form.querySelector('[name="preferred_date"]');

    if (dateInput) dateInput.setAttribute('min', today);

    const setFieldError = (el, msg) => {
        if (!el) return;
        let err = el.parentElement.querySelector('.admin-field-error');
        if (!err) {
            err = document.createElement('small');
            err.className = 'admin-field-error';
            err.style.cssText = 'color:#dc2626; display:block; margin-top:4px; font-size:12px;';
            el.insertAdjacentElement('afterend', err);
        }
        err.textContent = msg;
        el.style.borderColor = msg ? '#dc2626' : '#cbd5e1';
    };

    form.addEventListener('submit', (e) => {
        let hasError = false;

        // Name check
        const nameVal = nameInput.value.trim();
        let nameErr = '';
        if (!nameVal) nameErr = 'Patient name cannot be left blank.';
        else if (nameVal.length < 3) nameErr = 'Please enter at least 3 characters.';
        else if (!/^[a-zA-Z\s.]+$/.test(nameVal)) nameErr = 'Letters, spaces, and dots only.';
        setFieldError(nameInput, nameErr);
        if (nameErr) hasError = true;

        // Phone check
        const phoneVal = phoneInput.value.replace(/[\s\-()]/g, '');
        let phoneErr = '';
        if (!phoneVal) phoneErr = 'Phone number cannot be left blank.';
        else if (!/^(\+91|91)?[6-9]\d{9}$/.test(phoneVal)) phoneErr = 'Enter a valid 10-digit Indian mobile number.';
        setFieldError(phoneInput, phoneErr);
        if (phoneErr) hasError = true;

        // Email check (optional)
        const emailVal = emailInput ? emailInput.value.trim() : '';
        let emailErr = '';
        if (emailVal && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
            emailErr = 'Enter a valid email address.';
        }
        setFieldError(emailInput, emailErr);
        if (emailErr) hasError = true;

        // Treatment check
        const treatVal = treatmentSelect.value.trim();
        let treatErr = (!treatVal || treatVal === '-- Choose Service --') ? 'Please select a treatment.' : '';
        setFieldError(treatmentSelect, treatErr);
        if (treatErr) hasError = true;

        // Date check
        const dateVal = dateInput.value;
        let dateErr = '';
        if (!dateVal) dateErr = 'Please select a date.';
        else if (dateVal < today) dateErr = 'Date cannot be in the past.';
        setFieldError(dateInput, dateErr);
        if (dateErr) hasError = true;

        if (hasError) {
            e.preventDefault();
        }

    // 1. Add this near the top with the other input selectors:
    const timeInput = form.querySelector('[name="time_slot"]');

    // 2. Add this check inside form.addEventListener('submit', ...) before if (hasError):
    const timeVal = timeInput ? timeInput.value.trim() : '';
    let timeErr = !timeVal ? 'Please select or enter a time slot.' : '';
    setFieldError(timeInput, timeErr);
    if (timeErr) hasError = true;


    });
});
