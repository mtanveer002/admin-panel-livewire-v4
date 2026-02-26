<script>
(function() {
    function getLivewireFromForm(form) {
        if (!form || !form.closest) return null;
        var root = form.closest('[wire\\:id]');
        if (!root) return null;
        var id = root.getAttribute('wire:id');
        if (!id) return null;
        return typeof Livewire !== 'undefined' && Livewire.find ? Livewire.find(id) : null;
    }

    function getTinymceConfig() {
        var isDark = document.documentElement.classList.contains('dark');
        return {
            selector: 'textarea.tinymce-editor',
            skin: isDark ? 'oxide-dark' : 'oxide',
            content_css: isDark ? 'dark' : 'default',
            promotion: false,
            branding: false,
            height: 400,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview', 'anchor', 'searchreplace',
                'visualblocks', 'code', 'fullscreen', 'insertdatetime', 'media', 'table', 'help', 'wordcount',
                'codesample', 'directionality', 'pagebreak', 'nonbreaking', 'visualchars'
            ],
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | ' +
                'bullist numlist outdent indent | forecolor backcolor | removeformat | link image media table | ' +
                'charmap codesample | code fullscreen | help',
            toolbar_mode: 'wrap',
            resize: false,
            block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3; Heading 4=h4; Heading 5=h5; Heading 6=h6',
            content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 14px; }',
            menubar: false,
            branding: false,
            promotion: false,
            setup: function(editor) {
                var el = editor.getElement();
                var livewireProperty = el && el.getAttribute && el.getAttribute('data-livewire-property');
                if (!livewireProperty) return;
                var form = el && el.closest ? el.closest('form') : null;
                var wire = form ? getLivewireFromForm(form) : (typeof $wire !== 'undefined' ? $wire : null);
                if (wire) {
                    var setContent = function() {
                        var content = editor.getContent();
                        if (typeof wire.set === 'function') {
                            wire.set(livewireProperty, content, true);
                        } else if (typeof wire.$set === 'function') {
                            wire.$set(livewireProperty, content, true);
                        }
                    };
                    editor.on('blur', setContent);
                    editor.on('change', setContent);
                }
            }
        };
    }

    var morphHookRegistered = false;

    function initTinyMCE() {
        var tinymceConfig = getTinymceConfig();
        tinymce.init(tinymceConfig);

        if (typeof Livewire !== 'undefined' && !morphHookRegistered) {
            morphHookRegistered = true;
            Livewire.hook('morph.updated', function() {
                initTinyMCEForNewEditors();
            });
        }
    }

    function initTinyMCEForNewEditors() {
        var config = getTinymceConfig();
        document.querySelectorAll('textarea.tinymce-editor').forEach(function(el) {
            if (!tinymce.get(el.id)) {
                var singleConfig = Object.assign({}, config, { selector: '#' + el.id });
                tinymce.init(singleConfig);
            }
        });
    }

    document.addEventListener('livewire:init', function() {
        initTinyMCE();

        if (typeof Livewire !== 'undefined') {
            Livewire.on('refresh-tinymce', function () {
                // Defer so Livewire has finished re-rendering the DOM (new section textarea exists)
                setTimeout(function () {
                    initTinyMCEForNewEditors();
                }, 0);
            });
        }
    });

    document.addEventListener('livewire:navigated', function() {
        if (typeof tinymce !== 'undefined') {
            tinymce.get().forEach(function(ed) {
                try { tinymce.remove(ed); } catch (e) {}
            });
            initTinyMCE();
        }
    });

    document.addEventListener('submit', function(e) {
        var form = e.target;
        if (!form || !form.querySelector || !form.querySelector('textarea.tinymce-editor')) {
            return;
        }
        var wire = getLivewireFromForm(form) || (typeof $wire !== 'undefined' ? $wire : null);
        if (!wire) return;
        var hasTinymce = false;
        form.querySelectorAll('textarea.tinymce-editor').forEach(function(el) {
            var prop = el.getAttribute('data-livewire-property');
            var ed = tinymce.get(el.id);
            if (prop && ed) {
                hasTinymce = true;
                var content = ed.getContent();
                el.value = content;
                if (typeof wire.set === 'function') {
                    wire.set(prop, content, true);
                } else if (typeof wire.$set === 'function') {
                    wire.$set(prop, content, true);
                } else {
                    try {
                        var parts = prop.split('.');
                        var target = wire;
                        for (var i = 0; i < parts.length - 1; i++) {
                            var key = parts[i];
                            target = target[key];
                        }
                        if (target) target[parts[parts.length - 1]] = content;
                    } catch (err) {}
                }
            }
        });
        if (hasTinymce) {
            e.preventDefault();
            e.stopImmediatePropagation();
            var submitAction = form.getAttribute('data-tinymce-submit') || 'update';
            requestAnimationFrame(function() {
                requestAnimationFrame(function() {
                    if (typeof wire.call === 'function') {
                        wire.call(submitAction);
                    } else if (typeof wire[submitAction] === 'function') {
                        wire[submitAction]();
                    }
                });
            });
        }
    }, true);
})();
</script>
