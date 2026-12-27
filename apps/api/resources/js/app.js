const toggle = document.querySelector('[data-menu-toggle]');
const panel = document.querySelector('[data-menu-panel]');

if (toggle && panel) {
    toggle.addEventListener('click', () => {
        const open = panel.classList.toggle('hidden') === false;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
}

const gallery = document.querySelector('[data-gallery]');
if (gallery) {
    const images = JSON.parse(gallery.querySelector('[data-gallery-data]')?.textContent || '[]');
    const main = gallery.querySelector('[data-gallery-main]');
    const lightbox = document.querySelector('[data-lightbox]');
    const lightboxImage = document.querySelector('[data-lightbox-image]');
    let index = 0;
    let touchStartX = 0;

    const show = (next) => {
        if (!images.length) return;
        index = (next + images.length) % images.length;
        if (main) {
            main.src = images[index].url;
            main.alt = images[index].alt || '';
        }
        if (lightboxImage && lightbox && !lightbox.hidden) {
            lightboxImage.src = images[index].url;
            lightboxImage.alt = images[index].alt || '';
        }
    };

    gallery.querySelectorAll('[data-gallery-thumb]').forEach((button) => {
        button.addEventListener('click', () => show(Number(button.getAttribute('data-gallery-thumb'))));
    });

    const openLightbox = () => {
        if (!lightbox || !lightboxImage) return;
        lightbox.hidden = false;
        lightbox.classList.remove('hidden');
        lightbox.classList.add('flex');
        lightboxImage.src = images[index]?.url || main?.src || '';
        lightboxImage.alt = images[index]?.alt || '';
    };

    const closeLightbox = () => {
        if (!lightbox) return;
        lightbox.hidden = true;
        lightbox.classList.add('hidden');
        lightbox.classList.remove('flex');
    };

    gallery.querySelector('[data-gallery-open]')?.addEventListener('click', openLightbox);
    document.querySelector('[data-lightbox-close]')?.addEventListener('click', closeLightbox);
    document.querySelector('[data-lightbox-prev]')?.addEventListener('click', () => show(index - 1));
    document.querySelector('[data-lightbox-next]')?.addEventListener('click', () => show(index + 1));

    document.addEventListener('keydown', (event) => {
        if (!lightbox || lightbox.hidden) return;
        if (event.key === 'Escape') closeLightbox();
        if (event.key === 'ArrowLeft') show(index - 1);
        if (event.key === 'ArrowRight') show(index + 1);
    });

    const swipeTarget = lightbox || gallery;
    swipeTarget.addEventListener('touchstart', (event) => {
        touchStartX = event.changedTouches[0].clientX;
    }, { passive: true });
    swipeTarget.addEventListener('touchend', (event) => {
        const delta = event.changedTouches[0].clientX - touchStartX;
        if (Math.abs(delta) < 40) return;
        show(delta < 0 ? index + 1 : index - 1);
    }, { passive: true });
}

const shareButton = document.querySelector('[data-share]');
if (shareButton) {
    shareButton.addEventListener('click', async () => {
        const url = shareButton.getAttribute('data-share-url') || window.location.href;
        const title = shareButton.getAttribute('data-share-title') || document.title;
        const status = document.querySelector('[data-share-status]');

        if (navigator.share) {
            await navigator.share({ title, url });
            return;
        }

        await navigator.clipboard.writeText(url);
        status?.classList.remove('hidden');
    });
}
