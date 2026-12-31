import Alpine from 'alpinejs';
import { gtaskApp } from './gtask';
import './modal-viewport';

window.Alpine = Alpine;
Alpine.data('gtaskApp', gtaskApp);
Alpine.start();
