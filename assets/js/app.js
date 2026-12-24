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


// Send chat messages asynchronously without reloading the conversation.
document.addEventListener('DOMContentLoaded', () => {
    const chatForm = document.querySelector('#chat-compose');
    const chatHistory = document.querySelector('#chat-history');
    const messageInput = document.querySelector('#message_body');
    const sendStatus = document.querySelector('#chat-send-status');

    if (!chatForm || !chatHistory || !messageInput) return;

    chatForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!chatForm.reportValidity() || chatForm.dataset.submitting === 'true') return;

        const sendButton = chatForm.querySelector('button[type="submit"]');
        const originalButtonText = sendButton ? sendButton.textContent : 'Send';
        const messageText = messageInput.value.trim();
        if (!messageText) return;

        chatForm.dataset.submitting = 'true';
        if (sendButton) {
            sendButton.disabled = true;
            sendButton.textContent = 'Sending...';
            sendButton.setAttribute('aria-busy', 'true');
        }
        if (sendStatus) {
            sendStatus.textContent = 'Sending your message...';
            sendStatus.classList.remove('is-error');
        }

        try {
            const response = await fetch(chatForm.action, {
                method: 'POST',
                body: new FormData(chatForm),
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Your message could not be sent. Please try again.');
            }

            const emptyMessage = chatHistory.querySelector('.chat-first-message');
            if (emptyMessage) emptyMessage.remove();

            const line = document.createElement('div');
            line.className = 'chat-line chat-mine';
            const bubble = document.createElement('div');
            bubble.className = 'chat-bubble';
            bubble.append(document.createTextNode(result.message.body));
            const time = document.createElement('time');
            time.textContent = result.message.time;
            bubble.append(time);
            line.append(bubble);
            chatHistory.append(line);
            chatHistory.scrollTop = chatHistory.scrollHeight;
            messageInput.value = '';
            if (sendStatus) sendStatus.textContent = 'Message sent.';
        } catch (error) {
            if (sendStatus) {
                sendStatus.textContent = error.message || 'Connection problem. Please try again.';
                sendStatus.classList.add('is-error');
            }
        } finally {
            chatForm.dataset.submitting = 'false';
            if (sendButton) {
                sendButton.disabled = false;
                sendButton.textContent = originalButtonText;
                sendButton.removeAttribute('aria-busy');
            }
            messageInput.focus();
        }
    });
});


// Keep Discover search and category results in view after the page reloads.
document.addEventListener('DOMContentLoaded', () => {
    const discoveryForm = document.querySelector('.discovery-form');
    const inspirationSection = document.querySelector('#inspiration');
    const params = new URLSearchParams(window.location.search);

    if (!discoveryForm || !inspirationSection || (!params.has('q') && !params.has('category'))) return;

    const scrollToResults = () => {
        const sectionTop = inspirationSection.getBoundingClientRect().top + window.scrollY;
        window.scrollTo({ top: Math.max(0, sectionTop - 18), behavior: 'instant' });
    };

    // Wait until layout and page assets have settled so the hero cannot
    // push the search results back down after the initial scroll.
    if (document.readyState === 'complete') {
        requestAnimationFrame(() => requestAnimationFrame(scrollToResults));
    } else {
        window.addEventListener('load', () => {
            requestAnimationFrame(() => requestAnimationFrame(scrollToResults));
        }, { once: true });
    }
});
