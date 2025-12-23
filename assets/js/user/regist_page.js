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

document.addEventListener('DOMContentLoaded', () => {
    
    // --- ACCORDION LOGIC ---
    const faqQuestions = document.querySelectorAll('.req-question');

    faqQuestions.forEach(question => {
        question.addEventListener('click', () => {
            // Toggle class active untuk rotasi panah
            question.classList.toggle('active');

            // Kontrol tinggi panel jawaban (Slide effect)
            const answer = question.nextElementSibling;
            
            if (question.classList.contains('active')) {
                answer.style.maxHeight = answer.scrollHeight + "px";
            } else {
                answer.style.maxHeight = 0;
            }
        });
    });

    // --- CHECKBOX VALIDATION LOGIC ---
    const checkbox = document.getElementById('agreeCheckbox'); 
    const formCard = document.getElementById('formCard'); 
    const submitBtn = document.getElementById('submitBtn');

    checkbox.addEventListener('change', function() {
        if (this.checked) {
            // JIKA DICENTANG: Buka form dan enable button
            formCard.classList.add('enabled'); 
            formCard.classList.remove('disabled-overlay');
            if (submitBtn) submitBtn.disabled = false;
        } else {
            // JIKA TIDAK DICENTANG: Kunci kembali
            formCard.classList.remove('enabled');
            formCard.classList.add('disabled-overlay');
            if (submitBtn) submitBtn.disabled = true;
        }
    });

    // --- FORM VALIDATION ---
    const form = document.getElementById('registrationForm');
    if (form) {
        form.addEventListener('submit', (e) => {
            // Basic validation
            const jumlahPendaki = document.getElementById('jumlahPendaki');
            const maxKuota = parseInt(jumlahPendaki.getAttribute('max'));
            
            if (parseInt(jumlahPendaki.value) > maxKuota) {
                e.preventDefault();
                alert(`Jumlah pendaki tidak boleh melebihi ${maxKuota} orang (kuota tersisa)`);
                return false;
            }

            // File size validation
            const fotoKTP = document.querySelector('input[name="foto_ktp"]');
            const suratSehat = document.querySelector('input[name="surat_sehat"]');
            
            if (fotoKTP.files[0] && fotoKTP.files[0].size > 2 * 1024 * 1024) {
                e.preventDefault();
                alert('Ukuran foto KTP tidak boleh lebih dari 2MB');
                return false;
            }
            
            if (suratSehat.files[0] && suratSehat.files[0].size > 2 * 1024 * 1024) {
                e.preventDefault();
                alert('Ukuran surat kesehatan tidak boleh lebih dari 2MB');
                return false;
            }

            // Show loading state
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';
            }
        });
    }

    // --- NIK VALIDATION (Only numbers) ---
    const nikInput = document.querySelector('input[name="nik_ketua"]');
    if (nikInput) {
        nikInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    }

    // --- PHONE VALIDATION (Only numbers) ---
    const phoneInput = document.querySelector('input[name="no_hp_ketua"]');
    if (phoneInput) {
        phoneInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    }
});

