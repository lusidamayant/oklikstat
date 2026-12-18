import { setupDirectorySearch, setupPortal } from './portal';

function handleSearchFailures() {
    window.Livewire.interceptMessage(({ message, onError, onFailure }) => {
        const root = message.component.el;
        const alert = root.querySelector('[data-search-error]');
        if (!alert) return;

        function showRetry() {
            alert.hidden = false;
            alert.querySelector('button').onclick = () => root.querySelector('form').requestSubmit();
        }

        alert.hidden = true;
        onFailure(showRetry);
        onError(({ preventDefault }) => {
            preventDefault();
            showRetry();
        });
    });
}

function initializeSearch() {
    if (!document.getElementById('directory-dialog')) return;
    handleSearchFailures();
    setupDirectorySearch();
}

if (window.Livewire) {
    initializeSearch();
} else {
    document.addEventListener('livewire:initialized', initializeSearch, { once: true });
}

setupPortal();
