<?php

return [
    'missing' => 'Please complete the security check ("I am not a robot") before submitting.',
    'missing_invisible' => 'The security check did not complete. Reload the page and submit again (ad blockers may prevent the check).',
    'failed' => 'The security check failed or expired. Please confirm it again and resubmit.',
    'low_score' => 'We could not confirm this submission was made by a person. Please wait a moment and try again.',
    'unavailable' => 'The security check could not be confirmed right now. Please try again shortly.',
    'decimal_separator' => '.',

    'labels' => [
        'disabled' => 'Disabled',
        'recaptcha_v3' => 'Google reCAPTCHA v3 (invisible)',
    ],

    'test' => [
        'ok' => 'Captcha is working: the provider confirmed the check with these keys:host:score. Save to apply it to the site.',
        'host' => ' (domain :host)',
        'score' => ', score :score',
        'low_score' => 'The keys are correct, but this check scored :score, below the minimum of :min. Visitors scoring like this would be rejected.',
        'unavailable' => 'The server could not reach the provider (network or firewall blocking outbound requests).',
        'invalid_secret' => 'Invalid secret key for this provider.',
        'mismatch' => 'The secret key does not belong to the same account/site as the site key.',
        'expired' => 'The token expired or was already used. Run the check again.',
        'rejected' => 'The provider rejected the check (:codes). Make sure the secret key matches the site key.',

        'button' => 'Show test captcha',
        'hint' => 'Solve the captcha that appears: the server checks the result with the secret key.',
        'choose_provider' => 'Choose a captcha provider.',
        'missing_site_key' => 'Enter the site key.',
        'script_failed' => 'Could not load the provider script (blocked by the network or a browser extension?).',
        'site_key_rejected' => 'The provider rejected the site key, or this domain (:host) is not authorized for it.',
        'solve' => 'Solve the captcha above. If it shows an error, the site key or the domain registered with the provider is wrong.',
        'invisible_running' => 'Running the invisible check...',
        'invisible_rejected' => 'Google rejected the site key. Make sure it is a reCAPTCHA v3 key and the domain (:host) is registered.',
        'reload' => 'The Google script was already loaded with another version or key on this page. Reload the page (F5) and test again.',
        'checking' => 'Checking with the provider...',
        'too_many' => 'Too many tests in a row. Wait a minute.',
        'no_response' => 'The test did not respond (HTTP :status). Please try again.',
        'network' => 'Could not run the test. Check your connection.',
    ],
];
