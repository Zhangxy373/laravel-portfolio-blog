import Alpine from 'alpinejs';
import persist from '@alpinejs/persist';

Alpine.plugin(persist);

window.Alpine = Alpine;

// Waterfall grid load-more (must be defined before Alpine.start() for x-data="waterfallGrid(...)")
window.waterfallGrid = function(config) {
    return {
        loadMoreUrl: config.loadMoreUrl || null,
        hasMore: config.hasMore ?? false,
        loading: false,
        page: 1,
        init() {
            if (!this.loadMoreUrl || !this.hasMore) return;
            const trigger = document.getElementById('waterfall-load-trigger');
            if (!trigger) return;
            const observer = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting && this.hasMore && !this.loading) {
                    this.loadMore();
                }
            }, { rootMargin: '200px' });
            observer.observe(trigger);
        },
        async loadMore() {
            if (this.loading || !this.hasMore) return;
            this.loading = true;
            this.page += 1;
            const url = new URL(this.loadMoreUrl, window.location.origin);
            url.searchParams.set('page', this.page);
            if (!url.searchParams.has('ajax')) {
                url.searchParams.set('ajax', '1');
            }
            try {
                const response = await fetch(url.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (data.html) {
                    const wrap = document.createElement('div');
                    wrap.innerHTML = data.html;
                    const grid = document.getElementById('waterfall-grid-slot');
                    if (grid) {
                        wrap.childNodes.forEach(node => grid.appendChild(node));
                    }
                }
                this.hasMore = data.hasMore ?? false;
            } catch (e) {
                console.error('Load more failed:', e);
            }
            this.loading = false;
        }
    };
};

window.heroBackground = function(config = {}) {
    return {
        lightImages: Array.isArray(config.lightImages) ? config.lightImages.filter(Boolean) : [],
        darkImages: Array.isArray(config.darkImages) ? config.darkImages.filter(Boolean) : [],
        fallback: typeof config.fallback === 'string' ? config.fallback : '',
        activeImages: [],
        currentImage: null,
        currentIndex: 0,
        rotationTimer: null,
        classObserver: null,

        init() {
            this.refreshActiveImages(true);
            this.observeThemeChanges();
        },

        observeThemeChanges() {
            const root = document.documentElement;

            this.classObserver = new MutationObserver(() => {
                this.refreshActiveImages();
            });
            this.classObserver.observe(root, { attributes: true, attributeFilter: ['class'] });

            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
                this.refreshActiveImages();
            });
        },

        isDarkMode() {
            return document.documentElement.classList.contains('dark');
        },

        refreshActiveImages(forceReset = false) {
            const modeImages = this.isDarkMode()
                ? (this.darkImages.length ? this.darkImages : this.lightImages)
                : (this.lightImages.length ? this.lightImages : this.darkImages);

            const nextImages = modeImages.length
                ? modeImages
                : (this.fallback ? [this.fallback] : []);

            const changed = nextImages.join('|') !== this.activeImages.join('|');
            if (!changed && !forceReset) {
                return;
            }

            this.activeImages = nextImages;
            if (!this.activeImages.length) {
                this.currentIndex = 0;
                this.currentImage = null;
                this.stopRotation();
                return;
            }

            this.currentIndex = Math.floor(Math.random() * this.activeImages.length);
            this.currentImage = this.activeImages[this.currentIndex];
            this.restartRotation();
        },

        restartRotation() {
            this.stopRotation();
            if (this.activeImages.length <= 1) {
                return;
            }

            this.rotationTimer = window.setInterval(() => {
                this.currentIndex = (this.currentIndex + 1) % this.activeImages.length;
                this.currentImage = this.activeImages[this.currentIndex];
            }, 10000);
        },

        stopRotation() {
            if (this.rotationTimer) {
                window.clearInterval(this.rotationTimer);
                this.rotationTimer = null;
            }
        },
    };
};

Alpine.data('themeToggle', () => ({
    theme: Alpine.$persist('system').as('theme'),
    
    init() {
        this.applyTheme();
        
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            if (this.theme === 'system') {
                this.applyTheme();
            }
        });
    },
    
    toggle() {
        const themes = ['light', 'dark', 'system'];
        const currentIndex = themes.indexOf(this.theme);
        this.theme = themes[(currentIndex + 1) % themes.length];
        this.applyTheme();
        this.savePreference();
    },
    
    applyTheme() {
        const isDark = this.theme === 'dark' || 
            (this.theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        
        document.documentElement.classList.toggle('dark', isDark);
    },
    
    savePreference() {
        fetch('/theme', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ theme: this.theme })
        });
    }
}));

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });
});
