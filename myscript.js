let currentPage = {};
let perPage = {};
let framesPerRow = {};
let iframeRefsGlobal = [];

function toggleIps(userId) {
    const container = document.getElementById('user-ips-' + userId);

    if (container.style.display === 'block') {
        container.innerHTML = '';
        container.style.display = 'none';
        return;
    }

    fetch(`get_user_ips.php?user_id=${userId}`)
        .then(res => res.json())
        .then(data => {
            if (!data.length) {
                container.innerHTML = 'Aucune IP trouvée.';
                container.style.display = 'block';
                return;
            }

            currentPage[userId] = 1;
            perPage[userId] = 12;
            framesPerRow[userId] = 4;

            renderPagination(data, userId);
        });
}

function renderPagination(data, userId) {
    const container = document.getElementById('user-ips-' + userId);
    container.style.display = 'block';
    container.innerHTML = '';

    // Trier les données par label (ordre alphabétique croissant, insensible à la casse)
    data.sort((a, b) => {
        return a.label.localeCompare(b.label, 'fr', { sensitivity: 'base' });
    });

    const selectWrapper = document.createElement('div');
    selectWrapper.className = 'select-container';

    // IPs per page select
    const perPageSelect = document.createElement('select');
    [5, 12, 20, 50, 100].forEach(n => {
        const opt = document.createElement('option');
        opt.value = n;
        opt.textContent = `${n} IPs par page`;
        if (n === perPage[userId]) opt.selected = true;
        perPageSelect.appendChild(opt);
    });
    perPageSelect.onchange = () => {
        perPage[userId] = parseInt(perPageSelect.value);
        renderPagination(data, userId);
    };
    selectWrapper.appendChild(perPageSelect);

    // Iframes per row select
    const perRowSelect = document.createElement('select');
    [1, 2, 3, 4, 5, 6].forEach(n => {
        const opt = document.createElement('option');
        opt.value = n;
        opt.textContent = `${n} frame(s) par ligne`;
        if (n === framesPerRow[userId]) opt.selected = true;
        perRowSelect.appendChild(opt);
    });
    perRowSelect.onchange = () => {
        framesPerRow[userId] = parseInt(perRowSelect.value);
        renderPagination(data, userId);
    };
    selectWrapper.appendChild(perRowSelect);

    container.appendChild(selectWrapper);

    const totalPages = Math.ceil(data.length / perPage[userId]);

    function createPaginationNav(userId, current, totalPages) {
        const nav = document.createElement('div');
        nav.className = 'pagination-btns';

        for (let i = 1; i <= totalPages; i++) {
            const btn = document.createElement('button');
            btn.textContent = i;
            btn.onclick = () => {
                currentPage[userId] = i;
                renderPagination(data, userId);
            };
            if (i === currentPage[userId]) {
                btn.className = 'active';
            }
            nav.appendChild(btn);
        }

        return nav;
    }

    // Pagination top
    container.appendChild(createPaginationNav(userId, currentPage[userId], totalPages));

    // Iframes grid
    const start = (currentPage[userId] - 1) * perPage[userId];
    const end = start + perPage[userId];
    const pageData = data.slice(start, end);

    const grid = document.createElement('div');
    grid.style.display = 'grid';
    grid.style.gridTemplateColumns = `repeat(${framesPerRow[userId]}, 1fr)`;
    grid.style.gap = '20px';
    grid.style.marginTop = '20px';

    pageData.forEach(entry => {
        const wrapper = document.createElement('div');
        wrapper.style.border = '1px solid #ccc';
        wrapper.style.padding = '10px';
        wrapper.style.textAlign = 'center';
        wrapper.style.backgroundColor = '#f9f9f9';

        const label = document.createElement('h4');
        label.textContent = `${entry.label} | ${entry.ip_address}`;
        wrapper.appendChild(label);

        const iframe = document.createElement('iframe');
        iframe.src = `http://${entry.ip_address}:8066`;
        iframe.width = '100%';
        iframe.height = '450';
        iframe.style.border = '1px solid #999';
        wrapper.appendChild(iframe);

        iframeRefsGlobal.push(iframe);

        grid.appendChild(wrapper);
    });

    container.appendChild(grid);

    // Pagination bottom
    container.appendChild(createPaginationNav(userId, currentPage[userId], totalPages));
}


function refreshAllFrames() {
    iframeRefsGlobal.forEach(iframe => {
        try {
            const base = iframe.src.split('?')[0];
            iframe.src = `${base}?ts=${Date.now()}`;
        } catch (e) {
            console.warn("Erreur lors du rafraîchissement d’une iframe :", e);
        }
    });
    console.log("✅ Toutes les iframes ont été rechargées");
}
