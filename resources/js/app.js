function setElementVisible(element, visible, displayClass = null) {
    if (!element) {
        return;
    }

    element.hidden = !visible;
    element.style.display = visible ? '' : 'none';
    element.classList.toggle('hidden', !visible);

    if (displayClass) {
        element.classList.toggle(displayClass, visible);
    }
}

function initCatalogSearch() {
    const root = document.querySelector('[data-catalog-root]');
    if (!root) {
        return;
    }

    const input = root.querySelector('[data-catalog-search-input]');
    const statusEl = root.querySelector('[data-search-status]');
    const emptyEl = root.querySelector('[data-catalog-empty]');

    if (!input) {
        return;
    }

    let initialSearch = (root.dataset.initialSearch || '').trim().toLowerCase();
    const baseUrl = root.dataset.baseUrl || window.location.pathname;
    let loadingFullCatalog = false;

    const renderEmptyState = (show) => {
        if (!emptyEl) {
            return;
        }

        if (!show) {
            setElementVisible(emptyEl, false, 'grid');
            return;
        }

        if (!emptyEl.hasChildNodes()) {
            const message = document.createElement('p');
            message.className = 'text-muted-foreground';
            message.textContent = 'Menu tidak ditemukan.';

            const resetButton = document.createElement('button');
            resetButton.type = 'button';
            resetButton.className = 'admin-button admin-button-outline';
            resetButton.textContent = 'Hapus pencarian';
            resetButton.addEventListener('click', clearSearch);

            emptyEl.append(message, resetButton);
        }

        setElementVisible(emptyEl, true, 'grid');
    };

    const hydrateFullCatalog = async () => {
        if (loadingFullCatalog) {
            return false;
        }

        loadingFullCatalog = true;

        try {
            const response = await fetch(baseUrl, { headers: { Accept: 'text/html' } });
            if (!response.ok) {
                return false;
            }

            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const freshResults = doc.querySelector('[data-catalog-results]');

            if (!freshResults) {
                return false;
            }

            const currentResults = root.querySelector('[data-catalog-results]');
            if (currentResults) {
                currentResults.replaceWith(freshResults);
            } else if (emptyEl) {
                emptyEl.after(freshResults);
            }

            initialSearch = '';
            root.dataset.initialSearch = '';
            window.history.replaceState({}, '', baseUrl);

            return true;
        } catch {
            return false;
        } finally {
            loadingFullCatalog = false;
        }
    };

    const applyFilter = async () => {
        // Halaman dibuka dengan ?cari=... dari server, muat katalog penuh sekali jika filter diperluas.
        const initialQuery = input.value.trim().toLowerCase();
        if (initialSearch !== '' && !initialQuery.includes(initialSearch)) {
            const hydrated = await hydrateFullCatalog();
            if (!hydrated) {
                return false;
            }
        }

        const rawQuery = input.value.trim();
        const query = rawQuery.toLowerCase();

        const resultsContainer = root.querySelector('[data-catalog-results]');
        if (!resultsContainer) {
            return false;
        }

        const sections = resultsContainer.querySelectorAll('[data-category-section]');
        let totalVisible = 0;

        sections.forEach((section) => {
            const cards = section.querySelectorAll('[data-menu-card]');
            let visibleInSection = 0;

            cards.forEach((card) => {
                const name = (card.dataset.menuName || '').toLowerCase();
                const matches = query === '' || name.includes(query);
                setElementVisible(card, matches);

                if (matches) {
                    visibleInSection += 1;
                }
            });

            setElementVisible(section, visibleInSection > 0);
            totalVisible += visibleInSection;

            const countEl = section.querySelector('[data-category-count]');
            if (countEl) {
                countEl.textContent = `${visibleInSection} menu`;
            }
        });

        setElementVisible(resultsContainer, totalVisible > 0, 'grid');

        if (statusEl) {
            if (query !== '' && totalVisible > 0) {
                statusEl.textContent = `Menampilkan ${totalVisible} menu untuk "${rawQuery}".`;
                setElementVisible(statusEl, true);
            } else {
                statusEl.textContent = '';
                setElementVisible(statusEl, false);
            }
        }

        renderEmptyState(totalVisible === 0);

        return true;
    };

    const clearSearch = async () => {
        input.value = '';
        await applyFilter();
        input.focus();
    };

    input.addEventListener('input', applyFilter);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCatalogSearch);
} else {
    initCatalogSearch();
}
