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


// Update Discover results in place so searching never reloads the page or jumps to the top.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('.discovery-form');
    const results = document.querySelector('#discovery-results');
    if (!form || !results) return;

    let activeRequest = 0;

    const loadResults = async (url, updateAddress = true) => {
        const requestId = ++activeRequest;
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
        }
        form.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin'
            });
            if (!response.ok) throw new Error('Search could not be completed.');
            const html = await response.text();
            const nextDocument = new DOMParser().parseFromString(html, 'text/html');
            const nextResults = nextDocument.querySelector('#discovery-results');
            if (!nextResults) throw new Error('Search results were not found.');

            if (requestId !== activeRequest) return;

            results.classList.add('is-updating');
            results.innerHTML = nextResults.innerHTML;

            // Keep the search controls in sync with the results without replacing the page.
            const nextUrl = new URL(url, window.location.href);
            const searchInput = form.querySelector('input[name="q"]');
            const clearLink = form.querySelector('.discovery-search-clear');
            if (searchInput) searchInput.value = nextUrl.searchParams.get('q') || '';
            if (clearLink) {
                const clearUrl = new URL(nextUrl.href);
                clearUrl.searchParams.delete('q');
                clearUrl.hash = 'inspiration';
                clearLink.href = clearUrl.pathname + clearUrl.search + clearUrl.hash;
                clearLink.hidden = !nextUrl.searchParams.get('q');
            }

            if (updateAddress) {
                history.pushState({ discovery: true }, '', url);
            }

            requestAnimationFrame(() => {
                results.classList.remove('is-updating');
            });
        } catch (error) {
            if (requestId === activeRequest) {
                // A normal navigation is a safe fallback if the request fails.
                window.location.href = url;
            }
        } finally {
            if (requestId === activeRequest) {
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.removeAttribute('aria-busy');
                }
                form.removeAttribute('aria-busy');
            }
        }
    };

    // Clear the keyword through the same AJAX flow as Search, preserving scroll position.
    form.addEventListener('click', (event) => {
        const clearLink = event.target.closest('.discovery-search-clear');
        if (!clearLink || clearLink.hidden) return;
        event.preventDefault();
        const url = new URL(clearLink.href, window.location.href);
        loadResults(url.pathname + url.search + '#inspiration');
    });

    // Clear the search using the same in-place request as Search.
    form.addEventListener('click', (event) => {
        const clearLink = event.target.closest('.following-search-clear');
        if (!clearLink || clearLink.hidden) return;
        event.preventDefault();
        loadPeople(clearLink.pathname);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const url = new URL(form.action, window.location.href);
        new FormData(form).forEach((value, key) => {
            if (String(value).trim() !== '') url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        });
        loadResults(url.pathname + url.search + '#inspiration');
    });

    form.querySelectorAll('.category-chip').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            loadResults(link.getAttribute('href'));
        });
    });

    window.addEventListener('popstate', () => {
        const url = window.location.pathname + window.location.search + '#inspiration';
        loadResults(url, false);
    });
});



// Update Following people-search results in place without a page reload or scroll jump.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('#following-people-search');
    const results = document.querySelector('#following-search-results');
    if (!form || !results) return;

    let activeRequest = 0;

    const loadPeople = async (url, updateAddress = true) => {
        const requestId = ++activeRequest;
        const button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        }
        form.setAttribute('aria-busy', 'true');
        results.classList.add('is-searching');

        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin'
            });
            if (!response.ok) throw new Error('Search could not be completed.');
            const html = await response.text();
            const nextDocument = new DOMParser().parseFromString(html, 'text/html');
            const nextResults = nextDocument.querySelector('#following-search-results');
            if (!nextResults) throw new Error('Search results were not found.');
            if (requestId !== activeRequest) return;

            results.innerHTML = nextResults.innerHTML;

            // Keep the search field and Clear control available after every live search.
            const nextUrl = new URL(url, window.location.href);
            const searchInput = form.querySelector('input[name="q"]');
            const clearLink = form.querySelector('.following-search-clear');
            const currentQuery = nextUrl.searchParams.get('q') || '';
            if (searchInput) searchInput.value = currentQuery;
            if (clearLink) {
                clearLink.href = nextUrl.pathname;
                clearLink.hidden = currentQuery.trim() === '';
            }

            results.classList.remove('is-searching');
            if (updateAddress) history.pushState({ followingSearch: true }, '', url);
        } catch (error) {
            if (requestId === activeRequest) window.location.href = url;
        } finally {
            if (requestId === activeRequest) {
                results.classList.remove('is-searching');
                if (button) {
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                }
                form.removeAttribute('aria-busy');
            }
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const url = new URL(form.action, window.location.href);
        const value = new FormData(form).get('q')?.toString().trim() || '';
        if (value) url.searchParams.set('q', value);
        else url.searchParams.delete('q');
        loadPeople(url.pathname + url.search);
    });

    window.addEventListener('popstate', () => {
        loadPeople(window.location.pathname + window.location.search, false);
    });
});
