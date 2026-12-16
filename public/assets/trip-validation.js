'use strict';

const tripForm = document.getElementById('trip-form');
const totalSeats = document.getElementById('places_total');
const availableSeats = document.getElementById('places_disponibles');
const seatsError = document.getElementById('places-disponibles-error');

function validateAvailableSeats() {
    const isSeatCount = value => /^\d{1,4}$/.test(value);
    const exceedsTotal = isSeatCount(totalSeats.value)
        && isSeatCount(availableSeats.value)
        && Number(availableSeats.value) > Number(totalSeats.value);

    seatsError.textContent = exceedsTotal
        ? 'Les places disponibles ne peuvent pas dépasser le total.'
        : '';
    availableSeats.classList.toggle('is-invalid', exceedsTotal);
    if (exceedsTotal) {
        availableSeats.setAttribute('aria-invalid', 'true');
    } else {
        availableSeats.removeAttribute('aria-invalid');
    }

    return !exceedsTotal;
}

totalSeats.addEventListener('input', validateAvailableSeats);
availableSeats.addEventListener('input', validateAvailableSeats);
tripForm.addEventListener('submit', event => {
    if (!validateAvailableSeats()) {
        event.preventDefault();
        availableSeats.focus();
    }
});
