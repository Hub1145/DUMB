// public/js/handle_errors.js

document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const error = urlParams.get('error');
    const success = urlParams.get('success');

    const errorContainer = document.getElementById('error-container');
    const successContainer = document.getElementById('success-container');

    if (error && errorContainer) {
        let message = 'An unknown error occurred.';
        switch (error) {
            case 'missing_fields':
                message = 'Please fill in all required fields.';
                break;
            case 'invalid_file_type':
                message = 'Invalid file type. Please upload only images (JPEG, PNG, GIF).';
                break;
            case 'file_upload_failed':
                message = 'File upload failed. Please try again.';
                break;
            case 'db_error':
                message = 'A database error occurred. Please try again later.';
                break;
            case 'db_conn_error':
                message = 'Could not connect to the database.';
                break;
            case 'not_logged_in':
                message = 'You must be logged in to perform this action.';
                break;
            case 'missing_data':
                message = 'Missing required data. Please try again.';
                break;
        }
        errorContainer.textContent = message;
        errorContainer.style.display = 'block';
    }

    if (success && successContainer) {
        let message = '';
        switch (success) {
            case 'verification_updated':
                message = 'Verification status has been successfully updated.';
                break;
            case 'payment_updated':
                message = 'Payment status has been successfully updated.';
                break;
        }
        successContainer.textContent = message;
        successContainer.style.display = 'block';
    }
});
