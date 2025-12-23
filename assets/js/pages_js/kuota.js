// ================================================
// KUOTA.JS - Dynamic Quota Management
// MB-Pass - Sistem Informasi Pendakian
// ================================================

// Global variables
let currentDate = new Date();
let selectedDate = null;
let quotaData = {};

// API Base URL - Untuk struktur: mb-pass/config/api_kuota.php
// Dari pages/kuota.php ke config/api_kuota.php
const API_URL = '../config/api_kuota.php';

// ================================================
// INITIALIZATION
// ================================================
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

async function initializeApp() {
    // Set default selected date to today
    selectedDate = formatDate(new Date());
    
    // Load initial data
    await loadQuotaData(selectedDate, 7);
    
    // Render calendar
    renderCalendar();
    
    // Setup event listeners
    setupEventListeners();
    
    // Setup scroll animation
    setupScrollAnimations();
}

// ================================================
// DATA LOADING FUNCTIONS
// ================================================
async function loadQuotaData(startDate, days = 7) {
    try {
        showLoading();
        
        const response = await fetch(`${API_URL}?action=get_range&tanggal=${startDate}&days=${days}`);
        const result = await response.json();
        
        if (result.success) {
            quotaData = result.data;
            
            // Update UI
            renderDateSlider(quotaData);
            renderQuotaCards(getQuotaForDate(startDate));
            
            hideLoading();
        } else {
            console.error('Failed to load quota data:', result.message);
            showError('Gagal memuat data kuota');
        }
    } catch (error) {
        console.error('Error loading quota data:', error);
        showError('Terjadi kesalahan saat memuat data');
    }
}

async function loadQuotaByDate(date) {
    try {
        const response = await fetch(`${API_URL}?action=get_by_date&tanggal=${date}`);
        const result = await response.json();
        
        if (result.success) {
            renderQuotaCards(result.data);
        } else {
            console.error('Failed to load quota for date:', result.message);
        }
    } catch (error) {
        console.error('Error loading quota by date:', error);
    }
}

async function loadCalendarMonth(year, month) {
    try {
        const response = await fetch(`${API_URL}?action=get_calendar_month&tahun=${year}&bulan=${month}`);
        const result = await response.json();
        
        if (result.success) {
            return result.data;
        }
    } catch (error) {
        console.error('Error loading calendar month:', error);
    }
    return {};
}

// ================================================
// DATE SLIDER RENDERING
// ================================================
function renderDateSlider(data) {
    const datesContainer = document.querySelector('.dates');
    if (!datesContainer) return;
    
    datesContainer.innerHTML = '';
    
    data.forEach((dateData, index) => {
        const dateBox = createDateBox(dateData, index === 0);
        datesContainer.appendChild(dateBox);
    });
}

function createDateBox(dateData, isActive = false) {
    const dateBox = document.createElement('div');
    dateBox.className = 'date-box' + (isActive ? ' active' : '');
    dateBox.dataset.date = dateData.tanggal;
    
    // Determine progress bar color based on average percentage
    const progressColor = getProgressBarClass(dateData.avg_persentase_terisi);
    
    dateBox.innerHTML = `
        <span>${dateData.tanggal_indo.hari_singkat}</span>
        <h2>${dateData.tanggal_indo.tanggal}</h2>
        <div class="progress-container">
            <div class="progress-bar ${progressColor}" style="width: ${dateData.avg_persentase_terisi}%;"></div>
        </div>
    `;
    
    // Add click event
    dateBox.addEventListener('click', function() {
        selectDate(dateData.tanggal);
    });
    
    return dateBox;
}

function getProgressBarClass(percentage) {
    if (percentage >= 80) return 'orange';
    if (percentage >= 60) return 'yellow';
    if (percentage >= 40) return 'red';
    return 'green';
}

// ================================================
// QUOTA CARDS RENDERING
// ================================================
function renderQuotaCards(data) {
    if (!data) return;
    
    // Update header
    const quotaHeader = document.querySelector('.quota-header h1');
    if (quotaHeader) {
        quotaHeader.textContent = `Kuota untuk ${data.tanggal_indo.formatted}`;
    }
    
    // Update cards
    const quotaSection = document.querySelector('.quota-section');
    if (!quotaSection) return;
    
    // Remove old cards except header and summary
    const oldCards = quotaSection.querySelectorAll('.quota-card');
    oldCards.forEach(card => card.remove());
    
    // Add new cards
    const header = quotaSection.querySelector('.quota-header');
    data.jalur.forEach(jalur => {
        const card = createQuotaCard(jalur);
        quotaSection.insertBefore(card, quotaSection.querySelector('.total-summary'));
    });
    
    // Update total summary
    updateTotalSummary(data);
}

function createQuotaCard(jalur) {
    const card = document.createElement('div');
    card.className = 'quota-card';
    
    // Pastikan persentase_terisi adalah number
    const persentaseTerisi = parseFloat(jalur.persentase_terisi) || 0;
    
    // Determine border color
    const borderColor = jalur.color_indicator === 'green' ? '#10b981' : 
                       jalur.color_indicator === 'yellow' ? '#fbbf24' : '#ef4444';
    card.style.borderLeftColor = borderColor;
    
    // Determine status dot color
    const statusColor = jalur.color_indicator === 'green' ? '#10b981' : 
                       jalur.color_indicator === 'yellow' ? '#fbbf24' : '#ef4444';
    
    // Determine progress fill color
    const progressColor = jalur.color_indicator === 'green' ? '#10b981' : 
                         jalur.color_indicator === 'yellow' ? '#fbbf24' : '#ef4444';
    
    card.innerHTML = `
        <div class="quota-card-header">
            <div class="quota-info">
                <div class="quota-title">
                    <h3>Jalur ${jalur.nama_jalur}</h3>
                    <span class="quota-badge">${jalur.tingkat_kesulitan}</span>
                </div>
                
                <div class="quota-details">
                    <div class="quota-detail-item">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        Kuota: ${jalur.kuota_total} orang/hari
                    </div>
                    
                    <div class="quota-detail-item">
                        Rp ${formatRupiah(jalur.harga)}/orang
                    </div>
                </div>
            </div>
            
            <div class="quota-status">
                <div class="status-indicator">
                    <div class="status-dot" style="background-color: ${statusColor};"></div>
                    <span style="color: ${statusColor};">${jalur.status_text}</span>
                </div>
                
                <div style="text-align: right;">
                    <div class="availability">${jalur.sisa_kuota}</div>
                    <div class="availability-label">tersisa</div>
                </div>
                
                <button class="register-button" 
                        ${jalur.sisa_kuota === 0 ? 'disabled' : ''} 
                        data-jalur-id="${jalur.jalur_id}"
                        data-tanggal="${selectedDate}"
                        onclick="handleRegistration(${jalur.jalur_id}, '${selectedDate}')">
                    Daftar <span>→</span>
                </button>
            </div>
        </div>
        
        <div class="quota-progress">
            <div class="progress-fill" style="width: ${persentaseTerisi}%; background-color: ${progressColor};"></div>
        </div>
        
        <div class="quota-footer">
            <div class="quota-stats">
                <div class="stat">
                    <span class="stat-label">Terisi</span>
                    <span class="stat-value">${jalur.kuota_terisi}</span>
                </div>
                <div class="stat">
                    <span class="stat-label">Total</span>
                    <span class="stat-value">${jalur.kuota_total}</span>
                </div>
                <div class="stat">
                    <span class="stat-label">Persentase</span>
                    <span class="stat-value">${persentaseTerisi.toFixed(1)}%</span>
                </div>
            </div>
        </div>
    `;
    
    return card;
}

function updateTotalSummary(data) {
    const totalSummary = document.querySelector('.total-summary');
    if (!totalSummary) return;
    
    const totalAvailable = data.jalur.reduce((sum, jalur) => sum + jalur.sisa_kuota, 0);
    const totalQuota = data.jalur.reduce((sum, jalur) => sum + jalur.kuota_total, 0);
    
    totalSummary.querySelector('.total-number').textContent = totalAvailable;
    totalSummary.querySelector('.total-label').textContent = `dari ${totalQuota} slot`;
}

// ================================================
// CALENDAR RENDERING
// ================================================
async function renderCalendar() {
    const calendarDays = document.getElementById('calendarDays');
    const currentMonth = document.getElementById('currentMonth');
    
    if (!calendarDays || !currentMonth) return;
    
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth();
    
    // Update month display
    currentMonth.textContent = new Date(year, month).toLocaleDateString('id-ID', { 
        month: 'long', 
        year: 'numeric' 
    });
    
    // Load calendar data
    const calendarData = await loadCalendarMonth(year, month + 1);
    
    // Clear calendar
    calendarDays.innerHTML = '';
    
    // Get first day of month
    const firstDay = new Date(year, month, 1).getDay();
    
    // Get days in month
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    
    // Get days in previous month
    const daysInPrevMonth = new Date(year, month, 0).getDate();
    
    // Add previous month's trailing days
    for (let day = firstDay; day > 0; day--) {
        const dayDiv = document.createElement('div');
        dayDiv.className = 'calendar-day other-month';
        dayDiv.textContent = daysInPrevMonth - day + 1;
        calendarDays.appendChild(dayDiv);
    }
    
    // Add current month's days
    const today = new Date();
    for (let day = 1; day <= daysInMonth; day++) {
        const dayDiv = document.createElement('div');
        dayDiv.className = 'calendar-day';
        
        const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        
        // Check if it's today
        if (year === today.getFullYear() && month === today.getMonth() && day === today.getDate()) {
            dayDiv.classList.add('today');
        }
        
        // Check if it's selected
        if (dateStr === selectedDate) {
            dayDiv.classList.add('selected');
        }
        
        // Add availability indicator
        if (calendarData[dateStr]) {
            const indicator = document.createElement('div');
            indicator.className = 'date-indicator';
            indicator.style.backgroundColor = calendarData[dateStr].color_indicator === 'green' ? '#10b981' :
                                             calendarData[dateStr].color_indicator === 'yellow' ? '#fbbf24' : '#ef4444';
            dayDiv.appendChild(indicator);
        }
        
        dayDiv.innerHTML += day;
        dayDiv.onclick = () => selectDateFromCalendar(dateStr);
        calendarDays.appendChild(dayDiv);
    }
    
    // Next month's days
    const totalCells = calendarDays.children.length;
    const remainingCells = 42 - totalCells; // 6 weeks * 7 days
    for (let day = 1; day <= remainingCells; day++) {
        const dayDiv = document.createElement('div');
        dayDiv.className = 'calendar-day other-month';
        dayDiv.textContent = day;
        calendarDays.appendChild(dayDiv);
    }
}

function previousMonth() {
    currentDate.setMonth(currentDate.getMonth() - 1);
    renderCalendar();
}

function nextMonth() {
    currentDate.setMonth(currentDate.getMonth() + 1);
    renderCalendar();
}

// ================================================
// DATE SELECTION HANDLING
// ================================================
function selectDate(date) {
    selectedDate = date;
    
    // Update active date box
    document.querySelectorAll('.date-box').forEach(box => {
        box.classList.remove('active');
        if (box.dataset.date === date) {
            box.classList.add('active');
        }
    });
    
    // Load and render quota for selected date
    loadQuotaByDate(date);
}

async function selectDateFromCalendar(date) {
    selectedDate = date;
    
    // Load 7 days starting from selected date
    await loadQuotaData(date, 7);
    
    // Scroll to date slider
    const dateSection = document.querySelector('.date');
    if (dateSection) {
        dateSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// ================================================
// EVENT LISTENERS SETUP
// ================================================
function setupEventListeners() {
    // Header scroll effect
    window.addEventListener('scroll', function() {
        const header = document.querySelector('header');
        if (window.scrollY > 50) {
            header.style.backgroundColor = 'rgba(16, 34, 16, 0.9)';
            header.style.boxShadow = '0 2px 10px rgba(0,0,0,0.3)';
        } else {
            header.style.backgroundColor = '#102210';
            header.style.boxShadow = 'none';
        }
    });
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // Date slider navigation
    const datesContainer = document.querySelector('.dates');
    const nextBtn = document.querySelector('.next');
    const prevBtn = document.querySelector('.previous');
    
    if (datesContainer && nextBtn && prevBtn) {
        const scrollAmount = 160;
        
        nextBtn.addEventListener('click', () => {
            datesContainer.scrollBy({
                left: scrollAmount,
                behavior: 'smooth'
            });
        });
        
        prevBtn.addEventListener('click', () => {
            datesContainer.scrollBy({
                left: -scrollAmount,
                behavior: 'smooth'
            });
        });
    }
}

// ================================================
// SCROLL ANIMATIONS
// ================================================
function setupScrollAnimations() {
    const observerOptions = {
        threshold: 0.2
    };
    
    const cardObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '0';
                entry.target.style.transform = 'translateY(30px)';
                
                setTimeout(() => {
                    entry.target.style.transition = 'all 0.6s ease-out';
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }, 100);
                
                cardObserver.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    // Observe quota cards
    document.querySelectorAll('.quota-card').forEach(card => {
        cardObserver.observe(card);
    });
}

// ================================================
// REGISTRATION HANDLING
// ================================================
function handleRegistration(jalurId, tanggal) {
    // Check if user is logged in
    const isLoggedIn = checkUserLogin();
    
    if (!isLoggedIn) {
        // Redirect to login page with return URL
        const returnUrl = encodeURIComponent(`../process/regist_page.php?jalur=${jalurId}&tanggal=${tanggal}`);
        window.location.href = `../auth/login.php?return=${returnUrl}`;
        return;
    }
    
    // If logged in, redirect to registration page with parameters
    window.location.href = `../process/regist_page.php?jalur=${jalurId}&tanggal=${tanggal}`;
}

function checkUserLogin() {
    // Check if user is logged in via PHP session
    // This will be injected from PHP
    return window.userLoggedIn || false;
}

// ================================================
// UTILITY FUNCTIONS
// ================================================
function formatDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function formatRupiah(angka) {
    return new Intl.NumberFormat('id-ID').format(angka);
}

function getQuotaForDate(date) {
    return quotaData.find(data => data.tanggal === date);
}

function showLoading() {
    const loadingOverlay = document.getElementById('loadingOverlay');
    if (loadingOverlay) {
        loadingOverlay.style.display = 'flex';
    }
}

function hideLoading() {
    const loadingOverlay = document.getElementById('loadingOverlay');
    if (loadingOverlay) {
        loadingOverlay.style.display = 'none';
    }
}

function showError(message) {
    alert(message);
}

// ================================================
// EXPORT FUNCTIONS FOR CALENDAR NAVIGATION
// ================================================
window.previousMonth = previousMonth;
window.nextMonth = nextMonth;
window.selectDate = selectDate;
window.handleRegistration = handleRegistration;

// ================================================
// LOGOUT MODAL HANDLING
// ================================================
const logoutBtn = document.getElementById('logoutBtn');
const modal = document.getElementById('logoutModal');
const cancelBtn = document.getElementById('cancelLogout');

if (logoutBtn && modal && cancelBtn) {
    logoutBtn.addEventListener('click', e => {
        e.preventDefault();
        modal.style.display = 'flex';
    });

    cancelBtn.addEventListener('click', () => {
        modal.style.display = 'none';
    });
}