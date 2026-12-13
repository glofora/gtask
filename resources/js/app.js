import Alpine from 'alpinejs';
import { gtaskApp } from './gtask';

window.Alpine = Alpine;
Alpine.data('gtaskApp', gtaskApp);
Alpine.start();
