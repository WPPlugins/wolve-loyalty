jQuery(document).ready(function($) {
    
    // Form submission handler
    $('#wolve-loyalty-signup-form').on('submit', function(e) {
        e.preventDefault();

        const $form = $(this);
        const $button = $form.find('.wolve-signup-button');
        const $buttonText = $button.find('.button-text');
        const $buttonLoader = $button.find('.button-loader');
        const $messages = $('#wolve-signup-messages');

        // Check if we're in password mode
        if ($form.data('password-mode')) {
            // Handle password submission
            const $passwordField = $('#wolve-new-password');
            const password = $passwordField.val();
            const passwordToken = $form.data('password-token');

            // Clear errors
            $passwordField.removeClass('error');
            $('#error-new-password').removeClass('show').text('');
            $messages.hide();

            // Validate password
            if (!password || password.length < 8) {
                $passwordField.addClass('error');
                $('#error-new-password').text('Password must be at least 8 characters').addClass('show');
                return false;
            }

            // Disable button and show loader
            $button.prop('disabled', true);
            $buttonText.hide();
            $buttonLoader.show();

            // Submit password
            $.ajax({
                url: wolve_signup_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'wolve_set_member_password',
                    nonce: wolve_signup_ajax.nonce,
                    password_token: passwordToken,
                    password: password
                },
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        $messages.addClass('success').text(response.data.message).show();

                        // Hide password step
                        $form.find('.wolve-password-step').hide();
                        $form.find('.wolve-form-submit').hide();

                        // Redirect with login token
                        if (response.data.login_token) {
                            setTimeout(function() {
                                window.location.href = window.location.href.split('?')[0] + '?wolve_login=' + response.data.login_token;
                            }, 1000);
                        }
                    } else {
                        $messages.addClass('error').text(response.data.message).show();
                    }
                },
                error: function() {
                    $messages.addClass('error').text('Connection error. Please try again.').show();
                },
                complete: function() {
                    $button.prop('disabled', false);
                    $buttonText.show();
                    $buttonLoader.hide();
                }
            });

            return false;
        }

        // Normal signup flow
        // Clear previous messages
        $messages.removeClass('success error').hide().text('');

        // Clear field errors
        $('.wolve-field-error').removeClass('show').text('');
        $form.find('input, select').removeClass('error');

        // Validate form
        if (!validateForm($form)) {
            return false;
        }

        // Disable button and show loader
        $button.prop('disabled', true);
        $buttonText.hide();
        $buttonLoader.show();

        // Prepare form data
        const formData = new FormData($form[0]);
        formData.append('action', 'wolve_signup_member');
        formData.append('nonce', wolve_signup_ajax.nonce);

        // Get visible fields
        const visibleFields = $form.find('input[name="visible_fields"]').val();

        // Convert FormData to object for AJAX
        const data = {};
        formData.forEach(function(value, key) {
            data[key] = value;
        });

        // Send AJAX request
        $.ajax({
            url: wolve_signup_ajax.ajax_url,
            type: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    // Check if password step is needed
                    if (response.data.needs_password && response.data.password_token) {
                        // Show password step
                        showPasswordStep($form, response.data.password_token, response.data.first_name);
                    } else {
                        // Show success message (existing member or no password needed)
                        $messages.addClass('success').text(response.data.message).show();

                        // Hide the form since they're now a member
                        $form.find('.wolve-form-field').hide();
                        $form.find('.wolve-marketing-consent').hide();
                        $form.find('.wolve-form-submit').hide();

                        // Handle redirect if specified
                        if (response.data.redirect_url) {
                            setTimeout(function() {
                                window.location.href = response.data.redirect_url;
                            }, 1500);
                        }

                        // Scroll to message
                        $('html, body').animate({
                            scrollTop: $messages.offset().top - 100
                        }, 500);
                    }
                } else {
                    // Show error message
                    const errorMsg = response.data.message || 'An error occurred. Please try again.';
                    $messages.addClass('error').text(errorMsg).show();

                    // Check for specific field errors
                    if (response.data.field_errors) {
                        $.each(response.data.field_errors, function(field, error) {
                            const $field = $form.find('[name="' + field + '"]');
                            $field.addClass('error');
                            $('#error-' + field).text(error).addClass('show');
                        });
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
                $messages.addClass('error').text('Connection error. Please check your internet and try again.').show();
            },
            complete: function() {
                // Re-enable button and hide loader
                $button.prop('disabled', false);
                $buttonText.show();
                $buttonLoader.hide();
            }
        });
    });
    
    // Form validation
    function validateForm($form) {
        let isValid = true;
        
        // Validate required fields
        $form.find('[required]').each(function() {
            const $field = $(this);
            const fieldName = $field.attr('name');
            const fieldValue = $field.val().trim();
            
            if (!fieldValue) {
                $field.addClass('error');
                $('#error-' + fieldName).text('This field is required').addClass('show');
                isValid = false;
            }
        });
        
        // Validate phone number
        const $phone = $form.find('[name="phone_number"]');
        if ($phone.length && $phone.val()) {
            const phoneValue = $phone.val().trim();
            // Basic phone validation - must start with + or digit, contain only digits, spaces, hyphens
            const phoneRegex = /^[\+]?[0-9\s\-\(\)]+$/;
            
            if (!phoneRegex.test(phoneValue)) {
                $phone.addClass('error');
                $('#error-phone_number').text('Please enter a valid phone number').addClass('show');
                isValid = false;
            } else if (phoneValue.replace(/\D/g, '').length < 8) {
                $phone.addClass('error');
                $('#error-phone_number').text('Phone number is too short').addClass('show');
                isValid = false;
            }
        }
        
        // Validate email
        const $email = $form.find('[name="email"]');
        if ($email.length && $email.val()) {
            const emailValue = $email.val().trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!emailRegex.test(emailValue)) {
                $email.addClass('error');
                $('#error-email').text('Please enter a valid email address').addClass('show');
                isValid = false;
            }
        }
        
        // Validate postal code (if visible and has value)
        const $postal = $form.find('[name="postal_code"]');
        if ($postal.length && $postal.val()) {
            const postalValue = $postal.val().trim();
            // Norwegian postal codes are 4 digits
            const postalRegex = /^[0-9]{4}$/;
            
            const $country = $form.find('[name="country"]');
            const countryValue = $country.val();
            
            // Only validate Norwegian format if country is NO or not set
            if (!countryValue || countryValue === 'NO') {
                if (!postalRegex.test(postalValue)) {
                    $postal.addClass('error');
                    $('#error-postal_code').text('Please enter a valid 4-digit postal code').addClass('show');
                    isValid = false;
                }
            }
        }
        
        return isValid;
    }
    
    // Real-time field validation
    $('#wolve-loyalty-signup-form').on('blur', 'input, select', function() {
        const $field = $(this);
        const fieldName = $field.attr('name');
        const fieldValue = $field.val().trim();
        
        // Clear previous error
        $field.removeClass('error');
        $('#error-' + fieldName).removeClass('show').text('');
        
        // Check if required and empty
        if ($field.prop('required') && !fieldValue) {
            $field.addClass('error');
            $('#error-' + fieldName).text('This field is required').addClass('show');
            return;
        }
        
        // Specific field validations
        if (fieldName === 'email' && fieldValue) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(fieldValue)) {
                $field.addClass('error');
                $('#error-email').text('Please enter a valid email address').addClass('show');
            }
        }
        
        if (fieldName === 'phone_number' && fieldValue) {
            const phoneRegex = /^[\+]?[0-9\s\-\(\)]+$/;
            if (!phoneRegex.test(fieldValue)) {
                $field.addClass('error');
                $('#error-phone_number').text('Please enter a valid phone number').addClass('show');
            }
        }
    });
    
    // Format phone number as user types
    $('#phone_number').on('input', function() {
        const $field = $(this);
        let value = $field.val();
        
        // If user didn't start with +, and the number starts with a digit, preserve it
        // This allows flexibility for different country formats
        if (value.length > 0 && value[0] !== '+' && /^[0-9]/.test(value)) {
            // Allow the number as is - user might add country code differently
        }
        
        // Remove any error state while typing
        $field.removeClass('error');
        $('#error-phone_number').removeClass('show').text('');
    });
    
    // Auto-format postal code for Norwegian format
    $('#postal_code').on('input', function() {
        const $field = $(this);
        const $country = $('#country');
        
        // Only auto-format for Norwegian postal codes
        if (!$country.val() || $country.val() === 'NO') {
            // Remove non-digits and limit to 4 characters
            let value = $field.val().replace(/\D/g, '').substr(0, 4);
            $field.val(value);
        }
    });
    
    // Clear postal code validation when country changes
    $('#country').on('change', function() {
        const $postal = $('#postal_code');
        $postal.removeClass('error');
        $('#error-postal_code').removeClass('show').text('');
    });

    // Show password step after successful signup
    function showPasswordStep($form, passwordToken, firstName) {
        const $messages = $('#wolve-signup-messages');
        const $button = $form.find('.wolve-signup-button');
        const $buttonText = $button.find('.button-text');

        // Hide all form fields
        $form.find('.wolve-form-field').hide();
        $form.find('.wolve-marketing-consent').hide();
        $messages.hide();

        // Create password step HTML
        const greeting = firstName ? firstName + ', almost' : 'Almost';
        const passwordHtml = `
            <div class="wolve-password-step">
                <h3 style="margin-top: 0; margin-bottom: 10px;">${greeting} done!</h3>
                <p style="color: #666; margin-bottom: 20px;">Create a password to secure your account.</p>
                <div class="wolve-form-field" style="display: block;">
                    <label for="wolve-new-password">Password <span class="required">*</span></label>
                    <input type="password" id="wolve-new-password" name="new_password" minlength="8" required
                           placeholder="Minimum 8 characters" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
                    <span class="wolve-field-error" id="error-new-password"></span>
                </div>
            </div>
        `;

        // Insert password step at the beginning of the form
        $form.prepend(passwordHtml);

        // Store password token
        $form.data('password-token', passwordToken);
        $form.data('password-mode', true);

        // Change button text
        $buttonText.text('Complete Signup');

        // Focus on password field
        $('#wolve-new-password').focus();

        // Scroll to form
        $('html, body').animate({
            scrollTop: $form.offset().top - 50
        }, 300);
    }

});