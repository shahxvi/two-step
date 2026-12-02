const shoeSearch = document.getElementById('shoe-search');
const shoeCards = Array.from(document.querySelectorAll('.shoe-card'));
const searchStatus = document.getElementById('browse-search-status');
const noSearchResults = document.getElementById('browse-no-results');

function filterShoes() {
    const terms = shoeSearch.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
    let visibleShoes = 0;

    shoeCards.forEach((card) => {
        const productText = card.dataset.search.toLocaleLowerCase();
        const variants = JSON.parse(card.dataset.variants).map((variant) => variant.toLocaleLowerCase());
        const matches = terms.length === 0 || terms.every((term) => productText.includes(term)) ||
            variants.some((variant) =>
                terms.every((term) => productText.includes(term) || variant.includes(term))
            );

        card.hidden = !matches;
        if (matches) visibleShoes++;
    });

    noSearchResults.hidden = visibleShoes !== 0;
    searchStatus.textContent = `${visibleShoes} ${visibleShoes === 1 ? 'shoe' : 'shoes'}`;
}

shoeSearch.addEventListener('input', filterShoes);
filterShoes();
