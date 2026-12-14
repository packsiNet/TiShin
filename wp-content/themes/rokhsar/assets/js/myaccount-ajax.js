document.addEventListener('DOMContentLoaded', function() {
    const sidebarLinks = document.querySelectorAll('.sidebar-link');
    const contentArea = document.querySelector('.dakhl-myaccount-content-area');
    
    if (!sidebarLinks.length || !contentArea) return;

    // Create a loading overlay
    const loader = document.createElement('div');
    loader.className = 'myaccount-ajax-loader';
    loader.innerHTML = '<div class="spinner"></div>';
    document.body.appendChild(loader);

    sidebarLinks.forEach(link => {
        // Exclude logout link and address link (requires scripts)
        if (link.href.includes('customer-logout') || link.href.includes('edit-address')) return;
        
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const url = this.href;
            if (url === window.location.href) return;
            
            // Update active classes
            sidebarLinks.forEach(l => l.classList.remove('is-active'));
            this.classList.add('is-active');
            
            // Show loading state
            contentArea.style.opacity = '0.4';
            contentArea.style.pointerEvents = 'none';
            loader.classList.add('is-active');
            
            fetch(url)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    
                    const newContent = doc.querySelector('.dakhl-myaccount-content-area');
                    
                    if (newContent) {
                        contentArea.innerHTML = newContent.innerHTML;
                        
                        // Execute any scripts inside the fetched content
                        const scripts = contentArea.querySelectorAll('script');
                        scripts.forEach(oldScript => {
                            const newScript = document.createElement('script');
                            Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                            newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                            oldScript.parentNode.replaceChild(newScript, oldScript);
                        });

                        // Update URL silently
                        window.history.pushState({ path: url }, '', url);
                        
                        // Re-trigger WooCommerce JS events if needed (like form scripts)
                        if (typeof jQuery !== 'undefined') {
                            jQuery(document.body).trigger('updated_wc_div');
                        }
                        
                        // Trigger custom event for loaded tabs
                        document.dispatchEvent(new CustomEvent('dakhl_account_tab_loaded', { detail: { url: url } }));
                        
                    } else {
                        window.location.href = url; // Fallback if parsing fails
                    }
                })
                .catch(err => {
                    console.error('AJAX Error:', err);
                    window.location.href = url; // Fallback on error
                })
                .finally(() => {
                    contentArea.style.opacity = '1';
                    contentArea.style.pointerEvents = 'auto';
                    loader.classList.remove('is-active');
                });
        });
    });
    
    // Handle browser back/forward buttons properly
    window.addEventListener('popstate', function(e) {
        if (e.state && e.state.path) {
            window.location.href = window.location.href; // Reload safely
        }
    });
});
