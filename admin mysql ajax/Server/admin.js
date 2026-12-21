document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('adminAppointmentForm');
    if (!form) return;

    const today = new Date().toISOString().split('T')[0];
    const nameInput = form.querySelector('[name="patient_name"]');
    const phoneInput = form.querySelector('[name="patient_phone"]');
    const emailInput = form.querySelector('[name="patient_email"]');
    const treatmentSelect = form.querySelector('[name="treatment"]');
    const dateInput = form.querySelector('[name="preferred_date"]');
    const timeInput = form.querySelector('[name="time_slot"]');
    const notesInput = form.querySelector('[name="message"]');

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

    const validateName = () => {
        const val = nameInput.value.trim();
        let err = '';
        if (!val) err = 'Patient name cannot be left blank.';
        else if (val.length < 3) err = 'Please enter at least 3 characters.';
        else if (!/^[a-zA-Z\s.]+$/.test(val)) err = 'Letters, spaces, and dots only.';
        setFieldError(nameInput, err);
        return !err;
    };

    const validatePhone = () => {
        const val = phoneInput.value.replace(/[\s\-()]/g, '');
        let err = '';
        if (!val) err = 'Phone number cannot be left blank.';
        else if (!/^(\+91|91)?[6-9]\d{9}$/.test(val)) err = 'Enter a valid 10-digit Indian mobile number.';
        setFieldError(phoneInput, err);
        return !err;
    };

    const validateEmail = () => {
        if (!emailInput) return true;
        const val = emailInput.value.trim();
        const err = (val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) ? 'Enter a valid email address.' : '';
        setFieldError(emailInput, err);
        return !err;
    };

    const validateTreatment = () => {
        const val = treatmentSelect.value.trim();
        const err = (!val || val === '-- Choose Service --') ? 'Please select a treatment.' : '';
        setFieldError(treatmentSelect, err);
        return !err;
    };

    const validateDate = () => {
        const val = dateInput.value;
        let err = '';
        if (!val) err = 'Please select a date.';
        else if (val < today) err = 'Date cannot be in the past.';
        setFieldError(dateInput, err);
        return !err;
    };

    const validateTime = () => {
        if (!timeInput) return true;
        const val = timeInput.value.trim();
        const err = !val ? 'Please select a time slot.' : '';
        setFieldError(timeInput, err);
        return !err;
    };

    const validateNotes = () => {
        if (!notesInput) return true;
        const val = notesInput.value.trim();
        let err = '';
        if (val.length > 250) err = 'Notes cannot exceed 250 characters.';
        else if (val && /[<>]/.test(val)) err = 'Angle brackets (< or >) are not allowed.';
        setFieldError(notesInput, err);
        return !err;
    };

    // Live validation while typing or changing selections
    if (nameInput) nameInput.addEventListener('input', validateName);
    if (phoneInput) phoneInput.addEventListener('input', validatePhone);
    if (emailInput) emailInput.addEventListener('input', validateEmail);
    if (treatmentSelect) treatmentSelect.addEventListener('change', validateTreatment);
    if (dateInput) dateInput.addEventListener('change', validateDate);
    if (timeInput) timeInput.addEventListener('change', validateTime);
    if (notesInput) notesInput.addEventListener('input', validateNotes);

    // Final validation on submit
    form.addEventListener('submit', (e) => {
        const isValid = [
            validateName(),
            validatePhone(),
            validateEmail(),
            validateTreatment(),
            validateDate(),
            validateTime(),
            validateNotes()
        ].every(Boolean);

        if (!isValid) {
            e.preventDefault();
        }
    });
});

function openDeleteModal(event, deleteUrl) {
    event.preventDefault();
    document.getElementById('confirmDeleteBtn').href = deleteUrl;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
}
