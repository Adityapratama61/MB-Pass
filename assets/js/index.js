// Contoh Logika Dasar
const cards = document.querySelectorAll('.path-card');

cards.forEach(card => {
    const quotaText = card.querySelector('.quota-number strong').innerText; // Ambil angka 23
    const totalText = card.querySelector('.quota-number').innerText.split('/')[1]; // Ambil angka 50
    const bar = card.querySelector('.progress-bar');
    
    const percentage = (parseInt(quotaText) / parseInt(totalText)) * 100;
    bar.style.width = percentage + '%';
});

window.addEventListener('scroll', function() {
    const header = document.querySelector('header');
    if (window.scrollY > 50) {
        header.style.backgroundColor = 'rgba(16, 34, 16, 0.9)'; // Sedikit transparan saat scroll
        header.style.boxShadow = '0 2px 10px rgba(0,0,0,0.3)';
    } else {
        header.style.backgroundColor = '#102210';
        header.style.boxShadow = 'none';
    }
});

const counters = document.querySelectorAll('.counter');

// Fungsi untuk menjalankan animasi
const runCounter = () => {
    counters.forEach(counter => {
        const updateCount = () => {
            const target = +counter.getAttribute('data-target'); // Mengambil 3145, 3, atau 120
            const count = +counter.innerText.replace(/,/g, ''); // Menghapus koma saat kalkulasi
            
            // Mengatur kecepatan: angka besar bertambah lebih cepat, angka kecil lebih lambat
            // Semakin besar pembagi (200), semakin halus animasinya
            const speed = target > 1000 ? 150 : 50; 
            const increment = target / speed;

            if (count < target) {
                // Tambahkan angka dan pastikan tidak melebihi target dengan Math.min
                const nextValue = Math.min(target, count + increment);
                
                // Tampilkan angka dengan format ribuan (misal: 3,145)
                counter.innerText = Math.ceil(nextValue).toLocaleString('en-US');
                
                // Rekursi setiap 20ms sampai target tercapai
                setTimeout(updateCount, 20);
            } else {
                // Pastikan angka terakhir tepat di target
                counter.innerText = target.toLocaleString('en-US');
            }
        };
        
        updateCount();
    });
};

// Intersection Observer agar animasi hanya jalan saat di-scroll ke area tersebut
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            runCounter();
            observer.unobserve(entry.target); // Hanya jalankan animasi satu kali
        }
    });
}, { threshold: 0.5 });

// Jalankan pengawasan pada container info-cart
const infoCart = document.querySelector('.info-cart');
if (infoCart) {
    observer.observe(infoCart);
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
