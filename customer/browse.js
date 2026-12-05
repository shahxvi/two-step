const searchForm = document.getElementById('browse-search-form');
const shoeSearch = document.getElementById('shoe-search');
const searchButton = searchForm.querySelector('.browse-search-button');
const shoeCards = Array.from(document.querySelectorAll('.shoe-card'));
const searchStatus = document.getElementById('browse-search-status');
const noSearchResults = document.getElementById('browse-no-results');

function filterShoes(searchTerm) {
    const terms = searchTerm.toLocaleLowerCase().split(/\s+/).filter(Boolean);
    let visibleShoes = 0;

    shoeCards.forEach((card) => {
        const productText = card.dataset.search.toLocaleLowerCase();
        const variants = JSON.parse(card.dataset.variants).map((variant) => variant.toLocaleLowerCase());
        const matches = terms.every((term) => productText.includes(term)) ||
            variants.some((variant) =>
                terms.every((term) => productText.includes(term) || variant.includes(term))
            );

        card.hidden = !matches;
        if (matches) visibleShoes++;
    });

    noSearchResults.hidden = visibleShoes !== 0;
    searchStatus.textContent = `${visibleShoes} ${visibleShoes === 1 ? 'shoe' : 'shoes'} found`;
}

searchStatus.textContent = `${shoeCards.length} ${shoeCards.length === 1 ? 'shoe' : 'shoes'} available`;

searchForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const searchTerm = shoeSearch.value.trim();

    if (!searchTerm) {
        searchStatus.textContent = 'Enter a search term before searching.';
        shoeSearch.focus();
        return;
    }

    searchButton.disabled = true;
    searchStatus.textContent = 'Searching...';

    try {
        const response = await fetch('customer/browse.php', {
            method: 'POST',
            body: new URLSearchParams(new FormData(searchForm)),
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.error || 'Unable to record your search. Please try again.');
        }

        filterShoes(searchTerm);
    } catch (error) {
        searchStatus.textContent = error.message || 'Unable to record your search. Please try again.';
    } finally {
        searchButton.disabled = false;
    }
});
