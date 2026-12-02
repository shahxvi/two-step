const ordersSearch = document.getElementById('orders-search');
const orderGroups = Array.from(document.querySelectorAll('.order-group'));
const searchStatus = document.getElementById('orders-search-status');
const noSearchResults = document.getElementById('orders-no-results');

function filterOrders() {
    const queryTerms = ordersSearch.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
    const orderGroups = Array.from(document.querySelectorAll('#order-groups .order-group'));
    let visibleOrders = 0;

    orderGroups.forEach((group) => {
        const orderText = group.dataset.search.toLocaleLowerCase();
        const matches = queryTerms.every((term) => orderText.includes(term));
        group.hidden = !matches;
        if (matches) visibleOrders++;
    });

    noSearchResults.hidden = visibleOrders !== 0 || orderGroups.length === 0;
    searchStatus.textContent = queryTerms.length
        ? `Showing ${visibleOrders} matching ${visibleOrders === 1 ? 'order' : 'orders'}.`
        : `${orderGroups.length} ${orderGroups.length === 1 ? 'order' : 'orders'}`;
}

ordersSearch.addEventListener('input', filterOrders);
filterOrders();
