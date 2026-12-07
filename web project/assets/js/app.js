function generateErrorHtml(errorsList) {
    return '<div class="alert alert-danger" role="alert">' + errorsList.join('<br>') + '</div>';
}

document.addEventListener('DOMContentLoaded', function () {
    // Login validation (same pattern as sec6)
    var loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (ev) {
            var username = document.getElementById('username').value.trim();
            var password = document.getElementById('password').value.trim();
            var errors = document.getElementById('errors');
            errors.innerHTML = '';
            var errorList = [];

            if (username.length === 0) {
                errorList.push('Username is required!');
            } else if (username.length < 3) {
                errorList.push('Username must be at least 3 characters!');
            }

            if (password.length === 0) {
                errorList.push('Password is required!');
            } else if (password.length < 6) {
                errorList.push('Password must be at least 6 characters!');
            }

            if (errorList.length > 0) {
                ev.preventDefault();
                errors.insertAdjacentHTML('afterbegin', generateErrorHtml(errorList));
            }
        });
    }

    // Register validation
    var registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (ev) {
            var username = document.getElementById('username').value.trim();
            var email = document.getElementById('email').value.trim();
            var password = document.getElementById('password').value.trim();
            var errors = document.getElementById('errors');
            errors.innerHTML = '';
            var errorList = [];

            if (username.length < 3) {
                errorList.push('Username must be at least 3 characters!');
            }
            if (email.indexOf('@') === -1 || email.indexOf('.') === -1) {
                errorList.push('Please enter a valid email!');
            }
            if (password.length < 6) {
                errorList.push('Password must be at least 6 characters!');
            }

            if (errorList.length > 0) {
                ev.preventDefault();
                errors.insertAdjacentHTML('afterbegin', generateErrorHtml(errorList));
            }
        });
    }
});
