(function() {
    'use strict';

    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;

    gsap.registerPlugin(ScrollTrigger);

    const blob = document.getElementById('blob');
    const sparklesContainer = document.getElementById('sparkles');
    if (!blob || !sparklesContainer) return;

    const blobShapes = [
        'polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%)',
        'polygon(30% 0%, 70% 0%, 100% 30%, 100% 70%, 70% 100%, 30% 100%, 0% 70%, 0% 30%)',
        'polygon(50% 0%, 80% 10%, 100% 35%, 100% 65%, 80% 90%, 50% 100%, 20% 90%, 0% 65%, 0% 35%, 20% 10%)',
        'polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%)',
        'polygon(50% 0%, 100% 50%, 50% 100%, 0% 50%)',
        'polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%)'
    ];

    gsap.timeline({
        scrollTrigger: {
            trigger: 'body',
            start: 'top top',
            end: '+=400%',
            scrub: 1
        }
    })
    .to(blob, { clipPath: blobShapes[1], scale: 1.1, duration: 1 }, 0)
    .to(blob, { clipPath: blobShapes[2], scale: 0.9, x: 50, duration: 1 }, 0.25)
    .to(blob, { clipPath: blobShapes[3], scale: 1.2, x: 0, y: 30, duration: 1 }, 0.5)
    .to(blob, { clipPath: blobShapes[4], scale: 0.85, x: -30, y: 0, duration: 1 }, 0.75)
    .to(blob, { clipPath: blobShapes[5], scale: 1, x: 0, y: 0, duration: 1 }, 1);

    const sparkleCount = 60;
    const sparkles = [];
    const sparkleProgress = [];

    for (let i = 0; i < sparkleCount; i++) {
        const sparkle = document.createElement('div');
        sparkle.className = 'sparkle';
        sparkle.style.left = Math.random() * 100 + '%';
        sparkle.style.top = Math.random() * 100 + '%';
        sparklesContainer.appendChild(sparkle);
        sparkles.push({ el: sparkle });
        sparkleProgress[i] = 0.3 + (i / sparkleCount) * 0.4;
    }

    ScrollTrigger.create({
        trigger: 'body',
        start: 'top top',
        end: '+=300%',
        scrub: 0.5,
        onUpdate: function(self) {
            const progress = self.progress;
            sparkles.forEach(function(s, i) {
                const threshold = sparkleProgress[i];
                const sparkProgress = Math.max(0, Math.min(1, (progress - threshold * 0.5) / 0.5));
                gsap.set(s.el, {
                    opacity: sparkProgress * 0.9,
                    scale: 0.1 + sparkProgress * 1.5,
                    xPercent: -50,
                    yPercent: -50
                });
            });
        }
    });

    gsap.utils.toArray('.scroll-sparkle-morph [data-blob]').forEach(function(blobEl) {
        gsap.fromTo(blobEl,
            { opacity: 0, scale: 0.5 },
            {
                opacity: 0.6,
                scale: 1,
                duration: 1,
                scrollTrigger: {
                    trigger: blobEl.parentElement,
                    start: 'top 80%',
                    end: 'top 50%',
                    scrub: 1
                }
            }
        );
    });
})();
