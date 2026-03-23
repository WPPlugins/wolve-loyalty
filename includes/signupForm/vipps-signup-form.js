jQuery(document).ready(function($) {

    // Mobile app-switch recovery: Track pending signups and check status on return
    var PENDING_SIGNUP_KEY = 'wolve_vipps_pending_signup';

    // Check if we have a pending signup when page becomes visible (returning from Vipps app)
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
            checkPendingSignupStatus();
        }
    });

    // Also check on page load in case we're returning from app switch
    checkPendingSignupStatus();

    function checkPendingSignupStatus() {
        var pendingData = sessionStorage.getItem(PENDING_SIGNUP_KEY);
        if (!pendingData) {
            return;
        }

        try {
            var pending = JSON.parse(pendingData);
            // Only check if signup was started recently (within 5 minutes)
            var fiveMinutesAgo = Date.now() - (5 * 60 * 1000);
            if (pending.timestamp < fiveMinutesAgo) {
                sessionStorage.removeItem(PENDING_SIGNUP_KEY);
                return;
            }

            // Check if we're in loading state (AJAX still pending) - don't interfere
            if ($('.vipps-loading-state').is(':visible')) {
                return;
            }

            console.log('Checking pending Vipps signup status for phone:', pending.phone);

            // Call the status check endpoint
            $.ajax({
                url: wolve_signup_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'wolve_check_vipps_status',
                    nonce: wolve_signup_ajax.nonce,
                    phone: pending.phone
                },
                success: function(response) {
                    if (response.success && response.data.status === 'already_member') {
                        // Already a member — show message, no auto-login
                        console.log('Vipps status check: already a member');
                        sessionStorage.removeItem(PENDING_SIGNUP_KEY);

                        $('.wolve-vipps-form').hide();
                        $('.vipps-states').show();
                        $('.vipps-loading-state').hide();
                        $('.vipps-error-state').hide();
                        $('.vipps-success-state').show();

                        var alreadyMsg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.already_member_text)
                            ? wolve_vipps_translations.already_member_text
                            : 'Du er allerede medlem!';
                        $('.vipps-success-text').html(response.data.message || alreadyMsg);

                    } else if (response.success && response.data.status === 'registered') {
                        console.log('Vipps signup completed successfully (recovered from app switch)');

                        // Clear pending state
                        sessionStorage.removeItem(PENDING_SIGNUP_KEY);

                        // Show success state
                        $('.wolve-vipps-form').hide();
                        $('.vipps-states').show();
                        $('.vipps-loading-state').hide();
                        $('.vipps-error-state').hide();
                        $('.vipps-success-state').show();

                        // Show success message
                        var successMsg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.signup_success)
                            ? wolve_vipps_translations.signup_success
                            : 'Du er nå registrert!';
                        $('.vipps-success-text').html(successMsg);

                        // Show greeting with name if available
                        if (response.data.first_name) {
                            setTimeout(function() {
                                $('.vipps-success-text').fadeOut(500, function() {
                                    var hello = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.hello_greeting)
                                        ? wolve_vipps_translations.hello_greeting
                                        : 'Hei';
                                    $('.vipps-greeting-text').text(hello + ' ' + response.data.first_name).fadeIn(500, function() {
                                        setTimeout(function() {
                                            $('.vipps-benefits-text').css('display', '').hide().fadeIn(500);
                                        }, 1000);
                                    });
                                });
                            }, 1000);
                        }

                        // Auto-login with fresh token
                        if (response.data.login_token) {
                            setTimeout(function() {
                                console.log('Reloading page with login token (recovered)...');
                                var separator = window.location.href.includes('?') ? '&' : '?';
                                window.location.href = window.location.href + separator + 'vipps_login=' + response.data.login_token;
                            }, 1000);
                        }
                    } else {
                        console.log('Vipps signup not yet complete:', response.data ? response.data.status : 'unknown');
                        // Keep pending state, user might not have completed Vipps flow yet
                    }
                },
                error: function(xhr, status, error) {
                    console.log('Status check failed:', error);
                    // Don't clear pending state on network error
                }
            });
        } catch (e) {
            console.error('Error parsing pending signup data:', e);
            sessionStorage.removeItem(PENDING_SIGNUP_KEY);
        }
    }

    // Tab switching functionality
    $('.wolve-tab-button').on('click', function() {
        const $button = $(this);
        const targetTab = $button.data('tab');
        
        // Update active button
        $('.wolve-tab-button').removeClass('active');
        $button.addClass('active');
        
        // Show/hide tab content
        $('.wolve-tab-content').hide();
        if (targetTab === 'vipps') {
            $('#vipps-tab').fadeIn(300);
        } else {
            $('#without-vipps-tab').fadeIn(300);
        }
        
        // Clear any error messages when switching tabs
        $('.wolve-messages').removeClass('success error').hide().text('');
        $('.wolve-field-error').removeClass('show').text('');
        $('.wolve-form-field input, .wolve-form-field select').removeClass('error');
    });
    
    // Vipps form submission handler - Different flow
    $('.wolve-vipps-form').on('submit', function(e) {
        e.preventDefault();
        handleVippsSubmit($(this));
    });
    
    // Full form submission handler
    $('.wolve-full-form').on('submit', function(e) {
        e.preventDefault();
        handleFormSubmit($(this), 'full');
    });
    
    // Vipps-specific submission handler
    function handleVippsSubmit($form) {
        const $countryCodeField = $form.find('#vipps_phone_country_code');
        const $phoneField = $form.find('#vipps_phone_number');
        const countryCode = $countryCodeField.val();
        const phoneNumber = $phoneField.val().trim();
        const isAuthenticated = $form.find('[name="is_authenticated"]').val();

        // Clear previous errors
        $('.wolve-field-error').removeClass('show').text('');
        $phoneField.removeClass('error');

        // Validate phone number
        if (!phoneNumber) {
            $phoneField.addClass('error');
            const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.field_required) ? wolve_vipps_translations.field_required : 'Dette feltet er påkrevd';
            $('#error-vipps-phone_number').text(msg).addClass('show');
            return;
        }

        const phoneRegex = /^[0-9\s\-\(\)]+$/;  // No + needed since country code is separate
        if (!phoneRegex.test(phoneNumber)) {
            $phoneField.addClass('error');
            const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.phone_invalid) ? wolve_vipps_translations.phone_invalid : 'Vennligst oppgi et gyldig telefonnummer';
            $('#error-vipps-phone_number').text(msg).addClass('show');
            return;
        }

        if (phoneNumber.replace(/\D/g, '').length < 6) {  // Shorter since no country code
            $phoneField.addClass('error');
            const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.phone_too_short) ? wolve_vipps_translations.phone_too_short : 'Telefonnummeret er for kort';
            $('#error-vipps-phone_number').text(msg).addClass('show');
            return;
        }

        // Combine country code and phone number
        const fullPhoneNumber = countryCode + phoneNumber.replace(/\s+/g, '');

        // Hide form and show loading state
        $form.hide();
        $('.vipps-states').show();
        $('.vipps-loading-state').show();
        $('.vipps-success-state, .vipps-error-state').hide();

        // Store pending signup in sessionStorage for app-switch recovery
        sessionStorage.setItem(PENDING_SIGNUP_KEY, JSON.stringify({
            phone: fullPhoneNumber,
            timestamp: Date.now()
        }));

        // Make AJAX request to WordPress
        $.ajax({
            url: wolve_signup_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wolve_vipps_signup',
                nonce: wolve_signup_ajax.nonce,
                phone_country_code: countryCode,
                phone_number: phoneNumber,
                full_phone: fullPhoneNumber,  // Send combined version too
                is_authenticated: isAuthenticated
            },
            success: function(response) {
                if (response.success) {
                    // Clear pending signup state - completed successfully
                    sessionStorage.removeItem(PENDING_SIGNUP_KEY);

                    // Hide loading, show success
                    $('.vipps-loading-state').hide();
                    $('.vipps-success-state').show();

                    // Log the response for debugging
                    console.log('Vipps success response:', response.data);

                    // Always render the server message as HTML (PHP sanitizes it)
                    const msg = response?.data?.message || '';
                    $('.vipps-success-text').html(msg);
                    
                    // Handle based on status
                    if (response.data.status === 'already_member') {
                        // Existing member, not logged in — show message, no auto-login
                        var alreadyMsg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.already_member_text)
                            ? wolve_vipps_translations.already_member_text
                            : 'Du er allerede medlem!';
                        $('.vipps-success-text').html(response.data.message || alreadyMsg);
                        // No greeting animation, no login redirect

                    } else if (response.data.status === 'existing_member') {
                        // Existing member who IS authenticated - show greeting
                        if (response.data.first_name) {
                            setTimeout(function() {
                                $('.vipps-success-text').fadeOut(500, function() {
                                    const hello = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.hello_greeting)
                                        ? wolve_vipps_translations.hello_greeting
                                        : 'Hei';
                                    $('.vipps-greeting-text').text(hello + ' ' + response.data.first_name).fadeIn(500);
                                });
                            }, 1000);
                        }

                    } else if (response.data.status === 'new_member') {
                        // New member - full animation flow
                        setTimeout(function() {
                            const firstName = response.data.first_name || '';
                            console.log('First name from response:', firstName);

                            if (firstName) {
                                // If we have a first name, fade out and show greeting
                                $('.vipps-success-text').fadeOut(500, function() {
                                    const hello = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.hello_greeting) ? wolve_vipps_translations.hello_greeting : 'Hei';
                                    $('.vipps-greeting-text').text(hello + ' ' + firstName).fadeIn(500, function() {
                                        // After greeting is shown, wait 1 second then show benefits text
                                        console.log('Greeting shown, scheduling benefits text...');
                                        setTimeout(function() {
                                            console.log('Showing benefits text...');
                                            console.log('Benefits element exists:', $('.vipps-benefits-text').length > 0);
                                            // First remove inline display:none, then fade in
                                            $('.vipps-benefits-text').css('display', '').hide().fadeIn(500, function() {
                                                console.log('Benefits text fade complete');
                                            });
                                        }, 1000);
                                    });
                                });
                            } else {
                                // If no first name, show a generic welcome message
                                $('.vipps-success-text').fadeOut(500, function() {
                                    const welcome = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.welcome_greeting) ? wolve_vipps_translations.welcome_greeting : 'Velkommen!';
                                    $('.vipps-greeting-text').text(welcome).fadeIn(500, function() {
                                        // After welcome is shown, wait 1 second then show benefits text
                                        console.log('Welcome shown, scheduling benefits text...');
                                        setTimeout(function() {
                                            console.log('Showing benefits text...');
                                            console.log('Benefits element exists:', $('.vipps-benefits-text').length > 0);
                                            // First remove inline display:none, then fade in
                                            $('.vipps-benefits-text').css('display', '').hide().fadeIn(500, function() {
                                                console.log('Benefits text fade complete');
                                            });
                                        }, 1000);
                                    });
                                });
                            }
                        }, 1000);
                    }
                    
                    // If we have a login token (non-authenticated users), reload page with token to trigger login
                    if (response.data.login_token) {
                        setTimeout(function() {
                            console.log('Reloading page with login token...');
                            // Add login token to URL for auto-login after reload
                            const separator = window.location.href.includes('?') ? '&' : '?';
                            window.location.href = window.location.href + separator + 'vipps_login=' + response.data.login_token;
                        }, 1000); // Wait for greeting (1s) + benefits text (1s) + reading time (1s) = 3s total
                    } else if (isAuthenticated === '1') {
                        // For authenticated users, just reload the page to show the success state
                        setTimeout(function() {
                            console.log('Reloading page for authenticated user...');
                            window.location.reload();
                        }, 1000);
                    }
                } else {
                    // Before showing error, check if signup actually succeeded (edge case recovery)
                    console.error('Vipps registration error:', response.data.message);

                    var pendingData = sessionStorage.getItem(PENDING_SIGNUP_KEY);
                    if (pendingData) {
                        try {
                            var pending = JSON.parse(pendingData);
                            console.log('Response failed, checking if signup completed anyway for:', pending.phone);

                            $.ajax({
                                url: wolve_signup_ajax.ajax_url,
                                type: 'POST',
                                data: {
                                    action: 'wolve_check_vipps_status',
                                    nonce: wolve_signup_ajax.nonce,
                                    phone: pending.phone
                                },
                                success: function(statusResponse) {
                                    if (statusResponse.success && statusResponse.data.status === 'already_member') {
                                        // Already a member — show message, no auto-login
                                        sessionStorage.removeItem(PENDING_SIGNUP_KEY);
                                        $('.vipps-loading-state').hide();
                                        $('.vipps-error-state').hide();
                                        $('.vipps-success-state').show();
                                        var alreadyMsg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.already_member_text)
                                            ? wolve_vipps_translations.already_member_text
                                            : 'Du er allerede medlem!';
                                        $('.vipps-success-text').html(statusResponse.data.message || alreadyMsg);
                                    } else if (statusResponse.success && statusResponse.data.status === 'registered') {
                                        console.log('Signup was actually successful despite error response');

                                        sessionStorage.removeItem(PENDING_SIGNUP_KEY);

                                        $('.vipps-loading-state').hide();
                                        $('.vipps-error-state').hide();
                                        $('.vipps-success-state').show();

                                        var successMsg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.signup_success)
                                            ? wolve_vipps_translations.signup_success
                                            : 'Du er nå registrert!';
                                        $('.vipps-success-text').html(successMsg);

                                        if (statusResponse.data.first_name) {
                                            setTimeout(function() {
                                                $('.vipps-success-text').fadeOut(500, function() {
                                                    var hello = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.hello_greeting)
                                                        ? wolve_vipps_translations.hello_greeting
                                                        : 'Hei';
                                                    $('.vipps-greeting-text').text(hello + ' ' + statusResponse.data.first_name).fadeIn(500, function() {
                                                        setTimeout(function() {
                                                            $('.vipps-benefits-text').css('display', '').hide().fadeIn(500);
                                                        }, 1000);
                                                    });
                                                });
                                            }, 1000);
                                        }

                                        if (statusResponse.data.login_token) {
                                            setTimeout(function() {
                                                var separator = window.location.href.includes('?') ? '&' : '?';
                                                window.location.href = window.location.href + separator + 'vipps_login=' + statusResponse.data.login_token;
                                            }, 1000);
                                        }
                                    } else {
                                        sessionStorage.removeItem(PENDING_SIGNUP_KEY);
                                        $('.vipps-loading-state').hide();
                                        $('.vipps-error-state').show();
                                    }
                                },
                                error: function() {
                                    sessionStorage.removeItem(PENDING_SIGNUP_KEY);
                                    $('.vipps-loading-state').hide();
                                    $('.vipps-error-state').show();
                                }
                            });
                        } catch (e) {
                            sessionStorage.removeItem(PENDING_SIGNUP_KEY);
                            $('.vipps-loading-state').hide();
                            $('.vipps-error-state').show();
                        }
                    } else {
                        $('.vipps-loading-state').hide();
                        $('.vipps-error-state').show();
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('Vipps AJAX error:', error);

                // Before showing error, check if signup actually succeeded (app-switch recovery)
                var pendingData = sessionStorage.getItem(PENDING_SIGNUP_KEY);
                if (pendingData) {
                    try {
                        var pending = JSON.parse(pendingData);
                        console.log('AJAX failed, checking if signup completed anyway for:', pending.phone);

                        // Try status check before showing error
                        $.ajax({
                            url: wolve_signup_ajax.ajax_url,
                            type: 'POST',
                            data: {
                                action: 'wolve_check_vipps_status',
                                nonce: wolve_signup_ajax.nonce,
                                phone: pending.phone
                            },
                            success: function(statusResponse) {
                                if (statusResponse.success && statusResponse.data.status === 'already_member') {
                                    // Already a member — show message, no auto-login
                                    sessionStorage.removeItem(PENDING_SIGNUP_KEY);
                                    $('.vipps-loading-state').hide();
                                    $('.vipps-error-state').hide();
                                    $('.vipps-success-state').show();
                                    var alreadyMsg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.already_member_text)
                                        ? wolve_vipps_translations.already_member_text
                                        : 'Du er allerede medlem!';
                                    $('.vipps-success-text').html(statusResponse.data.message || alreadyMsg);
                                } else if (statusResponse.success && statusResponse.data.status === 'registered') {
                                    console.log('Signup was actually successful despite AJAX error');

                                    // Clear pending state
                                    sessionStorage.removeItem(PENDING_SIGNUP_KEY);

                                    // Show success instead of error
                                    $('.vipps-loading-state').hide();
                                    $('.vipps-error-state').hide();
                                    $('.vipps-success-state').show();

                                    var successMsg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.signup_success)
                                        ? wolve_vipps_translations.signup_success
                                        : 'Du er nå registrert!';
                                    $('.vipps-success-text').html(successMsg);

                                    if (statusResponse.data.first_name) {
                                        setTimeout(function() {
                                            $('.vipps-success-text').fadeOut(500, function() {
                                                var hello = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.hello_greeting)
                                                    ? wolve_vipps_translations.hello_greeting
                                                    : 'Hei';
                                                $('.vipps-greeting-text').text(hello + ' ' + statusResponse.data.first_name).fadeIn(500, function() {
                                                    setTimeout(function() {
                                                        $('.vipps-benefits-text').css('display', '').hide().fadeIn(500);
                                                    }, 1000);
                                                });
                                            });
                                        }, 1000);
                                    }

                                    if (statusResponse.data.login_token) {
                                        setTimeout(function() {
                                            var separator = window.location.href.includes('?') ? '&' : '?';
                                            window.location.href = window.location.href + separator + 'vipps_login=' + statusResponse.data.login_token;
                                        }, 1000);
                                    }
                                } else {
                                    // Really failed, show error
                                    sessionStorage.removeItem(PENDING_SIGNUP_KEY);
                                    $('.vipps-loading-state').hide();
                                    $('.vipps-error-state').show();
                                }
                            },
                            error: function() {
                                // Status check failed too, show error
                                sessionStorage.removeItem(PENDING_SIGNUP_KEY);
                                $('.vipps-loading-state').hide();
                                $('.vipps-error-state').show();
                            }
                        });
                    } catch (e) {
                        sessionStorage.removeItem(PENDING_SIGNUP_KEY);
                        $('.vipps-loading-state').hide();
                        $('.vipps-error-state').show();
                    }
                } else {
                    // No pending data, just show error
                    $('.vipps-loading-state').hide();
                    $('.vipps-error-state').show();
                }
            }
        });
    }
    
    // Try again button handler
    $(document).on('click', '.vipps-try-again-btn', function() {
        // Clear pending signup state
        sessionStorage.removeItem(PENDING_SIGNUP_KEY);

        // Hide states and show form again
        $('.vipps-states').hide();
        $('.wolve-vipps-form').show();

        // Clear any messages
        $('#wolve-signup-messages').removeClass('success error').hide().text('');
    });
    
    // Common form submission handler
    function handleFormSubmit($form, formType) {
        const $button = $form.find('.wolve-signup-button');
        const $buttonText = $button.find('.button-text');
        const $buttonLoader = $button.find('.button-loader');
        const $messages = $('#wolve-signup-messages');

        // Clear previous messages
        $messages.removeClass('success error').hide().text('');

        // Clear field errors
        $('.wolve-field-error').removeClass('show').text('');
        $form.find('input, select').removeClass('error');

        // For full form, combine phone fields before validation
        if (formType === 'full') {
            const $countryCode = $form.find('#full_phone_country_code');
            const $phoneDisplay = $form.find('#full_phone_number_display');
            const $phoneHidden = $form.find('#full_phone_number');

            if ($countryCode.length && $phoneDisplay.length && $phoneDisplay.val()) {
                // Smart handling: remove non-digits and add + sign if not present
                let countryCodeVal = $countryCode.val().replace(/\D/g, ''); // Remove all non-digits

                // Add + sign if we have a country code
                if (countryCodeVal) {
                    countryCodeVal = '+' + countryCodeVal;
                }

                const phoneNumberVal = $phoneDisplay.val().replace(/\s+/g, '');
                // Set phone_number to local number only (backend combines with country_code)
                $phoneHidden.val(phoneNumberVal);
                // Also update the display field's name for proper form submission
                $phoneDisplay.attr('name', 'phone_number_display_only');

                // Add country_code field for backend processing
                if (!$form.find('input[name="country_code"]').length) {
                    $form.append('<input type="hidden" name="country_code" value="' + countryCodeVal + '">');
                } else {
                    $form.find('input[name="country_code"]').val(countryCodeVal);
                }
            }
        }

        // Validate form
        if (!validateForm($form, formType)) {
            return false;
        }
        
        // Disable button and show loader
        $button.prop('disabled', true);
        $buttonText.hide();
        $buttonLoader.show();
        
        // Prepare form data
        const formData = new FormData($form[0]);
        formData.append('action', 'wolve_signup_member');
        
        // Use the appropriate nonce
        if (formType === 'vipps') {
            formData.append('nonce', $('#wolve_vipps_nonce_field').val());
        } else {
            formData.append('nonce', $('#wolve_full_nonce_field').val());
        }
        
        // Convert FormData to object for AJAX
        const data = {};
        formData.forEach(function(value, key) {
            data[key] = value;
        });
        
        // Send AJAX request (reuse existing endpoint)
        $.ajax({
            url: wolve_signup_ajax.ajax_url,
            type: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    // Show success message
                    $messages.addClass('success').text(response.data.message).show();

                    // Clear form
                    $form[0].reset();

                    // Check if we have a login token for auto-login
                    if (response.data.login_token) {
                        // Auto-login by reloading page with token
                        setTimeout(function() {
                            console.log('Reloading page with login token...');
                            const separator = window.location.href.includes('?') ? '&' : '?';
                            window.location.href = window.location.href + separator + 'vipps_login=' + response.data.login_token;
                        }, 1500);
                    } else if (response.data.redirect_url) {
                        // Handle regular redirect if specified
                        setTimeout(function() {
                            window.location.href = response.data.redirect_url;
                        }, 1500);
                    }

                    // Scroll to message
                    $('html, body').animate({
                        scrollTop: $messages.offset().top - 100
                    }, 500);
                } else {
                    // Show error message
                    const errorMsg = response.data.message || 'An error occurred. Please try again.';
                    $messages.addClass('error').text(errorMsg).show();
                    
                    // Check for specific field errors
                    if (response.data.field_errors) {
                        $.each(response.data.field_errors, function(field, error) {
                            const prefix = formType === 'vipps' ? 'vipps-' : 'full_';
                            const $field = $form.find('[name="' + field + '"]');
                            $field.addClass('error');
                            $('#error-' + prefix + field).text(error).addClass('show');
                        });
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
                const errorMsg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.connection_error) ? wolve_vipps_translations.connection_error : 'Tilkoblingsfeil. Sjekk internettforbindelsen og prøv igjen.';
                $messages.addClass('error').text(errorMsg).show();
            },
            complete: function() {
                // Re-enable button and hide loader
                $button.prop('disabled', false);
                $buttonText.show();
                $buttonLoader.hide();
            }
        });
    }
    
    // Form validation
    function validateForm($form, formType) {
        let isValid = true;
        
        // Validate required fields
        $form.find('[required]').each(function() {
            const $field = $(this);
            const fieldName = $field.attr('name');
            const fieldValue = $field.val().trim();
            
            if (!fieldValue) {
                $field.addClass('error');
                const prefix = formType === 'vipps' ? 'vipps-' : 'full_';
                const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.field_required) ? wolve_vipps_translations.field_required : 'Dette feltet er påkrevd';
                $('#error-' + prefix + fieldName).text(msg).addClass('show');
                isValid = false;
            }
        });
        
        // Validate phone number and country code
        if (formType === 'full') {
            // Validate country code
            const $countryCode = $form.find('#full_phone_country_code');
            if ($countryCode.length) {
                const countryCodeValue = $countryCode.val().trim();
                if (!countryCodeValue && $countryCode.prop('required')) {
                    $countryCode.addClass('error');
                    const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.field_required) ? wolve_vipps_translations.field_required : 'Dette feltet er påkrevd';
                    $('#error-full_phone_country_code').text(msg).addClass('show');
                    isValid = false;
                } else if (countryCodeValue) {
                    // Country code should be 1-4 digits only
                    const countryCodeRegex = /^[0-9]{1,4}$/;
                    if (!countryCodeRegex.test(countryCodeValue)) {
                        $countryCode.addClass('error');
                        const msg = 'Please enter a valid country code (1-4 digits)';
                        $('#error-full_phone_country_code').text(msg).addClass('show');
                        isValid = false;
                    }
                }
            }

            // For full form, validate the display field
            const $phoneDisplay = $form.find('#full_phone_number_display');
            if ($phoneDisplay.length) {
                const phoneValue = $phoneDisplay.val().trim();
                if (!phoneValue && $phoneDisplay.prop('required')) {
                    $phoneDisplay.addClass('error');
                    const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.field_required) ? wolve_vipps_translations.field_required : 'Dette feltet er påkrevd';
                    $('#error-full_phone_number').text(msg).addClass('show');
                    isValid = false;
                } else if (phoneValue) {
                    const phoneRegex = /^[0-9\s\-\(\)]+$/;  // No + needed since country code is separate
                    if (!phoneRegex.test(phoneValue)) {
                        $phoneDisplay.addClass('error');
                        const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.phone_invalid) ? wolve_vipps_translations.phone_invalid : 'Vennligst oppgi et gyldig telefonnummer';
                        $('#error-full_phone_number').text(msg).addClass('show');
                        isValid = false;
                    } else if (phoneValue.replace(/\D/g, '').length < 6) {
                        $phoneDisplay.addClass('error');
                        const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.phone_too_short) ? wolve_vipps_translations.phone_too_short : 'Telefonnummeret er for kort';
                        $('#error-full_phone_number').text(msg).addClass('show');
                        isValid = false;
                    }
                }
            }
        } else {
            // For other forms, use original validation
            const $phone = $form.find('[name="phone_number"]');
            if ($phone.length && $phone.val()) {
                const phoneValue = $phone.val().trim();
                const phoneRegex = /^[\+]?[0-9\s\-\(\)]+$/;

                if (!phoneRegex.test(phoneValue)) {
                    $phone.addClass('error');
                    const prefix = formType === 'vipps' ? 'vipps-' : 'full_';
                    const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.phone_invalid) ? wolve_vipps_translations.phone_invalid : 'Vennligst oppgi et gyldig telefonnummer';
                    $('#error-' + prefix + 'phone_number').text(msg).addClass('show');
                    isValid = false;
                } else if (phoneValue.replace(/\D/g, '').length < 8) {
                    $phone.addClass('error');
                    const prefix = formType === 'vipps' ? 'vipps-' : 'full_';
                    const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.phone_too_short) ? wolve_vipps_translations.phone_too_short : 'Telefonnummeret er for kort';
                    $('#error-' + prefix + 'phone_number').text(msg).addClass('show');
                    isValid = false;
                }
            }
        }
        
        // Validate email (for full form)
        if (formType === 'full') {
            const $email = $form.find('[name="email"]');
            if ($email.length && $email.val()) {
                const emailValue = $email.val().trim();
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                
                if (!emailRegex.test(emailValue)) {
                    $email.addClass('error');
                    const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.email_invalid) ? wolve_vipps_translations.email_invalid : 'Vennligst oppgi en gyldig e-postadresse';
                    $('#error-full_email').text(msg).addClass('show');
                    isValid = false;
                }
            }
        }
        
        return isValid;
    }
    
    // Real-time field validation
    $('.wolve-vipps-signup-container').on('blur', 'input, select', function() {
        const $field = $(this);
        const fieldName = $field.attr('name');
        const fieldValue = $field.val().trim();
        const fieldId = $field.attr('id');
        
        // Clear previous error
        $field.removeClass('error');
        
        // Determine error element ID based on field ID
        let errorId = 'error-';
        if (fieldId.includes('vipps')) {
            errorId += 'vipps-' + fieldName;
        } else if (fieldId.includes('full')) {
            errorId += 'full_' + fieldName;
        }
        
        $('#' + errorId).removeClass('show').text('');
        
        // Check if required and empty
        if ($field.prop('required') && !fieldValue) {
            $field.addClass('error');
            const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.field_required) ? wolve_vipps_translations.field_required : 'Dette feltet er påkrevd';
            $('#' + errorId).text(msg).addClass('show');
            return;
        }
        
        // Specific field validations
        if (fieldName === 'email' && fieldValue) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(fieldValue)) {
                $field.addClass('error');
                const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.email_invalid) ? wolve_vipps_translations.email_invalid : 'Vennligst oppgi en gyldig e-postadresse';
                $('#' + errorId).text(msg).addClass('show');
            }
        }

        if (fieldName === 'full_phone_country_code' && fieldValue) {
            // Country code should be 1-4 digits only
            const countryCodeRegex = /^[0-9]{1,4}$/;
            if (!countryCodeRegex.test(fieldValue)) {
                $field.addClass('error');
                const msg = 'Please enter a valid country code (1-4 digits)';
                $('#' + errorId).text(msg).addClass('show');
            }
        }

        if ((fieldName === 'phone_number' || fieldName === 'phone_number_display') && fieldValue) {
            const phoneRegex = /^[\+]?[0-9\s\-\(\)]+$/;
            if (!phoneRegex.test(fieldValue)) {
                $field.addClass('error');
                const msg = (typeof wolve_vipps_translations !== 'undefined' && wolve_vipps_translations.phone_invalid) ? wolve_vipps_translations.phone_invalid : 'Vennligst oppgi et gyldig telefonnummer';
                $('#' + errorId).text(msg).addClass('show');
            }
        }
    });
    
    // Format phone number as user types
    $('.wolve-vipps-signup-container').on('input', '[name="phone_number"], #full_phone_number_display', function() {
        const $field = $(this);

        // Remove any error state while typing
        $field.removeClass('error');
        const fieldId = $field.attr('id');
        let errorId = 'error-';
        if (fieldId === 'full_phone_number_display') {
            errorId = 'error-full_phone_number';
        } else if (fieldId && fieldId.includes('vipps')) {
            errorId += 'vipps-phone_number';
        } else {
            errorId += 'full_phone_number';
        }
        $('#' + errorId).removeClass('show').text('');
    });
});