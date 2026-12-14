document.addEventListener("DOMContentLoaded", function() {
    const wrappers = document.querySelectorAll('.dakhl-sp-gallery .woocommerce-product-gallery__wrapper');
    if (!wrappers.length) return;

    const spTop = document.querySelector('.dakhl-sp-top');
    if (!spTop) return;
    
    const zoomContainer = document.createElement('div');
    zoomContainer.className = 'dakhl-external-zoom-box';
    spTop.appendChild(zoomContainer);

    // Handle thumbnail clicks to manually update the main image (if flexslider is not active)
    const thumbnails = document.querySelectorAll('.dakhl-sp-gallery .flex-control-thumbs li img');
    const mainImgNode = document.querySelector('.dakhl-sp-gallery .woocommerce-product-gallery__image:first-child img');
    
    thumbnails.forEach(function(thumb) {
        thumb.addEventListener('click', function() {
            if (mainImgNode && !document.querySelector('.flex-viewport')) {
                // We only do manual swap if Flexslider hasn't taken over
                const newSrc = thumb.src;
                // Try to extract large image from wrapping <a> tag if exists
                const thumbLink = thumb.closest('a');
                let largeImage = thumbLink ? thumbLink.getAttribute('href') : (thumb.getAttribute('data-large_image') || newSrc);
                
                // As a fallback, sometimes full image URL is the src without dimensions
                if (!largeImage && newSrc.match(/-\d+x\d+\./)) {
                    largeImage = newSrc.replace(/-\d+x\d+\./, '.');
                }
                
                mainImgNode.src = newSrc;
                mainImgNode.setAttribute('data-large_image', largeImage || newSrc);
                mainImgNode.srcset = thumb.srcset;
                
                thumbnails.forEach(t => t.classList.remove('flex-active'));
                thumb.classList.add('flex-active');
            }
        });
    });

    wrappers.forEach(function(wrapper) {
        wrapper.addEventListener('mouseenter', function(e) {
            if (window.innerWidth < 992) return;
            
            // Find the currently active image
            // If flexslider is active, it's the one inside .flex-active-slide, otherwise it's the first child
            let activeContainer = wrapper.querySelector('.flex-active-slide');
            if (!activeContainer) {
                activeContainer = wrapper.querySelector('.woocommerce-product-gallery__image:first-child');
            }
            
            if (!activeContainer) return;
            
            const img = activeContainer.querySelector('img');
            if (!img) return;

            let largeImgUrl = img.getAttribute('data-large_image');
            if (!largeImgUrl) {
                const aTag = activeContainer.querySelector('a');
                largeImgUrl = aTag ? aTag.getAttribute('href') : img.src;
            }
            
            zoomContainer.style.backgroundImage = `url(${largeImgUrl})`;
            zoomContainer.style.display = 'block';
            zoomContainer.style.opacity = '1';
        });

        wrapper.addEventListener('mousemove', function(e) {
            if (window.innerWidth < 992) return;
            
            let activeContainer = wrapper.querySelector('.flex-active-slide') || wrapper.querySelector('.woocommerce-product-gallery__image:first-child');
            if (!activeContainer) return;
            
            const img = activeContainer.querySelector('img');
            if (!img) return;

            const rect = img.getBoundingClientRect();
            let x = e.clientX - rect.left;
            let y = e.clientY - rect.top;

            if (x < 0) x = 0;
            if (y < 0) y = 0;
            if (x > rect.width) x = rect.width;
            if (y > rect.height) y = rect.height;

            const xPercent = (x / rect.width) * 100;
            const yPercent = (y / rect.height) * 100;

            zoomContainer.style.backgroundPosition = `${xPercent}% ${yPercent}%`;
        });

        wrapper.addEventListener('mouseleave', function() {
            zoomContainer.style.opacity = '0';
            setTimeout(() => {
                if(zoomContainer.style.opacity === '0') {
                    zoomContainer.style.display = 'none';
                }
            }, 300);
        });
    });
});
