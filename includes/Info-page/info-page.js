/**
 * Wolve Loyalty Info Page JavaScript
 * Handles interactive elements and animations
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // Initialize tier card animations
    initTierCardAnimations();

    // Initialize smooth scroll for CTA
    initSmoothScroll();

    // Initialize table hover effects
    initTableHoverEffects();

    /**
     * Initialize tier card hover animations
     */
    function initTierCardAnimations() {
        const tierCards = document.querySelectorAll('.wolve-tier-card');

        if (!tierCards.length) return;

        tierCards.forEach(function(card, index) {
            // Add staggered animation on page load
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';

            setTimeout(function() {
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 150);

            // Add hover effect
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px) scale(1.02)';
            });

            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });

            // Mobile touch support
            card.addEventListener('touchstart', function() {
                this.classList.add('touch-active');
            });

            card.addEventListener('touchend', function() {
                this.classList.remove('touch-active');
            });
        });
    }

    /**
     * Initialize smooth scroll for CTA button
     */
    function initSmoothScroll() {
        const ctaButton = document.querySelector('.wolve-cta-button');

        if (!ctaButton) return;

        // Only if the button is an anchor link with hash
        if (ctaButton.tagName === 'A' && ctaButton.getAttribute('href').startsWith('#')) {
            ctaButton.addEventListener('click', function(e) {
                const targetId = this.getAttribute('href').substring(1);
                const targetElement = document.getElementById(targetId);

                if (targetElement) {
                    e.preventDefault();
                    targetElement.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        }
    }

    /**
     * Initialize table hover effects
     */
    function initTableHoverEffects() {
        const benefitsTable = document.querySelector('.wolve-benefits-table');

        if (!benefitsTable) return;

        const rows = benefitsTable.querySelectorAll('tbody tr');

        rows.forEach(function(row) {
            // Add hover class for better mobile support
            row.addEventListener('mouseenter', function() {
                this.classList.add('hover-active');
            });

            row.addEventListener('mouseleave', function() {
                this.classList.remove('hover-active');
            });
        });
    }


    /**
     * Add loading state handler for dynamic content
     */
    function initLoadingState() {
        const loyaltyContainer = document.querySelector('.wolve-loyalty-info');

        if (!loyaltyContainer && loyaltyContainer.dataset.loading === 'true') {
            // Show loading spinner
            const spinner = document.createElement('div');
            spinner.className = 'wolve-loading-spinner';
            spinner.innerHTML = '<span>Loading loyalty program...</span>';
            loyaltyContainer.appendChild(spinner);
        }
    }

    // Initialize loading state if needed
    initLoadingState();

    /**
     * Handle responsive table on mobile
     */
    function handleResponsiveTable() {
        const table = document.querySelector('.wolve-benefits-table');
        if (!table) return;

        const wrapper = document.querySelector('.wolve-benefits-wrapper');
        if (!wrapper) return;

        function checkTableOverflow() {
            if (table.offsetWidth > wrapper.offsetWidth) {
                wrapper.classList.add('table-scrollable');
            } else {
                wrapper.classList.remove('table-scrollable');
            }
        }

        // Check on load and resize
        checkTableOverflow();
        window.addEventListener('resize', checkTableOverflow);
    }

    // Initialize responsive table handler
    handleResponsiveTable();

    /**
     * Add print support
     */
    window.addEventListener('beforeprint', function() {
        const cards = document.querySelectorAll('.wolve-tier-card');
        cards.forEach(function(card) {
            card.style.transform = 'none';
        });
    });

    /**
     * Debug mode for testing (only in development)
     */
    if (window.location.href.includes('debug=true')) {
        console.log('Wolve Loyalty Info Page loaded successfully');
        console.log('Tier cards found:', document.querySelectorAll('.wolve-tier-card').length);
        console.log('Benefits table found:', document.querySelector('.wolve-benefits-table') ? 'yes' : 'no');
    }
});