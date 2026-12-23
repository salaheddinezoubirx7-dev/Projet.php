document.addEventListener('DOMContentLoaded', () => {
    const dataNode = document.getElementById('planning-data');
    const labelNode = document.getElementById('planning-labels');
    const dateInput = document.getElementById('date');
    const serviceSelect = document.getElementById('service');
    const slotSelect = document.getElementById('creneau');
    if (!dataNode || !dateInput || !serviceSelect || !slotSelect) {
        return;
    }
    const planning = JSON.parse(dataNode.textContent || '{}');
    const labels = JSON.parse(labelNode?.textContent || '{}');

    const fill = () => {
        const day = planning[dateInput.value];
        const previousService = serviceSelect.value;
        serviceSelect.innerHTML = '';
        slotSelect.innerHTML = '';
        if (!day || day.closed) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = day?.reason || labels.closed || 'Fermé';
            slotSelect.append(option);
            serviceSelect.append(option.cloneNode(true));
            return;
        }
        Object.keys(day.services).forEach((service) => {
            const option = document.createElement('option');
            option.value = service;
            option.textContent = serviceSelect.querySelector(`option[value="${service}"]`)?.textContent || service;
            serviceSelect.append(option);
        });
        const names = { petit_dejeuner: 'Petit-déjeuner', dejeuner: 'Déjeuner', diner: 'Dîner' };
        serviceSelect.innerHTML = '';
        Object.keys(day.services).forEach((service) => {
            const option = document.createElement('option');
            option.value = service;
            option.textContent = names[service] || service;
            if (service === previousService) {
                option.selected = true;
            }
            serviceSelect.append(option);
        });
        const service = day.services[serviceSelect.value] ? serviceSelect.value : Object.keys(day.services)[0];
        serviceSelect.value = service;
        (day.services[service] || []).forEach((slot) => {
            const option = document.createElement('option');
            option.value = slot.value;
            let suffix = labels.remaining ? labels.remaining.replace('%d', String(slot.remaining)) : String(slot.remaining);
            if (slot.past) {
                option.disabled = true;
                suffix = labels.past || 'Passé';
            } else if (slot.full) {
                option.disabled = true;
                suffix = labels.full || 'Complet';
            }
            option.textContent = slot.value + ' · ' + suffix;
            if (slot.value === labels.selected) {
                option.selected = true;
            }
            slotSelect.append(option);
        });
    };

    dateInput.addEventListener('change', fill);
    serviceSelect.addEventListener('change', fill);
    fill();

    const form = document.getElementById('reservation-form');
    form?.addEventListener('submit', (event) => {
        if (!dateInput.value || !slotSelect.value) {
            event.preventDefault();
        }
    });
});
