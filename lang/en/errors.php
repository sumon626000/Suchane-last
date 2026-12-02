<?php

return [
    'status_code' => 'Error code',
    'home' => 'Return to home',
    'client' => ['heading' => 'We could not complete the request', 'message' => 'Check the address or the information you entered and try again.'],
    'server' => ['heading' => 'Something went wrong', 'message' => 'Try again in a moment. If the issue continues, contact help@suchana.bd.'],
    401 => ['heading' => 'Sign-in required', 'message' => 'Sign in to your account to access this area.'],
    403 => ['heading' => 'Access denied', 'message' => 'Your account does not have access to this area. Contact support if you need help.'],
    404 => ['heading' => 'Page not found', 'message' => 'Check the link or return to the home page.'],
    405 => ['heading' => 'This request is not supported', 'message' => 'Return to the page where you started and try again.'],
    413 => ['heading' => 'The file or request is too large', 'message' => 'Check the file size limit and try again with a smaller file.'],
    419 => ['heading' => 'Your session expired', 'message' => 'Reopen the page to continue.'],
    422 => ['heading' => 'Check the information you entered', 'message' => 'Return to the form and review the fields that need attention.'],
    429 => ['heading' => 'Too many requests', 'message' => 'Wait a moment before trying again.'],
    503 => ['heading' => 'The site is temporarily unavailable', 'message' => 'Please try again in a moment.'],
];
