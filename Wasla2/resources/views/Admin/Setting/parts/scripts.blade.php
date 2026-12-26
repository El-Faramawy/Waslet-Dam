<script>
        if (typeof CKEDITOR !== 'undefined') {
            CKEDITOR.config.versionCheck = false;
        }

        $(document).ready(function () {
            if (typeof CKEDITOR !== 'undefined') {
                CKEDITOR.config.versionCheck = false;
            }

            var editors = [
                { id: 'about_us', dir: 'rtl', lang: 'ar' },
                { id: 'terms_conditions', dir: 'rtl', lang: 'ar' },
                { id: 'privacy_policy', dir: 'rtl', lang: 'ar' }
            ];

            editors.forEach(function (item) {
                if ($('#' + item.id).length) {
                    CKEDITOR.replace(item.id, {
                        versionCheck: false,
                        contentsLangDirection: item.dir,
                        language: item.lang,
                        height: 240,
                        allowedContent: true,
                        toolbar: 'Full'
                    });
                }
            });

            $('#settingsForm').on('submit', function () {
                if (typeof CKEDITOR !== 'undefined') {
                    for (var instance in CKEDITOR.instances) {
                        if (CKEDITOR.instances.hasOwnProperty(instance)) {
                            CKEDITOR.instances[instance].updateElement();
                        }
                    }
                }
            });

            $('a[data-toggle="tab"]').on('shown.bs.tab', function () {
                if (typeof CKEDITOR !== 'undefined') {
                    for (var instance in CKEDITOR.instances) {
                        if (CKEDITOR.instances.hasOwnProperty(instance)) {
                            CKEDITOR.instances[instance].resize('100%', 240);
                        }
                    }
                }
            });
        });
    </script>
