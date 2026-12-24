document.addEventListener('DOMContentLoaded', () => {
    const menuToggle = document.querySelector('.menu-toggle');
    const navigation = document.querySelector('.main-navigation');

    if (menuToggle && navigation) {
        menuToggle.addEventListener('click', () => {
            const isOpen = navigation.classList.toggle('is-open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
            menuToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        });

        navigation.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                navigation.classList.remove('is-open');
                menuToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }
});


// Show a branded loading screen while registration is submitted for email verification.
document.addEventListener('DOMContentLoaded', () => {
    const registerForm = document.querySelector('.register-form');
    const loadingScreen = document.querySelector('#signup-loading');

    if (!registerForm || !loadingScreen) return;

    registerForm.addEventListener('submit', () => {
        loadingScreen.classList.add('is-visible');
        loadingScreen.setAttribute('aria-hidden', 'false');

        const submitButton = registerForm.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
        }
    });
});


// Give chat users immediate feedback while their message is submitted.
document.addEventListener('DOMContentLoaded', () => {
    const chatForm = document.querySelector('#chat-compose');
    const sendingOverlay = document.querySelector('#message-sending-overlay');

    if (!chatForm || !sendingOverlay) return;

    chatForm.addEventListener('submit', (event) => {
        if (!chatForm.reportValidity()) {
            event.preventDefault();
            return;
        }

        if (chatForm.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        chatForm.dataset.submitting = 'true';
        sendingOverlay.classList.add('is-visible');
        sendingOverlay.setAttribute('aria-hidden', 'false');

        const sendButton = chatForm.querySelector('button[type="submit"]');
        if (sendButton) {
            sendButton.disabled = true;
            sendButton.textContent = 'Sending...';
            sendButton.setAttribute('aria-busy', 'true');
        }
    });
});
