function validateBookingForm() {
    const nameElem = document.getElementById('booking-name');
    const emailElem = document.getElementById('booking-email');
    const serviceElem = document.getElementById('booking-service');

    const name = nameElem ? nameElem.value : '';
    const email = emailElem ? emailElem.value : '';
    const service = serviceElem ? serviceElem.value : '';

    if (!name || !email || !service) {
        alert('Kérjük, töltse ki az összes kötelező mezőt.');
        return false;
    }

    // Egyszerű email ellenőrzés
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(email)) {
        alert('Kérjük, adjon meg egy érvényes email címet.');
        return false;
    }

    return true;
}

function updateAvailableSlots() {
    const serviceSelect = document.getElementById('booking-service');
    const slotsContainer = document.getElementById('available-slots');

    if (!slotsContainer) {
        return;
    }

    slotsContainer.innerHTML = '';

    const selectedService = serviceSelect ? serviceSelect.value : '';
    if (selectedService) {
        const slots = ['12:00', '12:30', '13:00', '13:30'];
        slots.forEach(slot => {
            const option = document.createElement('option');
            option.value = slot;
            option.textContent = slot;
            slotsContainer.appendChild(option);
        });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('admin.js DOM betöltve.');

    const bookingForm = document.getElementById('booking-form');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(event) {
            if (!validateBookingForm()) {
                event.preventDefault();
            }
        });
    }

    const serviceSelect = document.getElementById('booking-service');
    if (serviceSelect) {
        serviceSelect.addEventListener('change', updateAvailableSlots);
    }
});