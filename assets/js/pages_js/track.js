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

const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const cardObserver = new IntersectionObserver(function(entries) {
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

document.querySelectorAll('.trail-card').forEach(card => {
    cardObserver.observe(card);
});

function filterTrails(difficulty) {
    const trails = document.querySelectorAll('.trail-card');
    
    trails.forEach(trail => {
        if (difficulty === 'all') {
            trail.style.display = 'flex';
        } else {
            const trailDifficulty = trail.querySelector('.tag[class*="difficulty-"]');
            if (trailDifficulty && trailDifficulty.classList.contains(`tag-difficulty-${difficulty}`)) {
                trail.style.display = 'flex';
            } else {
                trail.style.display = 'none';
            }
        }
    });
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
