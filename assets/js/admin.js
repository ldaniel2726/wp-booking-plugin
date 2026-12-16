document.querySelectorAll('.bp-admin form').forEach(form => {
    const action = form.elements.namedItem('action')?.value;
    if (action !== 'delete_booking' && action !== 'delete_service') return;
    const message = action === 'delete_booking'
        ? 'Végleg törli ezt a foglalást?'
        : 'Végleg törli ezt a szolgáltatást?';
    form.addEventListener('submit', event => {
        if (!window.confirm(message)) event.preventDefault();
    });
});
