/* One update flow for room search, filters, sorting and pagination. */
document.addEventListener('DOMContentLoaded', function () {
    const container = document.querySelector('.rooms-list');
    const filter = document.getElementById('roomFilter');
    const search = document.getElementById('roomSearchForm');
    if (!container || !filter || !search) return;

    let pendingRequest = null;
    let searchTimer = null;
    const status = document.createElement('p');
    status.className = 'room-list-update-status';
    status.setAttribute('role', 'status');
    container.prepend(status);

    function hideSubmitButton() {
        const button = container.querySelector('#roomSortSubmit');
        if (button) button.hidden = true;
    }
    hideSubmitButton();

    function setParam(url, name, value) {
        if (value) url.searchParams.set(name, value);
        else url.searchParams.delete(name);
    }

    function filterValues() {
        const selected = name => filter.querySelector(`input[data-filter="${name}"]:checked`);
        return {
            room_size: selected('room-type')?.value || '',
            floor: selected('floor')?.value || '',
            balcony: selected('balcony') ? '1' : '',
            discount: selected('discount') ? '1' : ''
        };
    }

    function syncSearchHidden(values) {
        for (const [name, value] of Object.entries(values)) {
            let input = search.querySelector(`input[type="hidden"][name="${name}"]`);
            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                search.appendChild(input);
            }
            input.value = value;
        }
    }

    function buildUrl() {
        const url = new URL(search.action, window.location.href);
        // Keep committed search criteria while an incomplete date/province is being edited.
        const fields = search.checkValidity()
            ? new FormData(search)
            : new URLSearchParams(window.location.search);
        for (const name of ['check_in', 'check_out', 'province']) {
            setParam(url, name, String(fields.get(name) || '').trim());
        }
        const values = filterValues();
        for (const [name, value] of Object.entries(values)) setParam(url, name, value);
        const sort = container.querySelector('#roomSort')?.value || 'default';
        setParam(url, 'sort', sort);
        syncSearchHidden({...values, sort});
        return url;
    }

    async function updateRooms(url, focusSort = false) {
        if (pendingRequest) pendingRequest.abort();
        const request = new AbortController();
        pendingRequest = request;
        container.setAttribute('aria-busy', 'true');
        status.textContent = 'Đang cập nhật danh sách phòng…';
        try {
            const response = await fetch(url.toString(), {
                signal: request.signal,
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            if (!response.ok) throw new Error('Room list request failed');
            const html = await response.text();
            if (request.signal.aborted) return;
            const page = new DOMParser().parseFromString(html, 'text/html');
            const nextList = page.querySelector('.rooms-list');
            if (!nextList) throw new Error('Room list missing from response');
            container.innerHTML = nextList.innerHTML;
            container.prepend(status);
            hideSubmitButton();
            window.history.replaceState(null, '', url.toString());
            syncSearchHidden({...filterValues(), sort: container.querySelector('#roomSort').value});
            if (focusSort) container.querySelector('#roomSort').focus({preventScroll: true});
            status.textContent = '';
        } catch (error) {
            if (error.name !== 'AbortError' && pendingRequest === request) {
                status.textContent = 'Không thể cập nhật danh sách. Vui lòng thử tìm kiếm hoặc chọn lại.';
                const button = container.querySelector('#roomSortSubmit');
                if (button) button.hidden = false;
            }
        } finally {
            if (pendingRequest === request) {
                container.removeAttribute('aria-busy');
                pendingRequest = null;
            }
        }
    }

    filter.addEventListener('change', event => {
        const input = event.target;
        if (!input.matches('.room-filter-input')) return;

        const group = input.dataset.filter;
        if (input.checked && (group === 'room-type' || group === 'floor')) {
            filter.querySelectorAll(`input[data-filter="${group}"]:checked`).forEach(option => {
                if (option !== input) option.checked = false;
            });
        }

        updateRooms(buildUrl());
    });
    document.getElementById('clearRoomFilter')?.addEventListener('click', event => {
        event.preventDefault();
        filter.querySelectorAll('.room-filter-input').forEach(input => { input.checked = false; });
        updateRooms(buildUrl());
    });

    // Bubble to document so the existing date and province validators run first.
    document.addEventListener('submit', event => {
        if (event.target === search) {
            if (event.defaultPrevented) return;
            event.preventDefault();
            clearTimeout(searchTimer);
            updateRooms(buildUrl());
        } else if (event.target.id === 'roomSortForm') {
            event.preventDefault();
            updateRooms(buildUrl(), true);
        }
    });
    search.addEventListener('change', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            if (search.checkValidity()) search.requestSubmit();
        }, 150);
    });
    container.addEventListener('change', event => {
        if (event.target.id === 'roomSort') updateRooms(buildUrl(), true);
    });
    container.addEventListener('click', event => {
        const link = event.target.closest('.room-list-pagination a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        updateRooms(new URL(link.href));
    });
});
