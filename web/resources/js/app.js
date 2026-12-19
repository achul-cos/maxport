import Alpine from 'alpinejs';
import registerChat from './chat';

window.Alpine = Alpine;

registerChat(Alpine);
Alpine.start();
