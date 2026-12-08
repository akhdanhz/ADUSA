@php
    $toastTopClass = $toastTopClass ?? 'top-20';
    $toastDynamicDuration = $toastDynamicDuration ?? true;
    $toastDefaultDuration = $toastDefaultDuration ?? 5000;
@endphp

<!-- Toast Notifications Container -->
<div id="toast-container" class="fixed {{ $toastTopClass }} right-4 z-50 space-y-3 max-w-[calc(100vw-2rem)] sm:max-w-md pointer-events-none"></div>

<script>
    function dismissToast(toast, direction = 1) {
        if (!toast || toast.dataset.dismissed === '1') return;
        toast.dataset.dismissed = '1';

        if (toast._countdown) clearInterval(toast._countdown);
        if (toast._autoDismiss) clearTimeout(toast._autoDismiss);

        toast.style.transition = 'transform 0.25s ease-out, opacity 0.25s ease-out';
        toast.style.transform = `translateX(${direction >= 0 ? '120%' : '-120%'})`;
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 260);
    }

    function attachToastInteractions(toast) {
        let startX = 0;
        let startY = 0;
        let deltaX = 0;
        let tracking = false;
        let horizontal = false;
        let didSwipe = false;

        toast.addEventListener('touchstart', (e) => {
            if (e.touches.length !== 1) return;
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
            deltaX = 0;
            tracking = true;
            horizontal = false;
            didSwipe = false;
        }, { passive: true });

        toast.addEventListener('touchmove', (e) => {
            if (!tracking || e.touches.length !== 1) return;
            const dx = e.touches[0].clientX - startX;
            const dy = e.touches[0].clientY - startY;

            if (!horizontal) {
                if (Math.abs(dx) > 6 && Math.abs(dx) > Math.abs(dy)) {
                    horizontal = true;
                    didSwipe = true;
                    toast.style.transition = 'none';
                } else if (Math.abs(dy) > 10) {
                    tracking = false;
                    return;
                }
            }

            if (horizontal) {
                deltaX = dx;
                toast.style.transform = `translateX(${deltaX}px)`;
                toast.style.opacity = String(Math.max(0.15, 1 - Math.abs(deltaX) / 180));
            }
        }, { passive: true });

        const finishSwipe = () => {
            if (!tracking) return;
            tracking = false;
            if (!horizontal) return;

            if (Math.abs(deltaX) > 50) {
                dismissToast(toast, deltaX >= 0 ? 1 : -1);
            } else {
                toast.style.transition = 'transform 0.25s ease-out, opacity 0.25s ease-out';
                toast.style.transform = 'translateX(0px)';
                toast.style.opacity = '1';
            }
        };

        toast.addEventListener('touchend', finishSwipe, { passive: true });
        toast.addEventListener('touchcancel', finishSwipe, { passive: true });

        toast.addEventListener('click', () => {
            if (didSwipe) {
                didSwipe = false;
                return;
            }
            dismissToast(toast, 1);
        });
    }

    // Toast Notification System
    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        if (!container) return;

        container.innerHTML = '';

        const toast = document.createElement('div');
        toast.className = 'pointer-events-auto cursor-pointer select-none';
        toast.style.touchAction = 'pan-y';
        toast.style.transform = 'translateX(120%)';
        toast.style.opacity = '0';
        toast.style.transition = 'transform 0.3s ease-out, opacity 0.3s ease-out';

        let bgColor, borderColor, textColor, icon;
        if (type === 'success') {
            bgColor = 'bg-green-600';
            borderColor = 'border-green-700';
            textColor = 'text-white';
            icon = `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>`;
        } else if (type === 'error') {
            bgColor = 'bg-red-600';
            borderColor = 'border-red-700';
            textColor = 'text-white';
            icon = `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>`;
        } else {
            bgColor = 'bg-primary-600';
            borderColor = 'border-primary-700';
            textColor = 'text-white';
            icon = `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>`;
        }

        const toastId = 'toast-' + Date.now();
        toast.innerHTML = `
            <div class="${bgColor} ${textColor} ${borderColor} border rounded-lg shadow-lg overflow-hidden w-full sm:min-w-[320px] max-w-md">
                <div class="p-4 flex items-center gap-3">
                    <div class="flex-shrink-0">
                        ${icon}
                    </div>
                    <div class="flex-1 text-sm font-medium">
                        ${message}
                    </div>
                </div>
                <div class="h-1 bg-white/20">
                    <div id="${toastId}-progress" class="h-full bg-white transition-all duration-100 ease-linear" style="width: 100%"></div>
                </div>
            </div>
        `;

        container.appendChild(toast);
        attachToastInteractions(toast);

        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                if (toast.dataset.dismissed === '1') return;
                toast.style.transform = 'translateX(0px)';
                toast.style.opacity = '1';
            });
        });

        const dynamicDuration = {{ $toastDynamicDuration ? 'true' : 'false' }};
        const defaultDuration = {{ (int) $toastDefaultDuration }};
        const duration = dynamicDuration && message.length > 50 ? 12000 : (dynamicDuration ? 7000 : defaultDuration);

        const progressBar = document.getElementById(`${toastId}-progress`);
        const interval = 100;
        const steps = duration / interval;
        let currentStep = 0;

        toast._countdown = setInterval(() => {
            currentStep++;
            const percentage = 100 - (currentStep / steps * 100);
            if (progressBar) {
                progressBar.style.width = percentage + '%';
            }
            if (currentStep >= steps) {
                clearInterval(toast._countdown);
            }
        }, interval);

        toast._autoDismiss = setTimeout(() => {
            dismissToast(toast, 1);
        }, duration);
    }
</script>
