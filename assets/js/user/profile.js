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

function showQRCode(bookingCode) {
            alert('Menampilkan QR Code untuk booking: ' + bookingCode);
            // TODO: Implement QR Code modal
        }

        function contactSupport() {
            window.open('https://wa.me/6281234567890?text=Halo, saya butuh bantuan', '_blank');
        }

const logoutBtn = document.getElementById('logoutBtn');
const modal = document.getElementById('logoutModal');
const cancelBtn = document.getElementById('cancelLogout');

if (logoutBtn) {
    logoutBtn.addEventListener('click', e => {
        e.preventDefault();
        modal.style.display = 'flex';
    });
}

if (cancelBtn) {
    cancelBtn.addEventListener('click', () => {
        modal.style.display = 'none';
    });
}
