jQuery(document).ready(function($) {
    'use strict';

    // Get references to the input fields
    const widthFeetInput = $('#wap_width_feet');
    const widthInchesInput = $('#wap_width_inches');
    const heightFeetInput = $('#wap_height_feet');
    const heightInchesInput = $('#wap_height_inches');

    // Get references to the price display spans
    const unitPriceDisplay = $('#wap_unit_price_display .price');
    const finalPriceDisplay = $('#wap_final_price_display .price');

    // Get reference to a potential error message container
    // Let's create one if it doesn't exist or ensure it's cleared.
    let errorContainer = $('#wap_error_message');
    if (!errorContainer.length) {
        $('<div id="wap_error_message" style="color: red; margin-top: 10px;"></div>').insertAfter('#wap_final_price_display');
        errorContainer = $('#wap_error_message'); // Re-assign after creation
    }

    // Get the Add to Cart button
    const addToCartButton = $('button[name="add-to-cart"]');

    /**
     * Calculates the area and updates the price display.
     */
    function calculateAndUpdatePrice() {
        const widthFt = parseFloat(widthFeetInput.val()) || 0;
        const widthIn = parseFloat(widthInchesInput.val()) || 0;
        const heightFt = parseFloat(heightFeetInput.val()) || 0;
        const heightIn = parseFloat(heightInchesInput.val()) || 0;

        errorContainer.empty(); // Clear previous errors
        addToCartButton.prop('disabled', false); // Enable button by default

        // Validation for inches (0-11.99)
        if (widthIn < 0 || widthIn >= 12 || heightIn < 0 || heightIn >= 12) {
            errorContainer.text(wap_settings.i18n.invalid_inches); // Using a placeholder for localized string
            finalPriceDisplay.text(''); // Clear final price
            // Consider disabling add to cart if inches are invalid
            // addToCartButton.prop('disabled', true);
            return; // Stop calculation if inches are invalid
        }
        
        const totalWidthInches = (widthFt * 12) + widthIn;
        const totalHeightInches = (heightFt * 12) + heightIn;

        if (totalWidthInches <= 0 || totalHeightInches <= 0) {
            // Display error only if user has entered some non-zero values in other fields, 
            // or if both are zero after an initial valid entry.
            // This avoids showing an error on page load before any input.
            if (widthFt > 0 || widthIn > 0 || heightFt > 0 || heightIn > 0) {
                 errorContainer.text(wap_settings.i18n.enter_dimensions); // Placeholder for localized string
            }
            finalPriceDisplay.text('');
            // Disable add to cart if dimensions are not positive
            // addToCartButton.prop('disabled', true); 
            // Do not return here if only one dimension is zero, allow unit price to show.
        }

        const basePrice = parseFloat(wap_settings.product_price);
        if (isNaN(basePrice) || basePrice <= 0) {
            errorContainer.text(wap_settings.i18n.invalid_base_price); // Placeholder for localized string
            unitPriceDisplay.text('');
            finalPriceDisplay.text('');
            addToCartButton.prop('disabled', true);
            return;
        }

        // Display unit price (formatted)
        unitPriceDisplay.html(formatPrice(basePrice));

        if (totalWidthInches > 0 && totalHeightInches > 0) {
            const totalWidthFeet = widthFt + (widthIn / 12);
            const totalHeightFeet = heightFt + (heightIn / 12);
            const squareFeet = totalWidthFeet * totalHeightFeet;
            const finalPrice = squareFeet * basePrice;

            finalPriceDisplay.html(formatPrice(finalPrice));
            addToCartButton.prop('disabled', false);
        } else {
            // If one or both dimensions are zero (or negative), clear the final price.
            finalPriceDisplay.text('');
            // If any input has a value, and the area is not positive, suggest valid dimensions.
            if (widthFt > 0 || widthIn > 0 || heightFt > 0 || heightIn > 0) {
                 if(errorContainer.text() === '') { // Avoid overwriting specific inch validation error
                    errorContainer.text(wap_settings.i18n.enter_dimensions);
                 }
            }
        }
    }

    /**
     * Formats the price with the currency symbol.
     * @param {number} price - The price to format.
     * @returns {string} - The formatted price string.
     */
    function formatPrice(price) {
        const priceString = price.toFixed(2);
        // Ensure wap_settings.currency_symbol is available and used correctly.
        // WC formats price with wc_price(), which handles symbol position, decimal/thousand separators.
        // For simplicity here, just prepending/appending. A better way would be AJAX call for formatted price.
        if (wap_settings.currency_position === 'before') {
            return wap_settings.currency_symbol + priceString;
        } else if (wap_settings.currency_position === 'before_space') {
            return wap_settings.currency_symbol + ' ' + priceString;
        } else if (wap_settings.currency_position === 'after_space') {
            return priceString + ' ' + wap_settings.currency_symbol;
        } else { // after
            return priceString + wap_settings.currency_symbol;
        }
    }

    // Add event listeners to the input fields
    widthFeetInput.on('input', calculateAndUpdatePrice);
    widthInchesInput.on('input', calculateAndUpdatePrice);
    heightFeetInput.on('input', calculateAndUpdatePrice);
    heightInchesInput.on('input', calculateAndUpdatePrice);

    // Initial calculation and display update on page load
    // Ensure wap_settings are loaded before calling this.
    // wp_localize_script ensures settings are available before the script runs.
    if (typeof wap_settings !== 'undefined' && wap_settings.product_price) {
        calculateAndUpdatePrice();
    } else {
        // console.error('WAP Settings or product price not available.');
        // Display an error or default state if settings are missing
        unitPriceDisplay.text(''); // Clear unit price
        finalPriceDisplay.text(''); // Clear final price
        if(errorContainer.text() === '') {
            errorContainer.text(wap_settings.i18n.config_error || 'Error: Plugin configuration missing.');
        }
    }
});
