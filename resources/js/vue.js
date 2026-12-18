import { createApp } from 'vue';
import Portal from './Portal.vue';
import { setupDirectorySearch, setupPortal } from './portal';

const content = JSON.parse(document.getElementById('portal-content').textContent);
if (!content.directory || typeof document.querySelector('#directory-dialog')?.showModal === 'function') {
    createApp(Portal, content).mount('#vue-portal');
    setupDirectorySearch();
}
setupPortal();

const target = document.getElementById(location.hash.slice(1));
if (target) target.scrollIntoView({ behavior: 'instant' });
