@props(['buttonId', 'wrapperClass' => 'pt-1'])

@if (config('services.recaptcha.site_key'))
    @php
        $suffix = preg_replace('/[^a-zA-Z0-9_]/', '_', $buttonId);
        $cbSuccess = "onRecaptchaSuccess_{$suffix}";
        $cbReset = "onRecaptchaReset_{$suffix}";
    @endphp
    <div class="{{ $wrapperClass }}">
        <div class="g-recaptcha"
             data-sitekey="{{ config('services.recaptcha.site_key') }}"
             data-callback="{{ $cbSuccess }}"
             data-expired-callback="{{ $cbReset }}"
             data-error-callback="{{ $cbReset }}"></div>
    </div>
    <script>
        (function () {
            function setSubmitEnabled(enabled) {
                var btn = document.getElementById(@json($buttonId));
                if (btn) {
                    btn.disabled = !enabled;
                }
            }

            window[@json($cbSuccess)] = function () {
                setSubmitEnabled(true);
            };

            window[@json($cbReset)] = function () {
                setSubmitEnabled(false);
            };

            window.addEventListener('pageshow', function () {
                var verified = typeof grecaptcha !== 'undefined' && grecaptcha.getResponse && grecaptcha.getResponse().length > 0;
                setSubmitEnabled(verified);
            });
        })();
    </script>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
@endif
