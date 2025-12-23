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

// Fitur Accordion FAQ
const faqQuestions = document.querySelectorAll('.faq-question');

faqQuestions.forEach(question => {
    question.addEventListener('click', () => {
        // 1. Toggle class 'active' untuk memutar panah
        question.classList.toggle('active');

        // 2. Mengatur tinggi panel jawaban (Slide effect)
        const answer = question.nextElementSibling;
        
        if (question.classList.contains('active')) {
            answer.style.maxHeight = answer.scrollHeight + "px";
        } else {
            answer.style.maxHeight = 0;
        }

        // (Opsional) Menutup accordion lain saat satu dibuka
        faqQuestions.forEach(otherQuestion => {
            if (otherQuestion !== question && otherQuestion.classList.contains('active')) {
                otherQuestion.classList.remove('active');
                otherQuestion.nextElementSibling.style.maxHeight = 0;
            }
        });
    });
});

window.previousMonth = previousMonth;
window.nextMonth = nextMonth;
window.selectDate = selectDate;

const logoutBtn = document.getElementById('logoutBtn');
const modal = document.getElementById('logoutModal');
const cancelBtn = document.getElementById('cancelLogout');

logoutBtn.addEventListener('click', e => {
    e.preventDefault();
    modal.style.display = 'flex';
});

cancelBtn.addEventListener('click', () => {
    modal.style.display = 'none';
});
