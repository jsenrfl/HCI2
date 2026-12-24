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

    const filterButtons = document.querySelectorAll('.category-chip');
    const cards = document.querySelectorAll('.idea-card');
    const searchInput = document.querySelector('#idea-search');
    const emptyState = document.querySelector('#empty-state');
    let activeCategory = 'all';

    function filterIdeas() {
        const searchTerm = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visibleCount = 0;

        cards.forEach((card) => {
            const categoryMatches = activeCategory === 'all' || card.dataset.category === activeCategory;
            const searchMatches = !searchTerm || card.dataset.search.includes(searchTerm);
            const shouldShow = categoryMatches && searchMatches;
            card.hidden = !shouldShow;
            if (shouldShow) visibleCount += 1;
        });

        if (emptyState) emptyState.hidden = visibleCount !== 0;
    }

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            filterButtons.forEach((item) => item.classList.remove('active'));
            button.classList.add('active');
            activeCategory = button.dataset.filter;
            filterIdeas();
        });
    });

    if (searchInput) searchInput.addEventListener('input', filterIdeas);

    document.querySelectorAll('.save-button').forEach((button) => {
        button.addEventListener('click', () => {
            const isSaved = button.getAttribute('aria-pressed') === 'true';
            button.setAttribute('aria-pressed', String(!isSaved));
            button.textContent = isSaved ? '♡' : '♥';
        });
    });
});
