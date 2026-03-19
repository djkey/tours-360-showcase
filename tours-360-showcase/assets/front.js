(function () {
    var activeSession = null;

    function getThumbPosition(panorama) {
        var yaw = parseFloat(panorama.initial_yaw || '0');
        var pitch = parseFloat(panorama.initial_pitch || '0');

        var x = ((Number.isFinite(yaw) ? yaw : 0) + 180) / 360;
        var y = (90 - (Number.isFinite(pitch) ? pitch : 0)) / 180;

        x = Math.max(0, Math.min(1, x));
        y = Math.max(0, Math.min(1, y));

        return {
            x: (x * 100).toFixed(2) + '%',
            y: (y * 100).toFixed(2) + '%'
        };
    }

    function getThumbSize(panorama) {
        var hfov = parseFloat(panorama.initial_hfov || '100');
        var normalizedHfov = Number.isFinite(hfov) ? hfov : 100;
        normalizedHfov = Math.max(40, Math.min(140, normalizedHfov));

        var scale = 100 + ((140 - normalizedHfov) / 100) * 140;

        return Math.max(100, Math.min(240, scale)).toFixed(2) + '% auto';
    }

    function initGroup(group) {
        var modal = group.querySelector('.t360-modal');
        if (!modal) {
            return;
        }

        var titleEl = modal.querySelector('[data-t360-title]');
        var descriptionEl = modal.querySelector('[data-t360-description]');
        var viewerEl = modal.querySelector('[data-t360-viewer]');
        var catalogEl = modal.querySelector('[data-t360-catalog]');
        var viewer = null;
        var session = null;

        function destroyViewer() {
            if (activeSession === session) {
                activeSession = null;
            }

            if (viewer && typeof viewer.destroy === 'function') {
                viewer.destroy();
            }

            viewer = null;
            viewerEl.innerHTML = '';
        }

        function renderPanorama(panorama) {
            if (!panorama || !panorama.url) {
                return;
            }

            if (activeSession && activeSession !== session && typeof activeSession.close === 'function') {
                activeSession.close();
            }

            destroyViewer();

            var showControls = panorama.show_controls === '1';
            var autoRotate = panorama.auto_rotate === '1';
            var yaw = parseFloat(panorama.initial_yaw || '0');
            var pitch = parseFloat(panorama.initial_pitch || '0');
            var hfov = parseFloat(panorama.initial_hfov || '100');

            viewer = pannellum.viewer(viewerEl, {
                type: 'equirectangular',
                panorama: panorama.url,
                autoLoad: true,
                showControls: showControls,
                yaw: Number.isFinite(yaw) ? yaw : 0,
                pitch: Number.isFinite(pitch) ? pitch : 0,
                hfov: Number.isFinite(hfov) ? hfov : 100,
                autoRotate: autoRotate ? 3 : 0,
                compass: false,
                mouseZoom: true
            });

            activeSession = session;
        }

        function renderCatalog(panoramas, activeIndex) {
            if (!catalogEl) {
                return;
            }

            catalogEl.innerHTML = '';

            if (!Array.isArray(panoramas) || panoramas.length <= 1) {
                catalogEl.hidden = true;
                return;
            }

            panoramas.forEach(function (panorama, index) {
                var button = document.createElement('button');
                var thumbPosition = getThumbPosition(panorama);
                var thumbSize = getThumbSize(panorama);

                button.type = 'button';
                button.className = 't360-modal__catalog-btn' + (index === activeIndex ? ' is-active' : '');
                button.title = 'Панорама ' + (index + 1);
                button.setAttribute('aria-label', 'Панорама ' + (index + 1));
                button.style.backgroundImage = 'linear-gradient(rgba(15, 23, 42, 0.12), rgba(15, 23, 42, 0.12)), url("' + String(panorama.url).replace(/"/g, '&quot;') + '")';
                button.style.backgroundPosition = thumbPosition.x + ' ' + thumbPosition.y;
                button.style.backgroundSize = thumbSize;
                button.addEventListener('click', function () {
                    renderPanorama(panorama);
                    renderCatalog(panoramas, index);
                });
                catalogEl.appendChild(button);
            });

            catalogEl.hidden = false;
        }

        function closeModal() {
            destroyViewer();

            if (catalogEl) {
                catalogEl.innerHTML = '';
                catalogEl.hidden = true;
            }

            modal.hidden = true;
            document.body.classList.remove('t360-viewer-open');
        }

        function openTour(button) {
            var panoramasRaw = button.getAttribute('data-panoramas') || '[]';
            var panoramas = [];

            try {
                panoramas = JSON.parse(panoramasRaw);
            } catch (error) {
                panoramas = [];
            }

            if (!Array.isArray(panoramas) || panoramas.length === 0) {
                window.alert('Не вказано панорами для цієї кімнати.');
                return;
            }

            titleEl.textContent = button.getAttribute('data-title') || '';
            var desc = button.getAttribute('data-description') || '';
            descriptionEl.textContent = desc;
            descriptionEl.hidden = desc === '';

            renderPanorama(panoramas[0]);
            renderCatalog(panoramas, 0);

            modal.hidden = false;
            document.body.classList.add('t360-viewer-open');
        }

        session = {
            close: closeModal,
            destroy: destroyViewer,
            modal: modal
        };

        modal.querySelectorAll('[data-t360-close]').forEach(function (btn) {
            btn.addEventListener('click', closeModal);
        });

        group.querySelectorAll('[data-t360-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openTour(btn);
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.hidden) {
                closeModal();
            }
        });

        document.addEventListener('visibilitychange', function () {
            if (document.hidden && !modal.hidden) {
                closeModal();
            }
        });

        window.addEventListener('pagehide', function () {
            closeModal();
        });
    }

    document.querySelectorAll('.t360-group').forEach(initGroup);
})();
