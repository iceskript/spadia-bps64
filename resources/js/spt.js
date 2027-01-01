function calendarDayNumber(value) {
    const [year, month, day] = value.split('-').map(Number);
    const adjustedYear = year - (month <= 2 ? 1 : 0);
    const era = Math.floor(adjustedYear / 400);
    const yearOfEra = adjustedYear - era * 400;
    const shiftedMonth = month + (month > 2 ? -3 : 9);
    const dayOfYear = Math.floor((153 * shiftedMonth + 2) / 5) + day - 1;
    const dayOfEra = yearOfEra * 365 + Math.floor(yearOfEra / 4) - Math.floor(yearOfEra / 100) + dayOfYear;

    return era * 146097 + dayOfEra;
}

const startDate = document.querySelector('[data-spt-start]');
const endDate = document.querySelector('[data-spt-end]');
const durationOutput = document.querySelector('[data-spt-duration]');

if (startDate && endDate && durationOutput) {
    const updateDuration = () => {
        if (!startDate.value || !endDate.value) {
            durationOutput.textContent = '—';
            return;
        }

        const duration = calendarDayNumber(endDate.value) - calendarDayNumber(startDate.value) + 1;
        durationOutput.textContent = duration < 1 ? 'Tanggal akhir harus sama atau setelah tanggal awal' : `${duration} hari`;
    };

    startDate.addEventListener('input', updateDuration);
    endDate.addEventListener('input', updateDuration);
    updateDuration();
}

const employeeSearch = document.querySelector('[data-pegawai-search]');
const employeeSelect = document.querySelector('#pegawai_id');

if (employeeSearch && employeeSelect) {
    employeeSearch.addEventListener('input', () => {
        const query = employeeSearch.value.trim().toLocaleLowerCase();
        for (const option of employeeSelect.querySelectorAll('[data-pegawai-option]')) {
            option.hidden = query !== '' && !option.textContent.toLocaleLowerCase().includes(query);
        }
    });
}
