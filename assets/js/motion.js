/**
 * Tech Solution - Rich Motion, Tactile Press, Spotlight Sheen & Stagger Controller
 */
(function () {
    'use strict';

    var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function assignStaggerIndices(container) {
        var items = container.querySelectorAll('.stagger-item:not(.is-hidden)');
        var stepAttr = container.getAttribute('data-stagger-step');
        if (stepAttr) {
            container.style.setProperty('--stagger-step', parseInt(stepAttr, 10) + 'ms');
        }
        var baseOffset = parseInt(container.getAttribute('data-stagger-offset') || '0', 10);
        for (var i = 0; i < items.length; i++) {
            items[i].style.setProperty('--stagger-index', Math.min(baseOffset + i, 14));
        }
    }

    function revealContainer(container) {
        if (!container || container.getAttribute('data-revealed') === 'true') {
            return;
        }
        container.setAttribute('data-revealed', 'true');
        assignStaggerIndices(container);
        var items = container.querySelectorAll('.stagger-item');
        for (var i = 0; i < items.length; i++) {
            items[i].classList.add('is-visible');
        }
    }

    function initStagger() {
        var containers = document.querySelectorAll('[data-stagger]');
        if (!containers.length) return;

        for (var i = 0; i < containers.length; i++) {
            assignStaggerIndices(containers[i]);
        }

        if (prefersReduced || !('IntersectionObserver' in window)) {
            for (var j = 0; j < containers.length; j++) {
                revealContainer(containers[j]);
            }
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            for (var k = 0; k < entries.length; k++) {
                if (entries[k].isIntersecting) {
                    revealContainer(entries[k].target);
                    observer.unobserve(entries[k].target);
                }
            }
        }, {
            threshold: 0.05,
            rootMargin: '0px 0px -24px 0px'
        });

        for (var m = 0; m < containers.length; m++) {
            var el = containers[m];
            var mode = el.getAttribute('data-stagger');
            if (mode === 'hero' || mode === 'immediate') {
                (function (targetEl) {
                    requestAnimationFrame(function () {
                        requestAnimationFrame(function () {
                            revealContainer(targetEl);
                        });
                    });
                })(el);
            } else {
                observer.observe(el);
            }
        }
    }

    function initTactileButtons() {
        if (prefersReduced) return;

        var selector = '.btn, .filter-pill, .nav-link, .navbar-toggler';

        function spawnRipple(target, clientX, clientY) {
            var rect = target.getBoundingClientRect();
            if (!rect.width || !rect.height) return;

            var old = target.querySelector('.btn-ripple');
            if (old) old.remove();

            var ripple = document.createElement('span');
            ripple.className = 'btn-ripple';
            var size = Math.max(rect.width, rect.height);
            ripple.style.width = size + 'px';
            ripple.style.height = size + 'px';

            var x = (typeof clientX === 'number' && clientX > 0) ? (clientX - rect.left - size / 2) : (rect.width / 2 - size / 2);
            var y = (typeof clientY === 'number' && clientY > 0) ? (clientY - rect.top - size / 2) : (rect.height / 2 - size / 2);
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';

            target.appendChild(ripple);
            setTimeout(function () {
                if (ripple.parentNode) ripple.parentNode.removeChild(ripple);
            }, 560);
        }

        document.addEventListener('pointerdown', function (e) {
            var target = e.target.closest(selector);
            if (!target || target.disabled || target.getAttribute('aria-disabled') === 'true') return;
            target.classList.add('is-pressed');
            spawnRipple(target, e.clientX, e.clientY);
        });

        var releasePress = function () {
            var pressed = document.querySelectorAll('.is-pressed');
            for (var i = 0; i < pressed.length; i++) {
                (function (el) {
                    setTimeout(function () {
                        el.classList.remove('is-pressed');
                    }, 90);
                })(pressed[i]);
            }
        };

        document.addEventListener('pointerup', releasePress);
        document.addEventListener('pointercancel', releasePress);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                var target = e.target.closest(selector);
                if (!target || target.disabled) return;
                target.classList.add('is-pressed');
                spawnRipple(target);
                setTimeout(function () {
                    target.classList.remove('is-pressed');
                }, 140);
            }
        });
    }

    function initBentoSpotlight() {
        if (prefersReduced) return;
        document.addEventListener('pointermove', function (e) {
            var card = e.target.closest('.hover-card');
            if (!card) return;
            var rect = card.getBoundingClientRect();
            card.style.setProperty('--mouse-x', (e.clientX - rect.left) + 'px');
            card.style.setProperty('--mouse-y', (e.clientY - rect.top) + 'px');
        }, { passive: true });
    }

    function initScrollEffects() {
        var header = document.querySelector('.site-header, .navbar.sticky-top');
        var bar = document.querySelector('.scroll-progress-bar');

        var onScroll = function () {
            var y = window.scrollY || window.pageYOffset || 0;
            if (header) {
                if (y > 10) header.classList.add('is-scrolled');
                else header.classList.remove('is-scrolled');
            }
            if (bar && !prefersReduced) {
                var docHeight = document.documentElement.scrollHeight - window.innerHeight;
                var pct = docHeight > 0 ? Math.min(1, Math.max(0, y / docHeight)) : 0;
                bar.style.transform = 'scaleX(' + pct.toFixed(4) + ')';
            }
        };

        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    function initThemeToggle() {
        var btn = document.getElementById('themeToggleBtn');
        if (!btn) return;

        var syncState = function () {
            var current = document.documentElement.getAttribute('data-theme') || 'light';
            btn.setAttribute('aria-pressed', current === 'dark' ? 'true' : 'false');
        };
        syncState();

        btn.addEventListener('click', function () {
            var current = document.documentElement.getAttribute('data-theme') || 'light';
            var next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try {
                localStorage.setItem('tech_theme', next);
            } catch (e) {}
            syncState();
        });
    }

    function initCategoryFilters() {
        var groups = document.querySelectorAll('[data-filter-group]');
        for (var i = 0; i < groups.length; i++) {
            (function (group) {
                var targetSelector = group.getAttribute('data-filter-target');
                var targetContainer = targetSelector ? document.querySelector(targetSelector) : null;
                if (!targetContainer) return;

                var pills = group.querySelectorAll('[data-filter]');
                var cards = targetContainer.querySelectorAll('.filter-card');

                pills.forEach(function (pill) {
                    pill.addEventListener('click', function () {
                        var cat = this.getAttribute('data-filter');
                        pills.forEach(function (p) { p.classList.remove('is-active'); });
                        this.classList.add('is-active');

                        var visibleIdx = 0;
                        cards.forEach(function (card) {
                            var cardCat = card.getAttribute('data-cat');
                            var match = (cat === 'semua' || cardCat === cat);
                            if (match) {
                                card.classList.remove('is-hidden');
                                card.style.setProperty('--stagger-index', Math.min(visibleIdx, 10));
                                visibleIdx++;
                                if (!prefersReduced) {
                                    card.classList.remove('is-visible');
                                }
                            } else {
                                card.classList.add('is-hidden');
                            }
                        });

                        if (!prefersReduced) {
                            requestAnimationFrame(function () {
                                requestAnimationFrame(function () {
                                    cards.forEach(function (card) {
                                        if (!card.classList.contains('is-hidden')) {
                                            card.classList.add('is-visible');
                                        }
                                    });
                                });
                            });
                        }
                    });
                });
            })(groups[i]);
        }
    }

    function initFaqAccordion() {
        var toggles = document.querySelectorAll('.faq-toggle');
        toggles.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var row = this.closest('.faq-row');
                if (!row) return;
                var willOpen = !row.classList.contains('is-open');
                row.classList.toggle('is-open', willOpen);
                this.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        });
    }

    function initWhatsAppPopover() {
        var toggleBtn = document.getElementById('waFloatToggle');
        var popover = document.getElementById('waPopover');
        var closeBtn = document.getElementById('closeWaPopover');
        if (!toggleBtn || !popover) return;

        var setOpen = function (open) {
            popover.classList.toggle('is-open', open);
            popover.setAttribute('aria-hidden', open ? 'false' : 'true');
            toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        toggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            setOpen(!popover.classList.contains('is-open'));
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                setOpen(false);
                toggleBtn.focus();
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && popover.classList.contains('is-open')) {
                setOpen(false);
                toggleBtn.focus();
            }
        });

        document.addEventListener('click', function (e) {
            if (popover.classList.contains('is-open') && !popover.contains(e.target) && e.target !== toggleBtn) {
                setOpen(false);
            }
        });
    }

    function initProgressBars() {
        var bar = document.querySelector('.stepper-progress[data-progress-pct]');
        if (!bar) return;

        var pct = parseInt(bar.getAttribute('data-progress-pct'), 10) || 0;
        if (prefersReduced) {
            bar.style.setProperty('--progress-pct', pct + '%');
            bar.classList.add('is-filled');
            return;
        }
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                bar.style.setProperty('--progress-pct', pct + '%');
                bar.classList.add('is-filled');
            });
        });
    }

    function initFormFeedback() {
        var forms = document.querySelectorAll('form[data-loading-text]');
        for (var i = 0; i < forms.length; i++) {
            forms[i].addEventListener('submit', function () {
                var btn = this.querySelector('button[type="submit"]');
                var loadingText = this.getAttribute('data-loading-text');
                if (btn && !btn.disabled && loadingText) {
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + loadingText;
                }
            });
        }
    }

    function initMascotMotion() {
        if (prefersReduced) return;
        var hero = document.querySelector('.hero-nordic');
        var stage = document.querySelector('.hero-mascot-stage');
        var mascot = document.querySelector('.hero-mascot-img');
        var trigger = document.querySelector('.hero-mascot-trigger');
        if (!hero || !mascot) return;

        var scrollOffset = 0;
        var pointerX = 0;
        var pointerY = 0;
        var pointerRot = 0;

        function applyMascotTransform() {
            mascot.style.setProperty('--mascot-x', pointerX.toFixed(1) + 'px');
            mascot.style.setProperty('--mascot-y', (pointerY + scrollOffset).toFixed(1) + 'px');
            mascot.style.setProperty('--mascot-rot', pointerRot.toFixed(2) + 'deg');
        }

        hero.addEventListener('pointermove', function (e) {
            if (e.pointerType === 'touch') return;
            var rect = hero.getBoundingClientRect();
            var nx = ((e.clientX - rect.left) / rect.width) - 0.5;
            var ny = ((e.clientY - rect.top) / rect.height) - 0.5;
            pointerX = nx * 16;
            pointerY = ny * 12;
            pointerRot = nx * 3.2;
            applyMascotTransform();
        }, { passive: true });

        hero.addEventListener('pointerleave', function () {
            pointerX = 0;
            pointerY = 0;
            pointerRot = 0;
            applyMascotTransform();
        });

        window.addEventListener('scroll', function () {
            var y = window.scrollY || 0;
            scrollOffset = Math.min(22, Math.max(0, y * 0.06));
            applyMascotTransform();
        }, { passive: true });

        if (trigger) {
            trigger.addEventListener('click', function () {
                mascot.classList.remove('is-waving');
                void mascot.offsetWidth;
                mascot.classList.add('is-waving');
            });
            mascot.addEventListener('animationend', function (e) {
                if (e.animationName === 'mascot-wave-hop') {
                    mascot.classList.remove('is-waving');
                }
            });
        }

        if (stage) {
            setTimeout(function () {
                stage.classList.add('is-visible');
            }, 120);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        initThemeToggle();
        initStagger();
        initTactileButtons();
        initBentoSpotlight();
        initMascotMotion();
        initScrollEffects();
        initCategoryFilters();
        initFaqAccordion();
        initWhatsAppPopover();
        initProgressBars();
        initFormFeedback();
    });
})();
