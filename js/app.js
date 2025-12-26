const API_BASE = 'api';

let currentUser = null;
let currentCoworkingId = null;
let selectedSeat = null;

// Инициализация
document.addEventListener('DOMContentLoaded', () => {
    checkAuth();
    setupEventListeners();
});

function setupEventListeners() {
    document.getElementById('login-form').addEventListener('submit', handleLogin);
    document.getElementById('register-form').addEventListener('submit', handleRegister);
    document.getElementById('booking-form').addEventListener('submit', handleBooking);
    document.getElementById('search-input').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') searchCoworkings();
    });

    const startInput = document.getElementById('booking-start');
    const endInput = document.getElementById('booking-end');
    if (startInput && endInput) {
        startInput.addEventListener('change', loadSeatsForTime);
        endInput.addEventListener('change', loadSeatsForTime);
    }
}

function checkAuth() {
    const token = localStorage.getItem('token');
    if (token) {
        try {
            const payload = JSON.parse(atob(token.split('.')[1]));
            if (payload.exp * 1000 > Date.now()) {
                currentUser = payload;
                updateUI();
                loadCoworkings();
            } else {
                logout();
            }
        } catch (e) {
            logout();
        }
    }
}

function updateUI() {
    if (currentUser) {
        document.getElementById('auth-links').style.display = 'none';
        document.getElementById('user-links').style.display = 'flex';
        document.getElementById('user-name').textContent = currentUser.email;
        const adminLink = document.getElementById('admin-link');
        if (currentUser.role === 'admin') {
            adminLink.style.display = 'inline';
        } else if (adminLink) {
            adminLink.style.display = 'none';
        }
    } else {
        document.getElementById('auth-links').style.display = 'flex';
        document.getElementById('user-links').style.display = 'none';
        const adminLink = document.getElementById('admin-link');
        if (adminLink) {
            adminLink.style.display = 'none';
        }
    }
}

function showSection(sectionId) {
    document.querySelectorAll('.section').forEach(section => {
        section.classList.remove('active');
    });
    document.getElementById(sectionId).classList.add('active');
    
    if (sectionId === 'coworkings') {
        loadCoworkings();
    } else if (sectionId === 'my-bookings') {
        loadMyBookings();
    } else if (sectionId === 'admin') {
        showAdminTab('coworkings');
    }
}

async function handleLogin(e) {
    e.preventDefault();
    const email = document.getElementById('login-email').value;
    const password = document.getElementById('login-password').value;
    
    try {
        const response = await fetch(`${API_BASE}/auth/login.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });
        
        const data = await response.json();
        
        if (response.ok) {
            localStorage.setItem('token', data.token);
            currentUser = data.user;
            updateUI();
            showMessage('Успешный вход!', 'success');
            showSection('coworkings');
        } else {
            showMessage(data.message || 'Ошибка входа', 'error');
        }
    } catch (error) {
        showMessage('Ошибка соединения с сервером', 'error');
    }
}

async function handleRegister(e) {
    e.preventDefault();
    const name = document.getElementById('register-name').value;
    const email = document.getElementById('register-email').value;
    const password = document.getElementById('register-password').value;
    
    try {
        const response = await fetch(`${API_BASE}/auth/register.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, email, password })
        });
        
        const data = await response.json();
        
        if (response.ok) {
            showMessage('Регистрация успешна! Войдите в систему.', 'success');
            setTimeout(() => showSection('login'), 2000);
        } else {
            showMessage(data.message || 'Ошибка регистрации', 'error');
        }
    } catch (error) {
        showMessage('Ошибка соединения с сервером', 'error');
    }
}

function logout() {
    localStorage.removeItem('token');
    currentUser = null;
    updateUI();
    showSection('home');
}

async function loadCoworkings(search = '') {
    try {
        const url = search 
            ? `${API_BASE}/coworkings/list.php?search=${encodeURIComponent(search)}`
            : `${API_BASE}/coworkings/list.php`;
        
        const response = await fetch(url);
        const coworkings = await response.json();
        
        const list = document.getElementById('coworkings-list');
        list.innerHTML = '';
        
        if (coworkings.length === 0) {
            list.innerHTML = '<p>Коворкинги не найдены</p>';
            return;
        }
        
        coworkings.forEach(coworking => {
            const card = document.createElement('div');
            card.className = 'coworking-card';
            card.innerHTML = `
                <h3>${coworking.name}</h3>
                <p><strong>Адрес:</strong> ${coworking.address}</p>
                <p>${coworking.description}</p>
                <p><strong>Мест:</strong> ${coworking.available_seats} / ${coworking.total_seats}</p>
                <p class="price">${coworking.price_per_hour} ₽/час</p>
            `;
            card.onclick = () => showCoworkingDetails(coworking.id);
            list.appendChild(card);
        });
    } catch (error) {
        showMessage('Ошибка загрузки коворкингов', 'error');
    }
}

function searchCoworkings() {
    const search = document.getElementById('search-input').value;
    loadCoworkings(search);
}

async function showCoworkingDetails(id) {
    currentCoworkingId = id;
    try {
        const response = await fetch(`${API_BASE}/coworkings/get.php?id=${id}`);
        const coworking = await response.json();
        
        if (response.ok) {
            document.getElementById('coworking-details-title').textContent = coworking.name;
            document.getElementById('coworking-details-content').innerHTML = `
                <p><strong>Адрес:</strong> ${coworking.address}</p>
                <p><strong>Описание:</strong> ${coworking.description}</p>
                <p><strong>Доступно мест:</strong> ${coworking.available_seats} / ${coworking.total_seats}</p>
                <p class="price">Цена: ${coworking.price_per_hour} ₽/час</p>
                ${currentUser ? '<button onclick="showBookingForm()" class="btn-primary">Забронировать</button>' : '<p>Войдите, чтобы забронировать место</p>'}
            `;
            showSection('coworking-details');
        }
    } catch (error) {
        showMessage('Ошибка загрузки деталей', 'error');
    }
}

function showBookingForm() {
    if (!currentUser) {
        showMessage('Необходимо войти в систему', 'error');
        showSection('login');
        return;
    }
    
    const now = new Date();
    now.setMinutes(0);
    const tomorrow = new Date(now);
    tomorrow.setDate(tomorrow.getDate() + 1);
    
    document.getElementById('booking-start').value = formatDateTime(now);
    document.getElementById('booking-end').value = formatDateTime(tomorrow);
    
    showSection('booking');
    loadSeatsForTime();
}

function formatDateTime(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${year}-${month}-${day}T${hours}:${minutes}`;
}

async function handleBooking(e) {
    e.preventDefault();
    
    if (!currentUser) {
        showMessage('Необходимо войти в систему', 'error');
        return;
    }
    
    const startTime = document.getElementById('booking-start').value;
    const endTime = document.getElementById('booking-end').value;

    if (!selectedSeat) {
        showMessage('Выберите место на схеме коворкинга', 'error');
        return;
    }
    
    if (new Date(startTime) >= new Date(endTime)) {
        showMessage('Время окончания должно быть позже времени начала', 'error');
        return;
    }
    
    try {
        const response = await fetch(`${API_BASE}/bookings/create.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({
                coworking_id: currentCoworkingId,
                start_time: startTime,
                end_time: endTime,
                seat_row: selectedSeat.row,
                seat_col: selectedSeat.col
            })
        });
        
        const data = await response.json();
        
        if (response.ok) {
            showMessage(`Бронирование создано! Цена: ${data.total_price} ₽`, 'success');
            setTimeout(() => {
                showSection('my-bookings');
                loadMyBookings();
            }, 2000);
        } else {
            showMessage(data.message || 'Ошибка бронирования', 'error');
        }
    } catch (error) {
        showMessage('Ошибка соединения с сервером', 'error');
    }
}

async function loadMyBookings() {
    if (!currentUser) return;
    
    try {
        const response = await fetch(`${API_BASE}/bookings/my.php`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });
        
        const bookings = await response.json();
        
        const list = document.getElementById('bookings-list');
        list.innerHTML = '';
        
        if (bookings.length === 0) {
            list.innerHTML = '<p>У вас нет бронирований</p>';
            return;
        }
        
        bookings.forEach(booking => {
            const card = document.createElement('div');
            card.className = 'booking-card';
            const startDate = new Date(booking.start_time);
            const endDate = new Date(booking.end_time);
            card.innerHTML = `
                <h3>${booking.coworking_name}</h3>
                <p><strong>Адрес:</strong> ${booking.coworking_address}</p>
                <p><strong>Начало:</strong> ${startDate.toLocaleString('ru-RU')}</p>
                <p><strong>Окончание:</strong> ${endDate.toLocaleString('ru-RU')}</p>
                <p><strong>Цена:</strong> ${booking.total_price} ₽</p>
                <span class="status ${booking.status}">${getStatusText(booking.status)}</span>
            `;
            list.appendChild(card);
        });
    } catch (error) {
        showMessage('Ошибка загрузки бронирований', 'error');
    }
}

function getStatusText(status) {
    const statuses = {
        'confirmed': 'Подтверждено',
        'cancelled': 'Отменено',
        'completed': 'Завершено'
    };
    return statuses[status] || status;
}

function showAdminTab(tab, eventElement = null) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.admin-tab-content').forEach(content => content.style.display = 'none');
    
    if (eventElement) {
        eventElement.classList.add('active');
    } else {
        document.querySelectorAll('.tab-btn').forEach(btn => {
            if (btn.textContent.includes(tab === 'coworkings' ? 'коворкингами' : 'бронирования')) {
                btn.classList.add('active');
            }
        });
    }
    
    document.getElementById(`admin-${tab}`).style.display = 'block';
    
    if (tab === 'coworkings') {
        loadAdminCoworkings();
    } else if (tab === 'bookings') {
        loadAdminBookings();
    }
}

async function loadAdminCoworkings() {
    try {
        const response = await fetch(`${API_BASE}/coworkings/list.php`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });
        
        const coworkings = await response.json();
        
        const list = document.getElementById('admin-coworkings-list');
        list.innerHTML = '';
        
        coworkings.forEach(coworking => {
            const card = document.createElement('div');
            card.className = 'coworking-card';
            card.innerHTML = `
                <h3>${coworking.name}</h3>
                <p>${coworking.address}</p>
                <p>Мест: ${coworking.available_seats} / ${coworking.total_seats}</p>
                <p>Цена: ${coworking.price_per_hour} ₽/час</p>
                <button onclick="editCoworking(${coworking.id})" class="btn-secondary">Редактировать</button>
                <button onclick="deleteCoworking(${coworking.id})" class="btn-secondary" style="background: #dc3545;">Удалить</button>
            `;
            list.appendChild(card);
        });
    } catch (error) {
        showMessage('Ошибка загрузки коворкингов', 'error');
    }
}

async function loadAdminBookings() {
    try {
        const response = await fetch(`${API_BASE}/bookings/all.php`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });
        
        const bookings = await response.json();
        
        const list = document.getElementById('admin-bookings-list');
        list.innerHTML = '';
        
        if (bookings.length === 0) {
            list.innerHTML = '<p>Бронирований нет</p>';
            return;
        }
        
        bookings.forEach(booking => {
            const card = document.createElement('div');
            card.className = 'booking-card';
            const startDate = new Date(booking.start_time);
            const endDate = new Date(booking.end_time);
            card.innerHTML = `
                <h3>${booking.coworking_name}</h3>
                <p><strong>Пользователь:</strong> ${booking.user_name} (${booking.user_email})</p>
                <p><strong>Начало:</strong> ${startDate.toLocaleString('ru-RU')}</p>
                <p><strong>Окончание:</strong> ${endDate.toLocaleString('ru-RU')}</p>
                <p><strong>Цена:</strong> ${booking.total_price} ₽</p>
                <span class="status ${booking.status}">${getStatusText(booking.status)}</span>
            `;
            list.appendChild(card);
        });
    } catch (error) {
        showMessage('Ошибка загрузки бронирований', 'error');
    }
}

function showCreateCoworkingForm() {
    const modal = document.getElementById('modal');
    const modalBody = document.getElementById('modal-body');
    
    modalBody.innerHTML = `
        <h2>Создать коворкинг</h2>
        <form id="create-coworking-form">
            <input type="text" id="create-name" placeholder="Название" required>
            <input type="text" id="create-address" placeholder="Адрес" required>
            <textarea id="create-description" placeholder="Описание" required></textarea>
            <input type="number" id="create-rows" placeholder="Количество рядов" min="1" required>
            <input type="number" id="create-cols" placeholder="Мест в ряду" min="1" required>
            <input type="number" id="create-price" placeholder="Цена за час" min="0" step="0.01" required>
            <button type="submit" class="btn-primary">Создать</button>
        </form>
    `;
    
    modal.style.display = 'block';
    
    document.getElementById('create-coworking-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const data = {
            name: document.getElementById('create-name').value,
            address: document.getElementById('create-address').value,
            description: document.getElementById('create-description').value,
            rows_count: parseInt(document.getElementById('create-rows').value),
            cols: parseInt(document.getElementById('create-cols').value),
            price_per_hour: parseFloat(document.getElementById('create-price').value)
        };
        
        try {
            const response = await fetch(`${API_BASE}/coworkings/create.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('token')}`
                },
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            
            if (response.ok) {
                showMessage('Коворкинг создан!', 'success');
                closeModal();
                loadAdminCoworkings();
            } else {
                showMessage(result.message || 'Ошибка создания', 'error');
            }
        } catch (error) {
            showMessage('Ошибка соединения', 'error');
        }
    });
}

function closeModal() {
    document.getElementById('modal').style.display = 'none';
}

function editCoworking(id) {
    // Реализация редактирования
    showMessage('Функция редактирования в разработке', 'error');
}

async function deleteCoworking(id) {
    if (!confirm('Вы уверены, что хотите удалить этот коворкинг?')) return;
    
    try {
        const response = await fetch(`${API_BASE}/coworkings/delete.php`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({ id })
        });
        
        const result = await response.json();
        
        if (response.ok) {
            showMessage('Коворкинг удален', 'success');
            loadAdminCoworkings();
        } else {
            showMessage(result.message || 'Ошибка удаления', 'error');
        }
    } catch (error) {
        showMessage('Ошибка соединения', 'error');
    }
}

function showMessage(message, type) {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;

    const textSpan = document.createElement('span');
    textSpan.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.className = 'toast-close';
    closeBtn.innerHTML = '&times;';

    let timerId;
    const removeToast = () => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
        if (timerId) {
            clearTimeout(timerId);
        }
    };

    closeBtn.addEventListener('click', removeToast);

    toast.appendChild(textSpan);
    toast.appendChild(closeBtn);
    container.appendChild(toast);

    timerId = setTimeout(removeToast, 5000);
}

// Загрузка и отображение схемы мест для выбранного времени
async function loadSeatsForTime() {
    if (!currentCoworkingId) return;

    const startTime = document.getElementById('booking-start').value;
    const endTime = document.getElementById('booking-end').value;
    if (!startTime || !endTime) return;

    try {
        const params = new URLSearchParams({
            coworking_id: currentCoworkingId,
            start_time: startTime,
            end_time: endTime
        });
        const response = await fetch(`${API_BASE}/coworkings/seats.php?` + params.toString());
        const data = await response.json();
        if (!response.ok) {
            showMessage(data.message || 'Ошибка получения схемы мест', 'error');
            return;
        }
        renderSeatMap(data);
    } catch (error) {
        showMessage('Ошибка загрузки схемы мест', 'error');
    }
}

function renderSeatMap(data) {
    const container = document.getElementById('seat-map-container');
    if (!container) return;

    const { rows, cols, seats } = data;
    container.innerHTML = `
        <h3 class="seat-section-title">Выберите место</h3>
        <div class="seat-grid" id="seat-grid"></div>
        <div class="seat-legend">
            <div class="seat-legend-item">
                <span class="seat-legend-box seat-legend-free"></span> Свободно
            </div>
            <div class="seat-legend-item">
                <span class="seat-legend-box seat-legend-booked"></span> Занято
            </div>
            <div class="seat-legend-item">
                <span class="seat-legend-box seat-legend-selected"></span> Выбрано
            </div>
        </div>
    `;

    const grid = document.getElementById('seat-grid');
    grid.style.gridTemplateColumns = `repeat(${cols}, 40px)`;
    selectedSeat = null;

    for (let r = 1; r <= rows; r++) {
        for (let c = 1; c <= cols; c++) {
            const seatInfo = seats.find(s => s.row === r && s.col === c);
            const status = seatInfo ? seatInfo.status : 'free';
            const div = document.createElement('div');
            div.className = `seat ${status}`;
            div.textContent = `${r}-${c}`;

            if (status === 'free') {
                div.addEventListener('click', () => {
                    document.querySelectorAll('.seat.selected').forEach(s => s.classList.remove('selected'));
                    div.classList.add('selected');
                    selectedSeat = { row: r, col: c };
                });
            }

            grid.appendChild(div);
        }
    }
}

