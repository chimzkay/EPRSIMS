import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.addEventListener('pageshow', event => {
    if (event.persisted) {
        window.location.reload();
    }
});

Alpine.start();
