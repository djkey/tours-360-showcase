(function ($) {
    var panoramaItems = [];
    var panoramaFiles = [];

    function t360Log(message, data) {
        if (typeof data === 'undefined') {
            console.log('[T360 Admin]', message);
            return;
        }
        console.log('[T360 Admin]', message, data);
    }

    function bindGroupCreateModal() {
        var modal = document.getElementById('t360-group-create-modal');
        if (!modal) {
            return;
        }

        var nameInput = document.getElementById('t360-group-create-name');

        document.querySelectorAll('[data-t360-open-group-create]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (nameInput) {
                    nameInput.value = '';
                }
                modal.hidden = false;
                document.body.classList.add('t360-modal-open');
                if (nameInput) {
                    nameInput.focus();
                }
            });
        });

        modal.querySelectorAll('[data-t360-close-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                modal.hidden = true;
                document.body.classList.remove('t360-modal-open');
            });
        });
    }

    function bindVisibilityToggles() {
        document.querySelectorAll('[data-t360-toggle-visibility]').forEach(function (input) {
            input.addEventListener('change', function () {
                var tourId = input.getAttribute('data-tour-id');
                var next = input.checked ? '1' : '0';

                var payload = new URLSearchParams();
                payload.set('action', 't360_toggle_visibility');
                payload.set('nonce', t360Admin.nonce);
                payload.set('tour_id', tourId);
                payload.set('visible', next);

                input.disabled = true;

                fetch(t360Admin.ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: payload.toString()
                })
                    .then(function (response) { return response.json(); })
                    .then(function (result) {
                        if (!result || !result.success) {
                            throw new Error('toggle_failed');
                        }
                    })
                    .catch(function () {
                        input.checked = !input.checked;
                        window.alert('Не вдалося змінити видимість.');
                    })
                    .finally(function () {
                        input.disabled = false;
                    });
            });
        });
    }

    function bindManualSorting() {
        var tbody = $('.t360-tours-table-body.is-manual-sort');
        if (!tbody.length) {
            return;
        }

        tbody.sortable({
            axis: 'y',
            handle: '.t360-drag-handle',
            helper: function (e, tr) {
                var $originals = tr.children();
                var $helper = tr.clone();
                $helper.children().each(function (index) {
                    $(this).width($originals.eq(index).outerWidth());
                });
                return $helper;
            },
            update: function () {
                var groupId = tbody.data('group-id');
                var orderedIds = [];

                tbody.find('tr[data-tour-id]').each(function () {
                    orderedIds.push($(this).data('tour-id'));
                });

                var payload = new URLSearchParams();
                payload.set('action', 't360_reorder_tours');
                payload.set('nonce', t360Admin.nonce);
                payload.set('group_id', String(groupId));
                orderedIds.forEach(function (id) {
                    payload.append('ordered_ids[]', String(id));
                });

                fetch(t360Admin.ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: payload.toString()
                }).then(function (response) {
                    return response.json();
                }).then(function (result) {
                    if (!result || !result.success) {
                        throw new Error('reorder_failed');
                    }
                }).catch(function () {
                    window.alert('Не вдалося зберегти порядок. Оновіть сторінку.');
                });
            }
        });
    }

    function bindDeleteButtons() {
        document.querySelectorAll('[data-t360-delete-tour]').forEach(function (button) {
            button.addEventListener('click', function () {
                var tourId = button.getAttribute('data-tour-id');
                var title = button.getAttribute('data-tour-title') || 'цей тур';

                if (!window.confirm('Видалити "' + title + '"?')) {
                    return;
                }

                var payload = new URLSearchParams();
                payload.set('action', 't360_delete_tour');
                payload.set('nonce', t360Admin.nonce);
                payload.set('tour_id', tourId);

                fetch(t360Admin.ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: payload.toString()
                }).then(function (response) {
                    return response.json();
                }).then(function (result) {
                    if (!result || !result.success) {
                        throw new Error('delete_failed');
                    }

                    var row = button.closest('tr');
                    if (row) {
                        row.remove();
                    }
                }).catch(function () {
                    window.alert('Не вдалося видалити тур.');
                });
            });
        });

        document.querySelectorAll('[data-t360-delete-group]').forEach(function (button) {
            button.addEventListener('click', function () {
                var groupId = button.getAttribute('data-group-id');
                var title = button.getAttribute('data-group-title') || 'цю категорію';

                if (!window.confirm('Видалити категорію "' + title + '" разом з турами?')) {
                    return;
                }

                var payload = new URLSearchParams();
                payload.set('action', 't360_delete_group');
                payload.set('nonce', t360Admin.nonce);
                payload.set('group_id', groupId);

                fetch(t360Admin.ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: payload.toString()
                }).then(function (response) {
                    return response.json();
                }).then(function (result) {
                    if (!result || !result.success) {
                        throw new Error('delete_failed');
                    }

                    var row = button.closest('tr');
                    if (row) {
                        row.remove();
                    }
                }).catch(function () {
                    window.alert('Не вдалося видалити категорію.');
                });
            });
        });
    }

    function createPanoramaItem(source, url, uploadIndex, defaults) {
        return {
            id: 'p_' + Date.now() + '_' + Math.floor(Math.random() * 100000),
            source: source,
            url: url || '',
            upload_index: typeof uploadIndex === 'number' ? uploadIndex : null,
            initial_yaw: defaults && typeof defaults.initial_yaw !== 'undefined' ? Number(defaults.initial_yaw) : 0,
            initial_pitch: defaults && typeof defaults.initial_pitch !== 'undefined' ? Number(defaults.initial_pitch) : 0,
            initial_hfov: defaults && typeof defaults.initial_hfov !== 'undefined' ? Number(defaults.initial_hfov) : 100,
            show_controls: defaults && defaults.show_controls === '0' ? '0' : '1',
            auto_rotate: defaults && defaults.auto_rotate === '1' ? '1' : '0',
            viewer: null,
            el: null,
            objectUrl: null,
            label: defaults && defaults.label ? defaults.label : 'Панорама'
        };
    }

    function destroyItemViewer(item) {
        if (item.viewer && typeof item.viewer.destroy === 'function') {
            try {
                item.viewer.destroy();
            } catch (e) {
                console.warn(e);
            }
        }
        item.viewer = null;
        if (item.objectUrl) {
            URL.revokeObjectURL(item.objectUrl);
            item.objectUrl = null;
        }
    }

    function renderPanoramaItems() {
        var list = document.getElementById('t360-panorama-items');
        var template = document.getElementById('t360-panorama-item-template');
        var jsonInput = document.getElementById('t360-panoramas-json');
        if (!list || !template || !jsonInput) {
            return;
        }

        list.innerHTML = '';

        panoramaItems.forEach(function (item, index) {
            var fragment = template.content.cloneNode(true);
            var root = fragment.querySelector('[data-panorama-item]');
            var label = fragment.querySelector('[data-panorama-label]');
            var viewerEl = fragment.querySelector('[data-panorama-viewer]');
            var removeBtn = fragment.querySelector('[data-panorama-remove]');
            var controlsCb = fragment.querySelector('[data-panorama-controls]');
            var autorotateCb = fragment.querySelector('[data-panorama-autorotate]');
            var stateEl = fragment.querySelector('[data-panorama-state]');

            label.textContent = item.label || ('Панорама ' + (index + 1));
            controlsCb.checked = item.show_controls !== '0';
            autorotateCb.checked = item.auto_rotate === '1';

            controlsCb.addEventListener('change', function () {
                item.show_controls = controlsCb.checked ? '1' : '0';
                if (item.viewer && typeof item.viewer.setShowControls === 'function') {
                    item.viewer.setShowControls(controlsCb.checked);
                }
                syncPanoramasJson();
            });

            autorotateCb.addEventListener('change', function () {
                item.auto_rotate = autorotateCb.checked ? '1' : '0';
                if (item.viewer && typeof item.viewer.startAutoRotate === 'function' && typeof item.viewer.stopAutoRotate === 'function') {
                    if (autorotateCb.checked) {
                        item.viewer.startAutoRotate(3);
                    } else {
                        item.viewer.stopAutoRotate();
                    }
                }
                syncPanoramasJson();
            });

            removeBtn.addEventListener('click', function () {
                destroyItemViewer(item);
                panoramaItems = panoramaItems.filter(function (x) { return x.id !== item.id; });
                renderPanoramaItems();
                syncPanoramasJson();
            });

            list.appendChild(fragment);
            item.el = list.lastElementChild;

            var renderUrl = item.url;
            if (item.source === 'upload') {
                var f = panoramaFiles[item.upload_index];
                if (!f) {
                    stateEl.textContent = 'Файл не знайдено, видаліть цей елемент або додайте заново.';
                    return;
                }

                if (typeof renderUrl !== 'string' || renderUrl.indexOf('data:image/') !== 0) {
                    if (typeof FileReader === 'undefined') {
                        stateEl.textContent = 'Ваш браузер не підтримує локальний перегляд. Збережіть кімнату, щоб перевірити панораму.';
                        return;
                    }

                    stateEl.textContent = 'Підготовка превʼю...';
                    var reader = new FileReader();
                    reader.onload = function (event) {
                        item.url = String((event && event.target && event.target.result) || '');
                        renderPanoramaItems();
                    };
                    reader.onerror = function () {
                        stateEl.textContent = 'Не вдалося прочитати локальний файл.';
                    };
                    reader.readAsDataURL(f);
                    return;
                }
            }

            try {
                item.viewer = window.pannellum.viewer(viewerEl, {
                    type: 'equirectangular',
                    panorama: renderUrl,
                    autoLoad: true,
                    showControls: item.show_controls !== '0',
                    yaw: Number.isFinite(item.initial_yaw) ? item.initial_yaw : 0,
                    pitch: Number.isFinite(item.initial_pitch) ? item.initial_pitch : 0,
                    hfov: Number.isFinite(item.initial_hfov) ? item.initial_hfov : 100,
                    autoRotate: item.auto_rotate === '1' ? 3 : 0,
                    compass: false,
                    mouseZoom: true
                });

                var syncPose = function () {
                    if (!item.viewer) {
                        return;
                    }
                    item.initial_yaw = Number(item.viewer.getYaw() || 0);
                    item.initial_pitch = Number(item.viewer.getPitch() || 0);
                    item.initial_hfov = Number(item.viewer.getHfov() || 100);
                    stateEl.textContent = 'Позиція збережується автоматично: Yaw ' + item.initial_yaw.toFixed(1) + '°, Pitch ' + item.initial_pitch.toFixed(1) + '°, Zoom ' + item.initial_hfov.toFixed(1) + '°';
                    syncPanoramasJson();
                };

                item.viewer.on('load', function () {
                    syncPose();
                });
                item.viewer.on('animatefinished', syncPose);
                item.viewer.on('mouseup', syncPose);
                item.viewer.on('touchend', syncPose);
                item.viewer.on('zoomchange', syncPose);
                item.viewer.on('error', function (msg) {
                    stateEl.textContent = 'Помилка перегляду: ' + (msg || 'невідома');
                });

                setTimeout(function () {
                    if (item.viewer && typeof item.viewer.resize === 'function') {
                        item.viewer.resize();
                    }
                }, 120);
            } catch (e) {
                stateEl.textContent = 'Не вдалося відкрити панораму.';
                t360Log('viewer init error', e);
            }
        });

        syncPanoramasJson();
    }

    function syncPanoramasJson() {
        var jsonInput = document.getElementById('t360-panoramas-json');
        if (!jsonInput) {
            return;
        }

        var payload = panoramaItems.map(function (item) {
            return {
                source: item.source,
                url: item.source === 'upload' ? '' : item.url,
                upload_index: item.source === 'upload' ? item.upload_index : null,
                initial_yaw: Number(item.initial_yaw || 0),
                initial_pitch: Number(item.initial_pitch || 0),
                initial_hfov: Number(item.initial_hfov || 100),
                show_controls: item.show_controls,
                auto_rotate: item.auto_rotate
            };
        });

        jsonInput.value = JSON.stringify(payload);
    }

    function syncPanoramaFilesInput() {
        var input = document.getElementById('t360-panorama-files');
        if (!input) {
            return;
        }

        var dt = new DataTransfer();
        panoramaFiles.forEach(function (f) {
            dt.items.add(f);
        });
        input.files = dt.files;
    }

    function bindPanoramaPicker() {
        var picker = document.getElementById('t360-panorama-picker');
        var uploadBtn = document.getElementById('t360-panorama-upload');
        var mediaBtn = document.getElementById('t360-panorama-media-btn');
        var urlBtn = document.getElementById('t360-panorama-url-btn');
        var fileInput = document.getElementById('t360-panorama-files');
        if (!picker || !uploadBtn || !mediaBtn || !urlBtn || !fileInput) {
            return;
        }

        function addFiles(files) {
            if (!files || !files.length) {
                return;
            }

            Array.prototype.forEach.call(files, function (file) {
                var nextIndex = panoramaFiles.length;
                panoramaFiles.push(file);
                panoramaItems.push(createPanoramaItem('upload', '', nextIndex, {
                    label: file.name,
                    initial_yaw: 0,
                    initial_pitch: 0,
                    initial_hfov: 100,
                    show_controls: '1',
                    auto_rotate: '0'
                }));
            });

            syncPanoramaFilesInput();
            renderPanoramaItems();
        }

        uploadBtn.addEventListener('click', function () {
            fileInput.click();
        });

        fileInput.addEventListener('change', function () {
            addFiles(fileInput.files);
            fileInput.value = '';
        });

        picker.addEventListener('dragover', function (e) {
            e.preventDefault();
            picker.classList.add('is-drag-over');
        });
        picker.addEventListener('dragleave', function () {
            picker.classList.remove('is-drag-over');
        });
        picker.addEventListener('drop', function (e) {
            e.preventDefault();
            picker.classList.remove('is-drag-over');
            addFiles(e.dataTransfer && e.dataTransfer.files ? e.dataTransfer.files : []);
        });

        mediaBtn.addEventListener('click', function () {
            if (!window.wp || !window.wp.media) {
                window.alert('Медіатека недоступна.');
                return;
            }

            var frame = window.wp.media({
                title: 'Оберіть 360 фото',
                button: { text: 'Додати' },
                library: { type: 'image' },
                multiple: true
            });

            frame.on('select', function () {
                var selection = frame.state().get('selection').toJSON();
                selection.forEach(function (att) {
                    panoramaItems.push(createPanoramaItem('url', att.url || '', null, {
                        label: att.filename || 'Панорама з медіатеки',
                        initial_yaw: 0,
                        initial_pitch: 0,
                        initial_hfov: 100,
                        show_controls: '1',
                        auto_rotate: '0'
                    }));
                });
                renderPanoramaItems();
            });

            frame.open();
        });

        urlBtn.addEventListener('click', function () {
            var url = window.prompt('Вставте URL панорами');
            if (!url) {
                return;
            }
            panoramaItems.push(createPanoramaItem('url', url.trim(), null, {
                label: 'Панорама з URL',
                initial_yaw: 0,
                initial_pitch: 0,
                initial_hfov: 100,
                show_controls: '1',
                auto_rotate: '0'
            }));
            renderPanoramaItems();
        });
    }

    function resetTourFormState() {
        panoramaItems.forEach(destroyItemViewer);
        panoramaItems = [];
        panoramaFiles = [];
        syncPanoramaFilesInput();
        renderPanoramaItems();
    }

    function bindTourModal() {
        var modal = document.getElementById('t360-tour-modal');
        if (!modal) {
            return;
        }

        var idInput = document.getElementById('t360-tour-id');
        var groupInput = document.getElementById('t360-group-id');
        var titleInput = document.getElementById('t360-tour-title');
        var descriptionInput = document.getElementById('t360-tour-description');
        var modalTitle = document.getElementById('t360-tour-modal-title');
        var form = modal.querySelector('form');

        function open() {
            modal.hidden = false;
            document.body.classList.add('t360-modal-open');
        }

        function close() {
            modal.hidden = true;
            document.body.classList.remove('t360-modal-open');
            resetTourFormState();
        }

        modal.querySelectorAll('[data-t360-close-modal]').forEach(function (btn) {
            btn.addEventListener('click', close);
        });

        document.querySelectorAll('[data-t360-open-tour-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var mode = btn.getAttribute('data-mode') || 'create';
                var edit = mode === 'edit';

                resetTourFormState();

                idInput.value = edit ? (btn.getAttribute('data-tour-id') || '0') : '0';
                if (!edit) {
                    groupInput.value = btn.getAttribute('data-group-id') || groupInput.value;
                }

                titleInput.value = edit ? (btn.getAttribute('data-tour-title') || '') : '';
                descriptionInput.value = edit ? (btn.getAttribute('data-tour-description') || '') : '';
                modalTitle.textContent = edit ? 'Редагувати тур' : 'Додати тур';

                if (edit) {
                    var raw = btn.getAttribute('data-panoramas-json') || '[]';
                    var items = [];
                    try {
                        items = JSON.parse(raw);
                    } catch (e) {
                        items = [];
                    }

                    items.forEach(function (item, idx) {
                        if (!item || !item.url) {
                            return;
                        }
                        panoramaItems.push(createPanoramaItem('url', item.url, null, {
                            label: 'Панорама ' + (idx + 1),
                            initial_yaw: item.initial_yaw || 0,
                            initial_pitch: item.initial_pitch || 0,
                            initial_hfov: item.initial_hfov || 100,
                            show_controls: item.show_controls || '1',
                            auto_rotate: item.auto_rotate || '0'
                        }));
                    });
                }

                renderPanoramaItems();
                open();
                titleInput.focus();
            });
        });

        if (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                syncPanoramasJson();

                var submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
                if (submitButton) {
                    submitButton.disabled = true;
                }

                var formData = new FormData(form);
                formData.delete('panorama_files[]');
                var formActionUrl = form.getAttribute('action') || window.location.href;

                panoramaFiles.forEach(function (file) {
                    formData.append('panorama_files[]', file, file.name);
                });

                fetch(formActionUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('save_failed');
                        }

                        window.location.href = response.url || window.location.href;
                    })
                    .catch(function (error) {
                        t360Log('room save failed', error);
                        window.alert('Не вдалося зберегти кімнату. Спробуйте ще раз.');
                    })
                    .finally(function () {
                        if (submitButton) {
                            submitButton.disabled = false;
                        }
                    });
            });
        }
    }

    $(function () {
        bindGroupCreateModal();
        bindVisibilityToggles();
        bindManualSorting();
        bindDeleteButtons();
        bindPanoramaPicker();
        bindTourModal();
    });
})(jQuery);
