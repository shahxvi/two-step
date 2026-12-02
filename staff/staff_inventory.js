const inventorySearch = document.getElementById('inventory-search');
const inventoryGroups = Array.from(document.querySelectorAll('.inventory-group'));
const searchStatus = document.getElementById('inventory-search-status');
const noSearchResults = document.getElementById('inventory-no-results');
const groupOpenStates = new Map();
let isSearchActive = false;

function filterInventory() {
    const queryTerms = inventorySearch.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
    const searching = queryTerms.length > 0;
    let visibleGroups = 0;
    let matchingVariants = 0;

    if (searching && !isSearchActive) {
        inventoryGroups.forEach((group) => groupOpenStates.set(group, group.open));
        isSearchActive = true;
    } else if (!searching && isSearchActive) {
        inventoryGroups.forEach((group) => {
            group.open = groupOpenStates.get(group) ?? false;
        });
        groupOpenStates.clear();
        isSearchActive = false;
    }

    inventoryGroups.forEach((group) => {
        const modelText = group.dataset.search.toLocaleLowerCase();
        const rows = Array.from(group.querySelectorAll('tbody tr'));
        const matchingRows = rows.filter((row) => {
            const rowText = `${modelText} ${row.dataset.search}`.toLocaleLowerCase();
            return queryTerms.every((term) => rowText.includes(term));
        });
        const matchingRowSet = new Set(matchingRows);

        group.hidden = matchingRows.length === 0;
        rows.forEach((row) => {
            row.hidden = searching && !matchingRowSet.has(row);
        });

        if (group.hidden) return;

        visibleGroups++;
        matchingVariants += matchingRows.length;

        if (searching) {
            group.open = matchingRows.length < rows.length
                ? true
                : (groupOpenStates.get(group) ?? group.open);
        }
    });

    noSearchResults.hidden = visibleGroups !== 0;
    searchStatus.textContent = searching
        ? `Showing ${matchingVariants} matching ${matchingVariants === 1 ? 'variant' : 'variants'} across ${visibleGroups} ${visibleGroups === 1 ? 'shoe model' : 'shoe models'}.`
        : `${inventoryGroups.length} shoe models`;
}

inventorySearch.addEventListener('input', filterInventory);
filterInventory();
